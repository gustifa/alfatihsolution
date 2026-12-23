<?php

namespace App\Services;

use App\Models\Post;
use Exception;
use Illuminate\Support\Str;

class InternalLinkSuggesterService
{
    /**
     * Menyisipkan tautan internal secara otomatis & natural ke dalam paragraf artikel
     * berdasarkan artikel lain yang sudah dipublikasikan di database.
     */
    public function injectInternalLinks(string $htmlContent, ?int $excludePostId = null, int $maxLinks = 3): array
    {
        if (trim(strip_tags($htmlContent)) === '') {
            throw new Exception('Isi artikel masih kosong. Silakan isi konten terlebih dahulu.');
        }

        $publishedPosts = Post::where('status', 'published')
            ->when($excludePostId, fn ($q) => $q->where('id', '!=', $excludePostId))
            ->select(['id', 'title', 'slug', 'meta_keywords'])
            ->latest('published_at')
            ->limit(60)
            ->get();

        if ($publishedPosts->isEmpty()) {
            throw new Exception('Belum ada artikel lain berstatus "Dipublikasikan" untuk dijadikan tautan internal.');
        }

        // Ambil semua URL yang sudah ada di dalam artikel agar tidak duplikat
        preg_match_all('/href=["\']([^"\']+)["\']/i', $htmlContent, $existingMatches);
        $existingUrls = $existingMatches[1] ?? [];

        $candidates = [];

        foreach ($publishedPosts as $target) {
            $targetUrl = '/berita/' . $target->slug;

            if ($this->isUrlAlreadyLinked($targetUrl, $existingUrls)) {
                continue;
            }

            $phrases = $this->extractCandidatePhrases($target->title, (string) $target->meta_keywords);

            foreach ($phrases as $phrase) {
                $escaped = preg_quote($phrase, '/');
                // Cari kecocokan hanya di dalam teks paragraf <p>...</p> yang belum menjadi link <a>
                if (preg_match('/<p\b[^>]*>(?:(?!<\/p>).)*?\b(' . $escaped . ')\b(?:(?!<\/p>).)*?<\/p>/iu', $htmlContent)) {
                    $candidates[] = [
                        'phrase' => $phrase,
                        'url' => $targetUrl,
                        'title' => $target->title,
                        'score' => mb_strlen($phrase),
                    ];
                    break;
                }
            }
        }

        // Urutkan frasa terpanjang/paling spesifik terlebih dahulu
        usort($candidates, fn ($a, $b) => $b['score'] <=> $a['score']);

        $updatedHtml = $htmlContent;
        $inserted = [];

        foreach ($candidates as $item) {
            if (count($inserted) >= $maxLinks) {
                break;
            }

            $escapedPhrase = preg_quote($item['phrase'], '/');
            $safeTitle = e($item['title']);
            $safeUrl = e($item['url']);

            // Ganti 1 kemunculan pertama di dalam paragraf <p> yang bukan bagian dari tag HTML atau <a>
            $replaced = false;
            $updatedHtml = preg_replace_callback(
                '/<p\b[^>]*>.*?<\/p>/isu',
                function (array $pMatch) use ($escapedPhrase, $safeUrl, $safeTitle, &$replaced) {
                    if ($replaced) {
                        return $pMatch[0];
                    }

                    // Pecah isi paragraf berdasarkan tag HTML agar tidak menimpa atribut tag atau link <a> yang sudah ada
                    $segments = preg_split('/(<a\b[^>]*>.*?<\/a>|<[^>]+>)/isu', $pMatch[0], -1, PREG_SPLIT_DELIM_CAPTURE);

                    foreach ($segments as $i => $seg) {
                        if ($seg === '' || str_starts_with($seg, '<')) {
                            continue;
                        }

                        $newSeg = preg_replace(
                            '/\b(' . $escapedPhrase . ')\b/iu',
                            '<a href="' . $safeUrl . '" title="' . $safeTitle . '">$1</a>',
                            $seg,
                            1,
                            $count
                        );

                        if ($count > 0) {
                            $segments[$i] = $newSeg;
                            $replaced = true;
                            break;
                        }
                    }

                    return implode('', $segments);
                },
                $updatedHtml
            );

            if ($replaced) {
                $inserted[] = [
                    'anchor' => $item['phrase'],
                    'url' => $item['url'],
                    'target_title' => $item['title'],
                ];
            }
        }

        // Jika belum ada frasa yang cocok langsung di teks, tambahkan kotak "Baca Juga" natural sebelum subjudul terakhir
        if (empty($inserted)) {
            $fallbackPosts = $publishedPosts->take(min(2, $maxLinks));
            $itemsHtml = '';
            foreach ($fallbackPosts as $fb) {
                $url = '/berita/' . $fb->slug;
                $itemsHtml .= '<li><a href="' . e($url) . '">' . e($fb->title) . '</a></li>';
                $inserted[] = [
                    'anchor' => $fb->title,
                    'url' => $url,
                    'target_title' => $fb->title,
                ];
            }

            $readAlsoBlock = "\n<blockquote><p><strong>Baca Juga Panduan Terkait:</strong></p><ul>{$itemsHtml}</ul></blockquote>\n";
            $lastH2Pos = strrpos($updatedHtml, '<h2');
            $updatedHtml = $lastH2Pos !== false
                ? substr_replace($updatedHtml, $readAlsoBlock, $lastH2Pos, 0)
                : $updatedHtml . $readAlsoBlock;
        }

        return [
            'content' => $updatedHtml,
            'inserted_count' => count($inserted),
            'links' => $inserted,
        ];
    }

    protected function extractCandidatePhrases(string $title, string $keywords): array
    {
        $phrases = [];

        // 1. Ambil dari meta_keywords artikel target
        foreach (explode(',', $keywords) as $kw) {
            $clean = trim($kw);
            if (mb_strlen($clean) >= 6) {
                $phrases[] = $clean;
            }
        }

        // 2. Ambil potongan frasa inti dari judul artikel (2-4 kata bermakna)
        $stopWords = ['cara', 'panduan', 'lengkap', 'tips', 'trik', 'dan', 'atau', 'yang', 'untuk', 'dengan', 'pada', 'dari', 'di', 'ke', 'terbaru', 'mudah', 'cepat'];
        $cleanTitle = preg_replace('/[^a-zA-Z0-9\s\-]/u', '', Str::lower($title));
        $words = array_values(array_filter(
            preg_split('/\s+/', trim($cleanTitle)),
            fn ($w) => mb_strlen($w) >= 3 && ! in_array($w, $stopWords, true)
        ));

        if (count($words) >= 3) {
            $phrases[] = implode(' ', array_slice($words, 0, 3));
        }
        if (count($words) >= 2) {
            $phrases[] = implode(' ', array_slice($words, 0, 2));
        }

        return array_values(array_unique($phrases));
    }

    protected function isUrlAlreadyLinked(string $targetUrl, array $existingUrls): bool
    {
        foreach ($existingUrls as $url) {
            if (str_ends_with(rtrim($url, '/'), rtrim($targetUrl, '/'))) {
                return true;
            }
        }

        return false;
    }
}