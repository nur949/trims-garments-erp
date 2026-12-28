{{-- Fields of a config/admin.php resource, for the quick add modal. $quick: resource key, $fixed: [field => value] set silently. --}}
@php
    $target = config("admin.resources.$quick");
    $fixed = $fixed ?? [];
@endphp
@foreach ($target['quick'] ?? ['name'] as $qName)
    @php $qField = $target['fields'][$qName]; @endphp
    @if (array_key_exists($qName, $fixed))
        <input type="hidden" data-quick="{{ $qName }}" value="{{ $fixed[$qName] }}">
        @continue
    @endif
    @if ($qName === 'branch_id' && \App\Support\BranchScope::locked())
        @continue
    @endif
    <div class="mb-2">
        <label class="form-label {{ str_contains($qField['rules'] ?? '', 'required') ? 'required' : '' }}">{{ $qField['label'] }}</label>
        @switch($qField['type'])
            @case('belongs')
                <select class="form-select" data-quick="{{ $qName }}">
                    @foreach ($qField['model']::orderBy($qField['display'])->pluck($qField['display'], 'id') as $optionValue => $optionLabel)
                        <option value="{{ $optionValue }}" @selected($qName === 'branch_id' && \App\Support\BranchScope::id() === $optionValue)>{{ $optionLabel }}</option>
                    @endforeach
                </select>
                @break
            @case('select')
                <select class="form-select" data-quick="{{ $qName }}">
                    @foreach ($qField['options'] as $optionValue => $optionLabel)
                        <option value="{{ $optionValue }}">{{ $optionLabel }}</option>
                    @endforeach
                </select>
                @break
            @case('number')
            @case('money')
            @case('decimal')
                <input type="number" step="{{ $qField['type'] === 'number' ? '1' : '0.01' }}" min="0" inputmode="decimal" class="form-control" data-quick="{{ $qName }}" value="{{ $qField['default'] ?? '' }}">
                @break
            @case('textarea')
                <textarea class="form-control" rows="2" data-quick="{{ $qName }}"></textarea>
                @break
            @default
                <input type="text" class="form-control" data-quick="{{ $qName }}">
        @endswitch
        <div class="invalid-feedback d-block" data-quick-error="{{ $qName }}"></div>
    </div>
@endforeach
