{{-- Highest stat card --}}
<div class="relative flex min-h-24 flex-col items-center justify-center overflow-hidden rounded-xl bg-war-row p-2.5 text-center ltr:bg-linear-to-r rtl:bg-linear-to-l via-75% to-transparent"
    :class="holderFactions('{{ $stat }}').length === 1 && ['border-s-3', style(holderFactions('{{ $stat }}')[0]).border, ...style(holderFactions('{{ $stat }}')[0]).tint.split(' ')]">
    <span class="pointer-events-none absolute inset-0 m-auto size-20 bg-current opacity-12" aria-hidden="true"
        x-show="holderFactions('{{ $stat }}').length === 1"
        :class="holderFactions('{{ $stat }}').length === 1 && [style(holderFactions('{{ $stat }}')[0]).text, style(holderFactions('{{ $stat }}')[0]).mark]"></span>
    <span x-show="holderFactions('{{ $stat }}').length > 1" class="absolute inset-y-0 inset-s-0 flex w-0.75 flex-col" aria-hidden="true">
        <template x-for="f in holderFactions('{{ $stat }}')" :key="f">
            <span class="flex-1" :class="style(f).bg"></span>
        </template>
    </span>
    <span class="relative inline-flex items-center gap-1.5 text-xs text-gray-300">
        @svg($icon[0], "size-3.5 {$icon[1]}", ['aria-hidden' => 'true'])
        {{ __("war.highest.{$stat}") }}
    </span>
    <template x-for="h in holders('{{ $stat }}')" :key="h.id">
        <a :href="playerUrl(h.id)" class="relative block max-w-full truncate font-bold hover:underline"
            :class="holderFactions('{{ $stat }}').length > 1 ? ['text-base', style(h.faction).text] : 'text-lg'" x-text="h.name"></a>
    </template>
    <span x-show="holders('{{ $stat }}').length === 0" class="relative text-lg text-gray-500">-</span>
    @if (in_array($stat, ['score', 'offense', 'support', 'kills', 'assists', 'deaths', 'bases', 'tanking']))
        <span class="relative text-sm font-bold {{ $icon[1] }}" x-text="cardValue('{{ $stat }}')"></span>
    @else
        {{-- performance card: the breakdown of the (first) holder on hover / tap --}}
        <span class="relative text-sm font-bold {{ $icon[1] }}">
            <span class="cursor-help underline decoration-gray-500 decoration-dotted underline-offset-4" x-text="cardValue('{{ $stat }}')"
                x-on:pointerenter="$event.pointerType === 'mouse' && holders('{{ $stat }}').length && tipShow($el, holders('{{ $stat }}')[0], '{{ $stat }}')"
                x-on:pointerleave="$event.pointerType === 'mouse' && tipHide()"
                x-on:click.stop="holders('{{ $stat }}').length && tipTap($event, $el, holders('{{ $stat }}')[0], '{{ $stat }}')"></span>
        </span>
    @endif
</div>
