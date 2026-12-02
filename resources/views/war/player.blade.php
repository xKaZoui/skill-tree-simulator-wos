@php
    $factionText = ['text-faction-light', 'text-faction-dark', 'text-faction-chaos'];
    $factionBorder = ['border-faction-light', 'border-faction-dark', 'border-faction-chaos'];
    $th = 'px-3 py-2 text-start font-normal whitespace-nowrap';
    $td = 'px-3 py-2 whitespace-nowrap';
    $link = 'text-gray-300 underline decoration-gray-500 decoration-dotted underline-offset-4 hover:text-white';
    $tileLabel = __('war.player.totals');
    $tileIcon = [
        'score' => ['bi-trophy-fill', 'text-war-gold'],
        'offense' => ['bi-fire', 'text-war-attack'],
        'support' => ['bi-heart-pulse-fill', 'text-war-support'],
        'average' => ['bi-graph-up', 'text-gray-300'],
        'kills' => ['bi-crosshair', 'text-war-kills'],
        'deaths' => ['bi-emoji-dizzy-fill', 'text-war-deaths'],
        'assists' => ['bi-people-fill', 'text-war-assists'],
        'tanking' => ['bi-shield-fill', 'text-war-tanking'],
        'bases' => ['bi-flag-fill', 'text-war-bases'],
        'score_share' => ['bi-trophy-fill', 'text-war-gold'],
        'support_share' => ['bi-heart-pulse-fill', 'text-war-support'],
        'kda' => ['bi-lightning-charge-fill', 'text-war-kills'],
        'kill_share' => ['bi-bullseye', 'text-war-assists'],
        'tank_death' => ['bi-shield-fill-check', 'text-war-tanking'],
        'score_death' => ['bi-gem', 'text-war-gold'],
        'win_rate' => ['bi-trophy', 'text-war-gold'],
        'mvp_rate' => ['bi-award-fill', 'text-war-gold'],
        'bases_war' => ['bi-flag', 'text-war-bases'],
        'attack_share' => ['bi-pie-chart-fill', 'text-war-attack'],
    ];
