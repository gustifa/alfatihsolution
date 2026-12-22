<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CompanyProfileResource\Pages;
use App\Models\CompanyProfile;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CompanyProfileResource extends Resource
{
    protected static ?string $model = CompanyProfile::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'Konten & Etalase Web';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Profil Perusahaan';

    protected static ?string $modelLabel = 'Profil Perusahaan';

    protected static ?string $pluralModelLabel = 'Profil Perusahaan';

    // Karena profil perusahaan bersifat tunggal (1 record), sembunyikan tombol Create jika sudah ada data
    public static function canCreate(): bool
    {
        return static::getModel()::count() === 0;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Identitas & Branding Website')
                    ->description('Pengaturan nama, slogan, logo header, dan favicon tab browser.')
                    ->schema([
                        Forms\Components\TextInput::make('nama_perusahaan')
                            ->label('Nama Perusahaan')
                            ->required()
                            ->maxLength(255)
                            ->default('Al-Fatih Solution'),
                        Forms\Components\TextInput::make('slogan')
                            ->label('Slogan / Tagline Singkat')
                            ->maxLength(255)
                            ->default('Software House & IT Solution'),
                        Forms\Components\FileUpload::make('logo')
                            ->label('Logo Perusahaan')
                            ->image()
                            ->disk('public')
                            ->directory('company')
                            ->imageEditor()
                            ->imageResizeMode('contain')
                            ->imageResizeTargetWidth('512')
                            ->imageResizeTargetHeight('512')
                            ->imageResizeUpscale(false)
                            ->maxSize(10240)
                            ->helperText('Otomatis dikompres ke ukuran optimal 512x512px (mendukung PNG transparan, maks file mentah 10MB).'),
                        Forms\Components\FileUpload::make('favicon')
                            ->label('Favicon Tab Browser')
                            ->image()
                            ->disk('public')
                            ->directory('company')
                            ->imageResizeMode('contain')
                            ->imageResizeTargetWidth('128')
                            ->imageResizeTargetHeight('128')
                            ->imageResizeUpscale(false)
                            ->maxSize(5120)
                            ->helperText('Otomatis dikompres ke ukuran ikon tab 128x128px (Format PNG/ICO).'),
                    ])->columns(2),

                Forms\Components\Section::make('Kontak & Alamat Resmi')
                    ->description('Ditampilkan di bagian Footer, halaman Kontak, dan tombol WhatsApp.')
                    ->schema([
                        Forms\Components\TextInput::make('telepon')
                            ->label('Nomor Telepon')
                            ->tel()
                            ->maxLength(30),
                        Forms\Components\TextInput::make('whatsapp_admin')
                            ->label('Nomor WhatsApp Admin (Awali 62)')
                            ->placeholder('6285274817886')
                            ->maxLength(25),
                        Forms\Components\TextInput::make('email')
                            ->label('Email Resmi')
                            ->email()
                            ->maxLength(100)
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('alamat')
                            ->label('Alamat Lengkap')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('Konten Banner Utama (Hero Section)')
                    ->schema([
                        Forms\Components\TextInput::make('hero_tagline')
                            ->label('Hero Tagline')
                            ->maxLength(255)
                            ->default('Solusi Pembuatan Web, Aplikasi, Modul Ajar & Servis IT'),
                        Forms\Components\TextInput::make('hero_title')
                            ->label('Judul Utama (Hero Title)')
                            ->maxLength(255)
                            ->default('Tingkatkan Produktivitas Digital & Kebutuhan Teknologi Anda'),
                        Forms\Components\Textarea::make('hero_subtitle')
                            ->label('Subjudul / Deskripsi Singkat')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('logo')
                    ->label('Logo')
                    ->disk('public')
                    ->circular(),
                Tables\Columns\TextColumn::make('nama_perusahaan')
                    ->label('Nama Perusahaan')
                    ->searchable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('slogan')
                    ->searchable(),
                Tables\Columns\TextColumn::make('whatsapp_admin')
                    ->label('WhatsApp')
                    ->searchable(),
                Tables\Columns\TextColumn::make('email')
                    ->searchable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCompanyProfiles::route('/'),
            'create' => Pages\CreateCompanyProfile::route('/create'),
            'edit' => Pages\EditCompanyProfile::route('/{record}/edit'),
        ];
    }
}