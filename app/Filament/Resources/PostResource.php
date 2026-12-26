<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PostResource\Pages;
use App\Models\AiSetting;
use App\Models\Post;
use App\Services\AdsenseHumanizerService;
use App\Services\AdsenseLegalPageGeneratorService;
use App\Services\AiArticleGeneratorService;
use App\Services\InternalLinkSuggesterService;
use App\Services\PostImageGeneratorService;
use Exception;
use Filament\Forms\Components\Actions;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use FilamentTiptapEditor\Enums\TiptapOutput;
use FilamentTiptapEditor\TiptapEditor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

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

                // Blok Aksi AI, Gambar, AdSense & Preview (Ringkas & Bisa Dilipat)
                Section::make('Asisten AI & Pratinjau')
                    ->description('Opsional: buat draf, gambar, optimasi AdSense, atau pratinjau artikel.')
                    ->icon('heroicon-o-sparkles')
                    ->collapsible()
                    ->collapsed()
                    ->compact()
                    ->schema([
                        Actions::make([
                            Action::make('generate_ai_draft')
                                ->label('Buat Draf AI')
                                ->icon('heroicon-o-sparkles')
                                ->color('primary')
                                ->modalHeading('Generator Draf Artikel SEO & AdSense')
                                ->modalDescription('Pilih mode Otomatis (Smart Load Balance) atau pilih API AI tertentu. Hasil artikel & gambar akan langsung tersimpan sebagai Draft dan membuka halaman Edit agar pratinjau thumbnail tampil.')
                                ->modalSubmitActionLabel('Generate Draf Sekarang')
                                ->form([
                                    Select::make('ai_setting_id')
                                        ->label('Mode / Mesin API AI')
                                        ->options(function () {
                                            $items = [];

                                            if (Schema::hasTable('ai_settings')) {
                                                $items = AiSetting::where('is_active', true)
                                                    ->orderByDesc('is_default')
                                                    ->get()
                                                    ->mapWithKeys(fn ($item) => [
                                                        (string) $item->id => "{$item->name} (" . strtoupper($item->provider) . " - {$item->model})",
                                                    ])
                                                    ->toArray();
                                            }

                                            return ['auto' => 'Otomatis (Smart Load Balance Semua Host & Model Aktif)'] + $items;
                                        })
                                        ->default('auto')
                                        ->required()
                                        ->helperText('Mode Otomatis memindai semua host aktif (Database, .env, & cadangan publik) lalu memilih model terbaik yang tersedia.'),

                                    TextInput::make('topic')
                                        ->label('Topik atau Judul Ide Artikel')
                                        ->placeholder('Contoh: Cara Mengatasi Laptop Lemot Saat Buka Banyak Aplikasi')
                                        ->required(),

                                    TextInput::make('keywords')
                                        ->label('Kata Kunci Target SEO (Opsional)')
                                        ->placeholder('Contoh: cara mengatasi laptop lemot, servis laptop bukittinggi'),

                                    Toggle::make('with_images')
                                        ->label('Sertakan Gambar Thumbnail & Ilustrasi Otomatis')
                                        ->default(true)
                                        ->helperText('Otomatis membuat gambar thumbnail 16:9 (1200x675px) dan menyisipkan ilustrasi di dalam isi artikel.'),
                                ])
                                ->action(function (array $data) {
                                    try {
                                        $settingId = ($data['ai_setting_id'] ?? 'auto') === 'auto'
                                            ? null
                                            : (int) $data['ai_setting_id'];

                                        $withImages = (bool) ($data['with_images'] ?? true);

                                        $result = app(AiArticleGeneratorService::class)->generateDraft(
                                            $data['topic'],
                                            $data['keywords'] ?? '',
                                            $settingId,
                                            $withImages
                                        );

                                        $baseSlug = Str::slug($result['title']);
                                        $uniqueSlug = Post::where('slug', $baseSlug)->exists()
                                            ? $baseSlug . '-' . strtolower(Str::random(4))
                                            : $baseSlug;

                                        $post = Post::create([
                                            'author_id' => auth()->id(),
                                            'title' => $result['title'],
                                            'slug' => $uniqueSlug,
                                            'content' => $result['content'],
                                            'featured_image' => $withImages ? ($result['featured_image'] ?? null) : null,
                                            'meta_title' => $result['title'],
                                            'meta_description' => $result['meta_description'],
                                            'meta_keywords' => $data['keywords'] ?? '',
                                            'status' => 'draft',
                                        ]);

                                        $imageInfo = ! empty($post->featured_image)
                                            ? ' beserta gambar thumbnail & ilustrasi'
                                            : ' (gambar eksternal sedang sibuk, silakan unggah thumbnail manual)';

                                        Notification::make()
                                            ->title('Draf Artikel Berhasil Disimpan!')
                                            ->body("Dihasilkan{$imageInfo} oleh {$result['used_provider']} ({$result['used_host']}) menggunakan model {$result['used_model']}.")
                                            ->success()
                                            ->send();

                                        return redirect()->to(static::getUrl('edit', ['record' => $post]));
                                    } catch (Exception $e) {
                                        Notification::make()
                                            ->title('Gagal Membuat Draf AI')
                                            ->body($e->getMessage())
                                            ->danger()
                                            ->send();
                                    }
                                }),

                            Action::make('generate_images_from_content')
                                ->label('Buat Gambar')
                                ->icon('heroicon-o-photo')
                                ->color('info')
                                ->modalHeading('Generate Thumbnail & Ilustrasi dari Konten Manual')
                                ->modalDescription('Membuat thumbnail jika masih kosong dan menyisipkan ilustrasi otomatis pada heading artikel yang belum memiliki gambar.')
                                ->modalSubmitActionLabel('Generate Gambar')
                                ->modalSubmitAction(fn ($action) => $action->color('info')->label('Generate Gambar'))
                                ->form([
                                    Toggle::make('force_thumbnail')
                                        ->label('Timpa thumbnail yang sudah ada')
                                        ->default(false),

                                    Select::make('max_inline_images')
                                        ->label('Maksimal ilustrasi di dalam artikel')
                                        ->options([
                                            0 => '0 (Hanya thumbnail)',
                                            1 => '1 gambar',
                                            2 => '2 gambar',
                                            3 => '3 gambar',
                                        ])
                                        ->default(2)
                                        ->required(),
                                ])
                                ->action(function (array $data, Get $get, Set $set, ?Post $record) {
                                    try {
                                        $title = trim((string) ($get('title') ?: $record?->title));
                                        if ($title === '') {
                                            throw new Exception('Isi judul artikel terlebih dahulu sebelum membuat gambar.');
                                        }

                                        $htmlContent = static::extractEditorHtml($get('content'), $record);
                                        $currentThumb = static::resolveFeaturedImagePreview($get('featured_image'), $record);

                                        $targetPost = $record ?? new Post([
                                            'title' => $title,
                                            'slug' => Str::slug($title) ?: 'artikel-' . Str::random(5),
                                            'content' => $htmlContent,
                                            'featured_image' => $currentThumb,
                                        ]);

                                        $targetPost->title = $title;
                                        $targetPost->slug = $targetPost->slug ?: (Str::slug($title) ?: 'artikel-' . Str::random(5));
                                        $targetPost->content = $htmlContent;
                                        if ($currentThumb) {
                                            $targetPost->featured_image = $currentThumb;
                                        }

                                        $result = app(PostImageGeneratorService::class)->generateForDraft(
                                            $targetPost,
                                            (bool) ($data['force_thumbnail'] ?? false),
                                            (int) ($data['max_inline_images'] ?? 2)
                                        );

                                        if (! empty($result['featured_image'])) {
                                            $thumbPath = is_array($result['featured_image'])
                                                ? $result['featured_image']
                                                : [(string) Str::uuid() => $result['featured_image']];

                                            $set('featured_image', $thumbPath);
                                        }

                                        if (array_key_exists('content', $result) && $result['content'] !== null) {
                                            $set('content', $result['content']);
                                        }

                                        $createdCount = count($result['created_paths'] ?? []);

                                        if ($createdCount === 0) {
                                            $errorDetail = ! empty($result['errors'])
                                                ? ' Detail: ' . implode(' | ', array_slice($result['errors'], 0, 2))
                                                : ' Thumbnail/ilustrasi mungkin sudah ada atau layanan gambar sedang tidak tersedia.';

                                            Notification::make()
                                                ->title('Tidak Ada Gambar Baru Dibuat')
                                                ->body('Klik Save Changes jika ada perubahan.' . $errorDetail)
                                                ->warning()
                                                ->send();

                                            return;
                                        }

                                        Notification::make()
                                            ->title("{$createdCount} Gambar Berhasil Dibuat!")
                                            ->body('Thumbnail & ilustrasi sudah diisikan ke form. Klik Simpan / Save Changes untuk menyimpan ke database.')
                                            ->success()
                                            ->send();
                                    } catch (Exception $e) {
                                        Notification::make()
                                            ->title('Gagal Membuat Gambar')
                                            ->body($e->getMessage())
                                            ->danger()
                                            ->send();
                                    }
                                }),

                            Action::make('humanize_for_adsense')
                                ->label('Humanize AdSense')
                                ->icon('heroicon-o-shield-check')
                                ->color('success')
                                ->requiresConfirmation()
                                ->modalHeading('Optimasi Kalimat Anti-Penolakan Google AdSense')
                                ->modalDescription('Menulis ulang gaya bahasa artikel agar lebih natural seperti tulisan praktisi, menghilangkan frasa klise robotik AI, dan memperdalam standar E-E-A-T tanpa menghapus gambar maupun blok kode yang ada.')
                                ->modalSubmitActionLabel('Mulai Optimasi Sekarang')
                                ->action(function (Get $get, Set $set, ?Post $record) {
                                    try {
                                        $htmlContent = static::extractEditorHtml($get('content'), $record);
                                        $title = is_array($get('title')) ? '' : (string) $get('title');
                                        $keywords = is_array($get('meta_keywords'))
                                            ? implode(', ', $get('meta_keywords'))
                                            : (string) $get('meta_keywords');

                                        $result = app(AdsenseHumanizerService::class)->optimizeArticle(
                                            $htmlContent,
                                            $title,
                                            $keywords
                                        );

                                        $set('content', $result['content']);

                                        Notification::make()
                                            ->title('Artikel Berhasil Di-Humanize!')
                                            ->body("Dioptimasi untuk standar AdSense oleh {$result['used_provider']} ({$result['used_model']}). Klik Save Changes untuk menyimpan.")
                                            ->success()
                                            ->send();
                                    } catch (Exception $e) {
                                        Notification::make()
                                            ->title('Gagal Mengoptimasi Artikel')
                                            ->body($e->getMessage())
                                            ->danger()
                                            ->send();
                                    }
                                }),

                            Action::make('suggest_internal_links')
                                ->label('Internal Link')
                                ->icon('heroicon-o-link')
                                ->color('info')
                                ->action(function (Get $get, Set $set, ?Post $record) {
                                    try {
                                        $htmlContent = static::extractEditorHtml($get('content'), $record);

                                        $result = app(InternalLinkSuggesterService::class)->injectInternalLinks(
                                            $htmlContent,
                                            $record?->id,
                                            3
                                        );

                                        $set('content', $result['content']);

                                        Notification::make()
                                            ->title("{$result['inserted_count']} Internal Link Berhasil Disisipkan!")
                                            ->body('Tautan ke artikel terkait telah ditambahkan secara natural. Klik Save Changes untuk menyimpan.')
                                            ->success()
                                            ->send();
                                    } catch (Exception $e) {
                                        Notification::make()
                                            ->title('Internal Link Belum Dapat Disisipkan')
                                            ->body($e->getMessage())
                                            ->warning()
                                            ->send();
                                    }
                                }),

                            Action::make('generate_adsense_legal_page')
                                ->label('Halaman Legal')
                                ->icon('heroicon-o-document-check')
                                ->color('gray')
                                ->modalHeading('Generator Halaman Wajib Google AdSense')
                                ->modalDescription('Membuat otomatis konten Kebijakan Privasi (DART Cookie AdSense), Disclaimer, atau Ketentuan Layanan siap publikasi.')
                                ->modalSubmitActionLabel('Isi Konten Halaman Legal')
                                ->form([
                                    Select::make('legal_type')
                                        ->label('Jenis Halaman Legal')
                                        ->options([
                                            'privacy_policy' => 'Kebijakan Privasi (Privacy Policy - Wajib AdSense)',
                                            'disclaimer' => 'Disclaimer (Penyangkalan Konten & Teknis)',
                                            'terms_of_service' => 'Ketentuan Layanan (Terms of Service)',
                                        ])
                                        ->default('privacy_policy')
                                        ->required(),

                                    TextInput::make('contact_email')
                                        ->label('Email Resmi Kontak')
                                        ->default('admin@alfatihsolution.com')
                                        ->email()
                                        ->required(),
                                ])
                                ->action(function (array $data, Set $set) {
                                    $page = app(AdsenseLegalPageGeneratorService::class)->generate(
                                        $data['legal_type'],
                                        'Alfatih Solution',
                                        url('/'),
                                        $data['contact_email']
                                    );

                                    $set('title', $page['title']);
                                    $set('slug', $page['slug']);
                                    $set('meta_title', $page['title']);
                                    $set('meta_description', $page['meta_description']);
                                    $set('content', $page['content']);

                                    Notification::make()
                                        ->title("Draf {$page['title']} Berhasil Dibuat!")
                                        ->body('Silakan periksa detail kontak lalu simpan dan tautkan URL-nya di Footer website.')
                                        ->success()
                                        ->send();
                                }),

                            Action::make('preview_draft_form')
                                ->label('Preview Draf')
                                ->icon('heroicon-o-eye')
                                ->color('warning')
                                ->modalHeading(fn (Get $get): string => (string) ($get('title') ?: 'Preview Artikel'))
                                ->modalWidth('4xl')
                                ->modalSubmitAction(false)
                                ->modalCancelActionLabel('Tutup')
                                ->modalContent(function (Get $get, ?Post $record) {
                                    $htmlContent = static::extractEditorHtml($get('content'), $record);
                                    $featuredImage = static::resolveFeaturedImagePreview($get('featured_image'), $record);

                                    return view('filament.posts.preview-modal', [
                                        'title' => (string) ($get('title') ?: 'Tanpa Judul'),
                                        'status' => (string) ($get('status') ?: 'draft'),
                                        'category' => $record?->category?->name,
                                        'date' => now(config('app.timezone'))->format('d M Y H:i'),
                                        'featuredImage' => $featuredImage,
                                        'metaDescription' => (string) ($get('meta_description') ?? ''),
                                        'content' => $htmlContent,
                                    ]);
                                }),
                        ])
                            ->extraAttributes(['class' => 'afs-form-actions'])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Grid::make(3)->schema([
                    // Kolom Kiri: Konten Utama (Lebar 2/3)
                    Section::make('Konten Artikel & Tutorial')
                        ->schema([
                            TextInput::make('title')
                                ->label('Judul Artikel')
                                ->required()
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (string $operation, $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),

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
                                    ->live()
                                    ->afterStateUpdated(function ($state, Get $get, Set $set) {
                                        if ($state === 'published' && blank($get('published_at'))) {
                                            $set('published_at', now(config('app.timezone')));
                                        }
                                    })
                                    ->required(),

                                Toggle::make('is_featured')
                                    ->label('Artikel Unggulan (Featured)')
                                    ->helperText('Tampilkan sebagai sorotan utama di beranda / portal.')
                                    ->default(false),

                                DateTimePicker::make('published_at')
                                    ->label('Tanggal & Jam Publikasi')
                                    ->seconds(false)
                                    ->timezone(config('app.timezone'))
                                    ->helperText('Kosongkan jika draf manual. Isi tanggal & jam untuk publikasi otomatis via cron.'),

                                FileUpload::make('featured_image')
                                    ->label('Gambar Utama (Thumbnail)')
                                    ->image()
                                    ->disk('public')
                                    ->directory('posts/thumbnails')
                                    ->visibility('public')
                                    ->imageEditor()
                                    ->imageResizeMode('cover')
                                    ->imageResizeTargetWidth('1200')
                                    ->imageResizeTargetHeight('675')
                                    ->imageResizeUpscale(false)
                                    ->maxSize(8192)
                                    ->helperText('Otomatis dikompres ke rasio 16:9 (1200x675px) agar loading cepat.'),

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
                                Textarea::make('meta_description')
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

    /**
     * Mengekstrak string HTML secara aman dari state TiptapEditor (baik berupa string maupun array ProseMirror).
     */
    protected static function extractEditorHtml(mixed $rawContent, ?Post $record = null): string
    {
        if (is_array($rawContent)) {
            if (function_exists('tiptap_converter')) {
                return tiptap_converter()->asHTML($rawContent);
            }

            return (string) ($record?->content ?? '');
        }

        return (string) $rawContent;
    }

    /**
     * Menentukan URL/path preview gambar utama secara aman untuk modal Filament.
     */
    protected static function resolveFeaturedImagePreview(mixed $featuredImage, ?Post $record = null): ?string
    {
        if (is_array($featuredImage)) {
            $first = reset($featuredImage);
            if ($first instanceof TemporaryUploadedFile) {
                return $first->temporaryUrl();
            }

            return is_string($first) && $first !== '' ? $first : $record?->featured_image;
        }

        if ($featuredImage instanceof TemporaryUploadedFile) {
            return $featuredImage->temporaryUrl();
        }

        return is_string($featuredImage) && $featuredImage !== ''
            ? $featuredImage
            : $record?->featured_image;
    }

    /**
     * Mengonversi nilai tanggal/waktu (Carbon, DateTimeInterface, atau string) ke Carbon secara aman.
     */
    protected static function parseDateTimeSafe(mixed $value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        if ($value instanceof Carbon) {
            return $value->copy()->timezone(config('app.timezone'));
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->timezone(config('app.timezone'));
        }

        try {
            return Carbon::parse((string) $value, config('app.timezone'));
        } catch (Exception) {
            return null;
        }
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\ImageColumn::make('featured_image')
                    ->label('Thumbnail')
                    ->disk('public')
                    ->size(44)
                    ->extraImgAttributes(['class' => 'object-cover rounded-lg'])
                    ->rounded(),

                TextColumn::make('title')
                    ->label('Judul Artikel')
                    ->searchable()
                    ->weight('bold')
                    ->wrap()
                    ->lineClamp(3)
                    ->description(function (Post $record): ?string {
                        $category = $record->category?->name;
                        $date = static::parseDateTimeSafe(
                            $record->published_at ?? ($record->status === 'published' ? $record->created_at : null)
                        )?->format('d M Y');

                        return collect([$category, $date])->filter()->implode(' • ') ?: null;
                    }),

                Tables\Columns\IconColumn::make('is_featured')
                    ->label('Unggulan')
                    ->boolean()
                    ->sortable()
                    ->visibleFrom('md')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->sortable()
                    ->badge()
                    ->color('indigo')
                    ->visibleFrom('md'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->colors([
                        'danger' => 'draft',
                        'success' => 'published',
                        'warning' => 'archived',
                    ]),

                TextColumn::make('reading_time')
                    ->label('Baca')
                    ->formatStateUsing(fn (?int $state): string => $state ? "{$state} mnt" : '-')
                    ->sortable()
                    ->visibleFrom('md')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('views_count')
                    ->label('Views')
                    ->numeric()
                    ->sortable()
                    ->visibleFrom('md')
                    ->toggleable(),

                TextColumn::make('likes_count')
                    ->label('Likes')
                    ->numeric()
                    ->sortable()
                    ->visibleFrom('md')
                    ->toggleable(),

                TextColumn::make('comments_count')
                    ->label('Komentar')
                    ->numeric()
                    ->sortable()
                    ->visibleFrom('md')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('author.name')
                    ->label('Penulis')
                    ->visibleFrom('md')
                    ->toggleable(),

                TextColumn::make('published_at')
                    ->label('Terbit / Jadwal')
                    ->state(function (Post $record): ?Carbon {
                        $rawDate = $record->published_at ?? ($record->status === 'published' ? $record->created_at : null);

                        return static::parseDateTimeSafe($rawDate);
                    })
                    ->dateTime('d M Y H:i', config('app.timezone'))
                    ->placeholder('Belum dijadwalkan')
                    ->description(function (Post $record): ?string {
                        if ($record->status === 'published') {
                            return 'Tayang';
                        }

                        $scheduledAt = static::parseDateTimeSafe($record->published_at);

                        if (! $scheduledAt) {
                            return 'Draf manual';
                        }

                        return $scheduledAt->isPast()
                            ? 'Siap terbit (menunggu cron)'
                            : 'Terjadwal otomatis';
                    })
                    ->sortable()
                    ->visibleFrom('md'),

                TextColumn::make('tags.name')
                    ->label('Tag')
                    ->badge()
                    ->separator(', ')
                    ->visibleFrom('md')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'published' => 'Dipublikasikan',
                        'archived' => 'Diarsipkan',
                    ]),
                Tables\Filters\TernaryFilter::make('is_featured')
                    ->label('Artikel Unggulan'),
                Tables\Filters\SelectFilter::make('category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name'),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('toggle_publish')
                        ->label(fn (Post $record): string => $record->status === 'published' ? 'Jadikan Draft' : 'Publish')
                        ->icon(fn (Post $record): string => $record->status === 'published' ? 'heroicon-o-arrow-uturn-left' : 'heroicon-o-check-circle')
                        ->color(fn (Post $record): string => $record->status === 'published' ? 'warning' : 'success')
                        ->requiresConfirmation()
                        ->action(function (Post $record) {
                            $isPublishing = $record->status !== 'published';
                            $existingDate = static::parseDateTimeSafe($record->published_at);

                            $record->update([
                                'status' => $isPublishing ? 'published' : 'draft',
                                'published_at' => $isPublishing
                                    ? ($existingDate ?? now(config('app.timezone')))
                                    : $record->published_at,
                            ]);

                            Notification::make()
                                ->title($isPublishing ? 'Artikel Dipublikasikan' : 'Artikel Dikembalikan ke Draft')
                                ->success()
                                ->send();
                        }),
                    Tables\Actions\Action::make('preview_modal')
                        ->label('Preview')
                        ->icon('heroicon-o-eye')
                        ->color('gray')
                        ->modalHeading(fn (Post $record): string => $record->title)
                        ->modalWidth('4xl')
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Tutup')
                        ->modalContent(function (Post $record) {
                            $displayDate = static::parseDateTimeSafe($record->published_at ?? $record->created_at);

                            return view('filament.posts.preview-modal', [
                                'title' => $record->title,
                                'status' => $record->status,
                                'category' => $record->category?->name,
                                'date' => optional($displayDate)->format('d M Y H:i'),
                                'featuredImage' => $record->featured_image,
                                'metaDescription' => $record->meta_description,
                                'content' => $record->content,
                            ]);
                        }),
                    Tables\Actions\Action::make('preview')
                        ->label('Lihat')
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->color('info')
                        ->url(fn (Post $record): string => url('/berita/' . $record->slug))
                        ->openUrlInNewTab()
                        ->visible(fn (Post $record): bool => $record->status === 'published'),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                ])
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->tooltip('Aksi Artikel'),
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