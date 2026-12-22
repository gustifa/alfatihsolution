@php
    $company = \App\Models\CompanyProfile::first();
    $logoUrl = $company?->logo ? asset('storage/' . $company->logo) : null;
    $namaBrand = $company?->nama_perusahaan ?? 'ALFATIH SOLUTION';
@endphp

<div style="display: flex; align-items: center; gap: 10px; max-width: 185px; overflow: hidden;">
    @if ($logoUrl)
        <img src="{{ $logoUrl }}"
             alt="Logo {{ $namaBrand }}"
             style="width: 32px; height: 32px; border-radius: 8px; object-fit: contain; background: #ffffff; padding: 2px; border: 1px solid #e2e8f0; flex-shrink: 0;">
    @else
        <div style="width: 32px; height: 32px; border-radius: 8px; background: linear-gradient(135deg, #2563eb, #4f46e5); color: #ffffff; font-weight: 800; font-size: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            {{ strtoupper(substr($namaBrand, 0, 2)) }}
        </div>
    @endif

    <div style="display: flex; flex-direction: column; justify-content: center; min-width: 0; line-height: 1.2;">
        <span style="font-size: 13px; font-weight: 800; color: #0f172a; letter-spacing: -0.01em; text-transform: uppercase; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
            {{ $namaBrand }}
        </span>
        <span style="font-size: 10.5px; font-weight: 600; color: #4f46e5; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
            Admin Panel
        </span>
    </div>
</div>