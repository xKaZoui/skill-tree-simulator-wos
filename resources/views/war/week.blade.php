@php
    $factionText = ['text-faction-light', 'text-faction-dark', 'text-faction-chaos'];
    $th = 'px-3 py-2 text-start font-normal whitespace-nowrap';
    $td = 'px-3 py-2 whitespace-nowrap';
    $link = 'text-gray-300 underline decoration-gray-500 decoration-dotted underline-offset-4 hover:text-white';
    $max = fn ($rows) => max(1, $rows->max('score') ?? 0);
    $playerUrl = fn (int $id) => route('war.player', [$id, $stats->sunday->toDateString()]);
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

            {{-- Top 10 players of the week --}}
            <section class="rounded-2xl bg-war-panel p-4" x-data="sortTable(@js($playerRows), 'score', 10)">
                <h2 class="mb-3 inline-flex items-center gap-2 font-bold"><x-bi-trophy-fill class="size-4 text-war-gold" aria-hidden="true" />{{ __('war.week.top_players') }}</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-war-line text-xs text-gray-400">
                                <th scope="col" class="{{ $th }}">#</th>
                                <th scope="col" class="{{ $th }}">{{ __('war.week.player') }}</th>
                                <th scope="col" class="{{ $th }}">{{ __('war.guild') }}</th>
                                @include('war.partials.sort', ['key' => 'wars', 'label' => __('war.week.wars'), 'center' => true])
                                @include('war.partials.sort', ['key' => 'score', 'label' => __('war.short.score')])
                                @include('war.partials.sort', ['key' => 'offense', 'label' => __('war.short.offense'), 'colour' => 'text-war-attack'])
                                @include('war.partials.sort', ['key' => 'support', 'label' => __('war.short.support'), 'colour' => 'text-war-support'])
                                @include('war.partials.sort', ['key' => 'average', 'label' => __('war.week.average')])
                                @include('war.partials.sort', ['key' => 'kills', 'label' => __('war.short.kills')])
                                @include('war.partials.sort', ['key' => 'deaths', 'label' => __('war.short.deaths')])
                                @include('war.partials.sort', ['key' => 'assists', 'label' => __('war.short.assists')])
                                @include('war.partials.sort', ['key' => 'tanking', 'label' => __('war.short.tanking')])
                                @include('war.partials.sort', ['key' => 'bases', 'label' => __('war.short.bases')])
                            </tr>
                        </thead>
                        <tbody class="tabular-nums">
                            <template x-for="p in list" :key="p.id">
                                <tr class="border-b border-war-line/50">
                                    <td class="{{ $td }} text-gray-400" x-text="p.pos"></td>
                                    <td class="{{ $td }} font-bold"><a :href="@js(url('/war/player')) + '/' + p.id + '/' + @js($stats->sunday->toDateString())" class="hover:underline" :class="@js($factionText)[p.faction]" x-text="p.name"></a></td>
                                    <td class="{{ $td }} text-gray-300">@include('war.partials.guild-js', ['row' => 'p'])</td>
                                    <td class="{{ $td }} text-center text-gray-300" x-text="p.wars"></td>
                                    <td class="{{ $td }}">
                                        <span class="flex items-center gap-2">
                                            @include('war.partials.bar-js', ['row' => 'p'])
                                            <span class="font-bold" x-text="number(p.score)"></span>
                                        </span>
                                    </td>
                                    <td class="{{ $td }} text-war-attack" x-text="number(p.offense)"></td>
                                    <td class="{{ $td }} text-war-support" x-text="number(p.support)"></td>
                                    @foreach (['average', 'kills', 'deaths', 'assists', 'tanking', 'bases'] as $stat)
                                        <td class="{{ $td }}" :class="key === '{{ $stat }}' ? 'font-bold text-white' : 'text-gray-300'"
                                            x-text="{{ $stat === 'average' ? 'p.average.toFixed(1)' : "number(p.{$stat})" }}"></td>
                                    @endforeach
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Top 5 of each class/each faction for the week --}}
            @foreach (['class' => [$classes, 'bi-stars'], 'faction' => [$factions, 'bi-flag-fill']] as $kind => [$groups, $icon])
                <section class="min-w-0 rounded-2xl bg-war-panel p-4">
                    <h2 class="mb-3 inline-flex items-center gap-2 font-bold">@svg($icon, 'size-4 text-war-gold', ['aria-hidden' => 'true']){{ __("war.week.best_per_{$kind}") }}</h2>
                    <div class="grid gap-4 md:grid-cols-2 md:gap-x-6 lg:grid-cols-3 lg:gap-x-0 lg:divide-x lg:divide-war-line">
                        @foreach ($groups as $group)
                            @include('war.partials.top5', ['group' => $group, 'round' => $kind === 'faction'])
                        @endforeach
                    </div>
                </section>
            @endforeach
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
