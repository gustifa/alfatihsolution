<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use SplFileInfo;

class LogViewerService
{
    public function logDirectory(): string
    {
        return storage_path('logs');
    }

    /**
     * @return array<int, array{name: string, size: int, updated_at: int}>
     */
    public function listFiles(): array
    {
        $dir = $this->logDirectory();
        if (! File::isDirectory($dir)) {
            return [];
        }

        return collect(File::files($dir))
            ->filter(fn (SplFileInfo $file) => $file->getExtension() === 'log')
            ->map(fn (SplFileInfo $file) => [
                'name' => $file->getFilename(),
                'size' => $file->getSize(),
                'updated_at' => $file->getMTime(),
            ])
            ->sortByDesc('updated_at')
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{index: int, timestamp: string, env: string, level: string, message: string}>
     */
    public function parseEntries(string $filename, ?string $level = null, ?string $search = null, int $limit = 150): array
    {
        $path = $this->resolveSafePath($filename);
        if (! $path || ! File::exists($path)) {
            return [];
        }

        $content = File::get($path);
        if ($content === '') {
            return [];
        }

        $pattern = '/^\[(\d{4}-\d{2}-\d{2}[T\s]\d{2}:\d{2}:\d{2}(?:[+-]\d{2}:\d{2})?)\]\s+([a-zA-Z0-9_-]+)\.([A-Z]+):\s*(.*)$/m';
        preg_match_all($pattern, $content, $matches, PREG_OFFSET_CAPTURE);

        $entries = [];
        $total = count($matches[0]);

        for ($i = 0; $i < $total; $i++) {
            $startOffset = $matches[0][$i][1];
            $endOffset = ($i + 1 < $total) ? $matches[0][$i + 1][1] : strlen($content);
            $block = substr($content, $startOffset, $endOffset - $startOffset);

            $entryLevel = strtoupper($matches[3][$i][0]);
            $entry = [
                'index' => $i,
                'timestamp' => $matches[1][$i][0],
                'env' => $matches[2][$i][0],
                'level' => $entryLevel,
                'message' => trim($block),
            ];

            if ($level && $level !== 'ALL' && $entryLevel !== strtoupper($level)) {
                continue;
            }

            if ($search && stripos($entry['message'], $search) === false) {
                continue;
            }

            $entries[] = $entry;
        }

        // Terbaru di atas
        $entries = array_reverse($entries);

        return array_slice($entries, 0, $limit);
    }

    public function clearFile(string $filename): bool
    {
        $path = $this->resolveSafePath($filename);
        if (! $path || ! File::exists($path)) {
            return false;
        }

        return File::put($path, '') !== false;
    }

    /**
     * @param  array<int, string>  $filenames
     */
    public function deleteFiles(array $filenames): int
    {
        $deleted = 0;

        foreach ($filenames as $filename) {
            $path = $this->resolveSafePath($filename);
            if ($path && File::exists($path) && File::delete($path)) {
                $deleted++;
            }
        }

        return $deleted;
    }

    protected function resolveSafePath(string $filename): ?string
    {
        $clean = basename($filename);
        if ($clean !== $filename || ! str_ends_with($clean, '.log')) {
            return null;
        }

        $base = realpath($this->logDirectory());
        $full = realpath($this->logDirectory() . DIRECTORY_SEPARATOR . $clean);

        if (! $base || ! $full || ! str_starts_with($full, $base . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $full;
    }
}