{{-- One player row --}}
@php
    // below xl screen the stats are icon + number
    $phoneStats = [
        'kills' => ['bi-crosshair', 'text-war-kills', ''],
        'deaths' => ['bi-emoji-dizzy-fill', 'text-war-deaths', ''],
        'assists' => ['bi-people-fill', 'text-war-assists', ''],
        'bases' => ['bi-flag-fill', 'text-war-bases', ''],
        'offense' => ['bi-fire', 'text-war-attack', 'text-war-attack'],
        'support' => ['bi-heart-pulse-fill', 'text-war-support', 'text-war-support'],
        'tanking' => ['bi-shield-fill', 'text-war-tanking', 'text-war-support'],
    ];
    // performance in this war: icon, colour
    $perfStats = [
        'score_share' => ['bi-trophy-fill', 'text-war-gold'],
        'support_share' => ['bi-heart-pulse-fill', 'text-war-support'],
        'kda' => ['bi-lightning-charge-fill', 'text-war-kills'],
        'kill_share' => ['bi-bullseye', 'text-war-assists'],
        'tank_death' => ['bi-shield-fill-check', 'text-war-tanking'],
        'score_death' => ['bi-gem', 'text-war-gold'],
        'attack_share' => ['bi-pie-chart-fill', 'text-war-attack'],
    ];
    $tip = fn (string $stat) => 'x-on:pointerenter="$event.pointerType === \'mouse\' && tipShow($el, p, \''.$stat.'\')" x-on:pointerleave="$event.pointerType === \'mouse\' && tipHide()" x-on:click.stop="tipTap($event, $el, p, \''.$stat.'\')"';
    $tipLine = 'cursor-help underline decoration-gray-500 decoration-dotted underline-offset-4';
