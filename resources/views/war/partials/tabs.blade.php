{{-- Switch between one war, its week and that player --}}
@php
    $tabs = ['war' => ['bi-clock-history', $warUrl, __('war.tabs.war')], 'week' => ['bi-calendar-week', $weekUrl, __('war.tabs.week')]];
    if (isset($playerTab)) {
        $tabs['player'] = ['bi-person-fill', $playerTab['url'], $playerTab['name']];
    }
@endphp
{{-- tabs that don't fit go on the next line --}}
<nav class="flex max-w-full flex-wrap gap-1 rounded-xl bg-war-panel p-1 sm:inline-flex sm:flex-nowrap" aria-label="{{ __('war.title') }}">
    @foreach ($tabs as $tab => [$icon, $url, $text])
        <a href="{{ $url }}" @if ($active === $tab) aria-current="page" @endif
            class="inline-flex min-w-0 grow items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-bold whitespace-nowrap sm:grow-0 {{ $active === $tab ? 'bg-war-gold text-black' : 'text-gray-300 hover:text-white' }}">
            @svg($icon, 'size-4 shrink-0', ['aria-hidden' => 'true'])
            <span class="truncate" dir="auto">{{ $text }}</span>
        </a>
    @endforeach
</nav>
