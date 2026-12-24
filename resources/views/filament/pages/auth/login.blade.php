<x-filament-panels::page.simple>
    <x-filament-panels::form wire:submit="authenticate">
        {{ $this->form }}

        <x-filament-panels::form.actions
            :actions="$this->getCachedFormActions()"
            :full-width="$this->hasFullWidthFormActions()"
        />
    </x-filament-panels::form>

    <div class="mt-5 space-y-3">
        {{-- Divider "atau" --}}
        <div class="relative flex items-center py-1">
            <div class="flex-grow border-t border-slate-200"></div>
            <span class="mx-3 text-[11px] font-medium uppercase tracking-wider text-slate-400">
                atau
            </span>
            <div class="flex-grow border-t border-slate-200"></div>
        </div>

        {{-- Tombol Login dengan Google --}}
        <a
            href="{{ \Illuminate\Support\Facades\Route::has('auth.google.redirect') ? route('auth.google.redirect') : url('/auth/google/redirect') }}"
            style="display:flex; align-items:center; justify-content:center; width:100%; padding:0.625rem 1rem; border-radius:0.5rem; border:1px solid #cbd5e1; background:#ffffff; color:#1e293b; font-size:0.875rem; font-weight:600; text-decoration:none; box-shadow:0 1px 2px rgba(15,23,42,0.05);"
            class="transition hover:bg-slate-50"
        >
            <svg style="width:16px; height:16px; margin-right:10px; flex-shrink:0;" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.51h6.47c-.29 1.5-1.14 2.77-2.4 3.62v3.01h3.88c2.27-2.09 3.54-5.17 3.54-8.48z"/>
                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.01c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.26v3.1C3.23 21.31 7.31 24 12 24z"/>
                <path fill="#FBBC05" d="M5.28 14.28c-.24-.72-.38-1.49-.38-2.28s.14-1.56.38-2.28V6.62H1.26A11.98 11.98 0 0 0 0 12c0 1.94.46 3.77 1.26 5.38l4.02-3.1z"/>
                <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.23 2.69 1.26 6.62l4.02 3.1c.95-2.85 3.6-4.97 6.72-4.97z"/>
            </svg>
            <span>Login dengan Google</span>
        </a>

        {{-- Kembali ke Home --}}
        <div class="pt-1 text-center">
            <a
                href="{{ url('/') }}"
                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium text-slate-500 transition hover:bg-slate-100 hover:text-indigo-600"
            >
                <x-heroicon-m-arrow-left class="h-3.5 w-3.5" />
                <span>Kembali ke Beranda</span>
            </a>
        </div>
    </div>
</x-filament-panels::page.simple>