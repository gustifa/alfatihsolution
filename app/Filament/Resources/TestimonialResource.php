<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TestimonialResource\Pages;
use App\Models\Testimonial;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TestimonialResource extends Resource
{
    protected static ?string $model = Testimonial::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static ?string $navigationGroup = 'Layanan & Klien';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Testimoni Klien';

    protected static ?string $modelLabel = 'Testimoni Klien';

    protected static ?string $pluralModelLabel = 'Testimoni Klien';

    public static function getNavigationBadge(): ?string
    {
        $publishedCount = static::getModel()::where('is_published', true)->count();

        return $publishedCount > 0 ? (string) $publishedCount : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Identitas Klien & Layanan')
                ->schema([
                    Forms\Components\Select::make('service_id')
                        ->relationship('service', 'nama_layanan')
                        ->label('Terkait Layanan')
                        ->searchable()
                        ->preload(),

                    Forms\Components\Select::make('rating')
                        ->label('Penilaian (Rating)')
                        ->options([
                            1 => '⭐ (1)',
                            2 => '⭐⭐ (2)',
                            3 => '⭐⭐⭐ (3)',
                            4 => '⭐⭐⭐⭐ (4)',
                            5 => '⭐⭐⭐⭐⭐ (5)',
                        ])
                        ->default(5)
                        ->native(false)
                        ->required(),

                    Forms\Components\TextInput::make('nama_klien')
                        ->label('Nama Klien')
                        ->required()
                        ->maxLength(255),

                    Forms\Components\TextInput::make('perusahaan_instansi')
                        ->label('Instansi / Sekolah / Usaha')
                        ->maxLength(255),

                    Forms\Components\TextInput::make('jabatan')
                        ->label('Jabatan')
                        ->placeholder('Kepala Lab / Guru / Direktur')
                        ->maxLength(255),

                    Forms\Components\FileUpload::make('foto_avatar')
                        ->label('Foto Profil / Avatar')
                        ->image()
                        ->directory('testimonials')
                        ->avatar(),
                ])->columns(2),

            Forms\Components\Section::make('Ulasan & Pengaturan Tampil')
                ->schema([
                    Forms\Components\Textarea::make('pesan_testimoni')
                        ->label('Isi Pesan Testimoni')
                        ->rows(4)
                        ->required()
                        ->columnSpanFull(),

                    Forms\Components\Toggle::make('is_featured')
                        ->label('Tampilkan di Beranda Utama')
                        ->default(false),

                    Forms\Components\Toggle::make('is_published')
                        ->label('Publikasikan')
                        ->default(true),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\ImageColumn::make('foto_avatar')
                    ->label('Avatar')
                    ->circular(),

                Tables\Columns\TextColumn::make('nama_klien')
                    ->label('Nama Klien')
                    ->description(fn (Testimonial $record): ?string => trim(($record->jabatan ? $record->jabatan . ' - ' : '') . ($record->perusahaan_instansi ?? ''), ' -') ?: null)
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('service.nama_layanan')
                    ->label('Layanan')
                    ->badge()
                    ->color('indigo')
                    ->placeholder('Umum'),

                Tables\Columns\TextColumn::make('rating')
                    ->label('Rating')
                    ->formatStateUsing(fn ($state) => str_repeat('⭐', (int) $state)),

                Tables\Columns\ToggleColumn::make('is_featured')
                    ->label('Beranda'),

                Tables\Columns\ToggleColumn::make('is_published')
                    ->label('Publik'),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_published')
                    ->label('Status Publikasi'),
                Tables\Filters\TernaryFilter::make('is_featured')
                    ->label('Featured di Beranda'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTestimonials::route('/'),
            'create' => Pages\CreateTestimonial::route('/create'),
            'edit' => Pages\EditTestimonial::route('/{record}/edit'),
        ];
    }
}