<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            {{ $this->form }}
        </x-filament::section>

        <x-filament::section heading="Isi Log ({{ count($this->entries) }} entry terbaru)">
            @forelse ($this->entries as $entry)
                <div class="mb-4 rounded-xl border border-gray-200 dark:border-gray-700 p-4 space-y-2">
                    <div class="flex flex-wrap items-center gap-2 text-xs font-mono">
                        <span class="px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-800">{{ $entry['timestamp'] }}</span>
                        <span class="px-2 py-0.5 rounded font-bold
                            @if($entry['level'] === 'ERROR') bg-red-100 text-red-700
                            @elseif($entry['level'] === 'WARNING') bg-amber-100 text-amber-700
                            @else bg-blue-100 text-blue-700 @endif">
                            {{ $entry['level'] }}
                        </span>
                        <span class="text-gray-500">{{ $entry['env'] }}</span>
                    </div>
                    <pre class="text-xs overflow-x-auto whitespace-pre-wrap font-mono text-gray-800 dark:text-gray-200">{{ $entry['message'] }}</pre>
                </div>
            @empty
                <p class="text-sm text-gray-500">Tidak ada entry log yang cocok dengan filter.</p>
            @endforelse
        </x-filament::section>
    </div>
</x-filament-panels::page>