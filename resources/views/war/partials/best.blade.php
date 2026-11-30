{{-- Best player of one class --}}
<button type="button" x-on:click="cls = item.cls" x-show="item.player"
    class="relative overflow-hidden rounded-xl border-s-3 bg-war-row p-4 text-start ltr:bg-linear-to-r rtl:bg-linear-to-l via-75% to-transparent hover:brightness-125"
    :class="item.player && [style(item.player.faction).border, ...style(item.player.faction).tint.split(' ')]">
    <span class="pointer-events-none absolute inset-e-6 top-1/2 size-16 -translate-y-1/2 bg-current opacity-20" aria-hidden="true"
        :class="item.player && [style(item.player.faction).text, style(item.player.faction).mark]"></span>
    <span class="relative flex items-center gap-2">
        <img :src="@js(asset('images/war/classes')) + '/' + item.cls + '.webp'" alt="" width="46" height="46" class="size-8">
        <span>
            <span class="block text-sm font-bold" x-text="@js(__('war.best_of'))[item.cls]"></span>
            <span class="block text-xs text-gray-400" x-text="item.player && @js(__('war.overall_rank')).replace(':rank', overall(item.player))"></span>
        </span>
    </span>
    <span class="relative mx-auto mt-1 block w-48 max-w-full text-center">
        <span class="flex items-center justify-center gap-1.5 text-xs text-gray-400">
            <img x-show="item.player && emblem(item.player.guild)" :src="emblem(item.player.guild)" alt="" width="16" height="16" class="size-4 rtl:order-last">
            <x-bi-shield-fill x-show="item.player && ! emblem(item.player.guild)" class="size-3.5 text-gray-500 rtl:order-last" aria-hidden="true" />
            <span class="truncate" x-text="item.player && guildName(item.player.guild)"></span>
        </span>
        <span class="block truncate text-lg font-bold" x-text="item.player?.name"></span>
        <span class="mt-1 flex items-center gap-2">
            <span class="flex h-1.5 flex-1 overflow-hidden rounded-full bg-war-line">
                <span class="flex h-full" :style="item.player && { width: percent(item.player.score, overallMax) }">
                    <span class="h-full bg-war-attack" :style="item.player && { width: percent(item.player.offense, item.player.score) }"></span>
                    <span class="h-full bg-war-support" :style="item.player && { width: percent(item.player.support, item.player.score) }"></span>
                </span>
            </span>
            <span class="text-sm font-bold" x-text="item.player && number(item.player.score)"></span>
        </span>
    </span>
</button>
