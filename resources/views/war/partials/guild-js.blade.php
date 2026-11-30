{{-- Guild emblem and name for Alpine rows --}}
<span class="inline-flex items-center gap-2">
    <img x-show="{{ $row }}.emblem" :src="{{ $row }}.emblem" alt="" width="20" height="20" class="size-5 rtl:order-last">
    <x-bi-shield-fill x-show="! {{ $row }}.emblem" class="size-4 text-gray-500 rtl:order-last" aria-hidden="true" />
    <span x-text="{{ $row }}.guild_name ?? {{ $row }}.name"></span>
</span>
