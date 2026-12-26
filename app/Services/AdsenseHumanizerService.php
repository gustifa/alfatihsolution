<?php

namespace App\Services;

use App\Models\AiSetting;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class AdsenseHumanizerService
{
    /**
     * Registri katalog host AI beserta pola deteksi API Key & endpoint live models/chat.
     */
    protected function getKnownHostCatalog(): array
    {
        return [
            'gemini' => [
                'label' => 'Google Gemini',
                'host' => 'generativelanguage.googleapis.com',
                'protocol' => 'gemini',
                'models_url' => 'https://generativelanguage.googleapis.com/v1beta/models',
                'chat_url' => 'https://generativelanguage.googleapis.com/v1beta/models/{model}:generateContent',
                'key_prefixes' => ['AIza'],
            ],
            'groq' => [
                'label' => 'Groq Cloud',
                'host' => 'api.groq.com',
                'protocol' => 'openai',
                'models_url' => 'https://api.groq.com/openai/v1/models',
                'chat_url' => 'https://api.groq.com/openai/v1/chat/completions',
                'key_prefixes' => ['gsk_'],
            ],
            'openrouter' => [
                'label' => 'OpenRouter',
                'host' => 'openrouter.ai',
                'protocol' => 'openai',
                'models_url' => 'https://openrouter.ai/api/v1/models',
                'chat_url' => 'https://openrouter.ai/api/v1/chat/completions',
                'key_prefixes' => ['sk-or-'],
            ],
            'openai' => [
                'label' => 'OpenAI',
                'host' => 'api.openai.com',
                'protocol' => 'openai',
                'models_url' => 'https://api.openai.com/v1/models',
                'chat_url' => 'https://api.openai.com/v1/chat/completions',
                'key_prefixes' => ['sk-proj-', 'sk-'],
            ],
            'deepseek' => [
                'label' => 'DeepSeek AI',
                'host' => 'api.deepseek.com',
                'protocol' => 'openai',
                'models_url' => 'https://api.deepseek.com/v1/models',
                'chat_url' => 'https://api.deepseek.com/v1/chat/completions',
                'key_prefixes' => ['sk-'],
            ],
            'mistral' => [
                'label' => 'Mistral AI',
                'host' => 'api.mistral.ai',
                'protocol' => 'openai',
                'models_url' => 'https://api.mistral.ai/v1/models',
                'chat_url' => 'https://api.mistral.ai/v1/chat/completions',
                'key_prefixes' => [],
            ],
            'pollinations' => [
                'label' => 'Pollinations Free Public API (Tanpa Key)',
                'host' => 'text.pollinations.ai',
                'protocol' => 'openai',
                'models_url' => 'https://text.pollinations.ai/models',
                'chat_url' => 'https://text.pollinations.ai/openai',
                'key_prefixes' => [],
            ],
        ];
    }

    /**
     * Deteksi otomatis provider dari format API Key jika nama provider di DB tidak standar.
     */
    protected function detectHostFromApiKey(string $apiKey): ?string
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
     * Menulis ulang (Humanize) dan memperdalam kualitas artikel agar lolos standar
     * Google AdSense (E-E-A-T) menggunakan host & model AI terbaik yang aktif.
     *
     * @param  array{
     *     persona?: string,
     *     tone?: string,
     *     pacing?: string,
     *     custom_notes?: string
     * }  $options
     */
    public function optimizeArticle(
        string $htmlContent,
        string $title = '',
        string $keywords = '',
        ?int $aiSettingId = null,
        array $options = []
    ): array {
        if (trim(strip_tags($htmlContent)) === '') {
            throw new Exception('Isi artikel masih kosong. Silakan isi atau generate draf terlebih dahulu.');
        }

        $hostsPool = $this->discoverAllAvailableHosts($aiSettingId);

        if ($hostsPool->isEmpty()) {
            throw new Exception('Tidak ditemukan host/API AI aktif di Database, .env, maupun endpoint cadangan.');
        }

        $styleInstruction = $this->buildStyleInstruction($options);

        $prompt = <<<PROMPT
Anda adalah Senior Editorial Reviewer & Spesialis Kualitas Google AdSense untuk "Alfatih Solution" (Software House, Modul Ajar Kurikulum Merdeka, dan Layanan Servis IT).
Tugas Anda adalah menulis ulang (Humanize & Deepen) artikel HTML berikut agar 100% lolos peninjauan Google AdSense dan terbebas dari label "Low Value Content" maupun pola kalimat robotik AI.

Judul Artikel: {$title}
Kata Kunci SEO: {$keywords}

Preferensi Gaya Bahasa & Sudut Pandang Penulis:
{$styleInstruction}

Aturan Wajib Anti-Penolakan AdSense & Anti-Pola AI (E-E-A-T):
1. DILARANG KERAS menggunakan frasa klise khas AI seperti: "Di era digital saat ini", "Dalam dunia yang terus berkembang", "Tidak dapat dipungkiri", "Sebagai kesimpulan", "Kesimpulannya", "Mari kita telusuri", "Bukan lagi sekadar", atau kata-kata kaku berlebihan seperti "guna" dan "entitas periklanan".
2. HINDARI POLA DAFTAR BERPOIN ROBOTIK: Jangan menulis daftar berpoin dengan pola "<li><strong>Judul Poin:</strong> Penjelasan...</li>". Ubah mayoritas penjelasan menjadi paragraf naratif yang mengalir alami (3-4 kalimat per paragraf) seperti tulisan jurnalis atau praktisi IT berpengalaman. Gunakan daftar <ul> atau <ol> maksimal 1-2 kali saja dalam satu artikel, dan tulis secara natural tanpa awalan huruf tebal diikuti titik dua.
3. KEPATUHAN EKOSISTEM ADSENSE: DILARANG menyarankan pembaca memasang ekstensi pemblokir iklan (adblocker seperti uBlock Origin atau AdBlock). Jika membahas privasi browser, arahkan pembaca ke pengaturan bawaan browser (seperti pengelolaan cookie atau Google Ad Settings).
4. Berikan contoh kasus nyata di lapangan, penyebab teknis yang spesifik, tips pencegahan kesalahan umum, serta langkah sistematis yang aplikatif.
5. Variasikan panjang kalimat (padukan kalimat pendek yang tegas dengan kalimat penjelas yang mengalir) agar ritme baca alami seperti tulisan manusia.
6. PERTAHANKAN seluruh tag HTML (<p>, <h2>, <h3>, <ul>, <ol>, <li>, <strong>, <blockquote>, <pre>, <code>, <figure>, <figcaption>) dan JANGAN menghapus atau mengubah atribut src pada tag <img> yang sudah ada di dalam artikel.
7. Tutup dengan bagian rekomendasi langkah praktis yang relevan.
8. Kembalikan HANYA HTML bersih hasil penyuntingan tanpa pembungkus markdown ```html atau JSON.

Konten Artikel Awal:
{$htmlContent}
PROMPT;

        $response = $this->executeAcrossDynamicHosts($hostsPool, $prompt);
        $cleanedHtml = preg_replace('/^```(?:html)?\s*|\s*```$/m', '', trim($response['text']));
        $finalHtml = $this->scrubAiClichePatterns($cleanedHtml);

        return [
            'content' => $finalHtml,
            'used_provider' => $response['used_provider'],
            'used_host' => $response['used_host'],
            'used_model' => $response['used_model'],
        ];
    }

    /**
     * Menyusun arahan persona, nada bahasa, ritme panjang, dan catatan kustom sebelum humanize.
     */
    protected function buildStyleInstruction(array $options): string
    {
        $personaMap = [
            'practitioner' => 'Gunakan sudut pandang praktisi/engineer IT lapangan yang berpengalaman menangani troubleshooting dan pengembangan sistem nyata.',
            'blogger' => 'Gunakan sudut pandang tech blogger edukatif yang ramah, jernih, dan mudah dipahami pembaca awam maupun menengah.',
            'consultant' => 'Gunakan sudut pandang konsultan solusi IT & bisnis yang fokus pada efisiensi, keandalan, dan pengambilan keputusan praktis.',
        ];

        $toneMap = [
            'semi_formal' => 'Gunakan bahasa Indonesia semi-formal yang profesional, hangat, dan enak dibaca (standar editorial media teknologi).',
            'conversational' => 'Gunakan bahasa santai, komunikatif, dan mengalir seperti sedang berdiskusi langsung dengan pembaca tanpa terkesan menggurui.',
            'technical' => 'Gunakan bahasa teknis yang lugas, presisi, dan terstruktur dengan istilah rekayasa perangkat lunak/IT yang akurat.',
        ];

        $pacingMap = [
            'deepen' => 'Perdalam pembahasan hingga sekitar 900-1200 kata dengan menambahkan analisis penyebab teknis dan studi kasus singkat.',
            'keep' => 'Pertahankan proporsi panjang artikel asli sambil memperkaya kualitas argumen dan alur antar paragraf.',
            'concise' => 'Padatkan kalimat yang bertele-tele agar lebih tajam, to-the-point, namun tetap informatif dan memenuhi kedalaman E-E-A-T.',
        ];

        $personaKey = (string) ($options['persona'] ?? 'practitioner');
        $toneKey = (string) ($options['tone'] ?? 'semi_formal');
        $pacingKey = (string) ($options['pacing'] ?? 'deepen');
        $customNotes = trim((string) ($options['custom_notes'] ?? ''));

        $lines = [
            '- Persona: ' . ($personaMap[$personaKey] ?? $personaMap['practitioner']),
            '- Gaya Bahasa: ' . ($toneMap[$toneKey] ?? $toneMap['semi_formal']),
            '- Kedalaman & Ritme: ' . ($pacingMap[$pacingKey] ?? $pacingMap['deepen']),
        ];

        if ($customNotes !== '') {
            $lines[] = '- Catatan Khusus Editor: ' . $customNotes;
        }

        return implode("\n", $lines);
    }

    /**
     * Membersihkan sisa frasa pembuka klise ciri khas AI secara otomatis.
     */
    public function scrubAiClichePatterns(string $html): string
    {
        $replacements = [
            '/<p>\s*(Di era digital(?: yang serba cepat| saat ini)?,?\s*)/i' => '<p>',
            '/<p>\s*(Dalam era digital(?: saat ini)?,?\s*)/i' => '<p>',
            '/<p>\s*(Dalam dunia(?: teknologi| informasi)? yang terus berkembang(?: pesat)?,?\s*)/i' => '<p>',
            '/<p>\s*(Tidak dapat dipungkiri bahwa\s*)/i' => '<p>',
            '/<p>\s*(Tak dapat dipungkiri bahwa\s*)/i' => '<p>',
            '/<p>\s*(Sebagai kesimpulan,?\s*)/i' => '<p>',
            '/<p>\s*(Kesimpulannya,?\s*)/i' => '<p>',
            '/<h2>\s*(Kesimpulan|Penutup)\s*<\/h2>/i' => '<h2>Langkah Praktis & Rekomendasi Penerapan</h2>',
        ];

        $cleaned = preg_replace(array_keys($replacements), array_values($replacements), $html) ?? $html;

        return preg_replace_callback('/<p>([a-z])/', fn ($m) => '<p>' . strtoupper($m[1]), $cleaned) ?? $cleaned;
    }

    /**
     * Memindai SEMUA sumber host aktif (Database + .env + Custom Hosts + Public Fallback)
     * dan mengurutkannya berdasarkan prioritas serta status cooldown.
     */
    protected function discoverAllAvailableHosts(?int $preferredSettingId = null): Collection
    {
        $candidates = collect();
        $catalog = $this->getKnownHostCatalog();

        // 1. Database (tabel ai_settings)
        if (Schema::hasTable('ai_settings')) {
            $dbRecords = AiSetting::where('is_active', true)->get();

            foreach ($dbRecords as $row) {
                $provider = strtolower(trim((string) $row->provider));
                $apiKey = trim((string) $row->api_key);

                if (! isset($catalog[$provider]) && $apiKey !== '') {
                    $provider = $this->detectHostFromApiKey($apiKey) ?? $provider;
                }

                $meta = $catalog[$provider] ?? null;

                $candidates->push([
                    'uid' => 'db_' . $row->id,
                    'source' => 'Database',
                    'name' => $row->name,
                    'provider' => $provider,
                    'host' => $meta['host'] ?? $provider,
                    'protocol' => $meta['protocol'] ?? 'openai',
                    'models_url' => $meta['models_url'] ?? null,
                    'chat_url' => $meta['chat_url'] ?? null,
                    'api_key' => $apiKey,
                    'preferred_model' => trim((string) $row->model),
                    'priority' => ($preferredSettingId && $row->id === $preferredSettingId) ? 1 : ($row->is_default ? 2 : 3),
                ]);
            }
        }

        // 2. Environment (.env)
        $envMap = [
            'gemini' => env('GEMINI_API_KEY'),
            'groq' => env('GROQ_API_KEY'),
            'openrouter' => env('OPENROUTER_API_KEY'),
            'openai' => env('OPENAI_API_KEY'),
            'deepseek' => env('DEEPSEEK_API_KEY'),
            'mistral' => env('MISTRAL_API_KEY'),
        ];

        foreach ($envMap as $provider => $envKey) {
            $apiKey = trim((string) $envKey);
            if ($apiKey === '') {
                continue;
            }

            if ($candidates->contains(fn ($c) => $c['api_key'] === $apiKey && $c['provider'] === $provider)) {
                continue;
            }

            $meta = $catalog[$provider];
            $candidates->push([
                'uid' => 'env_' . $provider,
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

        // 3. Custom OpenAI-Compatible Hosts dari .env
        $customHostsRaw = trim((string) env('AI_CUSTOM_HOSTS', ''));
        if ($customHostsRaw !== '') {
            foreach (explode(',', $customHostsRaw) as $idx => $entry) {
                $parts = array_map('trim', preg_split('/[|;]/', $entry));
                $baseUrl = rtrim($parts[0] ?? '', '/');
                if ($baseUrl === '' || ! str_starts_with($baseUrl, 'http')) {
                    continue;
                }

                $parsedHost = parse_url($baseUrl, PHP_URL_HOST) ?: $baseUrl;
                $candidates->push([
                    'uid' => 'custom_' . $idx,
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

        // 4. Public Keyless Fallback Host
        if (! $preferredSettingId && isset($catalog['pollinations'])) {
            $meta = $catalog['pollinations'];
            $candidates->push([
                'uid' => 'public_pollinations',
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
            ->map(function (array $item) {
                $isCoolingDown = Cache::has('adsense_host_cooldown_' . md5($item['uid']));
                $item['effective_priority'] = $item['priority'] + ($isCoolingDown ? 500 : 0);

                return $item;
            })
            ->shuffle()
            ->sortBy('effective_priority')
            ->values();
    }

    /**
     * Mengeksekusi permintaan lintas seluruh host aktif & mencocokkan model live terbaik hingga berhasil.
     */
    protected function executeAcrossDynamicHosts(Collection $hostsPool, string $prompt): array
    {
        $errors = [];

        foreach ($hostsPool as $hostEntry) {
            $matchedModels = $this->discoverAndMatchModelsForEntry($hostEntry);

            foreach ($matchedModels as $index => $model) {
                if ($index > 0) {
                    usleep(300000);
                }

                try {
                    $text = $hostEntry['protocol'] === 'gemini'
                        ? $this->sendGeminiRequest($hostEntry['chat_url'], $hostEntry['api_key'], $model, $prompt)
                        : $this->sendOpenAiCompatibleRequest($hostEntry['chat_url'], $hostEntry['api_key'], $model, $prompt);

                    if (trim($text) !== '') {
                        Cache::forget('adsense_host_cooldown_' . md5($hostEntry['uid']));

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
                    if (str_contains($lowerMsg, 'api key not valid')
                        || str_contains($lowerMsg, 'invalid api key')
                        || str_contains($lowerMsg, 'unauthorized')
                        || str_contains($lowerMsg, 'permission denied')) {
                        Cache::put('adsense_host_cooldown_' . md5($hostEntry['uid']), true, now()->addMinutes(5));
                        break;
                    }
                }
            }

            Cache::put('adsense_host_cooldown_' . md5($hostEntry['uid']), true, now()->addMinutes(2));
        }

        $summary = implode(' ; ', array_slice($errors, 0, 3));
        throw new Exception("Semua host dan model AI sedang sibuk. Detail: {$summary}");
    }

    /**
     * Mengambil daftar model aktif secara live dari endpoint /models provider dan memberi skor kecocokan.
     */
    protected function discoverAndMatchModelsForEntry(array $hostEntry): array
    {
        $cacheKey = 'adsense_live_models_' . md5($hostEntry['uid'] . '_' . $hostEntry['api_key']);

        $liveMatched = Cache::remember($cacheKey, now()->addMinutes(30), function () use ($hostEntry) {
            if (empty($hostEntry['models_url'])) {
                return [];
            }

            try {
                $rawModels = $hostEntry['protocol'] === 'gemini'
                    ? $this->fetchGeminiLiveModels($hostEntry['models_url'], $hostEntry['api_key'])
                    : $this->fetchOpenAiLiveModels($hostEntry['models_url'], $hostEntry['api_key']);

                $filtered = $this->filterEditorialTextModels($rawModels, $hostEntry['provider']);
                usort($filtered, fn (string $a, string $b) => $this->scoreEditorialModel($b, $hostEntry['provider']) <=> $this->scoreEditorialModel($a, $hostEntry['provider']));

                return array_slice($filtered, 0, 5);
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

    protected function fetchGeminiLiveModels(string $modelsUrl, string $apiKey): array
    {
        $url = $this->ensureHttpsUrl($modelsUrl) . '?key=' . urlencode(trim($apiKey));
        $response = Http::withoutVerifying()->timeout(15)->get($url);

        if ($response->failed()) {
            return [];
        }

        $models = [];
        foreach ($response->json('models', []) as $item) {
            $methods = $item['supportedGenerationMethods'] ?? [];
            if (in_array('generateContent', $methods, true) && ! empty($item['name'])) {
                $models[] = str_replace('models/', '', $item['name']);
            }
        }

        return $models;
    }

    protected function fetchOpenAiLiveModels(string $endpoint, string $apiKey): array
    {
        $request = Http::withoutVerifying()->timeout(15);
        if (trim($apiKey) !== '') {
            $request = $request->withToken(trim($apiKey));
        }

        $response = $request->get($this->ensureHttpsUrl($endpoint));

        if ($response->failed()) {
            return [];
        }

        $data = $response->json('data') ?? $response->json();
        if (! is_array($data)) {
            return [];
        }

        return collect($data)
            ->map(fn ($item) => is_array($item) ? ($item['id'] ?? $item['name'] ?? null) : (is_string($item) ? $item : null))
            ->filter()
            ->values()
            ->all();
    }

    protected function filterEditorialTextModels(array $rawModels, string $provider): array
    {
        return array_values(array_filter($rawModels, function (string $id) use ($provider) {
            $lower = strtolower($id);
            $excluded = [
                'embedding', 'whisper', 'tts', 'dall-e', 'moderation',
                'imagen', 'veo', 'lyria', 'aqa', 'bisheng', 'guard',
                'computer-use', 'robotics', 'flux', 'midjourney',
            ];

            foreach ($excluded as $bad) {
                if (str_contains($lower, $bad)) {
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

    protected function scoreEditorialModel(string $modelId, string $provider): int
    {
        $m = strtolower($modelId);
        $score = 0;

        if (str_contains($m, 'exp') || str_contains($m, 'preview')) {
            $score -= 15;
        }
        if (str_contains($m, '8b') || str_contains($m, 'nano')) {
            $score -= 10;
        }

        return $score + match ($provider) {
            'gemini' => match (true) {
                str_contains($m, 'gemini-2.5-pro') => 100,
                str_contains($m, 'gemini-2.5-flash') && ! str_contains($m, 'lite') => 96,
                str_contains($m, 'gemini-2.0-flash') && ! str_contains($m, 'lite') => 90,
                str_contains($m, 'gemini-flash-latest') => 85,
                str_contains($m, 'flash') => 75,
                default => 10,
            },
            'groq' => match (true) {
                str_contains($m, 'llama-3.3-70b') => 100,
                str_contains($m, 'llama-3.1-70b') => 90,
                str_contains($m, 'qwen') && str_contains($m, '32b') => 85,
                default => 20,
            },
            'openrouter' => match (true) {
                str_contains($m, 'claude-3.5-sonnet') || str_contains($m, 'claude-3-7-sonnet') => 100,
                str_contains($m, 'gemini-2.5-flash') || str_contains($m, 'gemini-2.0-flash') => 95,
                str_contains($m, 'gpt-4o-mini') => 90,
                str_contains($m, ':free') => 80,
                default => 20,
            },
            'openai' => match (true) {
                $m === 'gpt-4o' => 100,
                $m === 'gpt-4o-mini' => 95,
                str_contains($m, 'gpt-4.1-mini') => 92,
                default => 20,
            },
            default => 50,
        };
    }

    protected function sendGeminiRequest(string $chatUrlTemplate, string $apiKey, string $model, string $prompt): string
    {
        $baseUrl = $this->ensureHttpsUrl(str_replace('{model}', trim($model), $chatUrlTemplate));
        $url = $baseUrl . '?key=' . urlencode(trim($apiKey));

        $response = Http::withoutVerifying()->timeout(50)->post($url, [
            'contents' => [
                ['parts' => [['text' => $prompt]]],
            ],
            'generationConfig' => [
                'temperature' => 0.75,
            ],
        ]);

        if ($response->failed()) {
            throw new Exception($response->json('error.message') ?? $response->body());
        }

        return $response->json('candidates.0.content.parts.0.text') ?? '';
    }

    protected function sendOpenAiCompatibleRequest(string $endpoint, string $apiKey, string $model, string $prompt): string
    {
        $url = $this->ensureHttpsUrl($endpoint);
        $request = Http::withoutVerifying()->timeout(50);

        if (trim($apiKey) !== '') {
            $request = $request->withToken(trim($apiKey));
        }

        $response = $request->post($url, [
            'model' => trim($model),
            'messages' => [
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => 0.75,
        ]);

        if ($response->failed()) {
            throw new Exception($response->json('error.message') ?? $response->body());
        }

        return $response->json('choices.0.message.content') ?? '';
    }

    /**
     * Memastikan setiap URL endpoint selalu diawali skema https:// yang valid.
     */
    protected function ensureHttpsUrl(string $url): string
    {
        $clean = trim($url);
        if ($clean === '') {
            return '[https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent](https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent)';
        }

        if (! str_starts_with($clean, 'http://') && ! str_starts_with($clean, 'https://')) {
            return 'https://' . ltrim($clean, '/');
        }

        return $clean;
    }
}