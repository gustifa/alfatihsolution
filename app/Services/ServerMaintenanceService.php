<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Throwable;

class ServerMaintenanceService
{
    /**
     * @return array<string, string>
     */
    public function allowedArtisanCommands(): array
    {
        return [
            'optimize:clear' => 'Bersihkan cache config, route, & view',
            'filament:cache-components' => 'Rebuild cache komponen Filament',
            'shield:sync-generate' => 'Generate & sinkronkan permission Shield',
            'permission:cache-reset' => 'Reset cache Spatie Permission',
            'storage:link' => 'Pastikan symlink storage aktif',
            'migrate:status' => 'Cek status migrasi database',
        ];
    }

    /**
     * @return array{ok: bool, output: string}
     */
    public function runArtisan(string $command): array
    {
        $allowed = array_keys($this->allowedArtisanCommands());
        if (! in_array($command, $allowed, true)) {
            return ['ok' => false, 'output' => 'Perintah Artisan tidak diizinkan.'];
        }

        return $this->executeProcess([PHP_BINARY, 'artisan', $command], 120);
    }

    /**
     * Menjalankan perintah Artisan kustom dengan validasi whitelist & sanitasi argumen.
     *
     * @return array{ok: bool, output: string}
     */
    public function runCustomArtisan(string $rawInput): array
    {
        $trimmed = trim($rawInput);
        if ($trimmed === '') {
            return ['ok' => false, 'output' => 'Perintah Artisan kustom tidak boleh kosong.'];
        }

        // Hapus awalan "php artisan " jika user mengetiknya lengkap
        $trimmed = preg_replace('/^(php\s+)?artisan\s+/i', '', $trimmed) ?? $trimmed;

        // Blokir karakter chaining / shell injection
        if (preg_match('/[;&|`$><\r\n]/', $trimmed)) {
            return ['ok' => false, 'output' => 'Karakter khusus/chaining tidak diizinkan demi keamanan.'];
        }

        $parts = preg_split('/\s+/', $trimmed) ?: [];
        $command = $parts[0] ?? '';

        $allowedExact = [
            'optimize',
            'optimize:clear',
            'config:cache',
            'config:clear',
            'cache:clear',
            'route:cache',
            'route:clear',
            'view:cache',
            'view:clear',
            'filament:cache-components',
            'filament:clear-cached-components',
            'shield:sync-generate',
            'shield:generate',
            'permission:cache-reset',
            'storage:link',
            'migrate:status',
            'queue:restart',
        ];

        $allowedPrefixes = [
            'shield:',
            'filament:',
        ];

        $isAllowed = in_array($command, $allowedExact, true)
            || collect($allowedPrefixes)->contains(fn (string $prefix) => str_starts_with($command, $prefix));

        if (! $isAllowed) {
            return [
                'ok' => false,
                'output' => "Perintah '{$command}' ditolak karena tidak masuk whitelist.\nPerintah aman yang didukung: " . implode(', ', $allowedExact),
            ];
        }

        return $this->executeProcess(array_merge([PHP_BINARY, 'artisan'], $parts), 120);
    }

    /**
     * @return array{ok: bool, output: string}
     */
    public function runNpm(string $script = 'build'): array
    {
        if (! in_array($script, ['build'], true)) {
            return ['ok' => false, 'output' => 'Script NPM hanya mengizinkan build.'];
        }

        if (! File::exists(base_path('package.json'))) {
            return ['ok' => false, 'output' => 'package.json tidak ditemukan di server.'];
        }

        return $this->executeProcess(['npm', 'run', $script], 180);
    }

    /**
     * Hapus file hanya di dalam direktori yang diizinkan (anti path traversal).
     *
     * @param  array<int, string>  $relativePaths
     */
    public function deleteScopedFiles(string $scope, array $relativePaths): int
    {
        $roots = [
            'logs' => storage_path('logs'),
            'post_thumbs' => storage_path('app/public/posts/thumbnails'),
            'post_images' => storage_path('app/public/posts/content-images'),
        ];

        if (! isset($roots[$scope])) {
            return 0;
        }

        $baseReal = realpath($roots[$scope]);
        if (! $baseReal) {
            return 0;
        }

        $deleted = 0;
        foreach ($relativePaths as $rel) {
            $clean = ltrim(str_replace(['..', '\\'], ['', '/'], $rel), '/');
            $target = $baseReal . DIRECTORY_SEPARATOR . $clean;
            $targetReal = realpath($target);

            if ($targetReal && str_starts_with($targetReal, $baseReal . DIRECTORY_SEPARATOR) && is_file($targetReal)) {
                if (@unlink($targetReal)) {
                    $deleted++;
                }
            }
        }

        return $deleted;
    }

    /**
     * @param  array<int, string>  $command
     * @return array{ok: bool, output: string}
     */
    protected function executeProcess(array $command, int $timeout = 120): array
    {
        if (! function_exists('proc_open')) {
            return [
                'ok' => false,
                'output' => 'Fungsi PHP proc_open() dinonaktifkan oleh server hosting. Gunakan Terminal cPanel/SSH.',
            ];
        }

        try {
            $process = new Process($command, base_path());
            $process->setTimeout($timeout);
            $process->run();

            $output = trim($process->getOutput() . "\n" . $process->getErrorOutput());

            return [
                'ok' => $process->isSuccessful(),
                'output' => $output !== '' ? $output : 'Selesai tanpa output.',
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'output' => 'Exception: ' . $e->getMessage(),
            ];
        }
    }
}