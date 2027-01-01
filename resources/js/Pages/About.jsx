import React from 'react';
import { Head, Link } from '@inertiajs/react';

export default function About({ company }) {
    const companyName = company?.nama_perusahaan || 'Al-Fatih Solution';
    const slogan = company?.slogan || 'Software House & IT Solution';
    const whatsapp = company?.whatsapp_admin || '6285274817886';
    const email = company?.email || 'admin@alfatihsolution.com';
    const address = company?.alamat || 'Bukittinggi, Sumatera Barat, Indonesia';
    const logoUrl = company?.logo ? `/storage/${company.logo}` : '/images/logo.png';

    const structuredData = {
        '@context': 'https://schema.org',
        '@type': 'ProfessionalService',
        name: companyName,
        description:
            'Software House, penyedia modul ajar Kurikulum Merdeka, dan layanan servis perangkat IT terpercaya di Bukittinggi, Sumatera Barat.',
        url: typeof window !== 'undefined' ? window.location.origin : 'https://alfatihsolution.com',
        logo: logoUrl,
        email: email,
        telephone: `+${whatsapp}`,
        address: {
            '@type': 'PostalAddress',
            addressLocality: 'Bukittinggi',
            addressRegion: 'Sumatera Barat',
            addressCountry: 'ID',
        },
    };

    return (
        <>
            <Head>
                <title>{`Tentang Kami - ${companyName} | ${slogan}`}</title>
                <meta
                    name="description"
                    content={`Mengenal lebih dekat ${companyName}, mitra transformasi digital di Bukittinggi yang melayani pembuatan website & aplikasi, penyediaan modul ajar Kurikulum Merdeka, serta servis perangkat IT.`}
                />
                <meta
                    name="keywords"
                    content="Al-Fatih Solution, Software House Bukittinggi, Jasa Pembuatan Website Sumatera Barat, Modul Ajar Kurikulum Merdeka, Servis Komputer Bukittinggi"
                />
                <link rel="canonical" href="https://alfatihsolution.com/tentang-kami" />
                <script type="application/ld+json">{JSON.stringify(structuredData)}</script>
            </Head>

            <div className="min-h-screen bg-slate-50 text-slate-800">
                {/* Hero Header */}
                <section className="bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 text-white py-16 px-4">
                    <div className="max-w-5xl mx-auto text-center">
                        <span className="inline-block px-3.5 py-1 rounded-full text-xs font-semibold bg-indigo-500/20 text-cyan-300 border border-indigo-400/30 mb-4">
                            Profil & Identitas Perusahaan
                        </span>
                        <h1 className="text-3xl md:text-4xl font-extrabold tracking-tight mb-4">
                            Tentang {companyName}
                        </h1>
                        <p className="text-slate-300 max-w-2xl mx-auto text-base md:text-lg leading-relaxed">
                            Mitra digital bagi pelaku UMKM, instansi pendidikan, sekolah, maupun individu dalam
                            menghadirkan solusi teknologi yang efektif, terukur, dan mudah digunakan.
                        </p>
                    </div>
                </section>

                {/* Konten Utama */}
                <main className="max-w-5xl mx-auto px-4 py-12 space-y-12">
                    {/* 1. Ringkasan Profil */}
                    <section className="bg-white rounded-2xl p-6 md:p-8 shadow-sm border border-slate-200/80">
                        <h2 className="text-2xl font-bold text-slate-900 mb-4">
                            Siapa Kami?
                        </h2>
                        <div className="space-y-4 text-slate-600 leading-relaxed">
                            <p>
                                <strong className="text-slate-900">{companyName}</strong> adalah penyedia layanan
                                teknologi informasi dan <em>Software House</em> yang berbasis di{' '}
                                <strong className="text-slate-800">{address}</strong>. Kami hadir sebagai mitra
                                digital bagi pelaku UMKM, sekolah, tenaga pendidik, maupun individu dalam
                                menghadirkan solusi teknologi yang tepat sasaran.
                            </p>
                            <p>
                                Berangkat dari kebutuhan akan transformasi digital yang praktis dan transparan, kami
                                menggabungkan keahlian pengembangan perangkat lunak, penyediaan perangkat ajar berbasis
                                kurikulum, hingga layanan pemeliharaan perangkat keras IT dalam satu ekosistem terpadu.
                            </p>
                        </div>
                    </section>

                    {/* 2. Layanan Utama */}
                    <section>
                        <h2 className="text-2xl font-bold text-slate-900 mb-6">Layanan Utama Kami</h2>
                        <div className="grid md:grid-cols-3 gap-6">
                            <div className="bg-white rounded-2xl p-6 shadow-sm border border-slate-200/80">
                                <div className="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-xl mb-4">
                                    💻
                                </div>
                                <h3 className="text-lg font-bold text-slate-900 mb-2">
                                    Pengembangan Web & Aplikasi
                                </h3>
                                <p className="text-sm text-slate-600 leading-relaxed">
                                    Perancangan website profil perusahaan, portal sekolah, sistem informasi manajemen,
                                    aplikasi kasir (POS), hingga sistem presensi digital berbasis web.
                                </p>
                            </div>

                            <div className="bg-white rounded-2xl p-6 shadow-sm border border-slate-200/80">
                                <div className="w-11 h-11 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center font-bold text-xl mb-4">
                                    📚
                                </div>
                                <h3 className="text-lg font-bold text-slate-900 mb-2">
                                    Perangkat & Modul Ajar
                                </h3>
                                <p className="text-sm text-slate-600 leading-relaxed">
                                    Penyediaan modul ajar terstruktur sesuai Kurikulum Merdeka, Lembar Kerja Peserta
                                    Didik (LKPD), serta <em>source code</em> edukatif untuk mendukung pembelajaran IT.
                                </p>
                            </div>

                            <div className="bg-white rounded-2xl p-6 shadow-sm border border-slate-200/80">
                                <div className="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-xl mb-4">
                                    🛠️
                                </div>
                                <h3 className="text-lg font-bold text-slate-900 mb-2">
                                    Servis & Pemeliharaan IT
                                </h3>
                                <p className="text-sm text-slate-600 leading-relaxed">
                                    Diagnosa dan perbaikan komputer, laptop, maupun PC All-in-One secara profesional
                                    dengan sistem pelacakan status tiket servis secara <em>real-time</em>.
                                </p>
                            </div>
                        </div>
                    </section>

                    {/* 3. Filosofi Logo */}
                    <section className="bg-white rounded-2xl p-6 md:p-8 shadow-sm border border-slate-200/80">
                        <div className="grid md:grid-cols-12 gap-8 items-center">
                            <div className="md:col-span-4 flex flex-col items-center justify-center bg-slate-50 rounded-2xl p-6 border border-slate-200/60">
                                <img
                                    src={logoUrl}
                                    alt={`Logo Resmi ${companyName}`}
                                    className="w-40 h-40 object-contain mb-3"
                                />
                                <span className="text-xs font-semibold text-slate-500">
                                    Identitas Visual Resmi {companyName}
                                </span>
                            </div>

                            <div className="md:col-span-8 space-y-4">
                                <h2 className="text-2xl font-bold text-slate-900">
                                    Filosofi Logo {companyName}
                                </h2>
                                <p className="text-sm text-slate-600 leading-relaxed">
                                    Identitas visual kami dirancang dengan pendekatan modern dan minimalis agar
                                    mencerminkan ketepatan solusi teknologi serta profesionalisme kerja:
                                </p>
                                <ul className="space-y-3 text-sm text-slate-600">
                                    <li className="flex gap-3">
                                        <span className="text-indigo-600 font-bold">•</span>
                                        <span>
                                            <strong className="text-slate-900">Monogram Geometris Huruf &ldquo;A&rdquo;:</strong>{' '}
                                            Melambangkan fondasi awal (<em>Al-Fatih</em> yang bermakna pembuka jalan
                                            atau perintis) serta struktur arsitektur sistem yang presisi dan bertumbuh.
                                        </span>
                                    </li>
                                    <li className="flex gap-3">
                                        <span className="text-cyan-600 font-bold">•</span>
                                        <span>
                                            <strong className="text-slate-900">Palet Warna Biru Royal & Cyan Cerah:</strong>{' '}
                                            Biru royal menggambarkan kepercayaan, stabilitas, dan keandalan teknis,
                                            sedangkan aksen cyan cerah melambangkan kreativitas dan kecepatan adaptasi
                                            teknologi.
                                        </span>
                                    </li>
                                    <li className="flex gap-3">
                                        <span className="text-slate-800 font-bold">•</span>
                                        <span>
                                            <strong className="text-slate-900">Tipografi Modern Berdaya Kontras Tinggi:</strong>{' '}
                                            Memastikan identitas brand tetap jelas dan mudah dibaca di berbagai media,
                                            mulai dari dokumen resmi, antarmuka aplikasi, hingga <em>favicon</em> browser.
                                        </span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </section>

                    {/* 4. Komitmen & Nilai Kerja */}
                    <section className="bg-indigo-50/70 rounded-2xl p-6 md:p-8 border border-indigo-100">
                        <h2 className="text-2xl font-bold text-slate-900 mb-4">Komitmen & Nilai Kerja Kami</h2>
                        <div className="grid md:grid-cols-3 gap-6 text-sm text-slate-700">
                            <div>
                                <h3 className="font-bold text-indigo-950 mb-1">1. Solusi Tepat Guna</h3>
                                <p className="leading-relaxed">
                                    Setiap sistem dan layanan dirancang menyesuaikan kebutuhan nyata pengguna di
                                    lapangan, bukan sekadar fitur yang rumit.
                                </p>
                            </div>
                            <div>
                                <h3 className="font-bold text-indigo-950 mb-1">2. Transparansi Layanan</h3>
                                <p className="leading-relaxed">
                                    Mulai dari konsultasi awal hingga pemantauan progres perbaikan perangkat melalui
                                    tiket servis digital, klien selalu mendapatkan informasi yang jelas.
                                </p>
                            </div>
                            <div>
                                <h3 className="font-bold text-indigo-950 mb-1">3. Edukasi & Berbagi Wawasan</h3>
                                <p className="leading-relaxed">
                                    Melalui kanal blog dan tutorial, kami berkomitmen membagikan panduan praktis seputar
                                    pemrograman, perangkat ajar, dan perawatan IT.
                                </p>
                            </div>
                        </div>

                        <div className="mt-8 pt-6 border-t border-indigo-200/60 flex flex-wrap items-center justify-between gap-4">
                            <div className="text-sm text-slate-600">
                                Punya pertanyaan atau ingin berkonsultasi proyek? Hubungi kami di{' '}
                                <strong className="text-slate-900">{email}</strong>
                            </div>
                            <div className="flex gap-3">
                                <Link
                                    href="/"
                                    className="px-4 py-2 rounded-xl text-sm font-semibold bg-white text-slate-700 border border-slate-300 hover:bg-slate-50 transition"
                                >
                                    Kembali ke Beranda
                                </Link>
                                <a
                                    href={`https://wa.me/${whatsapp}`}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="px-4 py-2 rounded-xl text-sm font-semibold bg-indigo-600 text-white hover:bg-indigo-700 transition"
                                >
                                    Hubungi via WhatsApp
                                </a>
                            </div>
                        </div>
                    </section>
                </main>
            </div>
        </>
    );
}