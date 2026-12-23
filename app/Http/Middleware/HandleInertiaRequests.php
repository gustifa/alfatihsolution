<?php

namespace App\Http\Middleware;

use App\Models\CompanyProfile;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $company = CompanyProfile::first();
        $user = $request->user();

        $profilData = $company ? [
            'nama' => $company->nama_perusahaan,
            'slogan' => $company->slogan,
            'logo' => $company->logo ? asset('storage/' . $company->logo) : null,
            'favicon' => $company->favicon ? asset('storage/' . $company->favicon) : null,
            'alamat' => $company->alamat,
            'telepon' => $company->telepon,
            'email' => $company->email,
            'hero_tagline' => $company->hero_tagline,
            'hero_title' => $company->hero_title,
            'hero_subtitle' => $company->hero_subtitle,
            'whatsapp_admin' => $company->whatsapp_admin ?: ($company->telepon ? preg_replace('/[^0-9]/', '', $company->telepon) : '6285274817886'),
        ] : [
            'nama' => 'Al-Fatih Solution',
            'slogan' => 'Software House & IT Solution',
            'logo' => null,
            'favicon' => null,
            'alamat' => 'Bukittinggi, Sumatera Barat, Indonesia',
            'telepon' => '0852-7481-7886',
            'email' => 'fauzangustifa@gmail.com',
            'hero_tagline' => 'Solusi Pembuatan Web, Aplikasi, Modul Ajar & Servis IT',
            'hero_title' => 'Tingkatkan Produktivitas Digital & Kebutuhan Teknologi Anda',
            'hero_subtitle' => '',
            'whatsapp_admin' => '6285274817886',
        ];

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar' => $user->avatar,
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            // Variabel global profil Al-Fatih Solution untuk semua komponen React
            'profil' => $profilData,
        ];
    }
}