<?php

namespace App\Filament\Resources\PostResource\Pages;

use App\Filament\Resources\PostResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;

class CreatePost extends CreateRecord
{
    protected static string $resource = PostResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['author_id'] = auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        static::applyWatermarksToRecord($this->record);
    }

    public static function applyWatermarksToRecord($record): void
    {
        if (! $record) {
            return;
        }

        // 1. Thumbnail: kompresi & watermark
        if (! empty($record->featured_image) && is_string($record->featured_image)) {
            $thumbPath = static::normalizePostsStoragePath($record->featured_image);
            if ($thumbPath) {
                static::compressAndWatermarkImage($thumbPath, maxWidth: 1200, quality: 85);
            }
        }

        // 2. Gambar di dalam konten (TiptapEditor): normalisasi /storage/ + resize proporsional + watermark
        $html = (string) ($record->content ?? '');
        if ($html === '') {
            return;
        }

        $hasChanges = false;
        $processedPaths = [];

        $updatedHtml = preg_replace_callback(
            '/(<img\b[^>]*\bsrc=)(["\'])([^"\']+)(\2[^>]*>)/i',
            function (array $matches) use (&$hasChanges, &$processedPaths): string {
                [$fullMatch, $prefix, $quote, $src, $suffix] = $matches;

                $relativePath = static::normalizePostsStoragePath($src);
                if (! $relativePath) {
                    return $fullMatch;
                }

                if (! isset($processedPaths[$relativePath])) {
                    $processedPaths[$relativePath] = static::compressAndWatermarkImage(
                        $relativePath,
                        maxWidth: 1200,
                        quality: 84
                    ) ?? $relativePath;
                }

                $finalRelativePath = $processedPaths[$relativePath];
                $expectedPublicSrc = '/storage/' . ltrim($finalRelativePath, '/');

                if ($src !== $expectedPublicSrc) {
                    $hasChanges = true;

                    return $prefix . $quote . $expectedPublicSrc . $quote . $suffix;
                }

                return $fullMatch;
            },
            $html
        );

        if ($hasChanges && is_string($updatedHtml)) {
            $record->forceFill(['content' => $updatedHtml])->saveQuietly();
        }
    }

    protected static function normalizePostsStoragePath(string $src): ?string
    {
        $clean = trim((string) strtok($src, '?'));
        $path = parse_url($clean, PHP_URL_PATH) ?: $clean;
        $path = ltrim($path, '/');

        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        if (! str_starts_with($path, 'posts/')) {
            return null;
        }

        return $path;
    }

    /**
     * Kompresi proporsional (menjaga rasio aspek) lalu delegasikan watermark ke PostResource.
     */
    protected static function compressAndWatermarkImage(
        string $relativePath,
        int $maxWidth = 1200,
        int $quality = 84
    ): ?string {
        $disk = Storage::disk('public');

        if (! $disk->exists($relativePath)) {
            return null;
        }

        $ext = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));

        if (function_exists('imagecreatefromstring') && function_exists('imagecreatetruecolor')) {
            $binary = $disk->get($relativePath);
            $image = is_string($binary) ? @imagecreatefromstring($binary) : false;

            if ($image) {
                $width = imagesx($image);
                $height = imagesy($image);

                if ($width > $maxWidth) {
                    $newWidth = $maxWidth;
                    $newHeight = max(1, (int) round($height * ($maxWidth / $width)));

                    $resized = imagecreatetruecolor($newWidth, $newHeight);

                    if (in_array($ext, ['png', 'webp'], true)) {
                        imagealphablending($resized, false);
                        imagesavealpha($resized, true);
                        $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
                        imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);
                    }

                    imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                    imagedestroy($image);
                    $image = $resized;

                    ob_start();
                    match ($ext) {
                        'png' => imagepng($image, null, 8),
                        'webp' => function_exists('imagewebp')
                            ? imagewebp($image, null, $quality)
                            : imagejpeg($image, null, $quality),
                        default => imagejpeg($image, null, $quality),
                    };
                    $encoded = ob_get_clean();

                    if (is_string($encoded) && $encoded !== '') {
                        $disk->put($relativePath, $encoded);
                    }
                }

                imagedestroy($image);
            }
        }

        if (method_exists(PostResource::class, 'applyDomainWatermarkToStoragePath')) {
            PostResource::applyDomainWatermarkToStoragePath($relativePath);
        }

        return $relativePath;
    }
}