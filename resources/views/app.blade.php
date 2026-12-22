<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        // Mengambil data halaman Inertia langsung dari server (HandleInertiaRequests & Controller)
        $pageProps = $page['props'] ?? [];
        $post = $pageProps['post'] ?? null;
        $profil = $pageProps['profil'] ?? [];
        $seo = $pageProps['seo'] ?? [];

        $namaPerusahaan = $profil['nama'] ?? 'Al-Fatih Solution';
        $sloganPerusahaan = $profil['slogan'] ?? 'Software House & IT Solution - Pembuatan Web, Aplikasi, Modul Ajar & Servis IT';
        $logoUrl = $profil['logo'] ?? asset('images/logo.png');
        $faviconUrl = $profil['favicon'] ?? ($profil['logo'] ?? asset('favicon.ico'));

        if ($post) {
            // 1. Halaman Artikel / Berita Detail
            $rawTitle = is_array($post)
                ? ($post['meta_title'] ?: $post['title'])
                : ($post->meta_title ?: $post->title);
            $ogTitle = $rawTitle . ' | ' . $namaPerusahaan;

            $rawDesc = is_array($post)
                ? ($post['meta_description'] ?? '')
                : ($post->meta_description ?? '');
            $rawContent = is_array($post) ? ($post['content'] ?? '') : ($post->content ?? '');
            $ogDesc = $rawDesc ?: \Illuminate\Support\Str::limit(strip_tags($rawContent), 155);

            $metaKeywords = is_array($post)
                ? ($post['meta_keywords'] ?? '')
                : ($post->meta_keywords ?? '');

            $imgRaw = is_array($post) ? ($post['featured_image'] ?? null) : ($post->featured_image ?? null);
            $ogImage = $imgRaw
                ? (str_starts_with($imgRaw, 'http') ? $imgRaw : asset('storage/' . $imgRaw))
                : $logoUrl;

            $ogType = 'article';
        } elseif (!empty($seo)) {
            // 2. Halaman Khusus dengan Prop SEO (Blog Index, Privacy Policy, Disclaimer, Terms)
            $ogTitle = $seo['title'] ?? $namaPerusahaan;
            $ogDesc = $seo['description'] ?? $sloganPerusahaan;
            $metaKeywords = $seo['keywords'] ?? 'software house, pembuatan web, modul ajar, servis it';
            $ogImage = $seo['image'] ?? $logoUrl;
            $ogType = $seo['type'] ?? 'website';
        } else {
            // 3. Halaman Beranda & Umum
            $ogTitle = $namaPerusahaan . ' - ' . $sloganPerusahaan;
            $ogDesc = $profil['hero_subtitle'] ?? $sloganPerusahaan;
            $metaKeywords = 'al-fatih solution, software house, pembuatan website, aplikasi sekolah, modul ajar, servis komputer';
            $ogImage = $logoUrl;
            $ogType = 'website';
        }

        $canonicalUrl = $seo['url'] ?? url()->current();
    @endphp

    <!-- Favicon Dinamis dari Panel Filament (Company Profile) -->
    <link rel="icon" type="image/png" href="{{ $faviconUrl }}">
    <link rel="shortcut icon" href="{{ $faviconUrl }}">
    <link rel="apple-touch-icon" href="{{ $faviconUrl }}">

    <!-- Primary SEO Meta Tags -->
    <title inertia>{{ $ogTitle }}</title>
    <meta name="description" content="{{ $ogDesc }}">
    @if(!empty($metaKeywords))
        <meta name="keywords" content="{{ $metaKeywords }}">
    @endif
    <meta name="robots" content="index, follow">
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