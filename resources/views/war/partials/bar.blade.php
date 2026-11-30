{{-- Score bar --}}
<span class="flex h-1 w-14 shrink-0 overflow-hidden rounded-full bg-war-line" aria-hidden="true">
    <span class="flex h-full" style="width: {{ $max > 0 ? round($score / $max * 100, 1) : 0 }}%">
        <span class="h-full bg-war-attack" style="width: {{ $score > 0 ? round($offense / $score * 100, 1) : 0 }}%"></span>
        <span class="h-full bg-war-support" style="width: {{ $score > 0 ? round($support / $score * 100, 1) : 0 }}%"></span>
    </span>
</span>
