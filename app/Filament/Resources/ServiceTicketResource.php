<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ServiceTicketResource\Pages;
use App\Models\ServiceTicket;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Table;

class ServiceTicketResource extends Resource
{
    protected static ?string $model = ServiceTicket::class;

    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?string $navigationGroup = 'Layanan & Klien';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Tiket Servis';

    protected static ?string $modelLabel = 'Tiket Servis';

    protected static ?string $pluralModelLabel = 'Tiket Servis';

    public static function getNavigationBadge(): ?string
    {
        $activeCount = static::getModel()::whereNotIn('status_servis', ['selesai', 'batal_tidak_bisa'])->count();

        return $activeCount > 0 ? (string) $activeCount : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        $hitungTotal = function (Forms\Get $get, Forms\Set $set) {
            $sparepart = (float) ($get('biaya_sparepart') ?? 0);
            $jasa = (float) ($get('biaya_jasa') ?? 0);
            $set('total_biaya', $sparepart + $jasa);
        };

        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Tiket & Pelanggan')
                    ->schema([
                        Forms\Components\TextInput::make('no_tiket')
                            ->label('Nomor Tiket')
                            ->default('SRV-' . date('Ymd') . '-' . rand(100, 999))
                            ->required()
                            ->unique(ignoreRecord: true),

                        Forms\Components\Select::make('teknisi_id')
                            ->relationship('teknisi', 'name')
                            ->searchable()
                            ->preload()
                            ->label('Teknisi Penanggung Jawab'),

                        Forms\Components\TextInput::make('nama_pelanggan')
                            ->label('Nama Pelanggan')
                            ->required(),

                        Forms\Components\TextInput::make('no_whatsapp')
                            ->label('Nomor WhatsApp')
                            ->tel()
                            ->required(),
                    ])->columns(2),

                Forms\Components\Section::make('Kondisi & Keluhan Perangkat')
                    ->schema([
                        Forms\Components\TextInput::make('nama_perangkat')
                            ->label('Nama / Tipe Perangkat')
                            ->placeholder('Laptop Acer Nitro 5')
                            ->required(),

                        Forms\Components\TextInput::make('nomor_seri')
                            ->label('Nomor Seri (S/N)')
                            ->placeholder('Opsional'),

                        Forms\Components\TextInput::make('kelengkapan')
                            ->label('Kelengkapan')
                            ->placeholder('Unit, Charger, Mouse'),

                        Forms\Components\Textarea::make('keluhan_kerusakan')
                            ->label('Keluhan Kerusakan')
                            ->required()
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('hasil_diagnosa')
                            ->label('Hasil Diagnosa Teknisi')
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('tindakan_perbaikan')
                            ->label('Tindakan Perbaikan')
                            ->columnSpanFull(),
                    ])->columns(3),

                Forms\Components\Section::make('Status & Biaya')
                    ->schema([
                        Forms\Components\Select::make('status_servis')
                            ->label('Status Servis')
                            ->options([
                                'diterima' => 'Diterima',
                                'pemeriksaan' => 'Pemeriksaan',
                                'menunggu_sparepart' => 'Menunggu Sparepart',
                                'pengerjaan' => 'Pengerjaan',
                                'siap_diambil' => 'Siap Diambil',
                                'selesai' => 'Selesai',
                                'batal_tidak_bisa' => 'Tidak Bisa Diperbaiki / Batal',
                            ])
                            ->default('diterima')
                            ->native(false)
                            ->required(),

                        Forms\Components\Select::make('status_pembayaran')
                            ->label('Status Pembayaran')
                            ->options([
                                'belum_bayar' => 'Belum Bayar',
                                'dp' => 'DP / Uang Muka',
                                'lunas' => 'Lunas',
                            ])
                            ->default('belum_bayar')
                            ->native(false)
                            ->required(),

                        Forms\Components\TextInput::make('biaya_sparepart')
                            ->label('Biaya Sparepart')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated($hitungTotal),

                        Forms\Components\TextInput::make('biaya_jasa')
                            ->label('Biaya Jasa')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated($hitungTotal),

                        Forms\Components\TextInput::make('total_biaya')
                            ->label('Total Biaya')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->helperText('Otomatis dihitung dari sparepart + jasa (bisa disesuaikan manual)'),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('no_tiket')
                    ->label('No. Tiket')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('nama_pelanggan')
                    ->label('Pelanggan')
                    ->searchable(),

                Tables\Columns\TextColumn::make('nama_perangkat')
                    ->label('Perangkat')
                    ->limit(22),

                Tables\Columns\TextColumn::make('status_servis')
                    ->label('Status Servis')
                    ->badge()
                    ->colors([
                        'warning' => ['diterima', 'menunggu_sparepart'],
                        'info' => ['pemeriksaan', 'pengerjaan'],
                        'primary' => 'siap_diambil',
                        'success' => 'selesai',
                        'danger' => 'batal_tidak_bisa',
                    ]),

                Tables\Columns\TextColumn::make('status_pembayaran')
                    ->label('Pembayaran')
                    ->badge()
                    ->colors([
                        'danger' => 'belum_bayar',
                        'warning' => 'dp',
                        'success' => 'lunas',
                    ]),

                Tables\Columns\TextColumn::make('total_biaya')
                    ->label('Total Biaya')
                    ->money('IDR'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tanggal Masuk')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status_servis')
                    ->label('Status Servis')
                    ->options([
                        'diterima' => 'Diterima',
                        'pemeriksaan' => 'Pemeriksaan',
                        'menunggu_sparepart' => 'Menunggu Sparepart',
                        'pengerjaan' => 'Pengerjaan',
                        'siap_diambil' => 'Siap Diambil',
                        'selesai' => 'Selesai',
                        'batal_tidak_bisa' => 'Tidak Bisa Diperbaiki / Batal',
                    ]),
            ])
            ->actions([
                Action::make('whatsapp')
                    ->label('Info WA')
                    ->icon('heroicon-o-chat-bubble-oval-left-ellipsis')
                    ->color('success')
                    ->url(function (ServiceTicket $record): string {
                        $wa = preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $record->no_whatsapp));
                        $statusLabel = ucwords(str_replace('_', ' ', $record->status_servis));
                        $biaya = number_format((float) $record->total_biaya, 0, ',', '.');
                        $pesan = urlencode(
                            "Halo {$record->nama_pelanggan}, informasi servis perangkat *{$record->nama_perangkat}* (No. Tiket: *{$record->no_tiket}*):\n" .
                            "• Status: *{$statusLabel}*\n" .
                            "• Total Biaya: *Rp {$biaya}*\n\n" .
                            "Cek detail progres kapan saja melalui tombol *Lacak Servis* di website Al-Fatih Solution."
                        );
                        return "https://wa.me/{$wa}?text={$pesan}";
                    })
                    ->openUrlInNewTab(),

                Action::make('print')
                    ->label('Print')
                    ->icon('heroicon-o-printer')
                    ->color('info')
                    ->url(fn (ServiceTicket $record): string => route('service-tickets.print', $record))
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
            'index' => Pages\ListServiceTickets::route('/'),
            'create' => Pages\CreateServiceTicket::route('/create'),
            'edit' => Pages\EditServiceTicket::route('/{record}/edit'),
        ];
    }
}