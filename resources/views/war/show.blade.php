@php
    $icons = [
        'score' => ['bi-trophy-fill', 'text-war-gold'],
        'offense' => ['bi-fire', 'text-war-attack'],
        'support' => ['bi-heart-pulse-fill', 'text-war-support'],
        'kills' => ['bi-crosshair', 'text-war-kills'],
        'assists' => ['bi-people-fill', 'text-war-assists'],
        'deaths' => ['bi-emoji-dizzy-fill', 'text-war-deaths'],
        'bases' => ['bi-flag-fill', 'text-war-bases'],
        'tanking' => ['bi-shield-fill', 'text-war-tanking'],
        'score_share' => ['bi-trophy-fill', 'text-war-gold'],
        'support_share' => ['bi-heart-pulse-fill', 'text-war-support'],
        'kda' => ['bi-lightning-charge-fill', 'text-war-kills'],
        'kill_share' => ['bi-bullseye', 'text-war-assists'],
        'tank_death' => ['bi-shield-fill-check', 'text-war-tanking'],
        'score_death' => ['bi-gem', 'text-war-gold'],
        'attack_share' => ['bi-pie-chart-fill', 'text-war-attack'],
    ];
    // sort chips of each mode (same order as the row stats)
    $sortBasic = collect(['kills', 'deaths', 'assists', 'bases', 'offense', 'support', 'tanking'])->mapWithKeys(fn ($s) => [$s => ['basic', __("war.short.{$s}")]])->all();
    $sortPerf = collect(['score_share', 'support_share', 'kda', 'kill_share', 'tank_death', 'score_death', 'attack_share'])->mapWithKeys(fn ($s) => [$s => ['advanced', __("war.week.adv.{$s}")]])->all();
    // side cards: stats mode 4 + 4, performance mode 3 + 3
    $cards = ['basic' => [['score', 'offense', 'support', 'kills'], ['assists', 'deaths', 'bases', 'tanking']], 'advanced' => [['score_share', 'support_share', 'kda'], ['kill_share', 'tank_death', 'score_death']]];
    $factionText = ['text-faction-light', 'text-faction-dark', 'text-faction-chaos'];
    $currentDay = $days->first(fn ($day) => $day['wars']->contains('current', true))['key'];
    $chip = 'inline-flex items-center gap-2 rounded-full border px-4 py-2 whitespace-nowrap';
