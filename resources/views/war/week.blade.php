@php
    $factionText = ['text-faction-light', 'text-faction-dark', 'text-faction-chaos'];
    $th = 'px-3 py-2 text-start font-normal whitespace-nowrap';
    $td = 'px-3 py-2 whitespace-nowrap';
    $link = 'text-gray-300 underline decoration-gray-500 decoration-dotted underline-offset-4 hover:text-white';
    $max = fn ($rows) => max(1, $rows->max('score') ?? 0);
    $playerUrl = fn (int $id) => route('war.player', [$id, $stats->sunday->toDateString()]);
    $factionBorder = ['border-faction-light', 'border-faction-dark', 'border-faction-chaos'];
    $factionTint = ['from-faction-light/14 via-faction-light/3', 'from-faction-dark/14 via-faction-dark/3', 'from-faction-chaos/14 via-faction-chaos/3'];
    $chip = 'inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-full border bg-war-row px-3 py-1 text-sm font-bold whitespace-nowrap';
    // names written in the other direction still sit on the page's side
    $side = app()->getLocale() === 'ar' ? 'text-right' : 'text-left';
    // players table columns: icon, its colour, label
    $columns = [
        'wars' => ['bi-calendar-week', 'text-gray-300', __('war.week.wars')],
        'guild' => ['bi-shield-shaded', 'text-gray-300', __('war.guild')],
        'score' => ['bi-trophy-fill', 'text-war-gold', __('war.short.score')],
        'offense' => ['bi-fire', 'text-war-attack', __('war.short.offense')],
        'support' => ['bi-heart-pulse-fill', 'text-war-support', __('war.short.support')],
        'average' => ['bi-graph-up', 'text-gray-300', __('war.week.average')],
        'kills' => ['bi-crosshair', 'text-war-kills', __('war.short.kills')],
        'deaths' => ['bi-emoji-dizzy-fill', 'text-war-deaths', __('war.short.deaths')],
        'assists' => ['bi-people-fill', 'text-war-assists', __('war.short.assists')],
        'tanking' => ['bi-shield-fill', 'text-war-tanking', __('war.short.tanking')],
        'bases' => ['bi-flag-fill', 'text-war-bases', __('war.short.bases')],
        'score_share' => ['bi-trophy-fill', 'text-war-gold', __('war.week.adv.score_share')],
        'support_share' => ['bi-heart-pulse-fill', 'text-war-support', __('war.week.adv.support_share')],
        'kda' => ['bi-lightning-charge-fill', 'text-war-kills', __('war.week.adv.kda')],
        'kill_share' => ['bi-bullseye', 'text-war-assists', __('war.week.adv.kill_share')],
        'tank_death' => ['bi-shield-fill-check', 'text-war-tanking', __('war.week.adv.tank_death')],
        'score_death' => ['bi-gem', 'text-war-gold', __('war.week.adv.score_death')],
        'win_rate' => ['bi-trophy', 'text-war-gold', __('war.week.adv.win_rate')],
        'mvp_rate' => ['bi-award-fill', 'text-war-gold', __('war.week.adv.mvp_rate')],
        'bases_war' => ['bi-flag', 'text-war-bases', __('war.week.adv.bases_war')],
        'attack_share' => ['bi-pie-chart-fill', 'text-war-attack', __('war.week.adv.attack_share')],
    ];
    // breakdown tooltip on an advanced stat (js = the stat key as JavaScript)
    $tip = fn (string $js) => 'x-on:pointerenter="$event.pointerType === \'mouse\' && tipShow($el, p, '.$js.')" x-on:pointerleave="$event.pointerType === \'mouse\' && tipHide()" x-on:click.stop="tipTap($event, $el, p, '.$js.')"';
    $tipLine = 'cursor-help underline decoration-gray-500 decoration-dotted underline-offset-4';
    // which stats each mode shows (wars and guild in both)
    $modeStats = ['basic' => ['score', 'offense', 'support', 'average', 'kills', 'deaths', 'assists', 'tanking', 'bases'], 'advanced' => ['score_share', 'support_share', 'kda', 'kill_share', 'tank_death', 'score_death', 'win_rate', 'mvp_rate', 'bases_war', 'attack_share']];
