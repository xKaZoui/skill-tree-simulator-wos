{{-- Column header that ranks the table by each column (wrap: a long title can go on two lines, centred) --}}
<th scope="col" @isset($show) x-show="{{ $show }}" @endisset @isset($hint) title="{{ $hint }}" @endisset class="py-2 font-normal {{ ($wrap ?? false) ? 'px-2 text-center leading-tight' : 'px-3 whitespace-nowrap '.(($center ?? false) ? 'text-center' : 'text-start') }}" :aria-sort="key === '{{ $key }}' ? (desc ? 'descending' : 'ascending') : 'none'">
    <button type="button" x-on:click="sort('{{ $key }}')" class="inline-flex cursor-pointer items-center gap-1 hover:text-white"
        :class="key === '{{ $key }}' ? 'font-bold text-war-gold' : '{{ $colour ?? '' }}'">
        <span class="{{ ($wrap ?? false) ? 'max-w-20 text-balance' : '' }}">{{ $label }}</span>
        <x-bi-caret-down-fill class="size-2.5 duration-200" ::class="key !== '{{ $key }}' ? 'opacity-30' : (desc ? '' : 'rotate-180')" aria-hidden="true" />
    </button>
</th>
