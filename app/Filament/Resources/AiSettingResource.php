<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AiSettingResource\Pages;
use App\Models\AiSetting;
use App\Services\AiArticleGeneratorService;
use Exception;
use Filament\Forms;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AiSettingResource extends Resource
{
    protected static ?string $model = AiSetting::class;

    protected static ?string $navigationIcon = 'heroicon-o-cpu-chip';

    protected static ?string $navigationGroup = 'Konten & Etalase Web';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Pengaturan API AI';

    protected static ?string $modelLabel = 'API AI';

    protected static ?string $pluralModelLabel = 'Kumpulan API AI';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Konfigurasi Penyedia API AI')
                    ->description('Masukkan API Key lalu klik "Deteksi & Pilih Model Terbaik" agar sistem mengambil seluruh model yang tersedia dan mencocokkan yang paling sesuai.')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Label / Nama Koneksi')
                            ->placeholder('Contoh: Gemini Gratis Utama')
                            ->required()
                            ->maxLength(100),

                        Forms\Components\Select::make('provider')
                            ->label('Penyedia AI (Provider)')
                            ->options([
                                'gemini' => 'Google Gemini (Direkomendasikan - Ada Free Tier)',
                                'groq' => 'Groq Cloud (Llama 3 / Qwen - Sangat Cepat & Gratis)',
                                'openrouter' => 'OpenRouter (Multi-Model)',
                                'openai' => 'OpenAI (ChatGPT / GPT-4o)',
                            ])
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set, ?string $state) {
                                $defaultModels = [
                                    'gemini' => 'gemini-2.5-flash',
                                    'groq' => 'llama-3.3-70b-versatile',
                                    'openrouter' => 'google/gemini-2.0-flash-001',
                                    'openai' => 'gpt-4o-mini',
                                ];
                                $set('detected_models', []);
                                $set('model', $defaultModels[$state] ?? '');
                            }),

                        Forms\Components\TextInput::make('api_key')
                            ->label('API Key')
                            ->password()
                            ->revealable()
                            ->required()
                            ->live(onBlur: true)
                            ->helperText('API Key disimpan dalam format terenkripsi di database.')
                            ->suffixAction(
                                Action::make('detect_models')
                                    ->label('Deteksi Model')
                                    ->icon('heroicon-o-magnifying-glass-circle')
                                    ->color('primary')
                                    ->action(function (Get $get, Set $set) {
                                        $provider = $get('provider');
                                        $apiKey = $get('api_key');

                                        if (! $provider || ! $apiKey) {
                                            Notification::make()
                                                ->title('Lengkapi Provider & API Key')
                                                ->body('Pilih Penyedia AI dan isi API Key terlebih dahulu sebelum mendeteksi model.')
                                                ->warning()
                                                ->send();

                                            return;
                                        }

                                        try {
                                            $result = app(AiArticleGeneratorService::class)->fetchAndRankModels($provider, $apiKey);

                                            $set('detected_models', $result['models']);
                                            $set('model', $result['recommended']);

                                            Notification::make()
                                                ->title('Berhasil Mendeteksi ' . count($result['models']) . ' Model!')
                                                ->body("Model paling sesuai otomatis dipilih: {$result['recommended']}")
                                                ->success()
                                                ->send();
                                        } catch (Exception $e) {
                                            Notification::make()
                                                ->title('Gagal Mendeteksi Model')
                                                ->body($e->getMessage())
                                                ->danger()
                                                ->send();
                                        }
                                    })
                            ),

                        Forms\Components\Hidden::make('detected_models')
                            ->default([])
                            ->dehydrated(false),

                        Forms\Components\Select::make('model')
                            ->label('Model AI (Otomatis Dicocokkan / Bisa Dipilih Manual)')
                            ->searchable()
                            ->allowHtml(false)
                            ->options(function (Get $get, ?AiSetting $record) {
                                $detected = $get('detected_models');
                                if (is_array($detected) && count($detected) > 0) {
                                    return $detected;
                                }

                                // Fallback daftar bawaan jika tombol Deteksi Model belum diklik
                                $defaults = match ($get('provider')) {
                                    'gemini' => [
                                        'gemini-2.5-flash' => 'gemini-2.5-flash ⭐ (Paling Sesuai)',
                                        'gemini-2.5-pro' => 'gemini-2.5-pro',
                                        'gemini-2.0-flash' => 'gemini-2.0-flash',
                                    ],
                                    'groq' => [
                                        'llama-3.3-70b-versatile' => 'llama-3.3-70b-versatile ⭐ (Paling Sesuai)',
                                        'llama-3.1-8b-instant' => 'llama-3.1-8b-instant',
                                        'mixtral-8x7b-32768' => 'mixtral-8x7b-32768',
                                    ],
                                    'openrouter' => [
                                        'google/gemini-2.0-flash-001' => 'google/gemini-2.0-flash-001 ⭐ (Paling Sesuai)',
                                        'meta-llama/llama-3.3-70b-instruct' => 'meta-llama/llama-3.3-70b-instruct',
                                    ],
                                    'openai' => [
                                        'gpt-4o-mini' => 'gpt-4o-mini ⭐ (Paling Sesuai)',
                                        'gpt-4o' => 'gpt-4o',
                                    ],
                                    default => [],
                                };

                                if ($record?->model && ! isset($defaults[$record->model])) {
                                    $defaults[$record->model] = $record->model;
                                }

                                return $defaults;
                            })
                            ->required()
                            ->helperText('Klik ikon kaca pembesar "Deteksi Model" di kolom API Key untuk menarik semua model live dari akun Anda.'),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktifkan API Ini')
                            ->default(true),

                        Forms\Components\Toggle::make('is_default')
                            ->label('Jadikan API Utama (Default)')
                            ->helperText('Otomatis dipilih pertama kali saat membuat draf artikel.'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Koneksi')
                    ->searchable()
                    ->weight('bold'),
                Tables\Columns\BadgeColumn::make('provider')
                    ->label('Provider')
                    ->colors([
                        'primary' => 'gemini',
                        'success' => 'groq',
                        'warning' => 'openrouter',
                        'info' => 'openai',
                    ])
                    ->formatStateUsing(fn (string $state): string => strtoupper($state)),
                Tables\Columns\TextColumn::make('model')
                    ->label('Model')
                    ->fontFamily('mono')
                    ->size('xs'),
                Tables\Columns\IconColumn::make('is_default')
                    ->label('Utama')
                    ->boolean(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('Aktif'),
            ])
            ->actions([
                Tables\Actions\Action::make('auto_match_model')
                    ->label('Cocokkan Model')
                    ->icon('heroicon-o-sparkles')
                    ->color('warning')
                    ->action(function (AiSetting $record) {
                        try {
                            $result = app(AiArticleGeneratorService::class)->fetchAndRankModels($record->provider, $record->api_key);
                            $record->update(['model' => $result['recommended']]);

                            Notification::make()
                                ->title('Model Berhasil Dicocokkan!')
                                ->body('Ditemukan ' . count($result['models']) . " model aktif. Dipilih yang paling sesuai: {$result['recommended']}")
                                ->success()
                                ->send();
                        } catch (Exception $e) {
                            Notification::make()
                                ->title('Gagal Mencocokkan Model')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Tables\Actions\Action::make('test_connection')
                    ->label('Tes API')
                    ->icon('heroicon-o-bolt')
                    ->color('info')
                    ->action(function (AiSetting $record) {
                        try {
                            $reply = app(AiArticleGeneratorService::class)->testConnection($record);
                            Notification::make()
                                ->title('Koneksi Berhasil!')
                                ->body($reply)
                                ->success()
                                ->send();
                        } catch (Exception $e) {
                            Notification::make()
                                ->title('Koneksi Gagal')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAiSettings::route('/'),
            'create' => Pages\CreateAiSetting::route('/create'),
            'edit' => Pages\EditAiSetting::route('/{record}/edit'),
        ];
    }
}