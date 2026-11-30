{{-- Switch between one war, its week and that player --}}
@php
    $tabs = ['war' => ['bi-clock-history', $warUrl, __('war.tabs.war')], 'week' => ['bi-calendar-week', $weekUrl, __('war.tabs.week')]];
    if (isset($playerTab)) {
        $tabs['player'] = ['bi-person-fill', $playerTab['url'], $playerTab['name']];
    }
@endphp
<nav class="inline-flex max-w-full overflow-x-auto rounded-xl bg-war-panel p-1" aria-label="{{ __('war.title') }}">
    @foreach ($tabs as $tab => [$icon, $url, $text])
        <a href="{{ $url }}" @if ($active === $tab) aria-current="page" @endif
            class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-bold whitespace-nowrap {{ $active === $tab ? 'bg-war-gold text-black' : 'text-gray-300 hover:text-white' }}">
            @svg($icon, 'size-4', ['aria-hidden' => 'true'])
            {{ $text }}
        </a>
    @endforeach
</nav>