@endphp
<x-layouts.app :title="$title" :page-description="__('war.week.description')" :noindex="! \App\Models\War::PUBLIC">
    <div class="mx-auto max-w-war space-y-4 px-4 pb-6 font-estedad text-white" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

        <div class="flex flex-wrap items-center gap-3">
            <h1 class="sr-only">{{ $title }} · {{ $range }}</h1>
            @include('war.partials.tabs', ['active' => 'week', 'weekUrl' => route('war.week', $stats->sunday->toDateString())])
            @include('war.partials.search')
        </div>
        @include('war.partials.source', ['noteClass' => 'px-1'])

        {{-- Week picker and the wars of the week --}}
        <section class="space-y-3 rounded-2xl bg-war-panel p-4">
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                    <button type="button" x-on:click="open = ! open" :aria-expanded="open"
                        class="inline-flex items-center gap-2 rounded-xl border border-war-line bg-war-row px-4 py-2 font-bold hover:border-war-gold">
                        {{ $range }}
                        <x-bi-chevron-down class="size-3.5 duration-200" ::class="open && 'rotate-180'" aria-hidden="true" />
                    </button>
                    <div x-show="open" x-cloak x-transition.opacity.duration.150ms
                        class="absolute inset-s-0 top-full z-20 mt-1 min-w-full rounded-xl border border-war-line bg-war-row p-1 shadow-lg">
                        @foreach ($weeks as $week)
                            <a href="{{ $week['url'] }}" @if ($week['current']) aria-current="page" @endif
                                class="block rounded-lg px-3 py-1.5 text-sm font-bold whitespace-nowrap {{ $week['current'] ? 'bg-war-line text-war-gold' : 'hover:bg-war-line' }}">{{ $week['label'] }}</a>
                        @endforeach
                    </div>
                </div>
                <span class="text-sm text-gray-400">{{ __('war.week.saved', ['count' => $stats->wars->count(), 'max' => \App\Wars\WeekStats::MAX_WARS]) }}</span>
            </div>
            {{-- the week day by day --}}
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-7">
                @foreach ($days as $day)
                    <div class="rounded-xl bg-war-row p-2">
                        <div class="mb-1.5 px-1">
                            <span class="block font-bold whitespace-nowrap">{{ $day['name'] }}</span>
                            <span class="block text-xs whitespace-nowrap text-gray-400">{{ $day['date'] }}</span>
                        </div>
                        <div class="space-y-1">
                            @forelse ($day['wars'] as $item)
                                <a href="{{ $item['url'] }}" class="flex items-center gap-1.5 rounded-lg border border-war-line px-2 py-1 text-sm hover:border-war-gold">
                                    @if ($item['winner'] !== null)
                                        <img src="{{ asset("images/war/factions/icon-{$item['winner']}.webp") }}" alt="{{ __('war.factions')[$item['winner']] }}" width="64" height="64" class="size-4 rounded-xs">
                                    @else
                                        <x-bi-dash-circle class="size-4 text-gray-500" aria-hidden="true" />
                                    @endif
                                    <bdi class="font-bold">{{ $item['time'] }}</bdi>
                                    <span class="ms-auto text-xs text-gray-400">{{ $item['players'] }}</span>
                                </a>
                            @empty
                                <div class="px-1 text-sm text-gray-500">-</div>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        @if ($stats->wars->isEmpty())
            <p class="rounded-2xl bg-war-panel p-6 text-center text-gray-400">{{ __('war.week.none') }}</p>
        @else
            {{-- Faction wins and the most MVPs --}}
            <div class="grid gap-4 lg:grid-cols-2">
                <section class="min-w-0 rounded-2xl bg-war-panel p-4">
                    <h2 class="mb-3 inline-flex items-center gap-2 font-bold"><x-bi-flag-fill class="size-4 text-war-gold" aria-hidden="true" />{{ __('war.week.faction_wins') }}</h2>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach ($wins['wins'] as $faction => $count)
                            <div class="rounded-xl border-s-3 bg-war-row px-3 py-2 {{ ['border-faction-light', 'border-faction-dark', 'border-faction-chaos'][$faction] }}">
                                <span class="flex items-center gap-1.5 text-sm font-bold {{ $factionText[$faction] }}">
                                    <img src="{{ asset("images/war/factions/icon-{$faction}.webp") }}" alt="" width="64" height="64" class="size-4 rounded-xs">
                                    {{ __('war.factions')[$faction] }}
                                </span>
                                <span class="text-2xl font-bold {{ $factionText[$faction] }}">{{ $count }}</span>
                            </div>
                        @endforeach
                        <div class="rounded-xl border-s-3 border-war-line bg-war-row px-3 py-2">
                            <span class="flex items-center gap-1.5 text-sm font-bold text-gray-400"><x-bi-dash-circle class="size-4" aria-hidden="true" />{{ __('war.week.not_set') }}</span>
                            <span class="text-2xl font-bold text-gray-300">{{ $wins['none'] }}</span>
                        </div>
                    </div>
                </section>
                <section class="min-w-0 rounded-2xl bg-war-panel p-4">
                    <h2 class="mb-3 inline-flex items-center gap-2 font-bold"><img src="{{ asset('images/war/crown.webp') }}" alt="" width="64" height="64" class="size-5">{{ __('war.week.most_mvp') }}</h2>
                    @if ($mvps->isEmpty())
                        <p class="text-sm text-gray-500">-</p>
                    @else
                        {{-- one line per number of MVPs --}}
                        <div class="space-y-2">
                            @foreach ($mvps->groupBy('mvps') as $times => $holders)
                                <div class="flex items-start gap-3">
                                    <span class="inline-flex w-14 shrink-0 items-center gap-1 py-1 font-bold text-war-gold">
                                        <img src="{{ asset('images/war/crown.webp') }}" alt="" width="64" height="64" class="size-4 rtl:order-last">
                                        <span dir="ltr">× {{ $times }}</span>
                                    </span>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach ($holders as $player)
                                            <a href="{{ $playerUrl($player['id']) }}" class="rounded-full bg-war-row px-3 py-1 text-sm font-bold hover:bg-war-line {{ $factionText[$player['faction']] }}">{{ $player['name'] }}</a>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>

            {{-- The week's players: best-of cards, faction and class filters, one table ranked by any column --}}
            <section class="rounded-2xl bg-war-panel p-4" x-data="weekPlayers(@js($playerRows), 10, @js(__('war.week.detail')), {{ \App\Wars\WeekStats::MIN_WARS }})"
                x-on:click.window="tipHide()" x-on:scroll.window.passive="tipHide()">
                <div x-show="tip.text" x-cloak role="tooltip" class="pointer-events-none fixed z-50 max-w-64 -translate-x-1/2 -translate-y-full rounded-lg border border-war-line bg-war-row px-2.5 py-1.5 text-center text-xs font-bold text-white shadow-lg"
                    :style="{ left: tip.x + 'px', top: tip.y + 'px' }" x-text="tip.text"></div>
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="inline-flex items-center gap-2 font-bold"><x-bi-trophy-fill class="size-4 text-war-gold" aria-hidden="true" />{{ __('war.week.top_players') }}</h2>
                    {{-- advanced (default) or basic stats --}}
                    <div class="inline-flex rounded-xl bg-war-row p-1 text-sm font-bold">
                        @foreach (['advanced', 'basic'] as $mode)
                            <button type="button" x-on:click="setMode('{{ $mode }}')" :aria-pressed="mode === '{{ $mode }}'" class="cursor-pointer rounded-lg px-3 py-1"
                                :class="mode === '{{ $mode }}' ? 'bg-war-gold text-black' : 'text-gray-300 hover:text-white'">{{ __("war.week.{$mode}") }}</button>
                        @endforeach
                    </div>
                </div>

                {{-- best of each class and faction, a click shows that filter --}}
                <div class="mb-4 grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-6">
                    @foreach ($leaders as $card)
                        @php($faction = $card['player']['faction'])
                        <button type="button" x-on:click="pick(@js($card['filter'][0]), @js($card['filter'][1]))"
                            class="relative flex min-h-24 cursor-pointer flex-col items-center justify-center overflow-hidden rounded-xl border-s-3 bg-war-row p-2.5 text-center hover:brightness-125 ltr:bg-linear-to-r rtl:bg-linear-to-l via-75% to-transparent {{ $factionBorder[$faction] }} {{ $factionTint[$faction] }}">
                            <span class="pointer-events-none absolute inset-0 m-auto size-20 bg-current opacity-12 faction-mark-{{ $faction }} {{ $factionText[$faction] }}" aria-hidden="true"></span>
                            <span class="relative inline-flex items-center gap-1.5 text-xs whitespace-nowrap text-gray-300">
                                <img src="{{ $card['icon'] }}" alt="" width="46" height="46" class="size-4 rounded-xs">
                                {{ $card['title'] }}
                            </span>
                            <span class="relative block max-w-full truncate text-lg font-bold" dir="auto">{{ $card['player']['name'] }}</span>
                            <span class="relative text-sm font-bold text-war-gold">{{ number_format($card['player']['score']) }} {{ __('war.points') }}</span>
                        </button>
                    @endforeach
                </div>

                {{-- filters (they combine), each count follows the other filter --}}
                <div class="mb-3 flex flex-wrap gap-2 lg:gap-x-6">
                    <div class="flex gap-1.5 overflow-x-auto">
                        @foreach ([null, 0, 1, 2] as $f)
                            <button type="button" x-on:click="faction = @js($f); all = false" :aria-pressed="faction === @js($f)"
                                class="{{ $chip }}" :class="faction === @js($f) ? 'border-war-gold text-war-gold' : 'border-war-line hover:bg-war-row'">
                                @if ($f === null)
                                    {{ __('war.all') }}
                                @else
                                    <img src="{{ asset("images/war/factions/icon-{$f}.webp") }}" alt="" width="64" height="64" class="size-4 rounded-xs">
                                    <span class="{{ $factionText[$f] }}">{{ __('war.factions')[$f] }}</span>
                                @endif
                                <span class="text-xs font-normal text-gray-400" x-text="count(@js($f), cls)"></span>
                            </button>
                        @endforeach
                    </div>
                    <div class="flex gap-1.5 overflow-x-auto">
                        @foreach ([null, 1, 2, 3] as $c)
                            <button type="button" x-on:click="cls = @js($c); all = false" :aria-pressed="cls === @js($c)"
                                class="{{ $chip }}" :class="cls === @js($c) ? 'border-war-gold text-war-gold' : 'border-war-line hover:bg-war-row'">
                                @if ($c === null)
                                    {{ __('war.week.all_classes') }}
                                @else
                                    <img src="{{ asset("images/war/classes/{$c}.webp") }}" alt="" width="46" height="46" class="size-5">
                                    {{ __('war.week.classes')[$c] }}
                                @endif
                                <span class="text-xs font-normal text-gray-400" x-text="count(faction, @js($c))"></span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <p x-show="! rows.length" class="py-6 text-center text-sm text-gray-400">{{ __('war.week.no_players') }}</p>

                {{-- phones: sort buttons, then one card per player with the sorted stat big --}}
                <div x-show="rows.length" class="md:hidden">
                    <div class="mb-2 flex items-center gap-1.5 overflow-x-auto">
                        <span class="shrink-0 text-xs text-gray-400">{{ __('war.week.sort_by') }}</span>
                        @foreach ($columns as $stat => [$icon, $colour, $label])
                            <button type="button" x-on:click="sort('{{ $stat }}')" :aria-pressed="key === '{{ $stat }}'"
                                @unless (in_array($stat, ['wars', 'guild'])) x-show="mode === '{{ in_array($stat, $modeStats['basic']) ? 'basic' : 'advanced' }}'" @endunless
                                class="inline-flex shrink-0 items-center gap-1 rounded-full border px-2.5 py-1 text-xs font-bold whitespace-nowrap"
                                :class="key === '{{ $stat }}' ? 'border-war-gold text-war-gold' : 'border-war-line text-gray-300'">
                                @svg($icon, "size-3 {$colour}", ['aria-hidden' => 'true'])
                                {{ $label }}
                                <x-bi-caret-down-fill x-show="key === '{{ $stat }}'" class="size-2.5 duration-200" ::class="! desc && 'rotate-180'" aria-hidden="true" />
                            </button>
                        @endforeach
                    </div>
                    <div class="space-y-1.5">
                        <template x-for="p in list" :key="p.id">
                            <div class="rounded-xl bg-war-row p-2">
                                <div class="flex items-center gap-2">
                                    <span class="w-6 shrink-0 text-center font-bold text-gray-400" x-text="p.pos"></span>
                                    <img :src="@js(asset('images/war/classes')) + '/' + p.cls + '.webp'" alt="" width="46" height="46" class="size-8 shrink-0">
                                    <span class="relative flex min-w-0 flex-1 items-center gap-2 overflow-hidden rounded-lg border-s-3 px-2 py-0.5 ltr:bg-linear-to-r rtl:bg-linear-to-l via-75% to-transparent"
                                        :class="[style(p.faction).border, ...style(p.faction).tint.split(' ')]">
                                        <span class="min-w-0 flex-1">
                                            <a :href="@js(url('/war/player')) + '/' + p.id + '/' + @js($stats->sunday->toDateString())" class="block truncate font-bold hover:underline {{ $side }}" dir="auto" :class="style(p.faction).text" x-text="p.name"></a>
                                            <span class="block truncate text-xs text-gray-400 {{ $side }}" dir="auto" x-text="(p.guild_name ?? @js(__('war.no_guild'))) + ' · ' + p.wars + ' ' + @js(__('war.week.wars'))"></span>
                                        </span>
                                        <span class="size-8 shrink-0 bg-current opacity-20" :class="[style(p.faction).text, style(p.faction).mark]" aria-hidden="true"></span>
                                    </span>
                                    {{-- the stat it's sorted by --}}
                                    <span class="w-14 shrink-0 text-center">
                                        <span class="block text-lg font-bold" :class="@js(collect($columns)->map(fn ($c) => $c[1]))[shown]" x-text="value(p, shown)" {!! $tip('shown') !!}></span>
                                        <span class="block text-xxs text-gray-400" x-text="@js(collect($columns)->map(fn ($c) => $c[2]))[shown]"></span>
                                    </span>
                                </div>
                                @foreach (['basic' => ['score', 'offense', 'support', 'kills', 'deaths', 'assists', 'tanking', 'bases'], 'advanced' => $modeStats['advanced']] as $mode => $cardStats)
                                    <div x-show="mode === '{{ $mode }}'" class="mt-1.5 grid gap-0.5 text-center text-xs {{ count($cardStats) > 8 ? 'grid-cols-5' : 'grid-cols-8' }}">
                                        @foreach ($cardStats as $stat)
                                            <span class="flex flex-col items-center gap-0.5 rounded-md py-0.5" :class="shown === '{{ $stat }}' ? 'bg-war-gold/15 font-bold text-white' : 'text-gray-300'" title="{{ $columns[$stat][2] }}">
                                                @svg($columns[$stat][0], "size-3 {$columns[$stat][1]}", ['aria-hidden' => 'true'])
                                                @if (in_array($stat, $modeStats['advanced']))
                                                    <span class="{{ $tipLine }}" x-text="value(p, '{{ $stat }}')" {!! $tip("'{$stat}'") !!}></span>
                                                @else
                                                    <span x-text="value(p, '{{ $stat }}')"></span>
                                                @endif
                                            </span>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </template>
                    </div>
                </div>

                {{-- tablets and up: the table --}}
                <div x-show="rows.length" class="hidden overflow-x-auto md:block">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-war-line text-xs text-gray-400">
                                <th scope="col" class="{{ $th }}">#</th>
                                <th scope="col" class="{{ $th }}">{{ __('war.week.player') }}</th>
                                @include('war.partials.sort', ['key' => 'guild', 'label' => __('war.guild')])
                                @include('war.partials.sort', ['key' => 'wars', 'label' => __('war.week.wars'), 'center' => true])
                                @include('war.partials.sort', ['key' => 'score', 'show' => "mode === 'basic'", 'label' => __('war.short.score')])
                                @include('war.partials.sort', ['key' => 'offense', 'show' => "mode === 'basic'", 'label' => __('war.short.offense'), 'colour' => 'text-war-attack'])
                                @include('war.partials.sort', ['key' => 'support', 'show' => "mode === 'basic'", 'label' => __('war.short.support'), 'colour' => 'text-war-support'])
                                @include('war.partials.sort', ['key' => 'average', 'show' => "mode === 'basic'", 'label' => __('war.week.average')])
                                @include('war.partials.sort', ['key' => 'kills', 'show' => "mode === 'basic'", 'label' => __('war.short.kills')])
                                @include('war.partials.sort', ['key' => 'deaths', 'show' => "mode === 'basic'", 'label' => __('war.short.deaths')])
                                @include('war.partials.sort', ['key' => 'assists', 'show' => "mode === 'basic'", 'label' => __('war.short.assists')])
                                @include('war.partials.sort', ['key' => 'tanking', 'show' => "mode === 'basic'", 'label' => __('war.short.tanking')])
                                @include('war.partials.sort', ['key' => 'bases', 'show' => "mode === 'basic'", 'label' => __('war.short.bases')])
                                @foreach ($modeStats['advanced'] as $stat)
                                    @include('war.partials.sort', ['key' => $stat, 'show' => "mode === 'advanced'", 'label' => $columns[$stat][2], 'hint' => __("war.week.adv_hint.{$stat}"), 'wrap' => true])
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="tabular-nums">
                            <template x-for="p in list" :key="p.id">
                                <tr class="border-b border-war-line/50">
                                    <td class="{{ $td }} text-gray-400">
                                        <span x-text="p.pos"></span>
                                        {{-- overall rank when a filter is on --}}
                                        <span x-show="filtered" class="ms-1 text-xs text-gray-500" title="{{ __('war.week.overall') }}" x-text="p.rank"></span>
                                    </td>
                                    {{-- name on its faction's background, symbol at the end like the war page rows --}}
                                    <td class="border-s-3 px-3 py-1.5 ltr:bg-linear-to-r rtl:bg-linear-to-l via-75% to-transparent" :class="[style(p.faction).border, ...style(p.faction).tint.split(' ')]">
                                        <span class="flex min-w-44 items-center gap-2">
                                            <img :src="@js(asset('images/war/classes')) + '/' + p.cls + '.webp'" alt="" width="46" height="46" class="size-7 shrink-0">
                                            <a :href="@js(url('/war/player')) + '/' + p.id + '/' + @js($stats->sunday->toDateString())" class="truncate font-bold whitespace-nowrap hover:underline" dir="auto" :class="style(p.faction).text" x-text="p.name"></a>
                                            <span class="ms-auto size-8 shrink-0 bg-current opacity-20" :class="[style(p.faction).text, style(p.faction).mark]" aria-hidden="true"></span>
                                        </span>
                                    </td>
                                    <td class="{{ $td }}" :class="key === 'guild' ? 'font-bold text-white' : 'text-gray-300'">@include('war.partials.guild-js', ['row' => 'p'])</td>
                                    <td class="{{ $td }} text-center" :class="key === 'wars' ? 'font-bold text-white' : 'text-gray-300'" x-text="p.wars"></td>
                                    <td class="{{ $td }}" x-show="mode === 'basic'">
                                        <span class="flex items-center gap-2">
                                            @include('war.partials.bar-js', ['row' => 'p'])
                                            <span class="font-bold" x-text="number(p.score)"></span>
                                        </span>
                                    </td>
                                    <td class="{{ $td }} text-war-attack" x-show="mode === 'basic'" :class="key === 'offense' && 'font-bold'" x-text="number(p.offense)"></td>
                                    <td class="{{ $td }} text-war-support" x-show="mode === 'basic'" :class="key === 'support' && 'font-bold'" x-text="number(p.support)"></td>
                                    @foreach (['average', 'kills', 'deaths', 'assists', 'tanking', 'bases'] as $stat)
                                        <td class="{{ $td }}" x-show="mode === 'basic'" :class="key === '{{ $stat }}' ? 'font-bold text-white' : 'text-gray-300'" x-text="value(p, '{{ $stat }}')"></td>
                                    @endforeach
                                    @foreach ($modeStats['advanced'] as $stat)
                                        <td class="px-2 py-2 text-center whitespace-nowrap" x-show="mode === 'advanced'" :class="key === '{{ $stat }}' ? 'font-bold text-white' : 'text-gray-300'">
                                            <span class="{{ $tipLine }}" x-text="value(p, '{{ $stat }}')" {!! $tip("'{$stat}'") !!}></span>
                                        </td>
                                    @endforeach
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                {{-- ratios need a few wars to mean something --}}
                <p x-show="mode === 'advanced'" class="mt-2 text-xs text-gray-400">{{ __('war.week.min_wars', ['count' => \App\Wars\WeekStats::MIN_WARS]) }}</p>

                <div x-show="rows.length > 10" class="mt-3 text-center">
                    <button type="button" x-on:click="all = ! all" class="cursor-pointer rounded-full border border-war-line bg-war-row px-4 py-1.5 text-sm font-bold text-gray-300 hover:text-white"
                        x-text="all ? @js(__('war.week.show_top')) : @js(__('war.week.show_all')).replace(':count', rows.length)"></button>
                </div>
            </section>

            {{-- Best single wars for player/guild --}}
            <div class="grid gap-4 lg:grid-cols-2">
                @foreach (['players' => $playerWars, 'guilds' => $guildWars] as $kind => $list)
                    <section class="min-w-0 rounded-2xl bg-war-panel p-4">
                        <h2 class="mb-3 inline-flex items-center gap-2 font-bold">
                            @svg($kind === 'players' ? 'bi-person-fill' : 'bi-people-fill', 'size-4 text-war-gold', ['aria-hidden' => 'true'])
                            {{ __("war.week.top_{$kind}_wars") }}
                        </h2>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="border-b border-war-line text-xs text-gray-400">
                                        <th scope="col" class="{{ $th }}">#</th>
                                        @if ($kind === 'players')
                                            <th scope="col" class="{{ $th }}">{{ __('war.week.player') }}</th>
                                        @endif
                                        <th scope="col" class="{{ $th }}">{{ __('war.guild') }}</th>
                                        @if ($kind === 'guilds')
                                            <th scope="col" class="{{ $th }} text-center">{{ __('war.players') }}</th>
                                        @endif
                                        <th scope="col" class="{{ $th }}">{{ __('war.short.score') }}</th>
                                        <th scope="col" class="{{ $th }}">{{ __('war.war') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="tabular-nums">
                                    @foreach ($list as $i => $row)
                                        <tr class="border-b border-war-line/50">
                                            <td class="{{ $td }} text-gray-400">{{ $i + 1 }}</td>
                                            @if ($kind === 'players')
                                                <td class="{{ $td }} font-bold"><a href="{{ $playerUrl($row['id']) }}" class="hover:underline {{ $factionText[$row['faction']] }}">{{ $row['name'] }}</a></td>
                                            @endif
                                            <td class="{{ $td }} text-gray-300">@include('war.partials.guild', ['id' => $row['guild'], 'name' => $row['guild_name']])</td>
                                            @if ($kind === 'guilds')
                                                <td class="{{ $td }} text-center text-gray-300">{{ $row['players'] }}</td>
                                            @endif
                                            <td class="{{ $td }}">
                                                <span class="flex items-center gap-2">
                                                    @include('war.partials.bar', ['max' => $max($list)] + $row)
                                                    <span class="font-bold">{{ number_format($row['score']) }}</span>
                                                </span>
                                            </td>
                                            <td class="{{ $td }}"><a href="{{ route('war', $row['war']->slug) }}{{ $kind === 'guilds' ? '#guilds' : '' }}" class="{{ $link }} whitespace-nowrap">{{ $short($row['war']) }}</a></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endforeach
            </div>

            {{-- Guilds this week --}}
            <section class="rounded-2xl bg-war-panel p-4" x-data="sortTable(@js($guildRows), 'score')">
                <h2 class="mb-3 inline-flex items-center gap-2 font-bold"><x-bi-shield-fill class="size-4 text-war-gold" aria-hidden="true" />{{ __('war.week.guilds') }}</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-war-line text-xs text-gray-400">
                                <th scope="col" class="{{ $th }}">#</th>
                                <th scope="col" class="{{ $th }}">{{ __('war.guild') }}</th>
                                @include('war.partials.sort', ['key' => 'wars', 'label' => __('war.week.wars'), 'center' => true])
                                @include('war.partials.sort', ['key' => 'players', 'label' => __('war.players'), 'center' => true])
                                @include('war.partials.sort', ['key' => 'score', 'label' => __('war.short.score')])
                                @include('war.partials.sort', ['key' => 'offense', 'label' => __('war.short.offense'), 'colour' => 'text-war-attack'])
                                @include('war.partials.sort', ['key' => 'support', 'label' => __('war.short.support'), 'colour' => 'text-war-support'])
                                @include('war.partials.sort', ['key' => 'kills', 'label' => __('war.short.kills')])
                                @include('war.partials.sort', ['key' => 'deaths', 'label' => __('war.short.deaths')])
                                @include('war.partials.sort', ['key' => 'assists', 'label' => __('war.short.assists')])
                                @include('war.partials.sort', ['key' => 'best_score', 'label' => __('war.week.best_guild_war')])
                            </tr>
                        </thead>
                        <tbody class="tabular-nums">
                            <template x-for="g in list" :key="String(g.id)">
                                <tr class="border-b border-war-line/50">
                                    <td class="{{ $td }} text-gray-400" x-text="g.pos"></td>
                                    <th scope="row" class="{{ $td }} text-start font-bold">@include('war.partials.guild-js', ['row' => 'g'])</th>
                                    @foreach (['wars', 'players'] as $stat)
                                        <td class="{{ $td }} text-center" :class="key === '{{ $stat }}' ? 'font-bold text-white' : 'text-gray-300'" x-text="g.{{ $stat }}"></td>
                                    @endforeach
                                    <td class="{{ $td }}">
                                        <span class="flex items-center gap-2">
                                            @include('war.partials.bar-js', ['row' => 'g'])
                                            <span class="font-bold" x-text="number(g.score)"></span>
                                        </span>
                                    </td>
                                    <td class="{{ $td }} text-war-attack" x-text="number(g.offense)"></td>
                                    <td class="{{ $td }} text-war-support" x-text="number(g.support)"></td>
                                    @foreach (['kills', 'deaths', 'assists'] as $stat)
                                        <td class="{{ $td }}" :class="key === '{{ $stat }}' ? 'font-bold text-white' : 'text-gray-300'" x-text="number(g.{{ $stat }})"></td>
                                    @endforeach
                                    <td class="{{ $td }}">
                                        {{-- best war --}}
                                        <span x-show="g.best" class="block">
                                            <span class="block font-bold" x-text="g.best && number(g.best.score)"></span>
                                            <span class="block text-xs">
                                                <a :href="g.best?.url" class="{{ $link }}" x-text="g.best?.short"></a>
                                                <span class="text-gray-400" x-text="g.best ? '· ' + @js(__('war.players_count')).replace(':count', g.best.players) : ''"></span>
                                            </span>
                                        </span>
                                        <span x-show="! g.best" class="text-gray-500">-</span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</x-layouts.app>
