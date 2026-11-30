{{-- Top 5 of one class or faction --}}
<div class="md:last:col-span-2 md:last:mx-auto md:last:w-full md:last:max-w-sm lg:px-4 lg:first:ps-0 lg:last:col-span-1 lg:last:mx-0 lg:last:max-w-none lg:last:pe-0">
    <h3 class="mb-1 inline-flex items-center gap-2 font-bold {{ $group['colour'] }}">
        <img src="{{ $group['icon'] }}" alt="" width="46" height="46" class="{{ $round ? 'size-5 rounded-xs' : 'size-7' }}">
        {{ $group['title'] }}
        <span class="text-sm font-normal text-gray-400">({{ $group['count'] }})</span>
    </h3>
    <table class="w-full max-w-sm table-fixed text-sm">
        <colgroup><col class="w-10"><col><col class="w-16"><col class="w-24"></colgroup>
        <thead>
            <tr class="border-b border-war-line text-xs text-gray-400">
                <th scope="col" class="{{ $th }}">#</th>
                <th scope="col" class="{{ $th }}">{{ __('war.week.player') }}</th>
                <th scope="col" class="{{ $th }} text-center">{{ __('war.week.wars') }}</th>
                <th scope="col" class="{{ $th }} text-center">{{ __('war.short.score') }}</th>
            </tr>
        </thead>
        <tbody class="tabular-nums">
            @foreach ($group['top'] as $player)
                <tr class="border-b border-war-line/50">
                    <td class="{{ $td }} text-gray-400">{{ $player['rank'] }}</td>
                    <td class="{{ $td }} truncate font-bold" title="{{ $player['name'] }}"><a href="{{ $playerUrl($player['id']) }}" class="hover:underline {{ $factionText[$player['faction']] }}">{{ $player['name'] }}</a></td>
                    <td class="{{ $td }} text-center text-gray-300">{{ $player['wars'] }}</td>
                    <td class="{{ $td }} text-center font-bold">{{ number_format($player['score']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
