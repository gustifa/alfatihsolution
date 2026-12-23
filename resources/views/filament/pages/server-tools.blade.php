<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section
            heading="Kontrol Maintenance & File Cleaner"
            description="Eksekusi perintah whitelist Artisan/NPM dan penghapusan file terbatas pada direktori yang aman."
        >
            {{ $this->form }}
        </x-filament::section>

        <x-filament::section
            heading="Terminal Output"
            description="Hasil eksekusi perintah terakhir (tersimpan di state halaman aktif)."
            x-data="{
                copied: false,
                copyOutput() {
                    const text = this.$refs.terminalOutput?.innerText ?? '';
                    if (!text) return;
                    navigator.clipboard?.writeText(text);
                    this.copied = true;
                    setTimeout(() => this.copied = false, 2000);
                }
            }"
        >
            <x-slot name="headerEnd">
                <div class="flex items-center gap-2">
                    <span
                        @class([
                            'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold',
                            'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' => $this->lastCommandOk && filled($this->consoleOutput),
                            'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300' => ! $this->lastCommandOk && filled($this->consoleOutput),
                            'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' => blank($this->consoleOutput),
                        ])
                    >
                        @if (blank($this->consoleOutput))
                            Idle
                        @elseif ($this->lastCommandOk)
                            Sukses
                        @else
                            Gagal
                        @endif
                    </span>

                    @if (filled($this->consoleOutput))
                        <x-filament::button
                            size="xs"
                            color="gray"
                            type="button"
                            x-on:click="copyOutput()"
                        >
                            <span x-show="!copied">Salin</span>
                            <span x-show="copied" x-cloak>Tersalin</span>
                        </x-filament::button>

                        <x-filament::button
                            size="xs"
                            color="gray"
                            type="button"
                            wire:click="$set('consoleOutput', '')"
                        >
                            Bersihkan
                        </x-filament::button>
                    @endif
                </div>
            </x-slot>

            <div class="rounded-xl bg-slate-950 text-slate-100 border border-slate-800 p-4 overflow-x-auto">
                <pre
                    x-ref="terminalOutput"
                    class="text-xs leading-relaxed font-mono whitespace-pre-wrap break-words"
                >{{ $this->consoleOutput !== '' ? $this->consoleOutput : '$ Menunggu perintah dijalankan...' }}</pre>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>