@endphp
<x-layouts.app :title="$title" :page-description="__('war.player.description')" :noindex="! \App\Models\War::PUBLIC">
    <div class="mx-auto max-w-war space-y-4 px-4 pb-6 font-estedad text-white" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

        <div class="flex flex-wrap items-center gap-3">
            <h1 class="sr-only">{{ $title }} · {{ $range }}</h1>
            @include('war.partials.tabs', ['active' => 'player', 'playerTab' => ['url' => url()->current(), 'name' => $name]])
            @include('war.partials.search')
        </div>
        @include('war.partials.source', ['noteClass' => 'px-1'])

        {{-- Player, week picker and their totals --}}
        <section class="space-y-4 rounded-2xl bg-war-panel p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    @if ($me)
                        <img src="{{ asset("images/war/classes/{$me['cls']}.webp") }}" alt="{{ __('war.classes')[$me['cls']] }}" width="46" height="46" class="size-11">
                    @endif
                    <div>
                        @if ($me)
                            <span class="text-sm text-gray-400">
                                @if ($me['guild'] === null)
                                    {{ $me['guild_name'] }}
                                @else
                                    @include('war.partials.guild', ['id' => $me['guild'], 'name' => $me['guild_name']])
                                @endif
                            </span>
                        @endif
                        <p class="text-2xl font-bold {{ $me ? $factionText[$me['faction']] : '' }}">{{ $name }}</p>
                    </div>
                </div>
                <div class="relative" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                    <button type="button" x-on:click="open = ! open" :aria-expanded="open"
                        class="inline-flex items-center gap-2 rounded-xl border border-war-line bg-war-row px-4 py-2 font-bold hover:border-war-gold">
                        {{ $range }}
                        <x-bi-chevron-down class="size-3.5 duration-200" ::class="open && 'rotate-180'" aria-hidden="true" />
                    </button>
                    <div x-show="open" x-cloak x-transition.opacity.duration.150ms
                        class="absolute inset-e-0 top-full z-20 mt-1 min-w-full rounded-xl border border-war-line bg-war-row p-1 shadow-lg">
                        @foreach ($weeks as $item)
                            <a href="{{ $item['url'] }}" @if ($item['current']) aria-current="page" @endif
                                class="block rounded-lg px-3 py-1.5 text-sm font-bold whitespace-nowrap {{ $item['current'] ? 'bg-war-line text-war-gold' : 'hover:bg-war-line' }}">{{ $item['label'] }}</a>
                        @endforeach
                    </div>
                </div>
            </div>

            @if (! $me)
                <p class="rounded-xl bg-war-row p-6 text-center text-gray-400">{{ __('war.player.not_played') }}</p>
            @else
                @php
                    $of = $tiles['overall']['of'];
                    // flex column: the rank bar sits at the bottom, so the bars line up across a row (values without a breakdown are centred in the space above it)
                    $tileClass = 'flex flex-col rounded-xl bg-war-row px-3 py-2';
                @endphp
                {{-- the rank tiles and the best war stay, the switch shows performance (default when they have enough wars) or the stats --}}
                <div class="space-y-2" x-data="{ mode: @js($performance ? 'advanced' : 'basic') }">
                    <div class="flex justify-end">
                        <div class="inline-flex rounded-xl bg-war-row p-1 text-sm font-bold">
                            @foreach (['advanced', 'basic'] as $mode)
                                <button type="button" x-on:click="mode = '{{ $mode }}'" :aria-pressed="mode === '{{ $mode }}'" class="cursor-pointer rounded-lg px-3 py-1"
                                    :class="mode === '{{ $mode }}' ? 'bg-war-gold text-black' : 'text-gray-300 hover:text-white'">{{ __("war.week.{$mode}") }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-7">
                        {{-- weekly rank, with their rank related to their faction --}}
                        <div class="{{ $tileClass }} border-s-3 {{ $factionBorder[$me['faction']] }}">
                            <span class="flex items-center gap-1 text-xs whitespace-nowrap text-gray-400">@svg('bi-bar-chart-fill', 'size-3.5 shrink-0 text-war-gold', ['aria-hidden' => 'true']){{ __('war.player.weekly_rank') }}</span>
                            {{-- weekly rank, then the rank inside their faction as a pill (wraps under it when the tile is narrow) --}}
                            <span class="mt-1.5 flex flex-1 flex-wrap items-center justify-center gap-x-2 gap-y-1">
                                <span class="text-lg font-bold" dir="ltr">{{ $tiles['overall']['rank'] }} <span class="text-sm font-normal text-gray-400">/ {{ $of }}</span></span>
                                <span class="inline-flex items-center gap-1 rounded-full px-1.5 py-0.5 text-xs font-bold {{ ['bg-faction-light/15', 'bg-faction-dark/15', 'bg-faction-chaos/15'][$me['faction']] }} {{ $factionText[$me['faction']] }}"
                                    title="{{ __('war.player.faction_rank', ['rank' => $tiles['overall']['faction'], 'faction' => __('war.factions')[$me['faction']]]) }}">
                                    <img src="{{ asset("images/war/factions/icon-{$me['faction']}.webp") }}" alt="{{ __('war.factions')[$me['faction']] }}" width="64" height="64" class="size-4 rounded-xs">
                                    <span dir="ltr">#{{ $tiles['overall']['faction'] }}</span>
                                </span>
                            </span>
                            @include('war.partials.position', ['rank' => $tiles['overall']['rank'], 'of' => $of])
                        </div>
                        <div class="{{ $tileClass }}">
                            {{-- the class weapon icon --}}
                            <span class="flex items-center gap-1 text-xs whitespace-nowrap text-gray-400">
                                <img src="{{ asset('images/classes/'.[1 => 'sword', 2 => 'bow', 3 => 'wand'][$me['cls']].'.webp') }}" alt="" width="20" height="20" class="size-4">
                                {{ __('war.player.class_rank', ['class' => __('war.week.classes')[$me['cls']]]) }}
                            </span>
                            <span class="mt-1.5 block flex-1 content-center text-center text-lg font-bold" dir="ltr">{{ $tiles['class']['rank'] }} <span class="text-sm font-normal text-gray-400">/ {{ $tiles['class']['of'] }}</span></span>
                            @include('war.partials.position', ['rank' => $tiles['class']['rank'], 'of' => $tiles['class']['of']])
                        </div>
                        {{-- MVP count only with the stats (performance has the MVP rate) --}}
                        <div class="{{ $tileClass }}" x-show="mode === 'basic'">
                            <span class="flex items-center gap-1 text-xs whitespace-nowrap text-gray-400"><img src="{{ asset('images/war/crown.webp') }}" alt="" width="64" height="64" class="size-3.5">{{ __('war.player.mvps') }}</span>
                            <span class="mt-1.5 block flex-1 content-center text-center text-lg font-bold text-war-gold">{{ $tiles['mvps']['value'] }}</span>
                            @include('war.partials.position', ['rank' => $tiles['mvps']['rank'], 'of' => $of])
                        </div>
                        <div class="{{ $tileClass }}">
                            <span class="flex items-center gap-1 text-xs whitespace-nowrap text-gray-400">@svg('bi-calendar-check-fill', 'size-3.5 shrink-0 text-gray-300', ['aria-hidden' => 'true']){{ __('war.player.wars') }}</span>
                            <span class="mt-1.5 block flex-1 content-center text-center text-lg font-bold" dir="ltr">{{ $tiles['wars']['value'] }} <span class="text-sm font-normal text-gray-400">/ {{ $tiles['wars']['of'] }}</span></span>
                            @include('war.partials.position', ['rank' => $tiles['wars']['rank'], 'of' => $of])
                        </div>
                        @foreach ($tiles['stats'] as $stat => $tile)
                            <div class="{{ $tileClass }}" x-show="mode === 'basic'">
                                <span class="flex items-center gap-1 text-xs whitespace-nowrap text-gray-400">@svg($tileIcon[$stat][0], 'size-3.5 shrink-0 '.$tileIcon[$stat][1], ['aria-hidden' => 'true']){{ $tileLabel[$stat] }}</span>
                                <span class="mt-1.5 block text-center text-lg font-bold {{ $stat === 'average' ? '' : $tileIcon[$stat][1] }}">{{ $stat === 'average' ? number_format($tile['value'], 1) : number_format($tile['value']) }}</span>
                                @include('war.partials.position', ['rank' => $tile['rank'], 'of' => $of])
                            </div>
                        @endforeach
                        {{-- performance, same stats as the weekly page, with what each is made of under it --}}
                        @if ($performance === null)
                            <p x-show="mode === 'advanced'" class="col-span-full rounded-xl bg-war-row p-4 text-center text-sm text-gray-400">{{ \App\Wars\WeekStats::detail($me, 'kda') }}</p>
                        @else
                            @foreach ($performance['stats'] as $stat => $tile)
                                <div class="{{ $tileClass }}" x-show="mode === 'advanced'" title="{{ __("war.week.adv_hint.{$stat}") }}">
                                    <span class="flex items-center gap-1 text-xs whitespace-nowrap text-gray-400">@svg($tileIcon[$stat][0], 'size-3.5 shrink-0 '.$tileIcon[$stat][1], ['aria-hidden' => 'true']){{ __("war.week.adv.{$stat}") }}</span>
                                    <span class="mt-1.5 block text-center text-lg font-bold {{ $tileIcon[$stat][1] }}">{{ $tile['value'] }}</span>
                                    <span class="block text-center text-xs text-gray-400">{{ $tile['detail'] }}</span>
                                    @if ($tile['rank'] !== null)
                                        @include('war.partials.position', ['rank' => $tile['rank'], 'of' => $performance['of']])
                                    @endif
                                </div>
                            @endforeach
                        @endif
                        {{-- best war of the week --}}
                        <a href="{{ route('war', $best['war']->slug) }}" class="col-span-2 rounded-xl border border-war-gold/40 bg-war-row px-3 py-2 hover:border-war-gold sm:col-span-2 lg:col-span-1">
                            <span class="flex items-center gap-1 text-xs whitespace-nowrap text-gray-400">@svg('bi-star-fill', 'size-3.5 shrink-0 text-war-gold', ['aria-hidden' => 'true']){{ __('war.player.best_war') }}</span>
                            <span class="mt-1.5 block text-center text-lg font-bold">{{ number_format($best['row']->score) }}</span>
                            <span class="block text-center text-xs text-gray-300">{{ __('war.player.best_rank', ['rank' => $best['rank'], 'count' => $best['players']]) }}</span>
                            <span class="block truncate text-center text-xs text-gray-400">{{ $short($best['war']) }}</span>
                        </a>
                    </div>
                    @if ($performance)
                        <p x-show="mode === 'advanced'" class="text-xs text-gray-400">{{ __('war.player.performance_note', ['count' => $performance['of'], 'min' => \App\Wars\WeekStats::MIN_WARS]) }}</p>
                    @endif
                </div>
            @endif

            {{-- best war in all the saved wars --}}
            <div class="rounded-xl border border-war-gold/40 bg-war-row px-3 pt-2.5 pb-1">
                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 px-1">
                    <span class="inline-flex items-center gap-1.5 text-sm font-bold">
                        <x-bi-trophy-fill class="size-4 text-war-gold" aria-hidden="true" />
                        {{ __('war.player.best_ever') }}
                    </span>
                    <span class="text-xs text-gray-500">{{ __('war.player.best_ever_note') }}</span>
                </div>
                @php($row = $ever['row'])
                <div class="overflow-x-auto">
                    <table class="mt-1 w-full text-sm">
                        <thead>
                            <tr class="border-b border-war-line text-xs text-gray-400">
                                <th scope="col" class="{{ $th }}">{{ __('war.war') }}</th>
                                <th scope="col" class="{{ $th }}">{{ __('war.player.rank') }}</th>
                                <th scope="col" class="{{ $th }}">{{ __('war.short.score') }}</th>
                                <th scope="col" class="{{ $th }} text-war-attack">{{ __('war.short.offense') }}</th>
                                <th scope="col" class="{{ $th }} text-war-support">{{ __('war.short.support') }}</th>
                                @foreach (['kills', 'deaths', 'assists', 'bases', 'tanking'] as $stat)
                                    <th scope="col" class="{{ $th }}">{{ __("war.short.{$stat}") }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="tabular-nums">
                            <tr>
                                <td class="{{ $td }}">
                                    <span class="inline-flex items-center gap-2">
                                        <img src="{{ asset("images/war/factions/icon-{$row->faction_id}.webp") }}" alt="{{ __('war.factions')[$row->faction_id] }}" width="64" height="64" class="size-4 rounded-xs">
                                        <a href="{{ route('war', $ever['war']->slug) }}" class="{{ $link }}">{{ $short($ever['war']) }}</a>
                                    </span>
                                </td>
                                <td class="{{ $td }}">
                                    <span class="inline-flex items-center gap-1" dir="ltr">
                                        <span class="inline-flex w-4 justify-center">
                                            @if ($ever['mvp'])
                                                <img src="{{ asset('images/war/crown.webp') }}" alt="{{ __('war.mvp') }}" title="{{ __('war.mvp') }}" width="64" height="64" class="size-4">
                                            @endif
                                        </span>
                                        <span class="w-6 text-end font-bold {{ $ever['rank'] === 1 ? 'text-war-gold' : '' }}">{{ $ever['rank'] }}</span>
                                        <span class="text-gray-400">/</span>
                                        <span class="w-6 text-gray-400">{{ $ever['players'] }}</span>
                                    </span>
                                </td>
                                <td class="{{ $td }}">
                                    <span class="flex items-center gap-2">
                                        @include('war.partials.bar', ['max' => $row->score, 'score' => $row->score, 'offense' => $row->offense, 'support' => $row->support])
                                        <span class="font-bold text-war-gold">{{ number_format($row->score) }}</span>
                                    </span>
                                </td>
                                <td class="{{ $td }} text-war-attack">{{ number_format($row->offense) }}</td>
                                <td class="{{ $td }} text-war-support">{{ number_format($row->support) }}</td>
                                @foreach (['kills', 'deaths', 'assists', 'bases', 'tanking'] as $stat)
                                    <td class="{{ $td }} text-gray-300">{{ number_format($row->{$stat}) }}</td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        @if ($me)
            {{-- Every war of the week --}}
            <section class="rounded-2xl bg-war-panel p-4" x-data="sortTable(@js($warRows), 'time', null, ['time', 'rank'])">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-war-line text-xs text-gray-400">
                                @include('war.partials.sort', ['key' => 'time', 'label' => __('war.war')])
                                @include('war.partials.sort', ['key' => 'rank', 'label' => __('war.player.rank')])
                                @include('war.partials.sort', ['key' => 'score', 'label' => __('war.short.score')])
                                @include('war.partials.sort', ['key' => 'offense', 'label' => __('war.short.offense'), 'colour' => 'text-war-attack'])
                                @include('war.partials.sort', ['key' => 'support', 'label' => __('war.short.support'), 'colour' => 'text-war-support'])
                                @foreach (['kills', 'deaths', 'assists', 'bases', 'tanking'] as $stat)
                                    @include('war.partials.sort', ['key' => $stat, 'label' => __("war.short.{$stat}")])
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="tabular-nums">
                            <template x-for="w in list" :key="w.id">
                                <tr class="border-b border-war-line/50" :class="w.best && 'outline outline-war-gold/70 -outline-offset-1'">
                                    {{-- best war has thin gold outline around the row and the gold star --}}
                                    <td class="{{ $td }}">
                                        <span class="inline-flex items-center gap-2">
                                            <img :src="@js(asset('images/war/factions')) + '/icon-' + w.faction + '.webp'" alt="" width="64" height="64" class="size-4 rounded-xs">
                                            <a :href="w.url" class="{{ $link }}" x-text="w.short"></a>
                                            <x-bi-star-fill x-show="w.best" class="size-3.5 text-war-gold" aria-label="{{ __('war.player.best_war') }}" />
                                        </span>
                                    </td>
                                    {{-- crown slot --}}
                                    <td class="{{ $td }}">
                                        <span class="inline-flex items-center gap-1" dir="ltr">
                                            <span class="inline-flex w-4 justify-center">
                                                <img x-show="w.mvp" src="{{ asset('images/war/crown.webp') }}" alt="{{ __('war.mvp') }}" title="{{ __('war.mvp') }}" width="64" height="64" class="size-4">
                                            </span>
                                            <span class="w-6 text-end font-bold" :class="w.rank === 1 && 'text-war-gold'" x-text="w.rank"></span>
                                            <span class="text-gray-400">/</span>
                                            <span class="w-6 text-gray-400" x-text="w.players"></span>
                                        </span>
                                    </td>
                                    <td class="{{ $td }}">
                                        <span class="flex items-center gap-2">
                                            @include('war.partials.bar-js', ['row' => 'w'])
                                            <span class="font-bold" :class="w.best && 'text-war-gold'" x-text="number(w.score)"></span>
                                        </span>
                                    </td>
                                    <td class="{{ $td }} text-war-attack" :class="key === 'offense' && 'font-bold'" x-text="number(w.offense)"></td>
                                    <td class="{{ $td }} text-war-support" :class="key === 'support' && 'font-bold'" x-text="number(w.support)"></td>
                                    @foreach (['kills', 'deaths', 'assists', 'bases', 'tanking'] as $stat)
                                        <td class="{{ $td }}" :class="key === '{{ $stat }}' ? 'font-bold text-white' : 'text-gray-300'" x-text="number(w.{{ $stat }})"></td>
                                    @endforeach
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</x-layouts.app>
