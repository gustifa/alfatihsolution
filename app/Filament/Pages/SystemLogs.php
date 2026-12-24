<?php

namespace App\Filament\Pages;

use App\Services\LogViewerService;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SystemLogs extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Pengguna & Hak Akses';
    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'System Logs';

    protected static ?string $title = 'System Logs';

    protected static string $view = 'filament.pages.system-logs';

    public ?string $selectedFile = null;

    public string $level = 'ALL';

    public string $search = '';

    public array $selectedFilesToDelete = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasRole')) {
            return $user->hasRole(['super_admin', 'admin']);
        }

        return true;
    }

    public function mount(LogViewerService $service): void
    {
        $files = $service->listFiles();
        $this->selectedFile = $files[0]['name'] ?? null;
    }

    public function form(Form $form): Form
    {
        $service = app(LogViewerService::class);
        $fileOptions = collect($service->listFiles())
            ->mapWithKeys(function (array $file) {
                $kb = number_format($file['size'] / 1024, 1);
                return [$file['name'] => "{$file['name']} ({$kb} KB)"];
            })
            ->all();

        return $form->schema([
            Select::make('selectedFile')
                ->label('File Log')
                ->options($fileOptions)
                ->live(),

            Select::make('level')
                ->label('Level')
                ->options([
                    'ALL' => 'Semua Level',
                    'ERROR' => 'ERROR',
                    'WARNING' => 'WARNING',
                    'INFO' => 'INFO',
                    'DEBUG' => 'DEBUG',
                ])
                ->live(),

            TextInput::make('search')
                ->label('Cari Pesan / Stack Trace')
                ->placeholder('Ketik kata kunci...')
                ->live(debounce: 400),

            CheckboxList::make('selectedFilesToDelete')
                ->label('Pilih File Log untuk Dihapus')
                ->options($fileOptions)
                ->columns(2),
        ]);
    }

    public function getEntriesProperty(): array
    {
        if (! $this->selectedFile) {
            return [];
        }

        return app(LogViewerService::class)->parseEntries(
            $this->selectedFile,
            $this->level,
            $this->search ?: null,
            150
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_selected')
                ->label('Unduh File')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->visible(fn (): bool => filled($this->selectedFile))
                ->action(function (LogViewerService $service): ?BinaryFileResponse {
                    $path = storage_path('logs/' . basename((string) $this->selectedFile));
                    if (! file_exists($path)) {
                        Notification::make()->title('File tidak ditemukan')->danger()->send();
                        return null;
                    }

                    return response()->download($path);
                }),

            Action::make('clear_selected')
                ->label('Kosongkan File Aktif')
                ->icon('heroicon-o-trash')
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn (): bool => filled($this->selectedFile))
                ->action(function (LogViewerService $service): void {
                    if ($service->clearFile((string) $this->selectedFile)) {
                        Notification::make()->title('File log berhasil dikosongkan')->success()->send();
                    }
                }),

            Action::make('delete_checked')
                ->label('Hapus File Terpilih')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->action(function (LogViewerService $service): void {
                    if (empty($this->selectedFilesToDelete)) {
                        Notification::make()->title('Pilih minimal satu file log')->warning()->send();
                        return;
                    }

                    $deleted = $service->deleteFiles($this->selectedFilesToDelete);
                    $this->selectedFilesToDelete = [];

                    $files = $service->listFiles();
                    if (! collect($files)->contains('name', $this->selectedFile)) {
                        $this->selectedFile = $files[0]['name'] ?? null;
                    }

                    Notification::make()
                        ->title("{$deleted} file log berhasil dihapus")
                        ->success()
                        ->send();
                }),
        ];
    }
}