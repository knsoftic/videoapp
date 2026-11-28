@props(['title' => '', 'back' => null, 'close' => false])
{{-- Android-style top app bar (mobile only, hidden on desktop) --}}
<div class="appbar">
    @if ($back)
        <a href="{{ $back }}" class="icon-btn" aria-label="{{ $close ? 'Close' : 'Back' }}">
            <x-icon :name="$close ? 'x' : 'arrow-left'" />
        </a>
    @endif
    <div class="appbar-title">{{ $title }}</div>
    {{ $slot }}
</div>
