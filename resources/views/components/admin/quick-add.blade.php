@props(['url', 'target', 'title', 'label' => null])
{{-- "+ New" next to a select. Inputs here use data-quick instead of name, so the surrounding form never submits them. --}}
<div x-data="quickAdd" data-url="{{ $url }}" data-target="{{ $target }}" class="quick-add">
    <button type="button" class="btn btn-link btn-sm px-0 quick-add-trigger" x-on:click="open">{!! icon('plus') !!} {{ $label ?? $title }}</button>

    <div class="quick-modal" x-show="isOpen" x-cloak x-on:keydown.escape="close" x-on:keydown.enter.prevent="save">
        <div class="quick-card" role="dialog" aria-modal="true" aria-label="{{ $title }}">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h3 m-0">{{ $title }}</h2>
                <button type="button" class="btn-close" aria-label="Close" x-on:click="close"></button>
            </div>
            {{ $slot }}
            <div class="d-flex gap-2 mt-3">
                <button type="button" class="btn btn-primary flex-fill" x-on:click="save" x-bind:disabled="saving">Add</button>
                <button type="button" class="btn btn-outline-secondary" x-on:click="close">Cancel</button>
            </div>
        </div>
    </div>
</div>
