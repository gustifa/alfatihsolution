<?php

namespace App\Services;

class AdsenseLegalPageGeneratorService
{
    /**
     * Menghasilkan dokumen HTML halaman legal wajib Google AdSense
     * (privacy_policy, disclaimer, atau terms_of_service).
     */
    public function generate(
        string $type,
        string $siteName = 'Alfatih Solution',
        string $domain = 'https://alfatihsolution.com',
        string $contactEmail = 'admin@alfatihsolution.com',
        string $city = 'Padang, Sumatera Barat, Indonesia'
    ): array {
        $cleanDomain = rtrim(trim($domain), '/');
        $updatedDate = now()->translatedFormat('d F Y');

        return match ($type) {
            'disclaimer' => [
                'title' => "Disclaimer - {$siteName}",
                'slug' => 'disclaimer',
                'meta_description' => "Halaman penyangkalan (Disclaimer) resmi {$siteName} terkait informasi teknologi, tutorial pemrograman, modul ajar, dan layanan IT.",
                'content' => $this->buildDisclaimerHtml($siteName, $cleanDomain, $contactEmail, $updatedDate),
            ],
            'terms_of_service' => [
                'title' => "Ketentuan Layanan (Terms of Service) - {$siteName}",
                'slug' => 'ketentuan-layanan',
                'meta_description' => "Syarat dan ketentuan penggunaan situs, layanan pengembangan perangkat lunak, serta materi edukasi di {$siteName}.",
                'content' => $this->buildTermsHtml($siteName, $cleanDomain, $contactEmail, $city, $updatedDate),
            ],
            default => [
                'title' => "Kebijakan Privasi (Privacy Policy) - {$siteName}",
                'slug' => 'kebijakan-privasi',
                'meta_description' => "Kebijakan Privasi resmi {$siteName} mengenai perlindungan data pengunjung, penggunaan cookie, serta layanan periklanan Google AdSense.",
                'content' => $this->buildPrivacyPolicyHtml($siteName, $cleanDomain, $contactEmail, $city, $updatedDate),
            ],
        };
    }

    protected function buildPrivacyPolicyHtml(string $siteName, string $domain, string $email, string $city, string $date): string
    {
        return <<<HTML
<p><strong>Terakhir diperbarui: {$date}</strong></p>
<p>Di <strong>{$siteName}</strong>, yang dapat diakses melalui <a href="{$domain}">{$domain}</a>, salah satu prioritas utama kami adalah menjaga privasi setiap pengunjung. Dokumen Kebijakan Privasi ini menjelaskan jenis informasi yang dikumpulkan dan dicatat oleh {$siteName} serta bagaimana kami menggunakannya.</p>

<h2>1. Persetujuan</h2>
<p>Dengan mengakses dan menggunakan situs web kami, Anda dengan ini menyetujui Kebijakan Privasi kami beserta seluruh syarat dan ketentuannya.</p>

<h2>2. Informasi yang Kami Kumpulkan</h2>
<p>Informasi pribadi yang diminta untuk Anda berikan (seperti nama, alamat email, atau nomor WhatsApp saat menghubungi layanan konsultasi kami) akan dijelaskan tujuannya secara transparan pada saat Anda mengisi formulir kontak atau komunikasi langsung dengan tim {$siteName} di {$city}.</p>

<h2>3. File Log (Log Files)</h2>
<p>{$siteName} mengikuti prosedur standar penggunaan file log sebagaimana layanan hosting dan analitik web pada umumnya. Informasi yang dicatat meliputi alamat protokol internet (IP), jenis peramban (browser), Penyedia Layanan Internet (ISP), cap tanggal dan waktu, halaman rujukan/keluar, serta jumlah klik untuk keperluan analisis tren, pengelolaan situs, dan keamanan sistem.</p>

<h2>4. Cookie dan Web Beacon</h2>
<p>Seperti situs web profesional lainnya, {$siteName} menggunakan <em>cookie</em> untuk menyimpan informasi preferensi pengunjung dan mengoptimalkan pengalaman pengguna berdasarkan jenis perangkat maupun halaman yang diakses.</p>

<h2>5. Google DoubleClick DART Cookie & Mitra Periklanan Google AdSense</h2>
<p>Google merupakan salah satu vendor pihak ketiga di situs kami. Google menggunakan <em>cookie</em>, yang dikenal sebagai <strong>DART cookie</strong>, untuk menayangkan iklan kepada pengunjung situs kami berdasarkan kunjungan mereka ke <strong>{$domain}</strong> maupun situs lain di internet.</p>
<ul>
    <li>Pengunjung dapat memilih untuk menolak penggunaan <em>DART cookie</em> dengan mengunjungi Kebijakan Privasi jaringan iklan dan konten Google di halaman resmi <a href="https://policies.google.com/technologies/ads" target="_blank" rel="noopener noreferrer">Google Ads &amp; Privacy Policies</a>.</li>
    <li>Server iklan atau jaringan iklan pihak ketiga menggunakan teknologi seperti <em>cookie</em>, JavaScript, atau <em>Web Beacon</em> yang dikirim langsung ke peramban pengguna untuk mengukur efektivitas kampanye iklan mereka dan mempersonalisasi konten iklan yang Anda lihat.</li>
    <li>{$siteName} tidak memiliki akses maupun kendali atas <em>cookie</em> yang digunakan oleh pengiklan pihak ketiga tersebut.</li>
</ul>

<h2>6. Hak Perlindungan Data Pengunjung</h2>
<p>Setiap pengunjung berhak meminta informasi mengenai data pribadi yang pernah dikirimkan melalui formulir kontak kami, meminta pembaruan data, atau meminta penghapusan data tersebut dengan menghubungi kami melalui email resmi <strong>{$email}</strong>.</p>

<h2>7. Hubungi Kami</h2>
<p>Apabila Anda memiliki pertanyaan tambahan atau memerlukan informasi lebih lanjut mengenai Kebijakan Privasi kami, silakan hubungi tim redaksi dan manajemen {$siteName} melalui email <strong>{$email}</strong>.</p>
HTML;
    }

