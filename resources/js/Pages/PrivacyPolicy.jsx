import React from 'react';
import { Head, Link } from '@inertiajs/react';

export default function PrivacyPolicy({ company }) {
    const companyName = company?.nama_perusahaan || 'Al-Fatih Solution';
    const email = company?.email || 'admin@alfatihsolution.com';
    const address = company?.alamat || 'Bukittinggi, Sumatera Barat, Indonesia';

    return (
        <>
            <Head>
                <title>{`Kebijakan Privasi (Privacy Policy) - ${companyName}`}</title>
                <meta
                    name="description"
                    content={`Kebijakan Privasi resmi ${companyName} mengenai pengelolaan data pengunjung, formulir layanan, penggunaan cookie, serta layanan periklanan Google AdSense.`}
                />
                <link rel="canonical" href="https://alfatihsolution.com/kebijakan-privasi" />
            </Head>

            <div className="min-h-screen bg-slate-50 text-slate-800 py-12 px-4">
                <article className="max-w-4xl mx-auto bg-white rounded-2xl p-6 md:p-10 shadow-sm border border-slate-200/80 space-y-6 leading-relaxed text-slate-600">
                    <header className="border-b border-slate-200 pb-6">
                        <span className="inline-block px-3 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 mb-3">
                            Dokumen Legal & Transparansi Data
                        </span>
                        <h1 className="text-3xl font-extrabold text-slate-900">
                            Kebijakan Privasi (Privacy Policy)
                        </h1>
                        <p className="text-sm text-slate-500 mt-2">
                            Terakhir diperbarui: 22 Desember 2026 • Berlaku untuk situs{' '}
                            <strong className="text-slate-700">alfatihsolution.com</strong>
                        </p>
                    </header>

                    <section className="space-y-3">
                        <p>
                            Di <strong className="text-slate-900">{companyName}</strong>, privasi setiap pengunjung
                            dan klien merupakan prioritas utama kami. Dokumen Kebijakan Privasi ini menjelaskan jenis
                            informasi yang dikumpulkan dan dicatat oleh situs web kami serta bagaimana kami
                            menggunakannya.
                        </p>
                        <p>
                            Dengan mengakses dan menggunakan situs web kami, Anda menyetujui ketentuan yang tercantum
                            dalam Kebijakan Privasi ini.
                        </p>
                    </section>

                    <section className="space-y-2">
                        <h2 className="text-xl font-bold text-slate-900">1. Informasi yang Kami Kumpulkan</h2>
                        <p>
                            Kami hanya mengumpulkan informasi pribadi yang Anda berikan secara sukarela saat
                            menggunakan fitur layanan pada situs kami, antara lain:
                        </p>
                        <ul className="list-disc pl-6 space-y-1.5">
                            <li>
                                <strong>Formulir Konsultasi & Pemesanan Proyek:</strong> Nama lengkap, nama
                                instansi/perusahaan, alamat email, nomor WhatsApp, serta rincian kebutuhan proyek.
                            </li>
                            <li>
                                <strong>Layanan Tiket Servis Perangkat IT:</strong> Nama pemilik perangkat, nomor
                                kontak yang dapat dihubungi, jenis perangkat, serta deskripsi keluhan teknis guna
                                keperluan diagnosa dan pelacakan status servis.
                            </li>
                            <li>
                                <strong>Pengunduhan Modul & Produk Digital:</strong> Data dasar yang diperlukan untuk
                                distribusi tautan materi atau verifikasi pemesanan.
                            </li>
                        </ul>
                    </section>

                    <section className="space-y-2">
                        <h2 className="text-xl font-bold text-slate-900">2. Penggunaan Informasi</h2>
                        <p>Informasi yang kami kumpulkan digunakan secara terbatas untuk:</p>
                        <ul className="list-disc pl-6 space-y-1.5">
                            <li>Menyediakan, mengoperasikan, dan memelihara layanan situs web kami.</li>
                            <li>Menindaklanjuti permintaan konsultasi proyek maupun progres tiket servis perangkat.</li>
                            <li>Meningkatkan kualitas konten artikel edukasi, modul ajar, dan pengalaman pengguna.</li>
                            <li>Mencegah aktivitas penipuan, spam, atau penyalahgunaan sistem.</li>
                        </ul>
                    </section>

                    <section className="space-y-2">
                        <h2 className="text-xl font-bold text-slate-900">3. File Log (Log Files)</h2>
                        <p>
                            Seperti situs web profesional pada umumnya, <strong>{companyName}</strong> menggunakan
                            prosedur standar file log untuk mencatat aktivitas pengunjung saat mengakses halaman.
                            Informasi yang dicatat meliputi alamat protokol internet (IP), jenis peramban (browser),
                            Penyedia Layanan Internet (ISP), cap tanggal dan waktu, serta halaman rujukan/keluar. Data
                            ini tidak tertaut dengan informasi identitas pribadi apa pun dan semata-mata digunakan
                            untuk analisis tren serta pengelolaan kinerja server.
                        </p>
                    </section>

                    <section className="space-y-2">
                        <h2 className="text-xl font-bold text-slate-900">4. Cookie dan Web Beacon</h2>
                        <p>
                            Situs web ini menggunakan <em>cookie</em> untuk menyimpan preferensi pengunjung dan
                            mengoptimalkan pengalaman membaca halaman berdasarkan jenis peramban atau informasi lain
                            yang dikirimkan pengunjung. Anda dapat memilih untuk menonaktifkan <em>cookie</em> melalui
                            pengaturan individual pada peramban web Anda.
                        </p>
                    </section>

                    <section className="space-y-2 bg-slate-50 p-5 rounded-xl border border-slate-200">
                        <h2 className="text-xl font-bold text-slate-900">
                            5. Mitra Periklanan & Kebijakan Google AdSense
                        </h2>
                        <p>
                            Google merupakan salah satu vendor pihak ketiga di situs kami yang menggunakan{' '}
                            <em>cookie</em> (dikenal sebagai <strong>Cookie DART</strong>) untuk menayangkan iklan
                            kepada pengunjung situs berdasarkan kunjungan mereka ke{' '}
                            <strong>alfatihsolution.com</strong> maupun situs lain di internet.
                        </p>
                        <p>
                            Pengunjung dapat memilih untuk menolak penggunaan <em>Cookie DART</em> dengan mengunjungi
                            Kebijakan Privasi jaringan iklan dan konten Google di tautan resmi berikut:{' '}
                            <a
                                href="https://policies.google.com/technologies/ads"
                                target="_blank"
                                rel="noopener noreferrer"
                                className="text-indigo-600 font-semibold underline hover:text-indigo-800"
                            >
                                https://policies.google.com/technologies/ads
                            </a>
                            .
                        </p>
                        <p>
                            Server iklan pihak ketiga menggunakan teknologi seperti <em>cookie</em>, JavaScript, atau{' '}
                            <em>Web Beacon</em> pada iklan dan tautan masing-masing yang muncul di situs kami.{' '}
                            <strong>{companyName}</strong> tidak memiliki akses maupun kendali atas <em>cookie</em>{' '}
                            yang digunakan oleh pengiklan pihak ketiga tersebut.
                        </p>
                    </section>

                    <section className="space-y-2">
                        <h2 className="text-xl font-bold text-slate-900">6. Perlindungan Privasi Anak</h2>
                        <p>
                            Kami tidak secara sengaja mengumpulkan Informasi Identitas Pribadi apa pun dari anak-anak
                            di bawah usia 13 tahun. Jika Anda meyakini bahwa anak Anda memberikan informasi semacam itu
                            di situs web kami, segera hubungi kami agar kami dapat menghapus informasi tersebut dari
                            catatan kami.
                        </p>
                    </section>

                    <section className="space-y-2">
                        <h2 className="text-xl font-bold text-slate-900">7. Hubungi Kami</h2>
                        <p>
                            Apabila Anda memiliki pertanyaan atau memerlukan informasi lebih lanjut mengenai Kebijakan
                            Privasi kami, silakan hubungi kami melalui:
                        </p>
                        <ul className="list-none space-y-1 text-sm text-slate-700 bg-indigo-50/60 p-4 rounded-xl border border-indigo-100">
                            <li>
                                <strong>Nama Usaha:</strong> {companyName}
                            </li>
                            <li>
                                <strong>Email Resmi:</strong> {email}
                            </li>
                            <li>
                                <strong>Alamat:</strong> {address}
                            </li>
                        </ul>
                    </section>

                    <footer className="pt-6 border-t border-slate-200 flex items-center justify-between text-sm">
                        <Link href="/" className="text-indigo-600 font-semibold hover:underline">
                            ← Kembali ke Beranda
                        </Link>
                        <Link href="/tentang-kami" className="text-slate-600 hover:text-indigo-600">
                            Lihat Tentang Kami →
                        </Link>
                    </footer>
                </article>
            </div>
        </>
    );
}