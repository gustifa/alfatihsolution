@php
    $company = \App\Models\CompanyProfile::first();
    $logoUrl = $company?->logo ? asset('storage/' . $company->logo) : null;
    $namaBrand = $company?->nama_perusahaan ?? 'ALFATIH SOLUTION';
@endphp

<div class="flex items-center gap-2.5 h-full">
    @if ($logoUrl)
        <img src="{{ $logoUrl }}"
             alt="Logo {{ $namaBrand }}"
             style="width: 30px; height: 30px;"
             class="rounded-lg object-contain bg-white p-0.5 border border-slate-200 shrink-0">
    @else
        <div style="width: 30px; height: 30px; background: linear-gradient(135deg, #2563eb, #4f46e5);"
             class="rounded-lg text-white font-extrabold text-[11px] flex items-center justify-center shrink-0">
            {{ strtoupper(substr($namaBrand, 0, 2)) }}
        </div>
    @endif
    <div class="flex flex-col justify-center leading-none">
        <span class="font-extrabold text-xs tracking-tight text-slate-900 uppercase">
            {{ $namaBrand }}
        </span>
        <span class="text-[10px] font-semibold text-indigo-600 mt-0.5">
            Admin Panel
        </span>
    </div>
</div>