    protected function buildDisclaimerHtml(string $siteName, string $domain, string $email, string $date): string
    {
        return <<<HTML
<p><strong>Terakhir diperbarui: {$date}</strong></p>
<p>Seluruh informasi, tutorial pemrograman, panduan teknologi informasi, serta referensi modul ajar yang dipublikasikan di situs web <strong>{$siteName}</strong> (<a href="{$domain}">{$domain}</a>) disusun dengan iktikad baik dan semata-mata untuk tujuan edukasi serta informasi umum.</p>

<h2>1. Akurasi Informasi Teknis</h2>
<p>{$siteName} berupaya menjaga akurasi dan relevansi setiap panduan teknis yang diterbitkan. Namun, perkembangan perangkat lunak, sistem operasi, maupun kebijakan platform pihak ketiga dapat berubah sewaktu-waktu. Segala tindakan yang Anda ambil berdasarkan informasi di situs ini sepenuhnya merupakan tanggung jawab Anda sendiri.</p>

<h2>2. Tautan Eksternal</h2>
<p>Melalui situs web kami, Anda dapat mengunjungi situs eksternal melalui tautan referensi yang kami sediakan. Meskipun kami berupaya hanya menyertakan tautan ke sumber daya yang bermanfaat dan tepercaya, kami tidak memiliki kendali atas perubahan isi maupun kebijakan privasi pada situs eksternal tersebut.</p>

<h2>3. Hak Kekayaan Intelektual</h2>
<p>Artikel, contoh kode sumber tutorial, serta aset grafis berlabel <strong>{$siteName}</strong> dilindungi hak cipta. Anda diperbolehkan membagikan tautan artikel atau mengutip sebagian materi dengan mencantumkan sumber tautan aktif menuju halaman asli di {$domain}.</p>

<h2>4. Kontak Klarifikasi</h2>
<p>Jika Anda menemukan kekeliruan teknis atau ingin mengajukan pertanyaan terkait konten yang dipublikasikan, silakan hubungi kami melalui <strong>{$email}</strong>.</p>
HTML;
    }

    protected function buildTermsHtml(string $siteName, string $domain, string $email, string $city, string $date): string
    {
        return <<<HTML
<p><strong>Terakhir diperbarui: {$date}</strong></p>
<p>Selamat datang di <strong>{$siteName}</strong>. Ketentuan Layanan ini mengatur aturan penggunaan situs web <a href="{$domain}">{$domain}</a> yang dikelola oleh {$siteName} ({$city}).</p>

<h2>1. Penggunaan Konten Situs</h2>
<p>Seluruh materi artikel, panduan pengembangan aplikasi, dan informasi layanan jasa di situs ini disediakan untuk penggunaan informasi pribadi, pembelajaran, dan referensi profesional. Dilarang melakukan penyalinan massal (<em>scraping</em>) atau penerbitan ulang artikel secara utuh tanpa izin tertulis dari pengelola {$siteName}.</p>

<h2>2. Layanan Jasa & Konsultasi</h2>
<p>Informasi mengenai layanan pembuatan perangkat lunak, modul ajar, maupun perbaikan perangkat IT bersifat penawaran informasi. Kesepakatan teknis, biaya, dan jadwal pengerjaan proyek diatur secara terpisah melalui dokumen penawaran resmi antara klien dan {$siteName}.</p>

<h2>3. Perubahan Ketentuan</h2>
<p>{$siteName} berhak memperbarui halaman Ketentuan Layanan ini sewaktu-waktu menyesuaikan perkembangan layanan maupun regulasi yang berlaku. Pertanyaan lebih lanjut dapat dikirimkan ke <strong>{$email}</strong>.</p>
HTML;
    }
}