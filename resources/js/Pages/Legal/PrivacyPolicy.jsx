import React from 'react';
import Navbar from '@/Components/Navbar';
import Footer from '@/Components/Footer';

export default function PrivacyPolicy() {
    return (
        <div className="min-h-screen flex flex-col bg-gray-50 text-gray-800">
            <Navbar />
            <main className="flex-grow max-w-4xl mx-auto px-4 py-12">
                <h1 className="text-3xl font-bold mb-6">Kebijakan Privasi (Privacy Policy)</h1>
                <div className="bg-white p-6 md:p-8 rounded-xl shadow-sm space-y-4 leading-relaxed">
                    <p>Di <strong>Al-Fatih Solution</strong>, privasi pengunjung adalah prioritas utama kami. Dokumen Kebijakan Privasi ini berisi jenis informasi yang dikumpulkan dan dicatat oleh website kami serta bagaimana kami menggunakannya.</p>
                    
                    <h2 className="text-xl font-semibold pt-2">1. File Log (Log Files)</h2>
                    <p>Al-Fatih Solution mengikuti prosedur standar menggunakan file log. Informasi yang dicatat meliputi alamat IP, jenis browser, Penyedia Layanan Internet (ISP), cap tanggal dan waktu, halaman rujukan/keluar, dan jumlah klik untuk menganalisis tren dan mengelola situs.</p>

                    <h2 className="text-xl font-semibold pt-2">2. Cookie dan Google AdSense</h2>
                    <p>Google adalah salah satu vendor pihak ketiga di situs kami. Google menggunakan cookie (termasuk cookie DART) untuk menayangkan iklan kepada pengunjung berdasarkan kunjungan mereka ke situs kami dan situs lainnya di internet. Pengunjung dapat menolak penggunaan cookie DART dengan mengunjungi Kebijakan Privasi jaringan iklan dan konten Google.</p>

                    <h2 className="text-xl font-semibold pt-2">3. Persetujuan</h2>
                    <p>Dengan menggunakan situs web kami, Anda dengan ini menyetujui Kebijakan Privasi kami dan menyetujui syarat dan ketentuannya.</p>
                </div>
            </main>
            <Footer />
        </div>
    );
}