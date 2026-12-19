<?php

namespace App\Console\Commands;

use App\Support\ExcelBackupExporter;
use Illuminate\Console\Command;
use Throwable;

class ExportExcelBackup extends Command
{
    protected $signature = 'school:export-excel';

    protected $description = 'Exporte élèves, paiements/finances et cours/groupes en fichiers CSV lisibles dans Excel (backups/excel/AAAA-MM/)';

    public function handle(ExcelBackupExporter $exporter): int
    {
        $this->info('Export de la sauvegarde Excel en cours...');

        try {
            $result = $exporter->export();
        } catch (Throwable $e) {
            $this->error('Échec de l\'export : '.$e->getMessage());

            return self::FAILURE;
        }

        $this->table(
            ['Fichier', 'Lignes'],
            array_map(fn (array $file) => [$file['name'], $file['rows']], $result['files'])
        );

        $this->info('Sauvegarde Excel enregistrée dans : '.$result['directory']);

        return self::SUCCESS;
    }
}
