<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ConsultationOrderResource\Pages;
use App\Models\ConsultationOrder;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ConsultationOrderResource extends Resource
{
    protected static ?string $model = ConsultationOrder::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationGroup = 'Layanan & Klien';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Order Konsultasi';

    protected static ?string $modelLabel = 'Order Konsultasi';

    protected static ?string $pluralModelLabel = 'Order Konsultasi';

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Detail Permintaan Konsultasi Klien')
                    ->schema([
                        Forms\Components\TextInput::make('nama_klien')
                            ->label('Nama Klien / Instansi')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('no_whatsapp')
                            ->label('Nomor WhatsApp')
                            ->tel()
                            ->required()
                            ->maxLength(25),

                        Forms\Components\Select::make('service_id')
                            ->label('Layanan yang Diminati')
                            ->relationship('service', 'nama_layanan')
                            ->searchable()
                            ->preload(),

                        Forms\Components\Select::make('status')
                            ->label('Status Tindak Lanjut')
                            ->options([
                                'baru' => 'Baru Masuk',
                                'diproses' => 'Sedang Diproses / Diskusi',
                                'deal' => 'Deal / Dikerjakan',
                                'selesai' => 'Selesai',
                                'batal' => 'Dibatalkan',
                            ])
                            ->default('baru')
                            ->native(false),

                        Forms\Components\Textarea::make('catatan_kebutuhan')
                            ->label('Catatan Kebutuhan Proyek')
                            ->rows(4)
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tanggal Masuk')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('nama_klien')
                    ->label('Nama Klien')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('no_whatsapp')
                    ->label('No. WhatsApp')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Nomor WhatsApp disalin!'),

                Tables\Columns\TextColumn::make('service.nama_layanan')
                    ->label('Layanan')
                    ->badge()
                    ->color('indigo')
                    ->placeholder('Konsultasi Umum'),

                Tables\Columns\TextColumn::make('catatan_kebutuhan')
                    ->label('Catatan Kebutuhan')
                    ->limit(45)
                    ->tooltip(fn ($record) => $record->catatan_kebutuhan),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->default('baru')
                    ->colors([
                        'info' => 'baru',
                        'warning' => 'diproses',
                        'primary' => 'deal',
                        'success' => 'selesai',
                        'danger' => 'batal',
                    ]),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('service_id')
                    ->label('Filter Layanan')
                    ->relationship('service', 'nama_layanan'),
            ])
            ->actions([
                Tables\Actions\Action::make('chat_wa')
                    ->label('Chat WA')
                    ->icon('heroicon-o-chat-bubble-oval-left-ellipsis')
                    ->color('success')
                    ->url(function (ConsultationOrder $record): string {
                        $wa = preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $record->no_whatsapp));
                        $pesan = urlencode("Halo {$record->nama_klien}, kami dari Al-Fatih Solution menindaklanjuti permintaan konsultasi Anda.");
                        return "https://wa.me/{$wa}?text={$pesan}";
                    })
                    ->openUrlInNewTab(),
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
            'index' => Pages\ListConsultationOrders::route('/'),
            'create' => Pages\CreateConsultationOrder::route('/create'),
            'edit' => Pages\EditConsultationOrder::route('/{record}/edit'),
        ];
    }
}