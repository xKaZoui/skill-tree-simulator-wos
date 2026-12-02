{{-- Rank as a bar with #rank beside it --}}
<span class="mt-auto flex items-center gap-1.5 pt-1.5" title="#{{ $rank }} / {{ $of }}">
    <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-war-line">
        <span class="block h-full rounded-full bg-war-gold" style="width: {{ $of > 0 ? round(($of - $rank + 1) / $of * 100, 1) : 0 }}%"></span>
    </span>
    <span class="text-xs text-gray-400" dir="ltr">#{{ $rank }}</span>
</span>
