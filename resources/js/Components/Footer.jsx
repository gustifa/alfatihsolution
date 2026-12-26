import React from 'react';
import { Link, usePage } from '@inertiajs/react';

export default function Footer() {
    const { profil, pengaturanWeb } = usePage().props;

    const namaPerusahaan = profil?.nama || pengaturanWeb?.nama_perusahaan || 'Al-Fatih Solution';
    const deskripsi =
        profil?.hero_subtitle ||
        profil?.slogan ||
        'Software House & IT Solution — Solusi Pembuatan Web, Aplikasi, Modul Ajar & Servis IT Profesional.';
    const alamat = profil?.alamat || pengaturanWeb?.alamat || 'Bukittinggi, Sumatera Barat, Indonesia';
    const telepon = profil?.telepon || pengaturanWeb?.telepon || '0852-7481-7886';
    const email = profil?.email || pengaturanWeb?.email || 'fauzangustifa@gmail.com';
    const whatsapp = String(profil?.whatsapp_admin || '6285274817886').replace(/[^0-9]/g, '');

    const navigasiUtama = [
        { nama: 'Beranda', url: '/' },
        { nama: 'Tentang Kami', url: '/tentang-kami' },
        { nama: 'Blog & Tutorial', url: '/berita' },
        { nama: 'Layanan Kami', url: '/#layanan' },
        { nama: 'Produk & Modul Ajar', url: '/#modul' },
        { nama: 'Portofolio', url: '/#portofolio' },
    ];

    const halamanLegal = [
        { nama: 'Tentang Kami (About Us)', url: '/tentang-kami' },
        { nama: 'Kebijakan Privasi (Privacy Policy)', url: '/privacy-policy' },
        { nama: 'Sanggahan (Disclaimer)', url: '/disclaimer' },
        { nama: 'Syarat & Ketentuan (Terms)', url: '/terms' },
        { nama: 'Sitemap XML', url: '/sitemap.xml', external: true },
    ];

    return (
        <footer className="bg-slate-900 text-slate-300 pt-14 pb-8 border-t-4 border-blue-600 mt-16">
            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                {/* Kolom 1: Identitas Brand */}
                <div>
                    <h4 className="text-white text-xl font-bold mb-4 tracking-tight">
                        {namaPerusahaan}
                    </h4>
                    <p className="text-sm text-slate-400 leading-relaxed mb-4">
                        {deskripsi}
                    </p>
                    <a
                        href={`https://wa.me/${whatsapp}`}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex items-center gap-2 text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white px-4 py-2 rounded-lg transition-colors"
                    >
                        <span aria-hidden="true">💬</span>
                        <span>Konsultasi via WhatsApp</span>
                    </a>
                </div>

                {/* Kolom 2: Navigasi & Konten */}
                <div>
                    <h4 className="text-white text-base font-semibold uppercase tracking-wider mb-4">
                        Navigasi
                    </h4>
                    <ul className="space-y-2.5 text-sm">
                        {navigasiUtama.map((item, index) => (
                            <li key={index}>
                                {item.url.includes('#') ? (
                                    <a
                                        href={item.url}
                                        className="text-slate-400 hover:text-blue-400 transition-colors"
                                    >
                                        {item.nama}
                                    </a>
                                ) : (
                                    <Link
                                        href={item.url}
                                        className="text-slate-400 hover:text-blue-400 transition-colors"
                                    >
                                        {item.nama}
                                    </Link>
                                )}
                            </li>
                        ))}
                    </ul>
                </div>

                {/* Kolom 3: Legalitas & Informasi AdSense */}
                <div>
                    <h4 className="text-white text-base font-semibold uppercase tracking-wider mb-4">
                        Informasi &amp; Legal
                    </h4>
                    <ul className="space-y-2.5 text-sm">
                        {halamanLegal.map((item, index) => (
                            <li key={index}>
                                {item.external ? (
                                    <a
                                        href={item.url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="text-slate-400 hover:text-blue-400 transition-colors"
                                    >
                                        {item.nama}
                                    </a>
                                ) : (
                                    <Link
                                        href={item.url}
                                        className="text-slate-400 hover:text-blue-400 transition-colors"
                                    >
                                        {item.nama}
                                    </Link>
                                )}
                            </li>
                        ))}
                    </ul>
                </div>

                {/* Kolom 4: Kontak Resmi */}
                <div>
                    <h4 className="text-white text-base font-semibold uppercase tracking-wider mb-4">
                        Hubungi Kami
                    </h4>
                    <ul className="space-y-3 text-sm text-slate-400">
                        <li className="flex items-start gap-2.5">
                            <span aria-hidden="true">📍</span>
                            <span>{alamat}</span>
                        </li>
                        <li className="flex items-center gap-2.5">
                            <span aria-hidden="true">📞</span>
                            <span>{telepon}</span>
                        </li>
                        <li className="flex items-center gap-2.5">
                            <span aria-hidden="true">✉️</span>
                            <a href={`mailto:${email}`} className="hover:text-blue-400 transition-colors">
                                {email}
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            {/* Copyright & Tautan Wajib AdSense */}
            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-12 pt-6 border-t border-slate-800 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs text-slate-500">
                <p>&copy; {new Date().getFullYear()} {namaPerusahaan}. All rights reserved.</p>
                <div className="flex flex-wrap justify-center gap-3 sm:gap-4">
                    <Link href="/tentang-kami" className="hover:text-slate-300">Tentang Kami</Link>
                    <span aria-hidden="true">•</span>
                    <Link href="/privacy-policy" className="hover:text-slate-300">Privacy Policy</Link>
                    <span aria-hidden="true">•</span>
                    <Link href="/disclaimer" className="hover:text-slate-300">Disclaimer</Link>
                    <span aria-hidden="true">•</span>
                    <Link href="/terms" className="hover:text-slate-300">Terms of Service</Link>
                </div>
            </div>
        </footer>
    );
}