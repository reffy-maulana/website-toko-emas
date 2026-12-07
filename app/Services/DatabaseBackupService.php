<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Pdo\Mysql;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class DatabaseBackupService
{
    public function create(): string
    {
        $config = DB::connection()->getConfig();
        if (($config['driver'] ?? null) !== 'mysql') {
            throw new RuntimeException('Backup SQL hanya tersedia untuk database MySQL.');
        }

        $database = $config['database'] ?? '';
        if (! is_string($database) || $database === '' || str_starts_with($database, '-')) {
            throw new RuntimeException('Konfigurasi nama database tidak valid.');
        }

        $directory = storage_path('app/private/backups');
        File::ensureDirectoryExists($directory, 0700, true);
        $path = tempnam($directory, 'db-');
        if ($path === false) {
            throw new RuntimeException('Berkas sementara backup tidak dapat dibuat.');
        }

        try {
            @chmod($path, 0600);
            $command = [
                (string) config('backup.mysqldump_path', 'mysqldump'),
                '--no-defaults', '--single-transaction', '--quick', '--skip-lock-tables',
                '--no-tablespaces', '--set-gtid-purged=OFF', '--routines', '--triggers', '--events',
                '--default-character-set=utf8mb4', '--user='.(string) ($config['username'] ?? ''),
                '--result-file='.$path,
            ];
            if (! empty($config['unix_socket'])) {
                $command[] = '--socket='.$config['unix_socket'];
            } else {
                $command[] = '--host='.(string) ($config['host'] ?? '127.0.0.1');
                $command[] = '--port='.(string) ($config['port'] ?? '3306');
            }
            $sslCa = $config['options'][Mysql::ATTR_SSL_CA] ?? null;
            if ($sslCa) {
                $command[] = '--ssl-ca='.$sslCa;
                $command[] = '--ssl-mode=VERIFY_CA';
            }
            $command[] = $database;

            $process = new Process($command, base_path(), ['MYSQL_PWD' => (string) ($config['password'] ?? '')], null, (int) config('backup.timeout', 300));
            $process->run();
            if (! $process->isSuccessful() || ! is_file($path) || filesize($path) === 0) {
                throw new RuntimeException('Backup gagal. Pastikan mysqldump tersedia dan akun database memiliki izin yang diperlukan.');
            }

            return $path;
        } catch (Throwable $exception) {
            @unlink($path);
            throw $exception;
        }
    }
}
