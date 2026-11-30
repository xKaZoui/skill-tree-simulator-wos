{{-- Note about the source of the war results come from --}}
<p class="flex items-start gap-1.5 text-xs text-gray-400 {{ $noteClass ?? '' }}">
    <x-bi-exclamation-circle-fill class="mt-0.5 size-4 shrink-0 text-white" aria-hidden="true" />
    <span>{!! __('war.source', ['site' => '<a href="'.e($sourceUrl ?? \App\Models\War::SOURCE).'" target="_blank" rel="noopener" class="text-gray-300 underline decoration-gray-500 decoration-dotted underline-offset-4 hover:text-white">'.e(__('war.official_site')).'</a>']) !!}</span>
</p>
