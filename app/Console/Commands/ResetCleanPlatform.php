<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Remet la plateforme « à blanc » : supprime toutes les données de test
 * en conservant les comptes administrateurs (table users) et la configuration de base.
 */
class ResetCleanPlatform extends Command
{
    protected $signature = 'school:reset-clean
        {--force : Ne pas demander de confirmation (à utiliser avec prudence)}
        {--no-backup : Ne pas créer de sauvegarde SQL avant le nettoyage}
        {--keep-teachers : Conserver les enseignants (leurs règlements sont tout de même supprimés)}
        {--with-rooms : Supprimer aussi les salles de classe}';

    protected $description = 'Vide toutes les données de test (élèves, paiements, cours, groupes, présences...) en conservant le compte administrateur';

    /**
     * Tables vidées, regroupées par thème (ordre sans importance : FOREIGN_KEY_CHECKS est désactivé).
     *
     * @var array<string, array<int, string>>
     */
    private const DATA_TABLES = [
        'Élèves' => ['students', 'student_cards', 'student_tuitions', 'scholarship_activations'],
        'Paiements' => ['tuition_payments', 'employee_payments'],
        'Cours & groupes' => ['courses', 'classes', 'class_student', 'schedules', 'schedule_exceptions', 'teacher_resources'],
        'Présences' => ['attendance_records'],
        'Excursions' => ['excursions', 'excursion_participants'],
        'Notifications' => ['notifications'],
    ];

    /** Tables jamais touchées. */
    private const PROTECTED_TABLES = ['users', 'migrations', 'sessions', 'password_reset_tokens', 'personal_access_tokens'];

    public function handle(): int
    {
        $tables = $this->tablesToClear();
        $kept = array_values(array_filter(
            [...self::PROTECTED_TABLES, $this->option('keep-teachers') ? 'teachers' : null, $this->option('with-rooms') ? null : 'rooms'],
            fn (?string $table) => $table !== null && Schema::hasTable($table)
        ));

        $this->newLine();
        $this->warn('  ⚠  NETTOYAGE COMPLET DES DONNÉES — base « '.DB::getDatabaseName().' »');
        $this->newLine();

        $this->table(
            ['Table à vider', 'Lignes'],
            array_map(fn (string $table) => [$table, DB::table($table)->count()], $tables)
        );

        $admins = DB::table('users')->orderBy('id')->get(['id', 'name', 'email']);
        $this->info('Conservé intact : '.implode(', ', $kept));
        $this->info('Comptes administrateurs conservés ('.$admins->count().') : '.$admins->map(fn ($user) => "{$user->name} <{$user->email}>")->implode(', '));
        $this->newLine();

        if ($admins->isEmpty()) {
            $this->error('Aucun compte dans la table users : nettoyage annulé par sécurité.');

            return self::FAILURE;
        }

        if (! $this->option('force')) {
            $answer = $this->ask('Cette action est irréversible. Tapez SUPPRIMER pour confirmer');

            if (trim((string) $answer) !== 'SUPPRIMER') {
                $this->info('Nettoyage annulé. Aucune donnée n\'a été modifiée.');

                return self::SUCCESS;
            }
        }

        if (! $this->option('no-backup') && ! $this->backupFirst()) {
            return self::FAILURE;
        }

        $connection = DB::connection();

        try {
            $connection->statement('SET FOREIGN_KEY_CHECKS=0');

            foreach ($tables as $table) {
                $connection->table($table)->truncate(); // TRUNCATE : vide la table et remet les compteurs d'ID à 1
                $this->line("  <fg=green>✓</> {$table} vidée");
            }
        } catch (Throwable $e) {
            $this->error('Erreur pendant le nettoyage : '.$e->getMessage());

            return self::FAILURE;
        } finally {
            $connection->statement('SET FOREIGN_KEY_CHECKS=1');
        }

        $this->cleanUploadedFiles($tables);

        try {
            Artisan::call('cache:clear');
        } catch (Throwable) {
            // Le cache n'est pas critique
        }

        $this->newLine();
        $this->info('✓ Plateforme remise à blanc. Le compte administrateur et les paramètres de base sont intacts.');

        return self::SUCCESS;
    }

    /**
     * @return array<int, string>
     */
    private function tablesToClear(): array
    {
        $tables = array_merge(...array_values(self::DATA_TABLES));

        if (! $this->option('keep-teachers')) {
            $tables[] = 'teachers';
        }

        if ($this->option('with-rooms')) {
            $tables[] = 'rooms';
        }

        return array_values(array_filter(
            array_unique($tables),
            fn (string $table) => ! in_array($table, self::PROTECTED_TABLES, true) && Schema::hasTable($table)
        ));
    }

    private function backupFirst(): bool
    {
        $script = base_path('scripts'.DIRECTORY_SEPARATOR.'backup_db.php');

        if (! File::exists($script)) {
            $this->error("Script de sauvegarde introuvable ({$script}). Relancez avec --no-backup si vous êtes certain(e).");

            return false;
        }

        $this->info('Sauvegarde SQL de sécurité avant nettoyage...');

        $result = Process::path(base_path())->timeout(600)->run([PHP_BINARY, $script]);

        if (! $result->successful()) {
            $this->error('La sauvegarde a échoué : nettoyage annulé.');
            $this->line(trim($result->errorOutput() ?: $result->output()));

            return false;
        }

        $lastLine = collect(preg_split('/\R/', trim($result->output())))
            ->first(fn (string $line) => str_contains($line, '[OK]'));

        $this->info($lastLine ?: 'Sauvegarde créée dans le dossier backups/.');

        return true;
    }

    /**
     * Supprime les fichiers déposés par les enseignants (leurs lignes viennent d'être effacées).
     *
     * @param  array<int, string>  $tables
     */
    private function cleanUploadedFiles(array $tables): void
    {
        if (! in_array('teacher_resources', $tables, true)) {
            return;
        }

        $disk = Storage::disk('public');

        foreach ($disk->directories('teacher-resources') as $directory) {
            $disk->deleteDirectory($directory);
        }

        foreach ($disk->files('teacher-resources') as $file) {
            $disk->delete($file);
        }

        $this->line('  <fg=green>✓</> fichiers des ressources enseignants supprimés');
    }
}
