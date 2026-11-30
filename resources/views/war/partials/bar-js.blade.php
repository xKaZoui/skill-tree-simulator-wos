{{-- Score bar for Alpine rows --}}
<span class="flex h-1 w-14 shrink-0 overflow-hidden rounded-full bg-war-line" aria-hidden="true">
    <span class="flex h-full" :style="{ width: percent({{ $row }}.score, max) }">
        <span class="h-full bg-war-attack" :style="{ width: percent({{ $row }}.offense, {{ $row }}.score) }"></span>
        <span class="h-full bg-war-support" :style="{ width: percent({{ $row }}.support, {{ $row }}.score) }"></span>
    </span>
</span>
