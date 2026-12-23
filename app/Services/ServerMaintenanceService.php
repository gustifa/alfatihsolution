<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class ServerMaintenanceService
{
    /**
     * @return array<int, string>
     */
    public function allowedArtisanCommands(): array
    {
        return [
            'optimize:clear' => 'Bersihkan cache config, route, & view',
            'filament:cache-components' => 'Rebuild cache komponen Filament',
            'shield:sync-generate' => 'Generate & sinkronkan permission Shield',
            'permission:cache-reset' => 'Reset cache Spatie Permission',
            'storage:link' => 'Pastikan symlink storage aktif',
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

        $process = new Process([PHP_BINARY, 'artisan', $command], base_path());
        $process->setTimeout(120);
        $process->run();

        $output = trim($process->getOutput() . "\n" . $process->getErrorOutput());

        return [
            'ok' => $process->isSuccessful(),
            'output' => $output !== '' ? $output : 'Selesai tanpa output.',
        ];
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

        $process = new Process(['npm', 'run', $script], base_path());
        $process->setTimeout(180);
        $process->run();

        $output = trim($process->getOutput() . "\n" . $process->getErrorOutput());

        return [
            'ok' => $process->isSuccessful(),
            'output' => $output !== '' ? $output : 'Selesai tanpa output.',
        ];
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
}