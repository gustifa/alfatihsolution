import React from 'react';
import Navbar from '@/Components/Navbar';
import Footer from '@/Components/Footer';

export default function Terms() {
    return (
        <div className="min-h-screen flex flex-col bg-gray-50 text-gray-800">
            <Navbar />
            <main className="flex-grow max-w-4xl mx-auto px-4 py-12">
                <h1 className="text-3xl font-bold mb-6 text-slate-900">Syarat & Ketentuan (Terms of Service)</h1>
                <div className="bg-white p-6 md:p-8 rounded-xl shadow-sm space-y-4 leading-relaxed text-gray-700">
                    <p>Selamat datang di <strong>Al-Fatih Solution</strong>. Dengan mengakses website ini, Anda dianggap telah membaca, memahami, dan menyetujui syarat dan ketentuan penggunaan berikut:</p>
                    <h2 className="text-xl font-semibold text-slate-900 pt-2">1. Hak Kekayaan Intelektual</h2>
                    <p>Kecuali dinyatakan lain, Al-Fatih Solution memegang hak kekayaan intelektual atas seluruh materi artikel, modul ajar, desain, dan kode sumber produk digital yang dipublikasikan di situs ini. Dilarang memperjualbelikan ulang produk berbayar tanpa izin tertulis.</p>
                    <h2 className="text-xl font-semibold text-slate-900 pt-2">2. Layanan Jasa & Servis IT</h2>
                    <p>Estimasi biaya dan waktu pengerjaan pengembangan aplikasi maupun perbaikan perangkat keras ditentukan berdasarkan hasil diagnosa teknis dan kesepakatan bersama melalui sistem tiket servis atau pesanan konsultasi.</p>
                </div>
            </main>
            <Footer />
        </div>
    );
}