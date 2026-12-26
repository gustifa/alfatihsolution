<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $pageProps = is_array($page['props'] ?? null) ? $page['props'] : [];
        $post = $pageProps['post'] ?? null;
        $profil = is_array($pageProps['profil'] ?? null) ? $pageProps['profil'] : [];
        $seo = is_array($pageProps['seo'] ?? null) ? $pageProps['seo'] : [];

        $namaPerusahaan = is_string($profil['nama'] ?? null) && $profil['nama'] !== ''
            ? $profil['nama']
            : 'Al-Fatih Solution';
        $sloganPerusahaan = is_string($profil['slogan'] ?? null) && $profil['slogan'] !== ''
            ? $profil['slogan']
            : 'Software House & IT Solution - Pembuatan Web, Aplikasi, Modul Ajar & Servis IT';

        $normalizeMediaUrl = function (mixed $raw, ?string $fallback = null): ?string {
            if (! is_string($raw)) {
                return $fallback;
            }
            $trimmed = trim($raw);
            if ($trimmed === '') {
                return $fallback;
            }
            if (preg_match('#^https?://#i', $trimmed)) {
                return $trimmed;
            }
            $clean = ltrim($trimmed, '/');
            if (str_starts_with($clean, 'storage/')) {
                return asset($clean);
            }
            return asset('storage/' . $clean);
        };

        $defaultLogo = asset('images/logo.png');
        $logoUrl = $normalizeMediaUrl($profil['logo'] ?? null, $defaultLogo) ?? $defaultLogo;
        $faviconUrl = $normalizeMediaUrl($profil['favicon'] ?? null, $logoUrl) ?? $logoUrl;

        if ($post) {
            $rawTitle = is_array($post)
                ? ($post['meta_title'] ?: $post['title'])
                : ($post->meta_title ?: $post->title);
            $ogTitle = $rawTitle . ' | ' . $namaPerusahaan;

            $rawDesc = is_array($post)
                ? ($post['meta_description'] ?? '')
                : ($post->meta_description ?? '');
            $rawContent = is_array($post) ? ($post['content'] ?? '') : ($post->content ?? '');
            $ogDesc = $rawDesc ?: \Illuminate\Support\Str::limit(strip_tags((string) $rawContent), 155);

            $metaKeywords = is_array($post)
                ? ($post['meta_keywords'] ?? '')
                : ($post->meta_keywords ?? '');

            $imgRaw = is_array($post) ? ($post['featured_image'] ?? null) : ($post->featured_image ?? null);
            $ogImage = $normalizeMediaUrl($imgRaw, $logoUrl) ?? $logoUrl;
            $ogType = 'article';
        } elseif (!empty($seo)) {
            $ogTitle = $seo['title'] ?? $namaPerusahaan;
            $ogDesc = $seo['description'] ?? $sloganPerusahaan;
            $metaKeywords = $seo['keywords'] ?? 'software house, pembuatan web, modul ajar, servis it';
            $ogImage = $normalizeMediaUrl($seo['image'] ?? null, $logoUrl) ?? $logoUrl;
            $ogType = $seo['type'] ?? 'website';
        } else {
            $ogTitle = $namaPerusahaan . ' - ' . $sloganPerusahaan;
            $ogDesc = is_string($profil['hero_subtitle'] ?? null) && $profil['hero_subtitle'] !== ''
                ? $profil['hero_subtitle']
                : $sloganPerusahaan;
            $metaKeywords = 'al-fatih solution, software house, pembuatan website, aplikasi sekolah, modul ajar, servis komputer';
            $ogImage = $logoUrl;
            $ogType = 'website';
        }

        $canonicalUrl = $seo['url'] ?? url()->current();
        $robotsMeta = $seo['robots'] ?? 'index, follow';
    @endphp

    <!-- Favicon Dinamis dari Panel Filament (Company Profile) -->
    <link rel="icon" href="{{ $faviconUrl }}">
    <link rel="shortcut icon" href="{{ $faviconUrl }}">
    <link rel="apple-touch-icon" href="{{ $faviconUrl }}">

    <!-- Primary SEO Meta Tags -->
    <title inertia>{{ $ogTitle }}</title>
    <meta name="description" content="{{ $ogDesc }}">
    @if(!empty($metaKeywords))
        <meta name="keywords" content="{{ $metaKeywords }}">
    @endif
    <meta name="robots" content="{{ $robotsMeta }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">

    <!-- OpenGraph / Facebook / WhatsApp Link Preview -->
    <meta property="og:site_name" content="{{ $namaPerusahaan }}">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:title" content="{{ $ogTitle }}">
    <meta property="og:description" content="{{ $ogDesc }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:secure_url" content="{{ $ogImage }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:url" content="{{ $canonicalUrl }}">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $ogTitle }}">
    <meta name="twitter:description" content="{{ $ogDesc }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    <!-- Script Google AdSense (Aktifkan setelah mendapat kode pub-xxxx dari AdSense) -->
    {{-- <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-XXXXXXXXXXXXXXXX" crossorigin="anonymous"></script> --}}

    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.jsx'])
    @inertiaHead
</head>
<body class="bg-gray-50 text-gray-900 font-sans antialiased">
    @inertia
</body>
</html>