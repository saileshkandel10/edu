@props(['item', 'open' => false])
<div class="card overflow-hidden" x-data="{ open: {{ $open ? 'true' : 'false' }} }">
    <button type="button" class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left"
            @click="open = !open" :aria-expanded="open">
        <span class="text-[16px] font-semibold text-heading">{{ $item->question }}</span>
        <span class="shrink-0 text-primary" aria-hidden="true" x-text="open ? '−' : '+'"></span>
    </button>
    <div x-show="open" x-cloak>
        <p class="px-5 pb-5 text-[15px] text-muted">{{ $item->answer }}</p>
    </div>
</div>
