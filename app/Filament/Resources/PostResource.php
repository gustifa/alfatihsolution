<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PostResource\Pages;
use App\Models\Post;
use Filament\Forms;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use FilamentTiptapEditor\Enums\TiptapOutput;
use FilamentTiptapEditor\TiptapEditor;
use Illuminate\Support\Str;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static ?string $navigationIcon = 'heroicon-o-newspaper';

    protected static ?string $navigationGroup = 'Konten & Etalase Web';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Artikel & Blog';

    protected static ?string $modelLabel = 'Artikel';

    protected static ?string $pluralModelLabel = 'Artikel & Tutorial Blog';

    public static function getNavigationBadge(): ?string
    {
        $publishedCount = static::getModel()::where('status', 'published')->count();

        return $publishedCount > 0 ? (string) $publishedCount : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Hidden::make('author_id')
                    ->default(fn () => auth()->id()),

                Grid::make(3)->schema([
                    // Kolom Kiri: Konten Utama (Lebar 2/3)
                    Section::make('Konten Artikel & Tutorial')
                        ->schema([
                            TextInput::make('title')
                                ->label('Judul Artikel')
                                ->required()
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (string $operation, $state, Forms\Set $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),

                            TextInput::make('slug')
                                ->required()
                                ->unique(ignoreRecord: true),

                            TiptapEditor::make('content')
                                ->label('Isi Artikel')
                                ->profile('default')
                                ->output(TiptapOutput::Html)
                                ->disk('public')
                                ->directory('posts/content-images')
                                ->maxContentWidth('5xl')
                                ->required()
                                ->columnSpanFull(),
                        ])->columnSpan(2),

                    // Kolom Kanan: Pengaturan & SEO (Lebar 1/3)
                    Grid::make(1)->schema([
                        Section::make('Publikasi')
                            ->schema([
                                Select::make('status')
                                    ->options([
                                        'draft' => 'Draft',
                                        'published' => 'Dipublikasikan',
                                        'archived' => 'Diarsipkan',
                                    ])
                                    ->default('draft')
                                    ->native(false)
                                    ->required(),

                                DateTimePicker::make('published_at')
                                    ->label('Tanggal Publikasi'),

                                FileUpload::make('featured_image')
                                    ->label('Gambar Utama (Thumbnail)')
                                    ->image()
                                    ->disk('public')
                                    ->directory('posts/thumbnails'),

                                Select::make('category_id')
                                    ->label('Kategori')
                                    ->relationship('category', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->createOptionForm([
                                        TextInput::make('name')
                                            ->label('Nama Kategori')
                                            ->required()
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),
                                        TextInput::make('slug')
                                            ->required()
                                            ->unique(table: 'categories', column: 'slug'),
                                    ]),

                                Select::make('tags')
                                    ->label('Tag Artikel')
                                    ->multiple()
                                    ->relationship('tags', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->createOptionForm([
                                        TextInput::make('name')
                                            ->label('Nama Tag')
                                            ->required()
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),
                                        TextInput::make('slug')
                                            ->required()
                                            ->unique(table: 'tags', column: 'slug'),
                                    ]),
                            ]),

                        Section::make('Pengaturan SEO')
                            ->schema([
                                TextInput::make('meta_title')
                                    ->label('Meta Title (Opsional)'),
                                Forms\Components\Textarea::make('meta_description')
                                    ->label('Meta Description')
                                    ->rows(3)
                                    ->maxLength(160),
                                TextInput::make('meta_keywords')
                                    ->label('Meta Keywords'),
                            ]),
                    ])->columnSpan(1),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\ImageColumn::make('featured_image')
                    ->label('Thumbnail')
                    ->disk('public')
                    ->rounded(),

                TextColumn::make('title')
                    ->label('Judul Artikel')
                    ->searchable()
                    ->weight('bold')
                    ->wrap(),

                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->sortable()
                    ->badge()
                    ->color('indigo'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->colors([
                        'danger' => 'draft',
                        'success' => 'published',
                        'warning' => 'archived',
                    ]),

                TextColumn::make('author.name')
                    ->label('Penulis')
                    ->toggleable(),

                TextColumn::make('published_at')
                    ->label('Terbit')
                    ->dateTime('d M Y')
                    ->sortable(),

                TextColumn::make('tags.name')
                    ->label('Tag')
                    ->badge()
                    ->separator(', ')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'published' => 'Dipublikasikan',
                        'archived' => 'Diarsipkan',
                    ]),
                Tables\Filters\SelectFilter::make('category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name'),
            ])
            ->actions([
                Tables\Actions\Action::make('preview')
                    ->label('Lihat')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->url(fn (Post $record): string => url('/berita/' . $record->slug))
                    ->openUrlInNewTab()
                    ->visible(fn (Post $record): bool => $record->status === 'published'),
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
            'index' => Pages\ListPosts::route('/'),
            'create' => Pages\CreatePost::route('/create'),
            'edit' => Pages\EditPost::route('/{record}/edit'),
        ];
    }
}