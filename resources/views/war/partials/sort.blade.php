{{-- Column header that ranks the table by each column --}}
<th scope="col" class="px-3 py-2 font-normal whitespace-nowrap {{ ($center ?? false) ? 'text-center' : 'text-start' }}" :aria-sort="key === '{{ $key }}' ? (desc ? 'descending' : 'ascending') : 'none'">
    <button type="button" x-on:click="sort('{{ $key }}')" class="inline-flex cursor-pointer items-center gap-1 hover:text-white"
        :class="key === '{{ $key }}' ? 'font-bold text-war-gold' : '{{ $colour ?? '' }}'">
        {{ $label }}
        <x-bi-caret-down-fill class="size-2.5 duration-200" ::class="key !== '{{ $key }}' ? 'opacity-30' : (desc ? '' : 'rotate-180')" aria-hidden="true" />
    </button>
</th>
