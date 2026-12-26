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
        return $this->generateForDraftWithOptions($post, $forceThumbnail, $maxInlineImages, []);
    }

    /**
     * @param  array{
     *     visual_style?: string,
     *     color_palette?: string,
     *     aspect_ratio?: string,
     *     custom_caption?: string
     * }  $options
     */
    public function generateForDraftWithOptions(
        Post $post,
        bool $forceThumbnail = false,
        int $maxInlineImages = 2,
        array $options = []
    ): array {
        $createdPaths = [];
        $errors = [];
        $featuredImage = $post->featured_image;
        $html = (string) $post->content;
        $title = trim((string) $post->title);
        $slugBase = $post->slug ?: (Str::slug($title) ?: 'artikel');

        $styleDirective = $this->resolveStyleDirective($post, $options);
        $aspectRatio = in_array((string) ($options['aspect_ratio'] ?? '16:9'), ['16:9', '3:2'], true)
            ? (string) $options['aspect_ratio']
            : '16:9';

        $customCaption = trim((string) ($options['custom_caption'] ?? ''));
        $captionContext = $customCaption !== ''
            ? $customCaption
            : $this->buildCaptionContext($post, $html);
        $inlineCaptions = $this->extractCaptions($html);

        $candidates = $this->discoverImageHosts();

        // 1. Thumbnail berdasarkan judul + caption/ringkasan + gaya pilihan
        if ($forceThumbnail || blank($featuredImage)) {
            $captionPart = $captionContext !== '' ? " Caption/context: {$captionContext}." : '';
            $thumbPrompt = "Editorial tech blog thumbnail for '{$title}'.{$captionPart} {$styleDirective}, {$aspectRatio}, no text watermark.";
            $thumbPath = $this->generateWithMatchedHost(
                $candidates,
                $thumbPrompt,
                'posts/thumbnails/' . $slugBase . '-' . Str::random(5) . '.png',
                $errors,
                $aspectRatio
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
                array_map(fn ($h) => trim(strip_tags(html_entity_decode($h))), $matches[1] ?? []),
                0,
                $maxInlineImages
            );

            if (empty($headings)) {
                $headings = [$captionContext !== '' ? Str::limit($captionContext, 90) : $title];
            }

            foreach ($headings as $index => $heading) {
                $headingClean = $heading !== '' ? $heading : ($title !== '' ? $title : 'Ilustrasi Artikel');
                $captionForItem = $inlineCaptions[$index]
                    ?? ($captionContext !== '' ? Str::limit($captionContext, 140) : $headingClean);

                $prompt = "Illustration for '{$headingClean}' in article '{$title}'. Caption: {$captionForItem}. {$styleDirective}, no text.";
                $inlinePath = $this->generateWithMatchedHost(
                    $candidates,
                    $prompt,
                    'posts/content-images/' . (Str::slug($headingClean) ?: 'section') . '-' . Str::random(5) . '.png',
                    $errors,
                    $aspectRatio
                );

                if (! $inlinePath) {
                    continue;
                }

                $url = asset('storage/' . $inlinePath);
                $alt = e($captionForItem);
                $figure = "\n<figure><img src=\"{$url}\" alt=\"{$alt}\" /><figcaption>{$alt}</figcaption></figure>\n";

                $pattern = '/(<h[23][^>]*>.*?' . preg_quote($headingClean, '/') . '.*?<\/h[23]>)/is';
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
     * Menyusun arahan gaya visual & palet warna agar hasil tiap postingan tidak seragam.
     */
    protected function resolveStyleDirective(Post $post, array $options): string
    {
        $styles = [
            'editorial_3d' => 'isometric 3D IT illustration, soft studio lighting, crisp depth',
            'flat_vector' => 'flat minimal vector editorial artwork, clean geometric shapes',
            'photorealistic' => 'photorealistic modern software engineer workspace, natural depth of field',
            'diagram_clean' => 'clean technical architecture diagram, structured nodes, high legibility',
        ];

        $palettes = [
            'brand_indigo' => 'indigo, slate blue, and crisp off-white palette',
            'emerald_clean' => 'emerald green, teal, and clean white palette',
            'warm_editorial' => 'warm amber, charcoal, and cream editorial palette',
            'random' => 'balanced natural editorial color palette',
        ];

        $seedSource = ($post->slug ?: (string) $post->title) . '|' . now()->format('Y-m-d');
        $hash = crc32($seedSource);

        $styleKey = (string) ($options['visual_style'] ?? 'auto');
        if ($styleKey === 'auto' || ! isset($styles[$styleKey])) {
            $styleKeys = array_keys($styles);
            $styleKey = $styleKeys[$hash % count($styleKeys)];
        }

        $paletteKey = (string) ($options['color_palette'] ?? 'brand_indigo');
        if (! isset($palettes[$paletteKey])) {
            $paletteKey = 'brand_indigo';
        }
        if ($paletteKey === 'random') {
            $paletteKeys = ['brand_indigo', 'emerald_clean', 'warm_editorial'];
            $paletteKey = $paletteKeys[($hash >> 3) % count($paletteKeys)];
        }

        return $styles[$styleKey] . ', ' . $palettes[$paletteKey];
    }

    /**
     * Mengambil daftar caption dari tag <figcaption> yang sudah ada di konten.
     *
     * @return array<int, string>
     */
    protected function extractCaptions(string $html): array
    {
        if ($html === '') {
            return [];
        }

        if (! preg_match_all('/<figcaption[^>]*>(.*?)<\/figcaption>/is', $html, $matches)) {
            return [];
        }

        return collect($matches[1] ?? [])
            ->map(fn ($text) => trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode((string) $text)))))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Menyusun konteks caption/ringkasan postingan dari caption gambar, meta description, dan keywords.
     */
    protected function buildCaptionContext(Post $post, string $html): string
    {
        $parts = [];

        $captions = $this->extractCaptions($html);
        if (! empty($captions)) {
            $parts[] = implode(' | ', array_slice($captions, 0, 3));
        }

        $metaDesc = trim((string) ($post->meta_description ?? ''));
        if ($metaDesc !== '') {
            $parts[] = $metaDesc;
        }

        $keywords = trim((string) ($post->meta_keywords ?? ''));
        if ($keywords !== '') {
            $parts[] = "Keywords: {$keywords}";
        }

        $combined = implode(' — ', array_unique(array_filter($parts)));

        return Str::limit(trim(preg_replace('/\s+/', ' ', $combined)), 280);
    }

    /**
     * Menormalisasi nama model (menghapus prefix vendor seperti `google/` untuk endpoint native).
     */
    protected function normalizeModelName(string $model, string $driver): string
    {
        $clean = trim($model);
        if ($clean === '') {
            return '';
        }

        if ($driver !== 'callOpenAiImagesGenerations') {
            foreach (['models/', 'google/'] as $prefix) {
                if (str_starts_with(strtolower($clean), $prefix)) {
                    $clean = substr($clean, strlen($prefix));
                }
            }
        }

        return trim($clean);
    }

    /**
     * Menemukan seluruh kandidat host & kredensial aktif dari DB / config.
     */
    protected function discoverImageHosts(): array
    {
        $hosts = [];
        $seenKeys = [];

        if (Schema::hasTable('ai_settings')) {
            $hasBaseUrlCol = Schema::hasColumn('ai_settings', 'base_url');
            $rows = AiSetting::query()
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->get();

            foreach ($rows as $row) {
                $apiKey = trim((string) ($row->api_key ?? ''));
                if ($apiKey === '') {
                    continue;
                }

                $provider = strtolower(trim((string) $row->provider));
                $model = trim((string) ($row->model ?? ''));
                $baseUrl = $hasBaseUrlCol ? rtrim(trim((string) ($row->base_url ?? '')), '/') : '';
                $fingerprint = md5($provider . '|' . $baseUrl . '|' . $model . '|' . $apiKey);

                if (isset($seenKeys[$fingerprint])) {
                    continue;
                }
                $seenKeys[$fingerprint] = true;

                $hosts[] = [
                    'id' => 'db-' . $row->id,
                    'provider' => $provider,
                    'model' => $model,
                    'base_url' => $baseUrl,
                    'api_key' => $apiKey,
                ];
            }
        }

        $geminiKey = trim((string) config('services.gemini.key'));
        if ($geminiKey !== '') {
            $model = (string) (config('services.gemini.image_model') ?: 'gemini-2.5-flash-image');
            $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com'), '/');
            $fingerprint = md5('gemini|' . $baseUrl . '|' . $model . '|' . $geminiKey);

            if (! isset($seenKeys[$fingerprint])) {
                $seenKeys[$fingerprint] = true;
                $hosts[] = [
                    'id' => 'env-gemini',
                    'provider' => 'gemini',
                    'model' => $model,
                    'base_url' => $baseUrl,
                    'api_key' => $geminiKey,
                ];
            }
        }

        $openaiKey = trim((string) config('services.openai.key'));
        if ($openaiKey !== '') {
            $model = (string) (config('services.openai.image_model') ?: 'gpt-image-1');
            $baseUrl = rtrim((string) (config('services.openai.base_url') ?: 'https://api.openai.com'), '/');
            $fingerprint = md5('openai|' . $baseUrl . '|' . $model . '|' . $openaiKey);

            if (! isset($seenKeys[$fingerprint])) {
                $seenKeys[$fingerprint] = true;
                $hosts[] = [
                    'id' => 'env-openai',
                    'provider' => 'openai',
                    'model' => $model,
                    'base_url' => $baseUrl,
                    'api_key' => $openaiKey,
                ];
            }
        }

        return $hosts;
    }

    /**
     * Auto-discovery model gambar Gemini yang tersedia di akun via ListModels (cached 60 menit).
     *
     * @return array<int, array{name: string, driver: string}>
     */
    protected function discoverGeminiImageModels(string $baseUrl, string $apiKey): array
    {
        $baseUrl = rtrim($baseUrl !== '' ? $baseUrl : 'https://generativelanguage.googleapis.com', '/');
        $cacheKey = 'gemini_img_models:' . md5($baseUrl . '|' . $apiKey);

        return Cache::remember($cacheKey, now()->addMinutes(60), function () use ($baseUrl, $apiKey): array {
            try {
                $res = Http::timeout(20)->get("{$baseUrl}/v1beta/models", [
                    'key' => $apiKey,
                ]);

                if (! $res->successful()) {
                    return [];
                }

                $models = data_get($res->json(), 'models', []);
                $found = [];

                foreach ($models as $m) {
                    $name = (string) data_get($m, 'name', '');
                    $short = str_starts_with($name, 'models/') ? substr($name, 7) : $name;
                    $lower = strtolower($short);
                    $methods = data_get($m, 'supportedGenerationMethods', []);

                    if (str_contains($lower, 'imagen') && in_array('predict', $methods, true)) {
                        $found[] = ['name' => $short, 'driver' => 'callImagenPredict'];
                    } elseif (
                        (str_contains($lower, 'image') || str_contains($lower, 'flash-image'))
                        && in_array('generateContent', $methods, true)
                    ) {
                        $found[] = ['name' => $short, 'driver' => 'callGeminiGenerateContentImage'];
                    }
                }

                return $found;
            } catch (\Throwable) {
                return [];
            }
        });
    }

    /**
     * Membangun daftar eksekusi [base_url, driver, model] untuk satu host.
     *
     * @return array<int, array{base_url: string, driver: string, model: string}>
     */
    protected function resolveExecutionTargets(array $host): array
    {
        $provider = strtolower(trim((string) ($host['provider'] ?? '')));
        $model = trim((string) ($host['model'] ?? ''));
        $modelLower = strtolower($model);
        $apiKey = trim((string) ($host['api_key'] ?? ''));
        $explicitBase = rtrim(trim((string) ($host['base_url'] ?? '')), '/');

        $targets = [];

        $cached = Cache::get('img_endpoint_ok:' . $host['id']);
        if (is_array($cached) && ! empty($cached['base_url']) && ! empty($cached['driver']) && ! empty($cached['model'])) {
            $targets[] = [
                'base_url' => (string) $cached['base_url'],
                'driver' => (string) $cached['driver'],
                'model' => $this->normalizeModelName((string) $cached['model'], (string) $cached['driver']),
            ];
        }

        $hasVendorPrefix = str_contains($modelLower, '/') && ! str_starts_with($modelLower, 'models/');

        $isOpenRouter = $provider === 'openrouter'
            || str_contains($explicitBase, 'openrouter.ai')
            || str_starts_with($apiKey, 'sk-or-')
            || ($hasVendorPrefix && str_starts_with($modelLower, 'google/'));

        $isGemini = ! $isOpenRouter && (
            in_array($provider, ['gemini', 'google', 'vertex', 'imagen'], true)
            || str_contains($modelLower, 'gemini')
            || str_contains($modelLower, 'imagen')
            || str_contains($explicitBase, 'generativelanguage.googleapis.com')
            || str_starts_with($apiKey, 'AIza')
        );

        $openaiConfigBase = rtrim((string) config('services.openai.base_url', 'https://api.openai.com'), '/');
        $isOpenAiCompatible = $isOpenRouter
            || in_array($provider, ['openai', 'together', 'fireworks', 'groq', 'custom'], true)
            || str_contains($explicitBase, 'openai.com')
            || str_contains($explicitBase, '/v1')
            || str_starts_with($apiKey, 'sk-')
            || (! $isGemini && ! $isOpenRouter);

        if ($isGemini) {
            $geminiBases = array_values(array_unique(array_filter([
                $explicitBase,
                rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com'), '/'),
                'https://generativelanguage.googleapis.com',
            ])));

            foreach ($geminiBases as $baseUrl) {
                $discovered = $this->discoverGeminiImageModels($baseUrl, $apiKey);
                foreach ($discovered as $dm) {
                    $targets[] = [
                        'base_url' => $baseUrl,
                        'driver' => $dm['driver'],
                        'model' => $this->normalizeModelName($dm['name'], $dm['driver']),
                    ];
                }

                if ($model !== '' && (str_contains($modelLower, 'imagen') || str_contains($modelLower, 'image'))) {
                    $driver = str_contains($modelLower, 'imagen')
                        ? 'callImagenPredict'
                        : 'callGeminiGenerateContentImage';

                    $targets[] = [
                        'base_url' => $baseUrl,
                        'driver' => $driver,
                        'model' => $this->normalizeModelName($model, $driver),
                    ];
                }

                if (empty($discovered)) {
                    $targets[] = [
                        'base_url' => $baseUrl,
                        'driver' => 'callGeminiGenerateContentImage',
                        'model' => $this->normalizeModelName(
                            (string) (config('services.gemini.image_model') ?: 'gemini-2.5-flash-image'),
                            'callGeminiGenerateContentImage'
                        ),
                    ];
                }
            }
        }

        if ($isOpenRouter) {
            $targets[] = [
                'base_url' => $explicitBase !== '' ? $explicitBase : 'https://openrouter.ai/api',
                'driver' => 'callOpenAiImagesGenerations',
                'model' => $model !== '' ? $model : 'google/gemini-2.5-flash-image',
            ];
        }

        if ($isOpenAiCompatible && ! $isOpenRouter) {
            $openAiBases = array_values(array_unique(array_filter([
                $explicitBase,
                $openaiConfigBase,
                'https://api.openai.com',
            ])));

            foreach ($openAiBases as $baseUrl) {
                $targets[] = [
                    'base_url' => $baseUrl,
                    'driver' => 'callOpenAiImagesGenerations',
                    'model' => $model !== '' ? $model : 'gpt-image-1',
                ];
            }
        }

        $unique = [];
        foreach ($targets as $t) {
            if ($t['model'] === '') {
                continue;
            }
            $key = $t['base_url'] . '|' . $t['driver'] . '|' . $t['model'];
            if (! isset($unique[$key])) {
                $unique[$key] = $t;
            }
        }

        return array_values($unique);
    }

    /**
     * Load balance berbasis round-robin + cache host sehat & cooldown host gagal.
     */
    protected function generateWithMatchedHost(
        array $candidates,
        string $prompt,
        string $targetPath,
        array &$errors,
        string $aspectRatio = '16:9'
    ): ?string {
        if (empty($candidates)) {
            $errors[] = 'Tidak ada host/API key gambar aktif.';
            return null;
        }

        $usableCandidates = array_values(array_filter(
            $candidates,
            fn (array $host): bool => ! empty($this->resolveExecutionTargets($host))
        ));

        if (empty($usableCandidates)) {
            $errors[] = 'Tidak ada host dengan endpoint/model gambar yang kompatibel.';
            return null;
        }

        $count = count($usableCandidates);
        $rrOffset = ((int) Cache::increment('img_host_rr_offset')) % $count;
        if ($rrOffset > 0) {
            $usableCandidates = array_merge(
                array_slice($usableCandidates, $rrOffset),
                array_slice($usableCandidates, 0, $rrOffset)
            );
        }

        usort($usableCandidates, function (array $a, array $b): int {
            $aCool = Cache::has('img_host_fail:' . $a['id']) ? 1 : 0;
            $bCool = Cache::has('img_host_fail:' . $b['id']) ? 1 : 0;
            if ($aCool !== $bCool) {
                return $aCool <=> $bCool;
            }

            $aOk = Cache::has('img_host_ok:' . $a['id']) ? 0 : 1;
            $bOk = Cache::has('img_host_ok:' . $b['id']) ? 0 : 1;
            return $aOk <=> $bOk;
        });

        foreach ($usableCandidates as $host) {
            if (Cache::has('img_host_auth_fail:' . $host['id'])) {
                $errors[] = "{$host['id']}: dilewati (API key tidak valid / cooldown).";
                continue;
            }

            $targets = $this->resolveExecutionTargets($host);
            $hostSucceeded = false;

            foreach ($targets as $target) {
                $driver = $target['driver'];
                if (! method_exists($this, $driver)) {
                    continue;
                }

                $hostWithTarget = $host;
                $hostWithTarget['base_url'] = $target['base_url'];
                $hostWithTarget['model'] = $target['model'];
                $hostWithTarget['aspect_ratio'] = $aspectRatio;

                try {
                    $bytes = $this->{$driver}($hostWithTarget, $prompt);
                    if ($bytes) {
                        Storage::disk('public')->put($targetPath, $bytes);
                        Cache::put('img_host_ok:' . $host['id'], $driver, now()->addMinutes(20));
                        Cache::put('img_endpoint_ok:' . $host['id'], $target, now()->addMinutes(30));
                        Cache::forget('img_host_fail:' . $host['id']);
                        Cache::forget('img_host_auth_fail:' . $host['id']);
                        $hostSucceeded = true;
                        return $targetPath;
                    }
                } catch (\Throwable $e) {
                    $msg = $e->getMessage();
                    $errors[] = "{$host['id']} ({$driver} [{$target['model']}] @ {$target['base_url']}): {$msg}";

                    if (
                        str_contains(strtolower($msg), 'api key not valid')
                        || str_contains($msg, 'HTTP 401')
                        || str_contains($msg, 'HTTP 403')
                    ) {
                        Cache::put('img_host_auth_fail:' . $host['id'], true, now()->addMinutes(30));
                        Cache::put('img_host_fail:' . $host['id'], true, now()->addMinutes(30));
                        break;
                    }

                    if (str_contains($msg, 'HTTP 404') || str_contains($msg, 'HTTP 405')) {
                        continue;
                    }

                    Cache::put('img_host_fail:' . $host['id'], true, now()->addMinutes(5));
                    break;
                }
            }

            if (! $hostSucceeded) {
                Cache::put('img_host_fail:' . $host['id'], true, now()->addMinutes(3));
            }
        }

        return null;
    }

    protected function callImagenPredict(array $host, string $prompt): ?string
    {
        $model = $this->normalizeModelName((string) ($host['model'] ?? ''), 'callImagenPredict');
        if ($model === '') {
            throw new \RuntimeException('HTTP 404 dari Imagen: tidak ada model Imagen yang tersedia.');
        }

        $baseUrl = rtrim($host['base_url'] !== '' ? $host['base_url'] : 'https://generativelanguage.googleapis.com', '/');
        $aspectRatio = (string) ($host['aspect_ratio'] ?? '16:9');

        $response = Http::timeout(45)->post(
            "{$baseUrl}/v1beta/models/{$model}:predict?key={$host['api_key']}",
            [
                'instances' => [['prompt' => $prompt]],
                'parameters' => ['sampleCount' => 1, 'aspectRatio' => $aspectRatio],
            ]
        );

        if (! $response->successful()) {
            $detail = data_get($response->json(), 'error.message') ?: $response->body();
            throw new \RuntimeException('HTTP ' . $response->status() . ' dari Imagen: ' . Str::limit((string) $detail, 140));
        }

        $base64 = data_get($response->json(), 'predictions.0.bytesBase64Encoded');
        return $base64 ? base64_decode($base64) : null;
    }

    protected function callGeminiGenerateContentImage(array $host, string $prompt): ?string
    {
        $model = $this->normalizeModelName((string) ($host['model'] ?? ''), 'callGeminiGenerateContentImage');
        if ($model === '' || str_contains(strtolower($model), 'imagen')) {
            $model = $this->normalizeModelName(
                (string) (config('services.gemini.image_model') ?: 'gemini-2.5-flash-image'),
                'callGeminiGenerateContentImage'
            );
        }

        $baseUrl = rtrim($host['base_url'] !== '' ? $host['base_url'] : 'https://generativelanguage.googleapis.com', '/');

        $response = Http::timeout(45)->post(
            "{$baseUrl}/v1beta/models/{$model}:generateContent?key={$host['api_key']}",
            [
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => ['responseModalities' => ['IMAGE']],
            ]
        );

        if (! $response->successful()) {
            $detail = data_get($response->json(), 'error.message') ?: $response->body();
            throw new \RuntimeException('HTTP ' . $response->status() . ' dari Gemini Image: ' . Str::limit((string) $detail, 140));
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
        $baseUrl = rtrim($host['base_url'] !== '' ? $host['base_url'] : 'https://api.openai.com', '/');
        $model = $host['model'] !== '' ? $host['model'] : 'gpt-image-1';
        $endpoint = str_ends_with($baseUrl, '/v1')
            ? "{$baseUrl}/images/generations"
            : "{$baseUrl}/v1/images/generations";

        $size = ($host['aspect_ratio'] ?? '16:9') === '3:2' ? '1536x1024' : '1536x1024';

        $response = Http::timeout(45)
            ->withToken($host['api_key'])
            ->post($endpoint, [
                'model' => $model,
                'prompt' => $prompt,
                'size' => $size,
            ]);

        if (! $response->successful()) {
            $detail = data_get($response->json(), 'error.message') ?: $response->body();
            throw new \RuntimeException('HTTP ' . $response->status() . ' dari OpenAI Images: ' . Str::limit((string) $detail, 140));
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