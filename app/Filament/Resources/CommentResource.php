<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CommentResource\Pages;
use App\Models\Comment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class CommentResource extends Resource
{
    protected static ?string $model = Comment::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationGroup = 'Konten & Etalase Web';

    protected static ?string $modelLabel = 'Komentar';

    protected static ?string $pluralModelLabel = 'Moderasi Komentar';

    public static function getNavigationBadge(): ?string
    {
        try {
            $count = static::getModel()::query()
                ->where('status', 'pending')
                ->count();

            return $count > 0 ? (string) $count : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('post_id')
                    ->label('Artikel')
                    ->relationship('post', 'title')
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\Select::make('user_id')
                    ->label('Pengguna')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\Select::make('parent_id')
                    ->label('Balasan Komentar')
                    ->relationship('parent', 'id')
                    ->searchable()
                    ->nullable(),
                Forms\Components\Select::make('status')
                    ->label('Status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                    ])
                    ->default('pending')
                    ->live()
                    ->required(),
                Forms\Components\TextInput::make('rejection_reason')
                    ->label('Alasan Penolakan')
                    ->maxLength(255)
                    ->visible(fn (Get $get): bool => $get('status') === 'rejected'),
                Forms\Components\Textarea::make('body')
                    ->label('Isi Komentar')
                    ->rows(4)
                    ->required()
                    ->columnSpanFull(),
                Forms\Components\Placeholder::make('moderation_audit')
                    ->label('Audit Moderasi')
                    ->content(function (?Comment $record): string {
                        if (! $record) {
                            return 'Belum ada riwayat moderasi.';
                        }

                        $approver = $record->approver?->name ?? '-';
                        $approvedAt = $record->approved_at?->format('d M Y H:i') ?? '-';
                        $reports = (int) ($record->reports_count ?? 0);
                        $flaggedAt = $record->flagged_at?->format('d M Y H:i') ?? '-';

                        return "Disetujui oleh: {$approver} ({$approvedAt}) • Laporan: {$reports} (Terakhir: {$flaggedAt})";
                    })
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('post.title')
                    ->label('Artikel')
                    ->searchable()
                    ->sortable()
                    ->limit(35),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Pengirim')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('body')
                    ->label('Komentar')
                    ->limit(60)
                    ->wrap()
                    ->searchable(),
                Tables\Columns\TextColumn::make('parent_id')
                    ->label('Parent')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        default => 'Pending',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    })
                    ->searchable(),
                Tables\Columns\TextColumn::make('reports_count')
                    ->label('Laporan')
                    ->numeric()
                    ->sortable()
                    ->badge()
                    ->color(fn (?int $state): string => ($state ?? 0) > 0 ? 'danger' : 'gray')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('rejection_reason')
                    ->label('Alasan Tolak')
                    ->limit(35)
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('approver.name')
                    ->label('Moderator')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('approved_at')
                    ->label('Disetujui Pada')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dikirim')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                    ]),
                Tables\Filters\Filter::make('reported')
                    ->label('Dilaporkan Pembaca')
                    ->query(fn ($query) => $query->where('reports_count', '>', 0)),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->label('Setujui')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Comment $record): bool => ($record->status ?? 'pending') !== 'approved')
                    ->action(function (Comment $record): void {
                        $record->update([
                            'status' => 'approved',
                            'approved_by' => auth()->id(),
                            'approved_at' => now(),
                            'rejection_reason' => null,
                        ]);

                        Notification::make()->title('Komentar disetujui')->success()->send();
                    }),
                Tables\Actions\Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Comment $record): bool => ($record->status ?? 'pending') !== 'rejected')
                    ->form([
                        Forms\Components\TextInput::make('rejection_reason')
                            ->label('Alasan Penolakan (opsional)')
                            ->maxLength(255),
                    ])
                    ->action(function (Comment $record, array $data): void {
                        $record->update([
                            'status' => 'rejected',
                            'rejection_reason' => filled($data['rejection_reason'] ?? null)
                                ? trim((string) $data['rejection_reason'])
                                : null,
                        ]);

                        Notification::make()->title('Komentar ditolak')->warning()->send();
                    }),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('approveSelected')
                        ->label('Setujui Terpilih')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(function (Collection $records): void {
                            $moderatorId = auth()->id();
                            $now = now();

                            $records->each(function (Comment $record) use ($moderatorId, $now): void {
                                $record->update([
                                    'status' => 'approved',
                                    'approved_by' => $moderatorId,
                                    'approved_at' => $now,
                                    'rejection_reason' => null,
                                ]);
                            });

                            Notification::make()->title('Komentar terpilih disetujui')->success()->send();
                        }),
                    Tables\Actions\BulkAction::make('rejectSelected')
                        ->label('Tolak Terpilih')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->form([
                            Forms\Components\TextInput::make('rejection_reason')
                                ->label('Alasan Penolakan (opsional)')
                                ->maxLength(255),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $reason = filled($data['rejection_reason'] ?? null)
                                ? trim((string) $data['rejection_reason'])
                                : null;

                            $records->each(function (Comment $record) use ($reason): void {
                                $record->update([
                                    'status' => 'rejected',
                                    'rejection_reason' => $reason,
                                ]);
                            });

                            Notification::make()->title('Komentar terpilih ditolak')->warning()->send();
                        }),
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
            'index' => Pages\ListComments::route('/'),
            'create' => Pages\CreateComment::route('/create'),
            'edit' => Pages\EditComment::route('/{record}/edit'),
        ];
    }
}