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
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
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

                                        $featuredImage = $withImages ? ($result['featured_image'] ?? null) : null;
                                        if ($featuredImage) {
                                            static::compressAndWatermarkStoragePath($featuredImage, maxWidth: 1200, quality: 85);
                                        }

                                        $post = Post::create([
                                            'author_id' => auth()->id(),
                                            'title' => $result['title'],
                                            'slug' => $uniqueSlug,
                                            'content' => $result['content'],
                                            'featured_image' => $featuredImage,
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
                                ->modalHeading('Generate Thumbnail & Ilustrasi (Opsi Gaya & Caption)')
                                ->modalDescription('Pilih gaya visual agar hasil tiap postingan bervariasi, lalu buat thumbnail & ilustrasi berdasarkan caption atau konten artikel.')
                                ->modalSubmitActionLabel('Generate Gambar')
                                ->modalSubmitAction(fn ($action) => $action->color('info')->label('Generate Gambar'))
                                ->form([
                                    Grid::make(2)->schema([
                                        Select::make('visual_style')
                                            ->label('Gaya Visual')
                                            ->options([
                                                'auto' => 'Otomatis (Variasi per Artikel)',
                                                'editorial_3d' => 'Isometric 3D Tech',
                                                'flat_vector' => 'Flat Minimal Vector',
                                                'photorealistic' => 'Photorealistic Workspace',
                                                'diagram_clean' => 'Clean Architecture Diagram',
                                            ])
                                            ->default('auto')
                                            ->required(),

                                        Select::make('color_palette')
                                            ->label('Palet Warna')
                                            ->options([
                                                'brand_indigo' => 'Indigo & Slate (Brand AFS)',
                                                'emerald_clean' => 'Emerald & Clean White',
                                                'warm_editorial' => 'Warm Amber & Charcoal',
                                                'random' => 'Acak Natural',
                                            ])
                                            ->default('brand_indigo')
                                            ->required(),

                                        Select::make('aspect_ratio')
                                            ->label('Rasio Thumbnail')
                                            ->options([
                                                '16:9' => '16:9 (Blog / YouTube)',
                                                '3:2' => '3:2 (Editorial)',
                                            ])
                                            ->default('16:9')
                                            ->required(),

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
                                    ]),

                                    Textarea::make('custom_caption')
                                        ->label('Caption / Arahan Tambahan (Opsional)')
                                        ->rows(2)
                                        ->placeholder('Kosongkan untuk otomatis memakai Meta Description / caption dari isi artikel.'),

                                    Toggle::make('force_thumbnail')
                                        ->label('Timpa thumbnail yang sudah ada')
                                        ->default(false),
                                ])
                                ->action(function (array $data, Get $get, Set $set, ?Post $record) {
                                    try {
                                        $title = trim((string) ($get('title') ?: $record?->title));
                                        $htmlContent = static::extractEditorHtml($get('content'), $record);
                                        $metaDescription = $get('meta_description') ?? $record?->meta_description;
                                        $metaKeywords = $get('meta_keywords') ?? $record?->meta_keywords;

                                        $captionPrompt = static::buildCaptionPrompt(
                                            customCaption: $data['custom_caption'] ?? '',
                                            metaDescription: $metaDescription,
                                            metaKeywords: $metaKeywords,
                                            htmlContent: $htmlContent,
                                            title: $title,
                                        );

                                        if ($title === '' && $captionPrompt === '') {
                                            throw new Exception('Isi judul artikel, caption/meta description, atau isi konten terlebih dahulu.');
                                        }

                                        $effectiveTitle = $title !== '' ? $title : Str::limit($captionPrompt, 90);
                                        $currentThumb = static::resolveFeaturedImagePreview($get('featured_image'), $record);

                                        $targetPost = $record ?? new Post([
                                            'title' => $effectiveTitle,
                                            'slug' => Str::slug($effectiveTitle) ?: 'artikel-' . Str::random(5),
                                            'content' => $htmlContent,
                                            'meta_description' => $captionPrompt,
                                            'meta_keywords' => is_array($metaKeywords) ? implode(', ', $metaKeywords) : (string) $metaKeywords,
                                            'featured_image' => $currentThumb,
                                        ]);

                                        $targetPost->title = $effectiveTitle;
                                        $targetPost->slug = $targetPost->slug ?: (Str::slug($effectiveTitle) ?: 'artikel-' . Str::random(5));
                                        $targetPost->content = $htmlContent;
                                        if (blank($targetPost->meta_description) && $captionPrompt !== '') {
                                            $targetPost->meta_description = $captionPrompt;
                                        }
                                        if ($currentThumb) {
                                            $targetPost->featured_image = $currentThumb;
                                        }

                                        $styleOptions = [
                                            'visual_style' => (string) ($data['visual_style'] ?? 'auto'),
                                            'color_palette' => (string) ($data['color_palette'] ?? 'brand_indigo'),
                                            'aspect_ratio' => (string) ($data['aspect_ratio'] ?? '16:9'),
                                            'custom_caption' => trim((string) ($data['custom_caption'] ?? '')),
                                        ];

                                        $service = app(PostImageGeneratorService::class);
                                        $forceThumb = (bool) ($data['force_thumbnail'] ?? false);
                                        $maxInline = (int) ($data['max_inline_images'] ?? 2);

                                        $result = method_exists($service, 'generateForDraftWithOptions')
                                            ? $service->generateForDraftWithOptions($targetPost, $forceThumb, $maxInline, $styleOptions)
                                            : $service->generateForDraft($targetPost, $forceThumb, $maxInline);

                                        foreach (($result['created_paths'] ?? []) as $createdPath) {
                                            if (is_string($createdPath) && $createdPath !== '') {
                                                static::compressAndWatermarkStoragePath($createdPath, maxWidth: 1200, quality: 84);
                                            }
                                        }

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
                                            ->body('Thumbnail & ilustrasi sudah diisikan ke form dengan kompresi & watermark domain. Klik Simpan / Save Changes untuk menyimpan ke database.')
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
                                ->modalHeading('Optimasi Kalimat Anti-Penolakan Google AdSense')
                                ->modalDescription('Pilih mesin AI, sudut pandang, dan gaya bahasa agar tulisan mengalir alami seperti praktisi tanpa pola klise robotik AI.')
                                ->modalSubmitActionLabel('Mulai Optimasi Sekarang')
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

                                            return ['auto' => 'Otomatis (Smart Load Balance Semua Host Aktif)'] + $items;
                                        })
                                        ->default('auto')
                                        ->required(),

                                    Grid::make(2)->schema([
                                        Select::make('persona')
                                            ->label('Sudut Pandang Penulis')
                                            ->options([
                                                'practitioner' => 'Praktisi / Engineer Lapangan',
                                                'blogger' => 'Tech Blogger Edukatif',
                                                'consultant' => 'Konsultan Solusi IT',
                                            ])
                                            ->default('practitioner')
                                            ->required(),

                                        Select::make('tone')
                                            ->label('Gaya Bahasa')
                                            ->options([
                                                'semi_formal' => 'Semi-Formal Natural',
                                                'conversational' => 'Santai & Komunikatif',
                                                'technical' => 'Teknis & Terstruktur',
                                            ])
                                            ->default('semi_formal')
                                            ->required(),
                                    ]),

                                    Select::make('pacing')
                                        ->label('Kedalaman & Ritme Artikel')
                                        ->options([
                                            'deepen' => 'Perdalam (900-1200 kata + studi kasus)',
                                            'keep' => 'Pertahankan panjang asli',
                                            'concise' => 'Padatkan agar lebih tajam',
                                        ])
                                        ->default('deepen')
                                        ->required(),

                                    Textarea::make('custom_notes')
                                        ->label('Catatan Khusus Editor (Opsional)')
                                        ->rows(2)
                                        ->placeholder('Contoh: tambahkan contoh kasus nyata di workshop, hindari kalimat pembuka umum.'),
                                ])
                                ->action(function (array $data, Get $get, Set $set, ?Post $record) {
                                    try {
                                        $htmlContent = static::extractEditorHtml($get('content'), $record);
                                        $title = is_array($get('title')) ? '' : (string) $get('title');
                                        $keywords = is_array($get('meta_keywords'))
                                            ? implode(', ', $get('meta_keywords'))
                                            : (string) $get('meta_keywords');

                                        $settingId = ($data['ai_setting_id'] ?? 'auto') === 'auto'
                                            ? null
                                            : (int) $data['ai_setting_id'];

                                        $result = app(AdsenseHumanizerService::class)->optimizeArticle(
                                            $htmlContent,
                                            $title,
                                            $keywords,
                                            $settingId,
                                            [
                                                'persona' => $data['persona'] ?? 'practitioner',
                                                'tone' => $data['tone'] ?? 'semi_formal',
                                                'pacing' => $data['pacing'] ?? 'deepen',
                                                'custom_notes' => $data['custom_notes'] ?? '',
                                            ]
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
                                    ->saveUploadedFileUsing(function (TemporaryUploadedFile $file): string {
                                        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
                                        $safeExt = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) ? $ext : 'jpg';
                                        $path = 'posts/thumbnails/' . Str::uuid() . '.' . $safeExt;

                                        Storage::disk('public')->put($path, file_get_contents($file->getRealPath()));
                                        static::compressAndWatermarkStoragePath($path, maxWidth: 1200, quality: 85);

                                        return $path;
                                    })
                                    ->helperText('Otomatis dikompres ke 1200x675px dan diberi watermark domain saat diunggah manual.'),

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
     * Kompresi proporsional (menjaga rasio aspek) lalu menempelkan watermark domain.
     */
    public static function compressAndWatermarkStoragePath(
        string $relativePath,
        int $maxWidth = 1200,
        int $quality = 84
    ): bool {
        $disk = Storage::disk('public');
        $normalizedPath = ltrim(preg_replace('#^/?storage/#', '', $relativePath), '/');

        if ($normalizedPath === '' || ! $disk->exists($normalizedPath)) {
            return false;
        }

        if (! function_exists('imagecreatefromstring') || ! function_exists('imagecreatetruecolor')) {
            Log::warning('Kompresi & watermark dilewati: ekstensi PHP GD tidak aktif.', ['path' => $normalizedPath]);

            return false;
        }

        $binary = $disk->get($normalizedPath);
        if (! is_string($binary) || $binary === '') {
            return false;
        }

        $cacheKey = 'afs_wm_' . md5($normalizedPath . ':' . sha1($binary));
        if (cache()->has($cacheKey)) {
            return true;
        }

        $image = @imagecreatefromstring($binary);
        if (! $image) {
            return false;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $ext = strtolower(pathinfo($normalizedPath, PATHINFO_EXTENSION));

        if ($width > $maxWidth) {
            $newWidth = $maxWidth;
            $newHeight = max(1, (int) round($height * ($maxWidth / $width)));
            $resized = imagecreatetruecolor($newWidth, $newHeight);

            if (in_array($ext, ['png', 'webp'], true)) {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
                imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);
            }

            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($image);
            $image = $resized;
            $width = $newWidth;
            $height = $newHeight;
        }

        if ($width < 200 || $height < 120) {
            imagedestroy($image);

            return false;
        }

        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: '';
        $watermarkText = ($host === '' || str_contains($host, 'localhost') || $host === '127.0.0.1')
            ? 'alfatihsolution.com'
            : strtolower($host);

        $font = 5;
        $rawW = imagefontwidth($font) * strlen($watermarkText);
        $rawH = imagefontheight($font);

        $txtCanvas = imagecreatetruecolor($rawW, $rawH);
        imagesavealpha($txtCanvas, true);
        $transparent = imagecolorallocatealpha($txtCanvas, 0, 0, 0, 127);
        imagefill($txtCanvas, 0, 0, $transparent);
        $white = imagecolorallocate($txtCanvas, 248, 250, 252);
        imagestring($txtCanvas, $font, 0, 0, $watermarkText, $white);

        $scale = max(1.35, min(2.0, round($width / 640, 2)));
        $scaledTextW = (int) round($rawW * $scale);
        $scaledTextH = (int) round($rawH * $scale);

        $accentWidth = max(4, (int) round(6 * ($scale / 1.5)));
        $padX = (int) round(14 * ($scale / 1.5));
        $padY = (int) round(8 * ($scale / 1.5));
        $marginX = max(18, (int) round($width * 0.02));
        $marginY = max(44, (int) round($height * 0.075));

        $boxW = $accentWidth + ($padX * 2) + $scaledTextW;
        $boxH = ($padY * 2) + $scaledTextH;

        $x1 = max(0, $width - $boxW - $marginX);
        $y1 = max(0, $height - $boxH - $marginY);
        $x2 = min($width - 1, $x1 + $boxW);
        $y2 = min($height - 1, $y1 + $boxH);

        imagealphablending($image, true);

        // Latar badge gelap semi-transparan dengan strip aksen tipis di sisi kiri
        $bgColor = imagecolorallocatealpha($image, 15, 23, 42, 48);
        $accentColor = imagecolorallocatealpha($image, 56, 189, 248, 24);

        imagefilledrectangle($image, $x1, $y1, $x2, $y2, $bgColor);
        imagefilledrectangle($image, $x1, $y1, min($x2, $x1 + $accentWidth), $y2, $accentColor);

        imagecopyresampled(
            $image,
            $txtCanvas,
            $x1 + $accentWidth + $padX,
            $y1 + $padY,
            0,
            0,
            $scaledTextW,
            $scaledTextH,
            $rawW,
            $rawH
        );
        imagedestroy($txtCanvas);

        ob_start();
        match ($ext) {
            'png' => imagepng($image, null, 8),
            'webp' => function_exists('imagewebp') ? imagewebp($image, null, $quality) : imagejpeg($image, null, $quality),
            default => imagejpeg($image, null, $quality),
        };
        $output = ob_get_clean();
        imagedestroy($image);

        if (! is_string($output) || $output === '') {
            return false;
        }

        $disk->put($normalizedPath, $output);
        cache()->put(
            'afs_wm_' . md5($normalizedPath . ':' . sha1($output)),
            true,
            now()->addDays(30)
        );

        return true;
    }

    /**
     * Alias kompatibilitas untuk pemanggilan watermark saja.
     */
    public static function applyDomainWatermarkToStoragePath(string $relativePath): bool
    {
        return static::compressAndWatermarkStoragePath($relativePath, maxWidth: 1200, quality: 84);
    }

    /**
     * Menyusun konteks caption/prompt gambar dari input kustom, meta description, figcaption, atau konten.
     */
    protected static function buildCaptionPrompt(
        mixed $customCaption,
        mixed $metaDescription,
        mixed $metaKeywords,
        string $htmlContent,
        string $title = '',
    ): string {
        $custom = trim(is_array($customCaption) ? implode(', ', $customCaption) : (string) $customCaption);
        if ($custom !== '') {
            return $custom;
        }

        $metaDesc = trim(is_array($metaDescription) ? implode(' ', $metaDescription) : (string) $metaDescription);
        if ($metaDesc !== '') {
            return $metaDesc;
        }

        if ($htmlContent !== '' && preg_match_all('/<figcaption[^>]*>(.*?)<\/figcaption>/is', $htmlContent, $matches)) {
            $captions = collect($matches[1])
                ->map(fn ($item) => trim(strip_tags(html_entity_decode($item))))
                ->filter()
                ->implode(' | ');

            if ($captions !== '') {
                return Str::limit($captions, 240);
            }
        }

        $plainContent = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($htmlContent))));
        $keywords = trim(is_array($metaKeywords) ? implode(', ', $metaKeywords) : (string) $metaKeywords);

        $parts = array_filter([
            $title,
            Str::limit($plainContent, 180),
            $keywords ? "Keywords: {$keywords}" : null,
        ]);

        return trim(implode(' — ', $parts));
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