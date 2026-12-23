<?php

namespace App\Services;

use App\Models\AiSetting;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AiArticleGeneratorService
{
    /**
     * Registri katalog host AI yang didukung beserta pola deteksi API Key & endpoint-nya.
     */
    protected function getKnownHostCatalog(): array
    {
        return [
            'gemini' => [
                'label' => 'Google Gemini',
                'host' => 'generativelanguage.googleapis.com',
                'protocol' => 'gemini',
                'models_url' => 'https://' . 'generativelanguage.googleapis.com/v1beta/models',
                'chat_url' => 'https://' . 'generativelanguage.googleapis.com/v1beta/models/{model}:generateContent',
                'key_prefixes' => ['AIza'],
                'requires_key' => true,
            ],
            'groq' => [
                'label' => 'Groq Cloud',
                'host' => 'api.groq.com',
                'protocol' => 'openai',
                'models_url' => 'https://' . 'api.groq.com/openai/v1/models',
                'chat_url' => 'https://' . 'api.groq.com/openai/v1/chat/completions',
                'key_prefixes' => ['gsk_'],
                'requires_key' => true,
            ],
            'openrouter' => [
                'label' => 'OpenRouter',
                'host' => 'openrouter.ai',
                'protocol' => 'openai',
                'models_url' => 'https://' . 'openrouter.ai/api/v1/models',
                'chat_url' => 'https://' . 'openrouter.ai/api/v1/chat/completions',
                'key_prefixes' => ['sk-or-'],
                'requires_key' => true,
            ],
            'openai' => [
                'label' => 'OpenAI',
                'host' => 'api.openai.com',
                'protocol' => 'openai',
                'models_url' => 'https://' . 'api.openai.com/v1/models',
                'chat_url' => 'https://' . 'api.openai.com/v1/chat/completions',
                'key_prefixes' => ['sk-proj-', 'sk-'],
                'requires_key' => true,
            ],
            'deepseek' => [
                'label' => 'DeepSeek AI',
                'host' => 'api.deepseek.com',
                'protocol' => 'openai',
                'models_url' => 'https://' . 'api.deepseek.com/v1/models',
                'chat_url' => 'https://' . 'api.deepseek.com/v1/chat/completions',
                'key_prefixes' => ['sk-'],
                'requires_key' => true,
            ],
            'mistral' => [
                'label' => 'Mistral AI',
                'host' => 'api.mistral.ai',
                'protocol' => 'openai',
                'models_url' => 'https://' . 'api.mistral.ai/v1/models',
                'chat_url' => 'https://' . 'api.mistral.ai/v1/chat/completions',
                'key_prefixes' => [],
                'requires_key' => true,
            ],
            'pollinations' => [
                'label' => 'Pollinations Free Public API (Tanpa Key)',
                'host' => 'text.pollinations.ai',
                'protocol' => 'openai',
                'models_url' => 'https://' . 'text.pollinations.ai/models',
                'chat_url' => 'https://' . 'text.pollinations.ai/openai',
                'key_prefixes' => [],
                'requires_key' => false,
            ],
        ];
    }

    /**
     * Mendeteksi otomatis provider & host yang cocok hanya dari string API Key.
     */
    public function detectHostFromApiKey(string $apiKey): ?string
    {
        $key = trim($apiKey);

        foreach ($this->getKnownHostCatalog() as $provider =>$meta) {
            foreach ($meta['key_prefixes'] as$prefix) {
                if ($prefix !== '' && str_starts_with($key,$prefix)) {
                    return $provider;
                }
            }
        }

        return null;
    }

    /**
     * Menemukan SEMUA sumber host/API aktif secara dinamis (Database + .env + Custom Hosts + Public Fallback),
     * lalu mengecek status kesehatannya dan mengurutkannya berdasarkan kesiapan & kecepatan.
     */
    public function discoverAllAvailableHosts(?int $preferredSettingId = null): Collection
    {
        $candidates = collect();
        $catalog =$this->getKnownHostCatalog();

        // SUMBER 1: Database (tabel ai_settings)
        if (Schema::hasTable('ai_settings')) {
            $dbRecords = AiSetting::where('is_active', true)->get();

            foreach ($dbRecords as$row) {
                $provider = strtolower(trim((string)$row->provider));
                $apiKey = trim((string)$row->api_key);

                if (! isset($catalog[$provider]) &&$apiKey !== '') {
                    $provider =$this->detectHostFromApiKey($apiKey) ?? $provider;
                }

                $meta = $catalog[$provider] ?? null;

                $candidates->push([
                    'uid' => 'db_' . $row->id,
                    'db_id' => $row->id,
                    'source' => 'Database',
                    'name' => $row->name,
                    'provider' => $provider,
                    'host' => $meta['host'] ?? $provider,
                    'protocol' => $meta['protocol'] ?? 'openai',
                    'models_url' => $meta['models_url'] ?? null,
                    'chat_url' => $meta['chat_url'] ?? null,
                    'api_key' => $apiKey,
                    'preferred_model' => trim((string) $row->model),
                    'priority' => ($preferredSettingId &&$row->id === $preferredSettingId) ? 1 : ($row->is_default ? 2 : 3),
                ]);
            }
        }

        // SUMBER 2: File .env / Environment Variables
        $envMap = [
            'gemini' => env('GEMINI_API_KEY'),
            'groq' => env('GROQ_API_KEY'),
            'openrouter' => env('OPENROUTER_API_KEY'),
            'openai' => env('OPENAI_API_KEY'),
            'deepseek' => env('DEEPSEEK_API_KEY'),
            'mistral' => env('MISTRAL_API_KEY'),
        ];

        foreach ($envMap as $provider =>$envKey) {
            $apiKey = trim((string)$envKey);
            if ($apiKey === '') {
                continue;
            }

            if ($candidates->contains(fn ($c) => $c['api_key'] ===$apiKey && $c['provider'] ===$provider)) {
                continue;
            }

            $meta =$catalog[$provider];$candidates->push([
                'uid' => 'env_' . $provider,
                'db_id' => null,
                'source' => 'ENV',
                'name' => $meta['label'] . ' (.env)',
                'provider' => $provider,
                'host' => $meta['host'],
                'protocol' => $meta['protocol'],
                'models_url' => $meta['models_url'],
                'chat_url' => $meta['chat_url'],
                'api_key' => $apiKey,
                'preferred_model' => '',
                'priority' => 4,
            ]);
        }

        // SUMBER 3: Custom OpenAI-Compatible Host dari .env (pemisah pakai tanda ';' atau '|')
        $customHostsRaw = trim((string) env('AI_CUSTOM_HOSTS', ''));
        if ($customHostsRaw !== '') {
            foreach (explode(',', $customHostsRaw) as $idx =>$entry) {
                $parts = array_map('trim', preg_split('/[\vert{};]/',$entry));
                $baseUrl = rtrim($parts[0] ?? '', '/');
                if ($baseUrl === '' || ! str_starts_with($baseUrl, 'http')) {
                    continue;
                }

                $parsedHost = parse_url($baseUrl, PHP_URL_HOST) ?:$baseUrl;
                $candidates->push([
                    'uid' => 'custom_' . $idx,
                    'db_id' => null,
                    'source' => 'Custom Host',
                    'name' => "Custom Endpoint ({$parsedHost})",
                    'provider' => 'custom',
                    'host' => $parsedHost,
                    'protocol' => 'openai',
                    'models_url' => $baseUrl . '/models',
                    'chat_url' => $baseUrl . '/chat/completions',
                    'api_key' => $parts[1] ?? '',
                    'preferred_model' => $parts[2] ?? '',
                    'priority' => 5,
                ]);
            }
        }

        // SUMBER 4: Public Keyless Fallback Host
        if (! $preferredSettingId && isset($catalog['pollinations'])) {$meta = $catalog['pollinations'];$candidates->push([
                'uid' => 'public_pollinations',
                'db_id' => null,
                'source' => 'Public Fallback',
                'name' => $meta['label'],
                'provider' => 'pollinations',
                'host' => $meta['host'],
                'protocol' => $meta['protocol'],
                'models_url' => $meta['models_url'],
                'chat_url' => $meta['chat_url'],
                'api_key' => '',
                'preferred_model' => 'openai',
                'priority' => 99,
            ]);
        }

        return $candidates
            ->map(function (array $item) {$isCoolingDown = Cache::has('ai_host_cooldown_' . md5($item['uid']));$item['effective_priority'] = $item['priority'] + ($isCoolingDown ? 500 : 0);

                return $item;
            })
            ->shuffle()
            ->sortBy('effective_priority')
            ->values();
    }

    /**
     * Mengambil semua model aktif dari provider API dan mengurutkannya berdasarkan kecocokan untuk artikel SEO.
     */
    public function fetchAndRankModels(string $provider, string $apiKey, ?string $customModelsUrl = null): array
    {
        $provider = strtolower(trim($provider));
        $apiKey = trim($apiKey);
        $catalog =$this->getKnownHostCatalog();

        if ($apiKey !== '' && ! isset($catalog[$provider]) && !$customModelsUrl) {
            $provider =$this->detectHostFromApiKey($apiKey) ?? $provider;
        }

        $meta = $catalog[$provider] ?? null;
        $modelsUrl = $customModelsUrl ?? ($meta['models_url'] ?? null);
        $protocol =$meta['protocol'] ?? 'openai';

        if (! $modelsUrl) {
            throw new Exception("Host untuk provider '{$provider}' tidak ditemukan.");
        }

        $rawModels =$protocol === 'gemini'
            ? $this->fetchGeminiModels($modelsUrl,$apiKey)
            : $this->fetchOpenAiCompatibleModels($modelsUrl,$apiKey);

        $filtered =$this->filterTextModels($rawModels,$provider);

        if (empty($filtered)) {
            throw new Exception('Tidak ditemukan model teks yang aktif pada host ini.');
        }

        usort($filtered, fn (string $a, string$b) => $this->scoreModel($b, $provider) <=>$this->scoreModel($a,$provider));

        $recommended = $filtered[0];$options = [];

        foreach ($filtered as$index => $modelId) {$options[$modelId] =$index === 0 ? "{$modelId} ⭐ (Paling Sesuai)" : $modelId;
        }

        return [
            'recommended' => $recommended,
            'models' => $options,
        ];
    }

    protected function filterTextModels(array $rawModels, string$provider): array
    {
        return array_values(array_filter($rawModels, function (string$id) use ($provider) {$lower = strtolower($id);$excludedKeywords = [
                'embedding', 'whisper', 'tts', 'dall-e', 'moderation',
                'imagen', 'veo', 'lyria', 'aqa', 'bisheng', 'guard',
                'computer-use', 'robotics', 'flux', 'midjourney',
            ];

            foreach ($excludedKeywords as$bad) {
                if (str_contains($lower,$bad)) {
                    return false;
                }
            }

            if ($provider === 'openai') {
                return str_starts_with($lower, 'gpt-')
                    || str_starts_with($lower, 'o1')
                    || str_starts_with($lower, 'o3')
                    || str_starts_with($lower, 'o4');
            }

            return true;
        }));
    }

    protected function scoreModel(string $modelId, string$provider): int
    {
        $m = strtolower($modelId);$score = 0;

        if (str_contains($m, 'exp') || str_contains($m, 'preview')) {$score -= 15;
        }
        if (str_contains($m, '8b') || str_contains($m, 'nano')) {$score -= 10;
        }

        return $score + match ($provider) {
            'gemini' => match (true) {
                str_contains($m, 'gemini-2.5-flash') && ! str_contains($m, 'lite') => 100,
                str_contains($m, 'gemini-2.5-pro') => 95,
                str_contains($m, 'gemini-2.0-flash') && ! str_contains($m, 'lite') => 90,
                str_contains($m, 'gemini-flash-latest') => 85,
                str_contains($m, 'flash') => 75,
                default => 10,
            },
            'groq' => match (true) {
                str_contains($m, 'llama-3.3-70b') => 100,
                str_contains($m, 'llama-3.1-70b') => 90,
                str_contains($m, 'qwen') && str_contains($m, '32b') => 85,
                str_contains($m, 'mixtral-8x7b') => 80,
                default => 20,
            },
            'openrouter' => match (true) {
                str_contains($m, 'gemini-2.5-flash') || str_contains($m, 'gemini-2.0-flash') => 100,
                str_contains($m, 'claude-3.5-sonnet') || str_contains($m, 'claude-3-7-sonnet') => 95,
                str_contains($m, 'gpt-4o-mini') => 90,
                str_contains($m, 'llama-3.3-70b') => 85,
                str_contains($m, ':free') => 80,
                default => 20,
            },
            'openai' => match (true) {
                $m === 'gpt-4o-mini' => 100,$m === 'gpt-4o' => 95,
                str_contains($m, 'gpt-4.1-mini') => 92,
                default => 20,
            },
            default => 50,
        };
    }

    protected function fetchGeminiModels(string $modelsUrl, string$apiKey): array
    {
        $url = $modelsUrl . '?key=' . urlencode($apiKey);
        $response = Http::withoutVerifying()->timeout(15)->get($url);

        if ($response->failed()) {$msg = $response->json('error.message') ?? $response->body();
            throw new Exception("Gagal mengambil daftar model Gemini: {$msg}");
        }

        $models = [];
        foreach ($response->json('models', []) as$item) {
            $methods =$item['supportedGenerationMethods'] ?? [];
            if (in_array('generateContent', $methods, true) && ! empty($item['name'])) {
                $models[] = str_replace('models/', '',$item['name']);
            }
        }

        return $models;
    }

    protected function fetchOpenAiCompatibleModels(string $endpoint, string$apiKey): array
    {
        $request = Http::withoutVerifying()->timeout(15);
        if ($apiKey !== '') {$request = $request->withToken($apiKey);
        }

        $response = $request->get($endpoint);

        if ($response->failed()) {$msg = $response->json('error.message') ?? $response->body();
            throw new Exception("Gagal mengambil daftar model: {$msg}");
        }

        $data = $response->json('data') ?? $response->json();
        if (! is_array($data)) {
            return [];
        }

        return collect($data)
            ->map(fn ($item) => is_array($item) ? ($item['id'] ?? $item['name'] ?? null) : (is_string($item) ?$item : null))
            ->filter()
            ->values()
            ->all();
    }

    public function testConnection(AiSetting $setting): string
    {
        $hosts = $this->discoverAllAvailableHosts($setting->id)
            ->where('uid', 'db_' . $setting->id)
            ->values();

        $result = $this->executeAcrossDynamicHosts($hosts,
            'Balas singkat hanya dengan: Koneksi API AI Alfatih Solution aktif!'
        );

        return trim($result['text']) . " (Host: {$result['used_host']} - Model: {$result['used_model']})";
    }

    public function generateDraft(string $topic, string$keywords = '', ?int $aiSettingId = null, bool$withImages = true): array
    {
        $hostsPool = $this->discoverAllAvailableHosts($aiSettingId);

        if ($hostsPool->isEmpty()) {
            throw new Exception('Tidak ditemukan host/API AI aktif di Database, .env, maupun endpoint cadangan.');
        }

        $prompt = <<<PROMPT
Anda adalah Senior Technical Writer & SEO Specialist untuk "Alfatih Solution" (Software House, Modul Ajar Kurikulum Merdeka, dan Layanan Servis IT).
Buatkan draf artikel blog edukatif, mendalam, original, dan sesuai standar kualitas Google AdSense (E-E-A-T) dalam Bahasa Indonesia yang natural.

Topik Utama: {$topic}
Kata Kunci SEO Target: {$keywords}

Aturan Penulisan:
1. Panjang artikel minimal 800-1100 kata, terstruktur rapi dengan subjudul <h2> dan <h3>.
2. Gunakan HTML bersih (<p>, <h2>, <h3>, <ul>, <li>, <strong>, <code>) tanpa tag <html>, <head>, atau <body>.
3. Berikan contoh nyata, langkah sistematis, atau tips praktis yang benar-benar membantu pembaca.
4. Sisipkan bagian FAQ (3 pertanyaan & jawaban relevan) di akhir artikel.
5. Kembalikan HANYA JSON valid tanpa markdown ```json dengan format persis:
{
  "title": "Judul Artikel Menarik & SEO Friendly (maksimal 65 karakter)",
  "meta_description": "Ringkasan meta description menarik maksimal 155 karakter",
  "image_prompt": "Deskripsi visual profesional dalam bahasa Inggris tanpa teks di dalam gambar untuk thumbnail artikel 16:9 (contoh: modern clean workspace with laptop code editor and diagnostic tools, soft natural lighting, photorealistic)",
  "content": "<p>Isi artikel lengkap dalam format HTML...</p>"
}
PROMPT;

        $response = $this->executeAcrossDynamicHosts($hostsPool, $prompt);
        $cleanJson = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($response['text']));
        $parsed = json_decode($cleanJson, true);

        if (! is_array($parsed) || empty($parsed['title']) || empty($parsed['content'])) {
            throw new Exception('Format respons AI tidak valid. Silakan coba klik Generate sekali lagi.');
        }

        $title = trim($parsed['title']);
        $imagePrompt = trim($parsed['image_prompt'] ?? $topic);
        $contentHtml = trim($parsed['content']);
        $thumbnailPath = null;

        if ($withImages) {
            $thumbnailPath = $this->generateAndSaveImage($imagePrompt, 'posts/thumbnails', 1200, 675);

            $inlineImagePath = $this->generateAndSaveImage($imagePrompt . ', detailed close up illustration', 'posts/content-images', 1024, 576);
            if ($inlineImagePath) {
                $contentHtml = $this->injectImageAfterFirstHeading($contentHtml, $inlineImagePath, $title);
            }
        }

        return [
            'title' => $title,
            'meta_description' => mb_substr(trim($parsed['meta_description'] ?? ''), 0, 160),
            'content' => $contentHtml,
            'featured_image' => $thumbnailPath,
            'used_provider' => $response['used_provider'],
            'used_host' => $response['used_host'],
            'used_model' => $response['used_model'],
        ];
    }

    /**
     * Menghasilkan / mencari gambar ilustrasi sesuai topik dengan Multi-Source Fallback
     * (AI Image Generator -> Wikimedia Commons) agar aman & anti-blokir di Shared Hosting.
     */
    public function generateAndSaveImage(string $prompt, string $directory = 'posts/thumbnails', int $width = 1200, int $height = 675): ?string
    {
        $cleanPrompt = trim($prompt);

        // 1. Percobaan Utama: AI Image Generator (Pollinations)
        $encodedPrompt = urlencode($cleanPrompt . ', clean modern tech editorial photography, no text, high resolution');
        $seed = random_int(1000, 999999);
        $aiImageUrl = 'https://' . "image.pollinations.ai/prompt/{$encodedPrompt}?width={$width}&height={$height}&seed={$seed}&nologo=true";

        $saved = $this->downloadAndStoreImage($aiImageUrl, $directory, 22);
        if ($saved) {
            return $saved;
        }

        // 2. Fallback Hosting: Cari foto relevan dari Wikimedia Commons API (Gratis, Tanpa Key, Cepat < 1 detik)
        $wikiImageUrl = $this->searchWikimediaFallbackImage($cleanPrompt);
        if ($wikiImageUrl) {
            return $this->downloadAndStoreImage($wikiImageUrl, $directory, 15);
        }

        return null;
    }

    protected function downloadAndStoreImage(string $url, string $directory, int $timeout = 20): ?string
    {
        try {
            $response = Http::withoutVerifying()
                ->withHeaders([
                    'User-Agent' => 'AlfatihSolutionBot/1.0 (https://' . 'alfatihsolution.com)',
                    'Accept' => 'image/*',
                ])
                ->timeout($timeout)
                ->get($url);

            $contentType = strtolower((string) $response->header('Content-Type'));

            if ($response->successful() && str_starts_with($contentType, 'image/') && strlen($response->body()) > 2048) {
                $ext = str_contains($contentType, 'png') ? 'png' : (str_contains($contentType, 'webp') ? 'webp' : 'jpg');
                $filename = $directory . '/' . Str::uuid() . '.' . $ext;

                // Sematkan watermark nama domain otomatis sebelum disimpan ke storage
                $watermarkedBinary = $this->applyDomainWatermark($response->body(), $ext);

                Storage::disk('public')->put($filename, $watermarkedBinary);

                return $filename;
            }

            Log::warning('AI Image Download Gagal', [
                'url' => $url,
                'status' => $response->status(),
                'content_type' => $contentType,
            ]);
        } catch (Exception $e) {
            Log::warning('AI Image Exception: ' . $e->getMessage(), ['url' => $url]);
        }

        return null;
    }

    /**
     * Menambahkan badge watermark nama domain (contoh: alfatihsolution.com) yang jelas & proporsional
     * di pojok kanan bawah gambar menggunakan ekstensi GD bawaan PHP.
     */
    protected function applyDomainWatermark(string $imageBinary, string $ext = 'jpg'): string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagecreatetruecolor')) {
            Log::warning('Watermark dilewati: Ekstensi PHP GD belum aktif.');

            return $imageBinary;
        }

        $image = @imagecreatefromstring($imageBinary);
        if (! $image) {
            return $imageBinary;
        }

        $width = imagesx($image);
        $height = imagesy($image);

        // Ambil nama domain dari APP_URL (jika localhost, tetap tampilkan alfatihsolution.com)
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: '';
        $watermarkText = ($host === '' || str_contains($host, 'localhost') || $host === '127.0.0.1')
            ? 'alfatihsolution.com'
            : strtolower($host);

        // Buat kanvas teks sementara lalu perbesar ~2.2x agar terbaca jelas pada gambar 1200x675px
        $font = 5;
        $rawW = imagefontwidth($font) * strlen($watermarkText);
        $rawH = imagefontheight($font);

        $txtCanvas = imagecreatetruecolor($rawW, $rawH);
        imagesavealpha($txtCanvas, true);
        $trans = imagecolorallocatealpha($txtCanvas, 0, 0, 0, 127);
        imagefill($txtCanvas, 0, 0, $trans);
        $white = imagecolorallocate($txtCanvas, 255, 255, 255);
        imagestring($txtCanvas, $font, 0, 0, $watermarkText, $white);

        $scale = max(1.8, round($width / 550, 1));
        $scaledTextW = (int) round($rawW * $scale);
        $scaledTextH = (int) round($rawH * $scale);

        $padX = (int) round(18 * ($scale / 2));
        $padY = (int) round(10 * ($scale / 2));
        $marginX = 24;
        $marginY = 24;

        $boxW = $scaledTextW + ($padX * 2);
        $boxH = $scaledTextH + ($padY * 2);

        $x1 = max(0, $width - $boxW - $marginX);
        $y1 = max(0, $height - $boxH - $marginY);
        $x2 = min($width - 1, $x1 + $boxW);
        $y2 = min($height - 1, $y1 + $boxH);

        imagealphablending($image, true);
        $bgColor = imagecolorallocatealpha($image, 15, 23, 42, 30);      // Latar gelap kontras
        $borderColor = imagecolorallocatealpha($image, 56, 189, 248, 15); // Garis tepi cyan
        imagefilledrectangle($image, $x1, $y1, $x2, $y2, $bgColor);
        imagerectangle($image, $x1, $y1, $x2, $y2, $borderColor);

        imagecopyresampled(
            $image,
            $txtCanvas,
            $x1 + $padX,
            $y1 + $padY,
            0,
            0,
            $scaledTextW,
            $scaledTextH,
            $rawW,
            $rawH
        );
        imagedestroy($txtCanvas);

        ob_start();
        match ($ext) {
            'png' => imagepng($image, null, 8),
            'webp' => function_exists('imagewebp') ? imagewebp($image, null, 88) : imagejpeg($image, null, 88),
            default => imagejpeg($image, null, 88),
        };
        $output = ob_get_clean();
        imagedestroy($image);

        return $output ?: $imageBinary;
    }

    protected function searchWikimediaFallbackImage(string $query): ?string
    {
        $keywords = implode(' ', array_slice(preg_split('/\s+/', preg_replace('/[^a-zA-Z0-9\s]/', '', $query)), 0, 3));
        if ($keywords === '') {
            $keywords = 'software programming computer';
        }

        try {
            $apiUrl = 'https://' . 'commons.wikimedia.org/w/api.php?action=query&generator=search&gsrsearch='
                . urlencode('filetype:bitmap ' . $keywords)
                . '&gsrnamespace=6&gsrlimit=5&prop=imageinfo&iiprop=url&iiurlwidth=1200&format=json';

            $response = Http::withoutVerifying()
                ->withHeaders(['User-Agent' => 'AlfatihSolutionBot/1.0'])
                ->timeout(10)
                ->get($apiUrl);

            foreach ($response->json('query.pages', []) as $page) {
                if (! empty($page['imageinfo'][0]['thumburl'])) {
                    return $page['imageinfo'][0]['thumburl'];
                }
            }
        } catch (Exception) {
            // Abaikan jika gagal
        }

        return null;
    }

    /**
     * Menyisipkan gambar ilustrasi secara rapi setelah subjudul <h2> pertama di dalam artikel.
     */
    protected function injectImageAfterFirstHeading(string $html, string $storagePath, string $altText): string
    {
        $imageUrl = Storage::disk('public')->url($storagePath);
        $safeAlt = e($altText);
        $figureHtml = "\n<figure><img src=\"{$imageUrl}\" alt=\"{$safeAlt}\" loading=\"lazy\"><figcaption>{$safeAlt}</figcaption></figure>\n";

        $pos = strpos($html, '</h2>');
        if ($pos !== false) {
            return substr_replace($html, '</h2>' . $figureHtml, $pos, 5);
        }

        return $html . $figureHtml;
    }

    /**
     * Mengeksekusi request lintas seluruh host aktif yang ditemukan (DB, .env, Custom Host, Public Host)
     * serta mencocokkan model live pada tiap host hingga berhasil.
     */
    protected function executeAcrossDynamicHosts(Collection $hostsPool, string $prompt): array
    {
        $errors = [];

        foreach ($hostsPool as $hostEntry) {
            $matchedModels = $this->discoverAndMatchModelsForEntry($hostEntry);

            foreach ($matchedModels as $index => $model) {
                if ($index > 0) {
                    usleep(350000);
                }

                try {
                    $text = $hostEntry['protocol'] === 'gemini'
                        ? $this->sendGeminiRequest($hostEntry['chat_url'], $hostEntry['api_key'], $model, $prompt)
                        : $this->sendOpenAiCompatibleRequest($hostEntry['chat_url'], $hostEntry['api_key'], $model, $prompt);

                    if (trim($text) !== '') {
                        Cache::forget('ai_host_cooldown_' . md5($hostEntry['uid']));

                        return [
                            'text' => $text,
                            'used_provider' => "{$hostEntry['name']} [{$hostEntry['source']}]",
                            'used_host' => $hostEntry['host'],
                            'used_model' => $model,
                        ];
                    }
                } catch (Exception $e) {
                    $msg = $e->getMessage();
                    $errors[] = "[{$hostEntry['host']} ({$hostEntry['source']}) - {$model}]: {$msg}";

                    $lowerMsg = strtolower($msg);
                    $isAuthOrQuotaDead = str_contains($lowerMsg, 'api key not valid')
                        || str_contains($lowerMsg, 'invalid api key')
                        || str_contains($lowerMsg, 'unauthorized')
                        || str_contains($lowerMsg, 'permission denied');

                    if ($isAuthOrQuotaDead) {
                        Cache::put('ai_host_cooldown_' . md5($hostEntry['uid']), true, now()->addMinutes(5));
                        break;
                    }
                }
            }

            Cache::put('ai_host_cooldown_' . md5($hostEntry['uid']), true, now()->addMinutes(2));
        }

        $summary = implode(' ; ', array_slice($errors, 0, 3));
        throw new Exception("Semua host dan model AI sedang sibuk. Detail: {$summary}");
    }

    protected function discoverAndMatchModelsForEntry(array $hostEntry): array
    {
        $cacheKey = 'ai_live_models_' . md5($hostEntry['uid'] . '_' . $hostEntry['api_key']);

        $liveMatched = Cache::remember($cacheKey, now()->addMinutes(30), function () use ($hostEntry) {
            if (empty($hostEntry['models_url'])) {
                return [];
            }

            try {
                $ranked = $this->fetchAndRankModels(
                    $hostEntry['provider'],
                    $hostEntry['api_key'],
                    $hostEntry['models_url']
                );

                return array_slice(array_keys($ranked['models']), 0, 5);
            } catch (Exception) {
                return [];
            }
        });

        $staticFallbacks = match ($hostEntry['provider']) {
            'gemini' => ['gemini-2.5-flash', 'gemini-2.0-flash', 'gemini-2.5-flash-lite', 'gemini-flash-latest'],
            'groq' => ['llama-3.3-70b-versatile', 'llama-3.1-70b-versatile', 'qwen-qwq-32b', 'mixtral-8x7b-32768'],
            'openrouter' => ['google/gemini-2.0-flash-001', 'meta-llama/llama-3.3-70b-instruct:free', 'openai/gpt-4o-mini'],
            'openai' => ['gpt-4o-mini', 'gpt-4.1-mini', 'gpt-4o'],
            'deepseek' => ['deepseek-chat'],
            'mistral' => ['mistral-small-latest', 'open-mistral-nemo'],
            'pollinations' => ['openai', 'mistral', 'llama'],
            default => [],
        };

        $combined = array_filter(array_merge([$hostEntry['preferred_model']], $liveMatched, $staticFallbacks));

        return array_values(array_unique($combined));
    }

    protected function sendGeminiRequest(string $chatUrlTemplate, string $apiKey, string $model, string $prompt): string
    {
        $baseUrl = str_replace('{model}', trim($model), $chatUrlTemplate);
        $url = $baseUrl . '?key=' . urlencode(trim($apiKey));

        $response = Http::withoutVerifying()->timeout(45)->post($url, [
            'contents' => [
                ['parts' => [['text' => $prompt]]],
            ],
            'generationConfig' => [
                'temperature' => 0.7,
            ],
        ]);

        if ($response->failed()) {
            $msg = $response->json('error.message') ?? $response->body();
            throw new Exception($msg);
        }

        return $response->json('candidates.0.content.parts.0.text') ?? '';
    }

    protected function sendOpenAiCompatibleRequest(string $endpoint, string $apiKey, string $model, string $prompt): string
    {
        $request = Http::withoutVerifying()->timeout(45);
        if (trim($apiKey) !== '') {
            $request = $request->withToken(trim($apiKey));
        }

        $response = $request->post($endpoint, [
            'model' => trim($model),
            'messages' => [
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => 0.7,
        ]);

        if ($response->failed()) {
            $msg = $response->json('error.message') ?? $response->body();
            throw new Exception($msg);
        }

        return $response->json('choices.0.message.content') ?? '';
    }
}