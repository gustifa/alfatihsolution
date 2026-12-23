<?php

namespace App\Services;

use App\Models\AiSetting;
use App\Models\Post;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PostImageGeneratorService
{
    public function generateForPost(Post $post, bool $forceThumbnail = false, int $maxInlineImages = 2): array
    {
        $result = $this->generateForDraft($post, $forceThumbnail, $maxInlineImages);

        if ($post->exists && ! empty($result['created_paths'])) {
            $updates = [];

            if (! empty($result['featured_image']) && $result['featured_image'] !== $post->featured_image) {
                $updates['featured_image'] = $result['featured_image'];
            }

            if ($result['content'] !== (string) $post->content) {
                $updates['content'] = $result['content'];
            }

            if (! empty($updates)) {
                $post->update($updates);
            }
        }

        return $result['created_paths'];
    }

    public function generateForDraft(Post $post, bool $forceThumbnail = false, int $maxInlineImages = 2): array
    {
        $createdPaths = [];
        $errors = [];
        $featuredImage = $post->featured_image;
        $html = (string) $post->content;
        $slugBase = $post->slug ?: (Str::slug((string) $post->title) ?: 'artikel');

        $candidates = $this->discoverImageHosts();

        // 1. Thumbnail
        if ($forceThumbnail || blank($featuredImage)) {
            $thumbPrompt = "Editorial tech blog thumbnail for '{$post->title}', clean modern IT illustration, 16:9, no text watermark";
            $thumbPath = $this->generateWithMatchedHost(
                $candidates,
                $thumbPrompt,
                'posts/thumbnails/' . $slugBase . '-' . Str::random(5) . '.png',
                $errors
            );

            if ($thumbPath) {
                $featuredImage = $thumbPath;
                $createdPaths[] = $thumbPath;
            }
        }

        // 2. Gambar inline jika belum ada <img>
        $hasInlineImage = preg_match('/<img\b/i', $html) === 1;

        if (! $hasInlineImage && $maxInlineImages > 0 && $html !== '') {
            preg_match_all('/<h[23][^>]*>(.*?)<\/h[23]>/is', $html, $matches);
            $headings = array_slice(
                array_map(fn ($h) => trim(strip_tags($h)), $matches[1] ?? []),
                0,
                $maxInlineImages
            );

            if (empty($headings)) {
                $headings = [(string) $post->title];
            }

            foreach ($headings as $heading) {
                $prompt = "Clean technical illustration for '{$heading}' in article '{$post->title}', modern minimal style, no text";
                $inlinePath = $this->generateWithMatchedHost(
                    $candidates,
                    $prompt,
                    'posts/content-images/' . (Str::slug($heading) ?: 'section') . '-' . Str::random(5) . '.png',
                    $errors
                );

                if (! $inlinePath) {
                    continue;
                }

                $url = asset('storage/' . $inlinePath);
                $alt = e($heading);
                $figure = "\n<figure><img src=\"{$url}\" alt=\"{$alt}\" /><figcaption>{$alt}</figcaption></figure>\n";

                $pattern = '/(<h[23][^>]*>.*?' . preg_quote($heading, '/') . '.*?<\/h[23]>)/is';
                if (preg_match($pattern, $html)) {
                    $html = preg_replace($pattern, '$1' . $figure, $html, 1);
                } else {
                    $html .= $figure;
                }

                $createdPaths[] = $inlinePath;
            }
        }

        if ($post->exists && ! empty($createdPaths)) {
            $updates = [];
            if (! empty($featuredImage) && $featuredImage !== $post->featured_image) {
                $updates['featured_image'] = $featuredImage;
            }
            if ($html !== (string) $post->content) {
                $updates['content'] = $html;
            }
            if (! empty($updates)) {
                $post->update($updates);
            }
        }

        return [
            'featured_image' => $featuredImage,
            'content' => $html,
            'created_paths' => $createdPaths,
            'errors' => array_values(array_unique($errors)),
        ];
    }

    /**
     * Menemukan kandidat host & kredensial aktif dari DB / config.
     */
    protected function discoverImageHosts(): array
    {
        $hosts = [];

        if (Schema::hasTable('ai_settings')) {
            $rows = AiSetting::query()
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->get();

            foreach ($rows as $row) {
                $apiKey = (string) ($row->api_key ?? '');
                if ($apiKey === '') {
                    continue;
                }

                $hosts[] = [
                    'id' => 'db-' . $row->id,
                    'provider' => strtolower((string) $row->provider),
                    'model' => (string) ($row->model ?? ''),
                    'base_url' => rtrim((string) ($row->base_url ?? ''), '/'),
                    'api_key' => $apiKey,
                ];
            }
        }

        $geminiKey = (string) config('services.gemini.key');
        if ($geminiKey !== '') {
            $hosts[] = [
                'id' => 'env-gemini',
                'provider' => 'gemini',
                'model' => (string) (config('services.gemini.image_model') ?: 'imagen-3.0-generate-002'),
                'base_url' => 'https://generativelanguage.googleapis.com',
                'api_key' => $geminiKey,
            ];
        }

        $openaiKey = (string) config('services.openai.key');
        if ($openaiKey !== '') {
            $hosts[] = [
                'id' => 'env-openai',
                'provider' => 'openai',
                'model' => (string) (config('services.openai.image_model') ?: 'gpt-image-1'),
                'base_url' => rtrim((string) (config('services.openai.base_url') ?: 'https://api.openai.com'), '/'),
                'api_key' => $openaiKey,
            ];
        }

        return $hosts;
    }

    /**
     * Mencocokkan method driver yang sesuai dengan host & model, lalu mengeksekusinya.
     */
    protected function generateWithMatchedHost(array $candidates, string $prompt, string $targetPath, array &$errors): ?string
    {
        if (empty($candidates)) {
            $errors[] = 'Tidak ada host/API key gambar aktif.';
            return null;
        }

        // Urutkan host yang sebelumnya sukses di-cache terlebih dahulu
        usort($candidates, function (array $a, array $b): int {
            $aHit = Cache::has('img_host_ok:' . $a['id']) ? 0 : 1;
            $bHit = Cache::has('img_host_ok:' . $b['id']) ? 0 : 1;
            return $aHit <=> $bHit;
        });

        foreach ($candidates as $host) {
            $driver = $this->resolveDriverMethod($host);
            if (! $driver || ! method_exists($this, $driver)) {
                continue;
            }

            try {
                $bytes = $this->{$driver}($host, $prompt);
                if ($bytes) {
                    Storage::disk('public')->put($targetPath, $bytes);
                    Cache::put('img_host_ok:' . $host['id'], $driver, now()->addMinutes(20));
                    return $targetPath;
                }
            } catch (\Throwable $e) {
                $errors[] = "{$host['id']} ({$driver}): " . $e->getMessage();
            }
        }

        return null;
    }

    /**
     * Pencocokan method berdasarkan provider, base_url, dan nama model.
     */
    protected function resolveDriverMethod(array $host): ?string
    {
        $provider = $host['provider'];
        $model = strtolower($host['model']);
        $baseUrl = strtolower($host['base_url']);

        if ($provider === 'gemini' || str_contains($baseUrl, 'generativelanguage.googleapis.com')) {
            if (str_contains($model, 'imagen')) {
                return 'callImagenPredict';
            }
            if (str_contains($model, 'image')) {
                return 'callGeminiGenerateContentImage';
            }
            return 'callImagenPredict';
        }

        if ($provider === 'openai' || str_contains($baseUrl, 'openai.com') || $baseUrl !== '') {
            return 'callOpenAiImagesGenerations';
        }

        return null;
    }

    protected function callImagenPredict(array $host, string $prompt): ?string
    {
        $model = $host['model'] !== '' ? $host['model'] : 'imagen-3.0-generate-002';
        $baseUrl = $host['base_url'] !== '' ? $host['base_url'] : 'https://generativelanguage.googleapis.com';

        $response = Http::timeout(45)->post(
            "{$baseUrl}/v1beta/models/{$model}:predict?key={$host['api_key']}",
            [
                'instances' => [['prompt' => $prompt]],
                'parameters' => ['sampleCount' => 1, 'aspectRatio' => '16:9'],
            ]
        );

        if (! $response->successful()) {
            return null;
        }

        $base64 = data_get($response->json(), 'predictions.0.bytesBase64Encoded');
        return $base64 ? base64_decode($base64) : null;
    }

    protected function callGeminiGenerateContentImage(array $host, string $prompt): ?string
    {
        $model = $host['model'] !== '' ? $host['model'] : 'gemini-2.5-flash-image';
        $baseUrl = $host['base_url'] !== '' ? $host['base_url'] : 'https://generativelanguage.googleapis.com';

        $response = Http::timeout(45)->post(
            "{$baseUrl}/v1beta/models/{$model}:generateContent?key={$host['api_key']}",
            [
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => ['responseModalities' => ['IMAGE']],
            ]
        );

        if (! $response->successful()) {
            return null;
        }

        $parts = data_get($response->json(), 'candidates.0.content.parts', []);
        foreach ($parts as $part) {
            $base64 = data_get($part, 'inlineData.data');
            if ($base64) {
                return base64_decode($base64);
            }
        }

        return null;
    }

    protected function callOpenAiImagesGenerations(array $host, string $prompt): ?string
    {
        $baseUrl = $host['base_url'] !== '' ? $host['base_url'] : 'https://api.openai.com';
        $model = $host['model'] !== '' ? $host['model'] : 'gpt-image-1';

        $response = Http::timeout(45)
            ->withToken($host['api_key'])
            ->post("{$baseUrl}/v1/images/generations", [
                'model' => $model,
                'prompt' => $prompt,
                'size' => '1536x1024',
            ]);

        if (! $response->successful()) {
            return null;
        }

        $b64 = data_get($response->json(), 'data.0.b64_json');
        if ($b64) {
            return base64_decode($b64);
        }

        $url = data_get($response->json(), 'data.0.url');
        if ($url) {
            $img = Http::timeout(45)->get($url);
            return $img->successful() ? $img->body() : null;
        }

        return null;
    }
}