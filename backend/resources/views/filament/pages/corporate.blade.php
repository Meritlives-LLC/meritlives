<x-filament-panels::page>
    @include('filament.pages.partials-accessible-fields')
    <div class="flex flex-wrap gap-3">
        <x-filament::button wire:click="save">Save draft</x-filament::button>
        <x-filament::button color="gray" wire:click="review">Preview</x-filament::button>
    </div>
    @if($preview)
        <x-filament::section heading="Publication preview">
            <p>{{ $preview['brand'] }} · {{ $preview['tagline'] }}</p>
            <h2 class="text-xl font-bold">{{ $preview['headline'] }}</h2>
            <p>{{ $preview['intro'] }}</p>
            @foreach(['divisions','navigation','links','social'] as $key)
                <h3 class="mt-4 font-bold">{{ ucfirst($key) }}</h3>
                @foreach($preview[$key] as $item)
                    <p>{{ $item['label'] }} {{ $item['description'] ?? '' }} ({{ $item['href'] }})</p>
                @endforeach
            @endforeach
            <p>{{ $preview['footer'] }}</p>
            <p>{{ $preview['seo_title'] }} · {{ $preview['seo_description'] }}</p>
            <x-filament::button wire:click="save(true)" wire:confirm="Publish this revision?">Publish</x-filament::button>
        </x-filament::section>
    @endif
    <x-filament::section heading="Revision history">
        @foreach(\App\Models\CorporateRevision::whereIn('event',['draft','published'])->latest('id')->limit(30)->get() as $row)
            <p>#{{ $row->id }} · {{ $row->created_at }} · {{ $row->event }} by user {{ $row->actor }}
                <button type="button" class="underline" wire:click="loadRevision({{ $row->id }})">Load into editor</button>
            </p>
        @endforeach
    </x-filament::section>
</x-filament-panels::page>
