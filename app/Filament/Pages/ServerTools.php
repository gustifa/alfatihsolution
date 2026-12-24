<?php

namespace App\Filament\Pages;

use App\Services\ServerMaintenanceService;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\File;
use SplFileInfo;

class ServerTools extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-command-line';

    protected static ?string $navigationGroup = 'Pengguna & Hak Akses';

    protected static ?string $navigationLabel = 'Server Tools';
    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Server Tools (Artisan, NPM & File Cleaner)';


    protected static string $view = 'filament.pages.server-tools';

    public string $selectedCommand = 'optimize:clear';

    public string $fileScope = 'logs';

    public array $selectedFiles = [];

    public string $consoleOutput = '';

    public bool $lastCommandOk = true;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasRole')) {
            return $user->hasAnyRole(['super_admin', 'admin']);
        }

        return true;
    }

    public function form(Form $form): Form
    {
        $service = app(ServerMaintenanceService::class);
        $commandOptions = collect($service->allowedArtisanCommands())
            ->mapWithKeys(fn (string $desc, string $cmd) => [$cmd => "{$cmd} — {$desc}"])
            ->all();

        return $form->schema([
            Select::make('selectedCommand')
                ->label('Perintah Artisan (Whitelist)')
                ->options($commandOptions)
                ->required(),

            Select::make('fileScope')
                ->label('Scope Direktori File (Aman)')
                ->options([
                    'logs' => 'storage/logs (File Log)',
                    'post_thumbs' => 'storage/app/public/posts/thumbnails',
                    'post_images' => 'storage/app/public/posts/content-images',
                ])
                ->live()
                ->afterStateUpdated(fn () => $this->selectedFiles = []),

            CheckboxList::make('selectedFiles')
                ->label('Pilih File untuk Dihapus')
                ->options(fn () => $this->getScopedFileOptions())
                ->columns(2)
                ->searchable(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function getScopedFileOptions(): array
    {
        $roots = [
            'logs' => storage_path('logs'),
            'post_thumbs' => storage_path('app/public/posts/thumbnails'),
            'post_images' => storage_path('app/public/posts/content-images'),
        ];

        $dir = $roots[$this->fileScope] ?? null;
        if (! $dir || ! File::isDirectory($dir)) {
            return [];
        }

        return collect(File::files($dir))
            ->sortByDesc(fn (SplFileInfo $file) => $file->getMTime())
            ->take(100)
            ->mapWithKeys(function (SplFileInfo $file) {
                $name = $file->getFilename();
                $kb = number_format($file->getSize() / 1024, 1);

                return [$name => "{$name} ({$kb} KB)"];
            })
            ->all();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('run_artisan')
                ->label('Jalankan Artisan')
                ->icon('heroicon-o-play')
                ->color('primary')
                ->requiresConfirmation()
                ->action(function (ServerMaintenanceService $service): void {
                    $result = $service->runArtisan($this->selectedCommand);

                    $this->lastCommandOk = $result['ok'];
                    $this->consoleOutput = "[artisan {$this->selectedCommand}]\n" . $result['output'];

                    Notification::make()
                        ->title($result['ok'] ? 'Perintah Artisan Berhasil' : 'Perintah Artisan Gagal')
                        ->body($this->selectedCommand)
                        ->status($result['ok'] ? 'success' : 'danger')
                        ->send();
                }),

            Action::make('run_npm_build')
                ->label('NPM Run Build')
                ->icon('heroicon-o-wrench-screwdriver')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Jalankan npm run build')
                ->modalDescription('Pastikan Node/NPM dan dependensi tersedia di server. Di shared hosting, build di lokal lalu deploy sering lebih stabil.')
                ->action(function (ServerMaintenanceService $service): void {
                    $result = $service->runNpm('build');

                    $this->lastCommandOk = $result['ok'];
                    $this->consoleOutput = "[npm run build]\n" . $result['output'];

                    Notification::make()
                        ->title($result['ok'] ? 'NPM Build Berhasil' : 'NPM Build Gagal')
                        ->status($result['ok'] ? 'success' : 'danger')
                        ->send();
                }),

            Action::make('delete_selected_files')
                ->label('Hapus File Terpilih')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->action(function (ServerMaintenanceService $service): void {
                    if (empty($this->selectedFiles)) {
                        Notification::make()
                            ->title('Pilih minimal satu file terlebih dahulu')
                            ->warning()
                            ->send();

                        return;
                    }

                    $deleted = $service->deleteScopedFiles($this->fileScope, $this->selectedFiles);
                    $this->selectedFiles = [];
                    $this->lastCommandOk = true;
                    $this->consoleOutput = "[delete:{$this->fileScope}] {$deleted} file berhasil dihapus.";

                    Notification::make()
                        ->title("{$deleted} file berhasil dihapus")
                        ->success()
                        ->send();
                }),
        ];
    }
}