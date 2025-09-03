@props([
    'torrent',
    'class' => '',
])

@php
    $metaVersion = $torrent->meta_version ?? 1;
    $badgeClass = match($metaVersion) {
        2 => 'bg-purple-100 text-purple-800 border-purple-200',
        3 => 'bg-indigo-100 text-indigo-800 border-indigo-200',
        default => 'bg-gray-100 text-gray-800 border-gray-200'
    };
    $badgeText = match($metaVersion) {
        2 => 'v2',
        3 => 'v1+v2',
        default => 'v1'
    };
    $tooltip = match($metaVersion) {
        2 => 'BitTorrent v2 torrent',
        3 => 'Hybrid torrent (supports both v1 and v2 clients)',
        default => 'BitTorrent v1 torrent'
    };
@endphp

<span 
    class="inline-flex items-center px-2 py-1 text-xs font-medium border rounded-full {{ $badgeClass }} {{ $class }}"
    title="{{ $tooltip }}"
>
    {{ $badgeText }}
</span>