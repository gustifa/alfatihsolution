<x-filament-widgets::widget>
    <div
        x-data="{
            time: '',
            date: '',
            updateClock() {
                const now = new Date();
                this.date = now.toLocaleDateString('id-ID', {
                    weekday: 'long',
                    day: '2-digit',
                    month: 'long',
                    year: 'numeric'
                });
                this.time = now.toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit'
                }).replace(/\./g, ':') + ' WIB';
            }
        }"
        x-init="updateClock(); setInterval(() => updateClock(), 1000)"
        style="background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 52%, #1d4ed8 100%);"
        class="relative overflow-hidden rounded-2xl p-6 sm:p-8 text-white shadow-lg border border-indigo-900/50"
    >
        {{-- Dekorasi Cahaya Halus --}}
        <div style="background: rgba(59, 130, 246, 0.22);" class="absolute -right-16 -top-16 w-64 h-64 rounded-full blur-3xl pointer-events-none"></div>
        <div style="background: rgba(129, 140, 248, 0.16);" class="absolute right-40 -bottom-20 w-56 h-56 rounded-full blur-2xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            {{-- Kiri: Identitas, Sapaan & Pintasan Cepat --}}
            <div class="space-y-3">
                <div style="background: rgba(255, 255, 255, 0.12); border: 1px solid rgba(255, 255, 255, 0.18);" class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-semibold tracking-wide text-blue-100">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>{{ $company->nama_perusahaan ?? 'Al-Fatih Solution' }}</span>
                    <span>•</span>
                    <span>Panel Kendali Admin & Konten SEO</span>
                </div>

                <div>
                    <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white">
                        Selamat Datang, {{ ucwords($user->name ?? 'Administrator') }} 👋
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-200 mt-1">
                        Kelola artikel tutorial AdSense, pesanan konsultasi klien, tracking servis, dan katalog produk IT dalam satu dasbor.
                    </p>
                </div>

                {{-- 4 Tombol Pintasan Cepat (Quick Actions) --}}
                <div class="pt-2 flex flex-wrap items-center gap-2.5">
                    <a href="{{ url('/admin/posts/create') }}"
                       style="background: rgba(255, 255, 255, 0.12); border: 1px solid rgba(255, 255, 255, 0.2);"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl hover:opacity-90 text-xs font-semibold text-white transition">
                        <x-heroicon-o-pencil-square class="w-4 h-4 text-amber-300" />
                        <span>Tulis Artikel Baru</span>
                    </a>

                    <a href="{{ url('/admin/consultation-orders') }}"
                       style="background: rgba(255, 255, 255, 0.12); border: 1px solid rgba(255, 255, 255, 0.2);"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl hover:opacity-90 text-xs font-semibold text-white transition">
                        <x-heroicon-o-chat-bubble-left-right class="w-4 h-4 text-sky-300" />
                        <span>Order Konsultasi</span>
                    </a>

                    <a href="{{ url('/admin/service-tickets') }}"
                       style="background: rgba(255, 255, 255, 0.12); border: 1px solid rgba(255, 255, 255, 0.2);"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl hover:opacity-90 text-xs font-semibold text-white transition">
                        <x-heroicon-o-wrench-screwdriver class="w-4 h-4 text-emerald-300" />
                        <span>Tiket Servis IT</span>
                    </a>

                    <a href="{{ url('/admin/company-profiles') }}"
                       style="background: rgba(255, 255, 255, 0.12); border: 1px solid rgba(255, 255, 255, 0.2);"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl hover:opacity-90 text-xs font-semibold text-white transition">
                        <x-heroicon-o-building-office-2 class="w-4 h-4 text-indigo-300" />
                        <span>Profil & Logo Web</span>
                    </a>
                </div>
            </div>

            {{-- Kanan: Widget Jam & Status Operasional Live --}}
            <div style="background: rgba(255, 255, 255, 0.12); border: 1px solid rgba(255, 255, 255, 0.2);" class="shrink-0 backdrop-blur-md rounded-2xl p-4 sm:min-w-[260px] flex flex-col justify-center gap-2">
                <div class="text-xs font-semibold text-slate-100 flex items-center justify-between gap-3">
                    <span x-text="date"></span>
                    <span x-text="time" class="font-mono font-bold text-amber-300"></span>
                </div>
                <div style="background: rgba(16, 185, 129, 0.22); border: 1px solid rgba(52, 211, 153, 0.4);" class="px-3 py-1.5 rounded-lg text-emerald-200 text-[11px] font-bold text-center">
                    Sistem Online • Siap Melayani Klien
                </div>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>