@endphp
<x-layouts.app :title="$title" :page-description="__('war.description')" :noindex="! \App\Models\War::PUBLIC">
    <div class="mx-auto max-w-war space-y-4 px-4 pb-6 font-estedad text-white" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"
        x-data="warPage(@js($payload), @js(__('war.week.detail')))" x-on:click.window="tipHide()" x-on:scroll.window.passive="tipHide()">
        <div x-show="tip.text" x-cloak role="tooltip" class="pointer-events-none fixed z-50 max-w-64 -translate-x-1/2 -translate-y-full rounded-lg border border-war-line bg-war-row px-2.5 py-1.5 text-center text-xs font-bold text-white shadow-lg"
            :style="{ left: tip.x + 'px', top: tip.y + 'px' }" x-text="tip.text"></div>

        {{-- Toolbar --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="sr-only">{{ $title }}</h1>
            <div class="flex flex-wrap items-center gap-3">
                @include('war.partials.tabs', ['active' => 'war', 'warUrl' => route('war', $war->slug), 'weekUrl' => $weekUrl])
                @include('war.partials.search')
            </div>
            <button type="button" x-on:click="sections = ! sections" :aria-expanded="sections"
                class="inline-flex items-center gap-2 rounded-xl border border-war-line bg-war-panel px-4 py-2.5 text-sm font-bold hover:bg-war-row">
                <x-bi-table class="size-4" aria-hidden="true" />
                <span x-text="sections ? @js(__('war.hide_sections')) : @js(__('war.show_sections'))">{{ __('war.show_sections') }}</span>
            </button>
        </div>

        {{-- Day, then the wars of that day --}}
        <nav class="space-y-3 rounded-2xl bg-war-panel p-4" aria-label="{{ $title }}" x-data="{ day: @js($currentDay) }">
            <div class="flex items-center gap-3">
                <span class="w-12 shrink-0 text-sm text-gray-400">{{ __('war.day') }}</span>
                {{-- scroll the selected day / war into view --}}
                <div class="flex flex-1 gap-2 overflow-x-auto pb-1" x-init="$nextTick(() => $centerCurrent($el))">
                    @foreach ($days as $item)
                        @if ($item['wars']->isEmpty())
                            <span class="{{ $chip }} border-war-line text-gray-500">{{ $item['label'] }}</span>
                        @else
                            <button type="button" x-on:click="day = @js($item['key'])" :aria-pressed="day === @js($item['key'])"
                                class="{{ $chip }} font-bold"
                                :class="day === @js($item['key']) ? 'border-war-gold bg-war-gold text-black' : 'border-war-line hover:bg-war-row'">
                                <span class="inline-flex size-5 items-center justify-center rounded-full text-xs"
                                    :class="day === @js($item['key']) ? 'bg-black/15' : 'bg-war-line'">{{ $item['wars']->count() }}</span>
                                {{ $item['label'] }}
                            </button>
                        @endif
                    @endforeach
                </div>
                @if ($older)
                    <a href="{{ route('war', $older->slug) }}" class="shrink-0 rounded-full border border-war-line p-2 hover:bg-war-row" title="{{ __('war.older') }}" aria-label="{{ __('war.older') }}">
                        <x-bi-chevron-left class="size-4 ltr:rotate-180" aria-hidden="true" />
                    </a>
                @endif
                @if ($newer)
                    <a href="{{ route('war', $newer->slug) }}" class="shrink-0 rounded-full border border-war-line p-2 hover:bg-war-row" title="{{ __('war.newer') }}" aria-label="{{ __('war.newer') }}">
                        <x-bi-chevron-right class="size-4 ltr:rotate-180" aria-hidden="true" />
                    </a>
                @endif
            </div>
            <div class="flex items-center gap-3">
                <span class="w-12 shrink-0 text-sm text-gray-400">{{ __('war.war') }}</span>
                @foreach ($days as $item)
                    <div class="flex flex-1 gap-2 overflow-x-auto pb-1" x-init="$nextTick(() => $centerCurrent($el))" x-show="day === @js($item['key'])" @if ($item['key'] !== $currentDay) x-cloak @endif>
                        @foreach ($item['wars'] as $entry)
                            <a href="{{ $entry['url'] }}" @if ($entry['current']) aria-current="page" @endif
                                class="{{ $chip }} {{ $entry['current'] ? 'border-war-gold bg-war-gold text-black' : 'border-war-line hover:bg-war-row' }}">
                                <x-bi-clock class="size-4" aria-hidden="true" />
                                <bdi class="font-bold">{{ $entry['time'] }}</bdi>
                                <span class="text-xs {{ $entry['current'] ? 'text-black/70' : 'text-gray-400' }}">{{ __('war.players_count', ['count' => $entry['players']]) }}</span>
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </nav>

        {{-- This war data with date, winning faction and players --}}
        <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 rounded-2xl bg-war-panel px-5 py-3.5 text-sm lg:grid lg:grid-cols-3">
            <span class="inline-flex items-center gap-2">
                <x-bi-calendar-event-fill class="size-4 text-faction-light" aria-hidden="true" />
                <span class="text-gray-400">{{ __('war.held_at') }}</span>
                <span class="font-bold whitespace-nowrap">{{ $date }} · <bdi>{{ $time }}</bdi></span>
            </span>
            <span class="inline-flex items-center gap-2 lg:justify-self-center">
                <x-bi-trophy-fill class="size-4 text-war-gold" aria-hidden="true" />
                <span class="text-gray-400">{{ __('war.winner') }}:</span>
                @if ($war->winner_faction !== null)
                    <span class="inline-flex items-center gap-1.5 font-bold {{ $factionText[$war->winner_faction] }}">
                        <img src="{{ asset("images/war/factions/icon-{$war->winner_faction}.webp") }}" alt="" width="64" height="64" class="size-5 rounded-xs">
                        {{ __('war.factions')[$war->winner_faction] }}
                    </span>
                @else
                    <span class="text-gray-500">{{ __('war.no_winner') }}</span>
                @endif
            </span>
            <span class="inline-flex flex-wrap gap-x-1.5 text-xs font-bold text-gray-300 lg:justify-self-end">
                <span>{{ __('war.players_count', ['count' => $war->total_players]) }}:</span>
                @foreach ($factionCounts as $f => $n)
                    <span class="whitespace-nowrap {{ $factionText[$f] }}">{{ $n }} {{ __('war.factions')[$f] }}</span>
                @endforeach
            </span>
            @include('war.partials.source', ['noteClass' => 'basis-full border-t border-war-line/60 pt-2 lg:col-span-3', 'sourceUrl' => $war->sourceUrl()])
        </div>

        {{-- Factions and guilds of this war (hidden until "show sections") --}}
        @foreach (['factions' => ['faction', 'bi-flag-fill'], 'guilds' => ['guild', 'bi-shield-fill']] as $list => [$column, $icon])
            {{-- a link ending in #guilds opens the guild ranking and scrolls to it --}}
            <section id="{{ $list }}" x-show="sections" x-cloak x-data="{ open: location.hash === '#{{ $list }}' }"
                x-init="open && $nextTick(() => $el.scrollIntoView({ block: 'start' }))" class="scroll-mt-4 rounded-2xl bg-war-panel p-4">
                <div class="flex items-center justify-between">
                    <h2 class="inline-flex items-center gap-2 font-bold">
                        @svg($icon, 'size-4 text-war-gold', ['aria-hidden' => 'true'])
                        {{ __("war.{$list}_title") }}
                    </h2>
                    <button type="button" x-on:click="open = ! open" :aria-expanded="open"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-war-line px-3 py-1 text-xs text-gray-300 hover:bg-war-row">
                        <span x-text="open ? @js(__('war.hide')) : @js(__('war.show'))"></span>
                        <x-bi-chevron-down class="size-3 duration-200" ::class="open && 'rotate-180'" aria-hidden="true" />
                    </button>
                </div>
                <div x-show="open" x-cloak class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-3xl text-sm">
                        <thead>
                            <tr class="border-b border-war-line text-xs text-gray-400">
                                <th scope="col" class="px-3 py-2 text-start font-normal">{{ __("war.{$column}") }}</th>
                                <th scope="col" class="px-3 py-2 text-start font-normal">{{ __('war.players') }}</th>
                                @foreach (['score', 'offense', 'support', 'kills', 'deaths', 'assists'] as $stat)
                                    <th scope="col" class="px-3 py-2 text-start font-normal">{{ __("war.short.{$stat}") }}</th>
                                @endforeach
                                <th scope="col" colspan="2" class="px-3 py-2 text-start font-normal">{{ __('war.best') }}</th>
                            </tr>
                        </thead>
                        <tbody class="tabular-nums tracking-wider">
                            <template x-for="row in {{ $list }}" :key="String(row.key)">
                                <tr class="border-b border-war-line/50">
                                    <th scope="row" class="px-3 py-2 text-start font-bold">
                                        @if ($column === 'faction')
                                            <span class="flex items-center gap-2" :class="style(row.key).text">
                                                <img :src="@js(asset('images/war/factions')) + '/icon-' + row.key + '.webp'" alt="" width="64" height="64" class="size-5 rounded-xs">
                                                <span x-text="@js(__('war.factions'))[row.key]"></span>
                                            </span>
                                        @else
                                            <span class="flex items-center gap-2">
                                                <img x-show="emblem(row.key)" :src="emblem(row.key)" alt="" width="20" height="20" class="size-5 rtl:order-last">
                                                <x-bi-shield-fill x-show="! emblem(row.key)" class="size-4 text-gray-500 rtl:order-last" aria-hidden="true" />
                                                <span x-text="guildName(row.key)"></span>
                                            </span>
                                        @endif
                                    </th>
                                    <td class="px-3 py-2 text-gray-300" x-text="row.count"></td>
                                    <td class="px-3 py-2 font-bold" x-text="number(row.score)"></td>
                                    <td class="px-3 py-2 text-war-attack" x-text="number(row.offense)"></td>
                                    <td class="px-3 py-2 text-war-support" x-text="number(row.support)"></td>
                                    <td class="px-3 py-2 text-gray-300" x-text="number(row.kills)"></td>
                                    <td class="px-3 py-2 text-gray-300" x-text="number(row.deaths)"></td>
                                    <td class="px-3 py-2 text-gray-300" x-text="number(row.assists)"></td>
                                    <td class="py-2 ps-3 font-bold tracking-normal whitespace-nowrap" :class="style(row.best.faction).text" x-text="row.best.name"></td>
                                    <td class="w-14 py-2 ps-2 pe-3">
                                        <span class="block text-xs font-bold" x-text="number(row.best.score)"></span>
                                        <span class="flex h-1 w-14 overflow-hidden rounded-full bg-war-line">
                                            <span class="bg-war-attack" :style="{ width: percent(row.best.offense, row.best.score) }"></span>
                                            <span class="bg-war-support" :style="{ width: percent(row.best.support, row.best.score) }"></span>
                                        </span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach

        {{-- Class filter re-ranks the list and the side cards and the gold highlights --}}
        <div class="flex flex-wrap items-center gap-2 pt-2">
            @foreach ([0, 1, 2, 3] as $cls)
                <button type="button" x-on:click="cls = {{ $cls }}" :aria-pressed="cls === {{ $cls }}"
                    class="{{ $chip }} bg-war-panel py-1.5 font-bold"
                    :class="cls === {{ $cls }} ? 'border-war-gold' : 'border-war-line hover:bg-war-row'">
                    @if ($cls)
                        <img src="{{ asset("images/war/classes/{$cls}.webp") }}" alt="" width="46" height="46" class="size-6">
                        {{ __('war.classes')[$cls] }}
                    @else
                        {{ __('war.all') }}
                    @endif
                    <span class="text-xs font-normal text-gray-400" x-text="count({{ $cls }})"></span>
                </button>
            @endforeach
            <button type="button" x-on:click="showBest = ! showBest" :aria-expanded="showBest"
                class="{{ $chip }} bg-war-panel py-1.5 font-bold hover:bg-war-row"
                :class="showBest ? 'border-war-gold' : 'border-war-line'">
                <x-bi-trophy-fill class="size-4" ::class="showBest ? 'text-war-gold' : 'text-gray-300'" aria-hidden="true" />
                {{ __('war.best_per_class') }}
                <x-bi-chevron-down class="size-3 duration-200" ::class="showBest && 'rotate-180'" aria-hidden="true" />
            </button>
            {{-- stats (default) or performance --}}
            <div class="ms-auto inline-flex rounded-xl bg-war-panel p-1 text-sm font-bold">
                @foreach (['advanced', 'basic'] as $mode)
                    <button type="button" x-on:click="setMode('{{ $mode }}')" :aria-pressed="mode === '{{ $mode }}'" class="cursor-pointer rounded-lg px-3 py-1"
                        :class="mode === '{{ $mode }}' ? 'bg-war-gold text-black' : 'text-gray-300 hover:text-white'">{{ __("war.week.{$mode}") }}</button>
                @endforeach
            </div>
        </div>

        {{-- sort the list by any stat of the mode on screen (the rank digits follow, the side cards don't change) --}}
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
            <span class="shrink-0 text-xs text-gray-400">{{ __('war.week.sort_by') }}</span>
            @foreach (['score' => [null, __('war.short.score')]] + $sortBasic + $sortPerf as $stat => [$modeOf, $label])
                {{-- hover: how a performance stat is worked out, or the full name of a stat --}}
                <button type="button" x-on:click="sort('{{ $stat }}')" :aria-pressed="key === '{{ $stat }}'"
                    title="{{ $modeOf === 'advanced' ? __("war.week.adv_hint.{$stat}") : __("war.stats.{$stat}") }}"
                    @if ($modeOf) x-show="mode === '{{ $modeOf }}'" @endif
                    class="inline-flex shrink-0 cursor-pointer items-center gap-1 rounded-full border px-2.5 py-1 text-xs font-bold whitespace-nowrap"
                    :class="key === '{{ $stat }}' ? 'border-war-gold text-war-gold' : 'border-war-line text-gray-300 hover:text-white'">
                    @svg($icons[$stat][0], "size-3 {$icons[$stat][1]}", ['aria-hidden' => 'true'])
                    {{ $label }}
                    <x-bi-caret-down-fill x-show="key === '{{ $stat }}'" class="size-2.5 duration-200" ::class="! desc && 'rotate-180'" aria-hidden="true" />
                </button>
            @endforeach
        </div>

        {{-- Best warrior, archer and mage filters --}}
        <div x-show="showBest" x-cloak x-transition.opacity class="grid gap-3 sm:grid-cols-3">
            <template x-for="item in best" :key="item.cls">
                @include('war.partials.best')
            </template>
        </div>

        {{-- Side cards --}}
        <div class="grid gap-x-3 gap-y-2 xl:grid-cols-war-top">
            @foreach ($cards as $mode => [$side])
                <div x-show="mode === '{{ $mode }}'" class="order-2 grid grid-cols-2 gap-x-3 gap-y-2 xl:order-1 xl:grid-cols-1 {{ count($side) === 4 ? 'sm:grid-cols-4' : 'sm:grid-cols-3' }}">
                    @foreach ($side as $stat)
                        @include('war.partials.card', ['stat' => $stat, 'icon' => $icons[$stat]])
                    @endforeach
                </div>
            @endforeach
            <div class="order-1 grid min-w-0 gap-2 xl:order-2">
                <template x-for="p in view.top" :key="p.id">
                    @include('war.partials.row', ['big' => true])
                </template>
            </div>
            @foreach ($cards as $mode => [, $side])
                <div x-show="mode === '{{ $mode }}'" class="order-3 grid grid-cols-2 gap-x-3 gap-y-2 xl:grid-cols-1 {{ count($side) === 4 ? 'sm:grid-cols-4' : 'sm:grid-cols-3' }}">
                    @foreach ($side as $stat)
                        @include('war.partials.card', ['stat' => $stat, 'icon' => $icons[$stat]])
                    @endforeach
                </div>
            @endforeach
        </div>

        {{-- Rest of the list from 4 down --}}
        <div class="space-y-2">
            <template x-for="p in view.rest" :key="p.id">
                @include('war.partials.row', ['big' => false])
            </template>
        </div>
    </div>
</x-layouts.app>
