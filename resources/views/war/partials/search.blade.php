{{-- Find a player by name  --}}
<div class="relative w-full sm:w-72" x-data="playerSearch(@js($searchList), @js(url('/war/player')))"
    x-on:click.outside="open = false" x-on:keydown.escape="open = false">
    <x-bi-search class="pointer-events-none absolute inset-s-3 top-1/2 size-4 -translate-y-1/2 text-gray-400" aria-hidden="true" />
    <input type="search" x-model="query" x-on:input="open = true; active = 0" x-on:focus="open = query !== ''"
        x-on:keydown.down.prevent="move(1)" x-on:keydown.up.prevent="move(-1)" x-on:keydown.enter.prevent="go()"
        placeholder="{{ __('war.player.search') }}" aria-label="{{ __('war.player.search') }}" autocomplete="off"
        role="combobox" aria-controls="player-results" :aria-expanded="open && query !== ''"
        class="w-full rounded-xl border border-war-line bg-war-panel py-2 ps-9 pe-3 text-sm text-white placeholder:text-gray-500 focus:border-war-gold focus:outline-none">
    <ul id="player-results" role="listbox" x-show="open && query !== ''" x-cloak
        class="absolute inset-s-0 top-full z-30 mt-1 w-full overflow-hidden rounded-xl border border-war-line bg-war-row py-1 shadow-lg">
        <template x-for="(p, i) in results" :key="p.id">
            <li role="option" :aria-selected="i === active">
                <button type="button" x-on:click="go(p)" x-on:mouseenter="active = i"
                    class="flex w-full items-center justify-between gap-3 px-3 py-1.5 text-start text-sm" :class="i === active && 'bg-war-line'">
                    <span class="font-bold" :class="['text-faction-light', 'text-faction-dark', 'text-faction-chaos'][p.faction]" x-text="p.name"></span>
                    <span class="flex min-w-0 items-center gap-1.5 text-xs text-gray-400">
                        <img x-show="p.emblem" :src="p.emblem" alt="" width="16" height="16" class="size-4 shrink-0 rtl:order-last">
                        <x-bi-shield-fill x-show="p.guild && ! p.emblem" class="size-3.5 shrink-0 text-gray-500 rtl:order-last" aria-hidden="true" />
                        <span class="truncate" x-text="p.guild"></span>
                    </span>
                </button>
            </li>
        </template>
        <li x-show="results.length === 0" class="px-3 py-1.5 text-sm text-gray-500">{{ __('war.player.no_results') }}</li>
    </ul>
</div>
