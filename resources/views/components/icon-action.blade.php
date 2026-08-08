@props([
    'href' => null,
    'label',
    'icon' => 'detail',
    'variant' => 'secondary',
    'type' => 'button',
])

@if ($href)
<a href="{{ $href }}" {{ $attributes->class(['icon-action', 'icon-action--'.$variant]) }} aria-label="{{ $label }}" title="{{ $label }}" data-tooltip="{{ $label }}">
@else
<button type="{{ $type }}" {{ $attributes->class(['icon-action', 'icon-action--'.$variant]) }} aria-label="{{ $label }}" title="{{ $label }}" data-tooltip="{{ $label }}">
@endif
    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
        @switch($icon)
            @case('edit')
                <path d="m4 20 4.2-1 10.6-10.6a2.1 2.1 0 0 0-3-3L5.2 16 4 20Zm10.5-13.5 3 3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                @break
            @case('incoming')
                <path d="M3 4h2l2.2 10.2a2 2 0 0 0 2 1.6h7.9a2 2 0 0 0 1.9-1.4L21 8H7M9 20h.01M18 20h.01M14 3v7m-3-3 3 3 3-3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                @break
            @case('outgoing')
                <path d="M3 4h2l2.2 10.2a2 2 0 0 0 2 1.6h7.9a2 2 0 0 0 1.9-1.4L21 8H7M9 20h.01M18 20h.01M14 10V3m-3 3 3-3 3 3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                @break
            @case('receipt')
                <path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Zm3 5h6m-6 4h6m-6 4h4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                @break
            @case('delete')
                <path d="M4 7h16M9 7V4h6v3m3 0-1 14H7L6 7m4 4v6m4-6v6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                @break
            @case('disable')
                <path d="M12 2v10m6.4-6.4a9 9 0 1 1-12.8 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                @break
            @case('approve')
                <path d="m5 12 4 4L19 6" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                @break
            @case('reject')
                <path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                @break
            @case('restore')
                <path d="M4 8v5h5M5.5 17A8 8 0 1 0 6 6.5L4 8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                @break
            @default
                <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="2"/>
        @endswitch
    </svg>
    <span class="sr-only">{{ $label }}</span>
@if ($href)
</a>
@else
</button>
@endif
