import React from 'react';
import Navbar from '@/Components/Navbar';
import Footer from '@/Components/Footer';

export default function Disclaimer() {
    return (
        <div className="min-h-screen flex flex-col bg-gray-50 text-gray-800">
            <Navbar />
            <main className="flex-grow max-w-4xl mx-auto px-4 py-12">
                <h1 className="text-3xl font-bold mb-6 text-slate-900">Disclaimer (Sanggahan)</h1>
                <div className="bg-white p-6 md:p-8 rounded-xl shadow-sm space-y-4 leading-relaxed text-gray-700">
                    <p>Seluruh informasi, tutorial pemrograman, perangkat ajar, dan panduan perbaikan perangkat keras yang diterbitkan di website <strong>Al-Fatih Solution</strong> disajikan dengan itikad baik dan hanya untuk tujuan informasi serta edukasi umum.</p>
                    <h2 className="text-xl font-semibold text-slate-900 pt-2">1. Batasan Tanggung Jawab Teknis</h2>
                    <p>Al-Fatih Solution tidak memberikan jaminan mutlak atas kelengkapan, keandalan, dan keakuratan informasi ini. Segala tindakan yang Anda lakukan berdasarkan tutorial teknis maupun panduan servis perangkat keras di website ini sepenuhnya merupakan tanggung jawab Anda sendiri. Kami tidak bertanggung jawab atas kerugian atau kerusakan perangkat akibat kesalahan eksekusi mandiri.</p>
                    <h2 className="text-xl font-semibold text-slate-900 pt-2">2. Tautan Eksternal</h2>
                    <p>Melalui website kami, Anda dapat mengunjungi situs web eksternal melalui hyperlink. Meskipun kami berupaya hanya menyediakan tautan berkualitas dan etis, kami tidak memiliki kendali atas isi dan perubahan kebijakan pada situs pihak ketiga tersebut.</p>
                </div>
            </main>
            <Footer />
        </div>
    );
}