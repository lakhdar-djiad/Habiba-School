<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Mécanisme léger et non bloquant de sauvegarde mensuelle automatique pour PC Windows 11 / Laragon 100 % hors-ligne
 * (sans cron serveur requis).
 *
 * Fonctionnement :
 * - À chaque requête quotidienne : simple lecture d'un marqueur de 7 octets (YYYY-MM) → ~0,05 ms, 0 requête SQL.
 * - Au premier accès authentifié d'un nouveau mois : après l'envoi de la réponse HTTP (terminate), vérifie si
 *   le dossier backups/excel/{mois_précédent}/ existe déjà ; sinon génère automatiquement l'export Excel complet.
 */
class MonthlyAutoBackupService
{
    public function __construct(
        private ExcelBackupExporter $exporter,
    ) {}

    public static function markerPath(): string
    {
        return storage_path('app'.DIRECTORY_SEPARATOR.'backups_monthly_checked.txt');
    }

    public static function lockPath(): string
    {
        return storage_path('app'.DIRECTORY_SEPARATOR.'backups_monthly.lock');
    }

    public function lastCheckedMonth(): ?string
    {
        $path = self::markerPath();
        if (! is_file($path)) {
            return null;
        }

        $val = trim((string) @file_get_contents($path));

        return preg_match('/^\d{4}-\d{2}$/', $val) === 1 ? $val : null;
    }

    public function needsCheckForMonth(?CarbonInterface $now = null): bool
    {
        $now ??= now();

        return $this->lastCheckedMonth() !== $now->format('Y-m');
    }

    /**
     * Vérifie (avec verrou fichier non bloquant) si la sauvegarde Excel du mois précédent existe ;
     * la génère automatiquement si manquante. Retourne le résultat d'export ou null si rien à faire.
     *
     * @return array{month: string, directory: string, files: array<int, array{name: string, rows: int}>}|null
     */
    public function runIfDue(?CarbonInterface $now = null): ?array
    {
        $nowObj = $now ? Carbon::instance($now) : Carbon::now();
        $currentMonth = $nowObj->format('Y-m');

        if ($this->lastCheckedMonth() === $currentMonth) {
            return null;
        }

        $storageApp = storage_path('app');
        if (! is_dir($storageApp)) {
            @mkdir($storageApp, 0775, true);
        }

        $lockHandle = @fopen(self::lockPath(), 'c+');
        if ($lockHandle === false) {
            return null;
        }

        if (! flock($lockHandle, LOCK_EX | LOCK_NB)) {
            fclose($lockHandle);

            return null;
        }

        try {
            // Double vérification sous verrou
            if ($this->lastCheckedMonth() === $currentMonth) {
                return null;
            }

            $previousMonthEnd = $nowObj->copy()->startOfMonth()->subDay();
            $previousMonthKey = $previousMonthEnd->format('Y-m');
            $previousMonthDir = ExcelBackupExporter::baseDirectory().DIRECTORY_SEPARATOR.$previousMonthKey;

            $existingCsvs = is_dir($previousMonthDir)
                ? (glob($previousMonthDir.DIRECTORY_SEPARATOR.'*.csv') ?: [])
                : [];

            $exported = null;
            if ($existingCsvs === []) {
                $exported = $this->exporter->export($previousMonthEnd);
            }

            @file_put_contents(self::markerPath(), $currentMonth);

            return $exported;
        } catch (Throwable $e) {
            report($e);

            return null;
        } finally {
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    /**
     * Liste les dossiers mensuels de sauvegardes Excel existants (du plus récent au plus ancien).
     *
     * @return array<int, array{month: string, files: array<int, string>, updated_at: ?string}>
     */
    public function listRecentExcelBackups(int $limit = 6): array
    {
        $base = ExcelBackupExporter::baseDirectory();
        if (! File::isDirectory($base)) {
            return [];
        }

        $dirs = File::directories($base);
        $months = [];

        foreach ($dirs as $dir) {
            $monthName = basename($dir);
            if (preg_match('/^\d{4}-\d{2}$/', $monthName) !== 1) {
                continue;
            }

            $csvFiles = collect(File::files($dir))
                ->filter(fn ($f) => strtolower($f->getExtension()) === 'csv')
                ->sortBy(fn ($f) => $f->getFilename())
                ->values();

            if ($csvFiles->isEmpty()) {
                continue;
            }

            $latestMtime = $csvFiles->max(fn ($f) => $f->getMTime());

            $months[] = [
                'month' => $monthName,
                'files' => $csvFiles->map(fn ($f) => $f->getFilename())->all(),
                'updated_at' => $latestMtime ? Carbon::createFromTimestamp($latestMtime)->format('d/m/Y H:i') : null,
            ];
        }

        usort($months, static fn (array $a, array $b): int => strcmp($b['month'], $a['month']));

        return array_slice($months, 0, $limit);
    }
}
