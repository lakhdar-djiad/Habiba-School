<?php

/**
 * Habiba School - Sauvegarde automatique de la base de données (PHP PDO, sans mysqldump).
 *
 * Usage : php scripts/backup_db.php
 * Génère : backups/backup_YYYY-MM-DD_HH-MM.sql et conserve uniquement les 15 dernières sauvegardes.
 */

declare(strict_types=1);

const KEEP_BACKUPS = 15;
const INSERT_BATCH_SIZE = 200;

$projectRoot = dirname(__DIR__);
$backupDir = $projectRoot.DIRECTORY_SEPARATOR.'backups';

date_default_timezone_set('Africa/Algiers');

/**
 * Lecture minimale du fichier .env (sans dépendance à Laravel).
 *
 * @return array<string, string>
 */
function readEnv(string $path): array
{
    $values = [];

    if (! is_file($path)) {
        return $values;
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#') || ! str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $value = trim($value);

        if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[-1] === $value[0]) {
            $value = substr($value, 1, -1);
        }

        $values[trim($key)] = $value;
    }

    return $values;
}

function fail(string $message): never
{
    fwrite(STDERR, '[ERREUR] '.$message.PHP_EOL);
    exit(1);
}

$env = readEnv($projectRoot.DIRECTORY_SEPARATOR.'.env');

// Les variables d'environnement du processus (ex. lancées par Artisan) priment sur le fichier .env.
$setting = static fn (string $key, string $default): string => (getenv($key) !== false && getenv($key) !== '')
    ? (string) getenv($key)
    : ($env[$key] ?? $default);

$host = $setting('DB_HOST', '127.0.0.1');
$port = $setting('DB_PORT', '3306');
$database = $setting('DB_DATABASE', 'habiba_school');
$username = $setting('DB_USERNAME', 'root');
$password = $setting('DB_PASSWORD', '');

if (! is_dir($backupDir) && ! mkdir($backupDir, 0775, true) && ! is_dir($backupDir)) {
    fail("Impossible de créer le dossier de sauvegarde : {$backupDir}");
}

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => false,
        ]
    );
} catch (PDOException $e) {
    fail('Connexion à MySQL impossible ('.$e->getMessage().'). Vérifiez que MySQL est démarré dans Laragon.');
}

$fileName = 'backup_'.date('Y-m-d_H-i').'.sql';
$finalPath = $backupDir.DIRECTORY_SEPARATOR.$fileName;
$tempPath = $finalPath.'.tmp';

$handle = fopen($tempPath, 'wb');

if ($handle === false) {
    fail("Impossible d'écrire le fichier : {$tempPath}");
}

$write = static function (string $sql) use ($handle): void {
    fwrite($handle, $sql);
};

$quoteIdentifier = static fn (string $name): string => '`'.str_replace('`', '``', $name).'`';

try {
    $write("-- ------------------------------------------------------------\n");
    $write("-- Habiba School - Sauvegarde de la base `{$database}`\n");
    $write('-- Générée le : '.date('Y-m-d H:i:s')."\n");
    $write("-- ------------------------------------------------------------\n\n");
    $write("SET NAMES utf8mb4;\n");
    $write("SET FOREIGN_KEY_CHECKS=0;\n");
    $write("SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
    $write("SET time_zone='+00:00';\n\n");

    $objects = $pdo->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM);

    $tables = [];
    $views = [];

    foreach ($objects as [$name, $type]) {
        if (strtoupper((string) $type) === 'VIEW') {
            $views[] = $name;
        } else {
            $tables[] = $name;
        }
    }

    foreach ($tables as $table) {
        $quotedTable = $quoteIdentifier($table);
        $create = $pdo->query("SHOW CREATE TABLE {$quotedTable}")->fetch(PDO::FETCH_NUM);

        $write("-- Table {$quotedTable}\n");
        $write("DROP TABLE IF EXISTS {$quotedTable};\n");
        $write($create[1].";\n\n");

        $statement = $pdo->query("SELECT * FROM {$quotedTable}");
        $columns = null;
        $batch = [];
        $rowCount = 0;

        while (($row = $statement->fetch()) !== false) {
            if ($columns === null) {
                $columns = implode(', ', array_map($quoteIdentifier, array_keys($row)));
            }

            $values = [];

            foreach ($row as $value) {
                $values[] = $value === null ? 'NULL' : $pdo->quote((string) $value);
            }

            $batch[] = '('.implode(', ', $values).')';
            $rowCount++;

            if (count($batch) >= INSERT_BATCH_SIZE) {
                $write("INSERT INTO {$quotedTable} ({$columns}) VALUES\n".implode(",\n", $batch).";\n");
                $batch = [];
            }
        }

        $statement->closeCursor();

        if ($batch !== []) {
            $write("INSERT INTO {$quotedTable} ({$columns}) VALUES\n".implode(",\n", $batch).";\n");
        }

        $write("\n");
        echo str_pad($table, 40, '.').' '.$rowCount." ligne(s)\n";
    }

    foreach ($views as $view) {
        $quotedView = $quoteIdentifier($view);
        $create = $pdo->query("SHOW CREATE VIEW {$quotedView}")->fetch(PDO::FETCH_NUM);

        $write("-- Vue {$quotedView}\n");
        $write("DROP VIEW IF EXISTS {$quotedView};\n");
        $write($create[1].";\n\n");
    }

    $write("SET FOREIGN_KEY_CHECKS=1;\n");
    fclose($handle);
} catch (Throwable $e) {
    fclose($handle);
    @unlink($tempPath);
    fail('Échec de la sauvegarde : '.$e->getMessage());
}

if (is_file($finalPath)) {
    unlink($finalPath);
}

if (! rename($tempPath, $finalPath)) {
    fail("Impossible de finaliser le fichier : {$finalPath}");
}

echo PHP_EOL.'[OK] Sauvegarde créée : '.$finalPath.' ('.round(filesize($finalPath) / 1024, 1).' Ko)'.PHP_EOL;

// Rotation : ne conserver que les KEEP_BACKUPS sauvegardes les plus récentes.
$existing = glob($backupDir.DIRECTORY_SEPARATOR.'backup_*.sql') ?: [];
rsort($existing, SORT_STRING); // Le format YYYY-MM-DD_HH-MM permet un tri chronologique par nom.

foreach (array_slice($existing, KEEP_BACKUPS) as $oldBackup) {
    if (@unlink($oldBackup)) {
        echo '[Rotation] Ancienne sauvegarde supprimée : '.basename($oldBackup).PHP_EOL;
    }
}

echo '[Info] Sauvegardes conservées : '.min(count($existing), KEEP_BACKUPS).'/'.KEEP_BACKUPS.PHP_EOL;
exit(0);
