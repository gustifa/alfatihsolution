@php
    $imageUrl = null;
    if (! empty($featuredImage)) {
        $imageUrl = \Illuminate\Support\Str::startsWith($featuredImage, ['http://', 'https://', '/'])
            ? $featuredImage
            : \Illuminate\Support\Facades\Storage::disk('public')->url($featuredImage);
    }
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500">
        <span class="px-2 py-0.5 rounded bg-gray-100 font-medium text-gray-700">
            Status: {{ strtoupper($status ?? 'draft') }}
        </span>
        @if(! empty($category))
            <span>Kategori: {{ $category }}</span>
        @endif
        @if(! empty($date))
            <span>Tanggal: {{ $date }}</span>
        @endif
    </div>

    @if($imageUrl)
        <img
            src="{{ $imageUrl }}"
            alt="{{ $title }}"
            class="w-full max-h-96 object-cover rounded-lg border"
        />
    @endif

    @if(! empty($metaDescription))
        <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-sm text-amber-900">
            <strong>Meta Description:</strong> {{ $metaDescription }}
        </div>
    @endif

    <div class="prose max-w-none dark:prose-invert">
        {!! $content !!}
    </div>
</div>