{{-- Guild emblem and name --}}
<span class="inline-flex items-center gap-2">
    @if ($src = $emblem($id))
        <img src="{{ $src }}" alt="" width="20" height="20" class="size-5 rtl:order-last">
    @else
        <x-bi-shield-fill class="size-4 text-gray-500 rtl:order-last" aria-hidden="true" />
    @endif
    <span>{{ $name }}</span>
</span>
