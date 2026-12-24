<?php

namespace App\Filament\Widgets;

use App\Models\Post;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class TopEngagedPostsTable extends BaseWidget
{
    protected static ?string $heading = 'Artikel dengan Engagement Tertinggi';

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                fn (): Builder => Post::query()
                    ->with(['category:id,name,slug'])
                    ->withCount([
                        'bookmarks',
                        'comments as approved_comments_count' => fn (Builder $query) => $query->where('status', 'approved'),
                    ])
                    ->where('status', 'published')
                    ->orderByDesc('views_count')
                    ->orderByDesc('bookmarks_count')
                    ->orderByDesc('likes_count')
            )
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Judul Artikel')
                    ->searchable()
                    ->limit(55)
                    ->wrap(),

                Tables\Columns\TextColumn::make('category.name')
                    ->label('Kategori')
                    ->badge()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('views_count')
                    ->label('Views')
                    ->numeric()
                    ->sortable(),

                Tables\Columns\TextColumn::make('likes_count')
                    ->label('Suka')
                    ->numeric()
                    ->sortable(),

                Tables\Columns\TextColumn::make('bookmarks_count')
                    ->label('Disimpan')
                    ->numeric()
                    ->sortable(),

                Tables\Columns\TextColumn::make('approved_comments_count')
                    ->label('Komentar')
                    ->numeric()
                    ->sortable(),

                Tables\Columns\TextColumn::make('published_at')
                    ->label('Terbit')
                    ->date('d M Y')
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('lihat')
                    ->label('Lihat')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Post $record): string => url('/berita/' . ($record->slug ?: $record->id)))
                    ->openUrlInNewTab(),
            ])
            ->defaultPaginationPageOption(5);
    }
}