@endphp
<div class="relative flex flex-wrap items-center gap-3 overflow-hidden md:flex-nowrap rounded-xl border-s-3 bg-war-row ps-3 pe-4 ltr:bg-linear-to-r rtl:bg-linear-to-l via-75% to-transparent {{ $big ? 'h-full min-h-28 py-4' : 'min-h-19 py-1.5' }}"
    :class="[style(p.faction).border, ...style(p.faction).tint.split(' ')]">

    {{-- MVP ribbon across the rank corner --}}
    <span x-show="isMvp(p)" class="pointer-events-none absolute -inset-s-11 top-5 w-36 bg-war-gold py-0.5 text-center text-sm font-bold text-black shadow ltr:-rotate-45 rtl:rotate-45">{{ __('war.mvp') }}</span>

    {{-- rank, class, guild + name and faction symbol --}}
    <span class="flex min-w-0 flex-1 items-center gap-2 md:w-56 md:flex-none xl:w-war-lead {{ $big ? '' : 'xl:w-war-lead-wide' }}">
        <span class="flex w-11 shrink-0 justify-center md:w-14" dir="ltr" :aria-label="'#' + p.rank">
            <template x-for="(d, i) in digits(p.rank)" :key="i">
                <img :src="@js(asset('images/war/digits')) + '/' + d + '.webp'" alt="" class="h-8 w-auto md:h-10">
            </template>
        </span>
        <img :src="@js(asset('images/war/classes')) + '/' + p.cls + '.webp'" :alt="@js(__('war.classes'))[p.cls]" width="46" height="46" class="size-9 shrink-0 md:size-11">
        <span class="min-w-0 flex-1">
            <span class="flex items-center justify-center gap-1.5 text-sm text-gray-400 xl:justify-start">
                <img x-show="emblem(p.guild)" :src="emblem(p.guild)" alt="" width="18" height="18" class="size-4.5 rtl:order-last">
                <x-bi-shield-fill x-show="! emblem(p.guild)" class="size-3.5 text-gray-500 rtl:order-last" aria-hidden="true" />
                <span class="truncate" dir="auto" x-text="guildName(p.guild)"></span>
            </span>
            <a :href="playerUrl(p.id)" class="block truncate text-center font-bold hover:underline {{ app()->getLocale() === 'ar' ? 'xl:text-right' : 'xl:text-left' }}" dir="auto" :class="p.rank === 1 && 'text-war-gold'" x-text="p.name"></a>
        </span>
        <span class="hidden shrink-0 bg-current opacity-20 xl:block {{ $big ? 'size-14' : 'size-18 -my-3' }}" aria-hidden="true"
            :class="[style(p.faction).text, style(p.faction).mark]"></span>
    </span>

    {{-- stats spread over the free space from xl and up, smaller screens use the icon stats below --}}
    <span x-show="mode === 'basic'" class="hidden min-w-0 flex-1 grid-cols-7 text-center xl:grid">
        @foreach (['kills' => 'text-white', 'deaths' => 'text-white', 'assists' => 'text-white', 'bases' => 'text-white', 'offense' => 'text-war-attack', 'support' => 'text-war-support', 'tanking' => 'text-war-support'] as $stat => $colour)
            <span class="min-w-0 rounded-md" :class="[gold(p, '{{ $stat }}') && 'text-war-gold text-shadow-gold', key === '{{ $stat }}' && 'bg-war-gold/10']">
                <span class="block leading-tight font-bold {{ $big ? 'text-lg' : 'text-xl' }}" :class="! gold(p, '{{ $stat }}') && '{{ $colour }}'" x-text="p.{{ $stat }}"></span>
                <span class="block text-xxs leading-tight font-bold text-balance uppercase" :class="! gold(p, '{{ $stat }}') && 'text-gray-300'">{{ __("war.stats.{$stat}") }}</span>
            </span>
        @endforeach
    </span>

    {{-- performance in this war: same 7 slots, a tooltip shows what each is made of --}}
    <span x-show="mode === 'advanced'" class="hidden min-w-0 flex-1 grid-cols-7 text-center xl:grid">
        @foreach ($perfStats as $stat => [$icon, $colour])
            <span class="min-w-0 rounded-md" :class="[gold(p, '{{ $stat }}') && 'text-war-gold text-shadow-gold', key === '{{ $stat }}' && 'bg-war-gold/10']">
                <span class="block leading-tight font-bold {{ $big ? 'text-lg' : 'text-xl' }}" :class="! gold(p, '{{ $stat }}') && '{{ $colour }}'">
                    <span class="{{ $tipLine }}" x-text="value(p, '{{ $stat }}')" {!! $tip($stat) !!}></span>
                </span>
                <span class="block text-xxs leading-tight font-bold text-balance uppercase" :class="! gold(p, '{{ $stat }}') && 'text-gray-300'">{{ __("war.week.adv.{$stat}") }}</span>
            </span>
        @endforeach
    </span>

    {{-- total with the attack / support split, against the highest total --}}
    <span class="shrink-0 md:order-last {{ $big ? 'w-24 md:w-32' : 'w-24 md:w-32 lg:w-44' }}">
        <span class="flex items-baseline gap-1.5 whitespace-nowrap" :class="gold(p, 'score') && 'text-war-gold text-shadow-gold'">
            <span class="text-xl font-bold" x-text="p.score"></span>
            <span class="hidden text-xxs font-bold uppercase md:inline" :class="! gold(p, 'score') && 'text-gray-300'">{{ __('war.stats.score') }}</span>
            <span class="text-xxs font-bold md:hidden" :class="! gold(p, 'score') && 'text-gray-300'">{{ __('war.points') }}</span>
        </span>
        <span class="mt-1.5 flex h-1.5 overflow-hidden rounded-full bg-war-line">
            <span class="flex h-full" :style="{ width: percent(p.score, view.max) }">
                <span class="h-full bg-war-attack" :style="{ width: percent(p.offense, p.score) }"></span>
                <span class="h-full bg-war-support" :style="{ width: percent(p.support, p.score) }"></span>
            </span>
        </span>
    </span>

    <span x-show="mode === 'basic'" class="grid basis-full grid-cols-7 gap-1 border-t border-war-line/60 pt-2 text-center md:flex-1 md:basis-auto md:border-t-0 md:pt-0 xl:hidden">
        @foreach ($phoneStats as $stat => [$icon, $iconColour, $numberColour])
            <span class="flex flex-col items-center gap-0.5 rounded-md" :class="key === '{{ $stat }}' && 'bg-war-gold/10'" title="{{ __("war.stats.{$stat}") }}">
                @svg($icon, "size-3.5 {$iconColour}", ['aria-hidden' => 'true'])
                <span class="text-sm font-bold" :class="gold(p, '{{ $stat }}') ? 'text-war-gold text-shadow-gold' : '{{ $numberColour }}'" x-text="p.{{ $stat }}"></span>
                <span class="sr-only">{{ __("war.stats.{$stat}") }}</span>
            </span>
        @endforeach
    </span>
    <span x-show="mode === 'advanced'" class="grid basis-full grid-cols-7 gap-1 border-t border-war-line/60 pt-2 text-center md:flex-1 md:basis-auto md:border-t-0 md:pt-0 xl:hidden">
        @foreach ($perfStats as $stat => [$icon, $colour])
            <span class="flex flex-col items-center gap-0.5 rounded-md" :class="key === '{{ $stat }}' && 'bg-war-gold/10'" title="{{ __("war.week.adv.{$stat}") }}">
                @svg($icon, "size-3.5 {$colour}", ['aria-hidden' => 'true'])
                <span class="text-sm font-bold {{ $tipLine }}" :class="gold(p, '{{ $stat }}') ? 'text-war-gold text-shadow-gold' : '{{ $colour }}'" x-text="value(p, '{{ $stat }}')" {!! $tip($stat) !!}></span>
                <span class="sr-only">{{ __("war.week.adv.{$stat}") }}</span>
            </span>
        @endforeach
    </span>
</div>
