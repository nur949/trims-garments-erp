@php
    $type = $field['type'];
    $id = 'f_'.$name;
    $value = old($name, $value instanceof \BackedEnum ? $value->value : $value);
    $required = str_contains($field['rules'] ?? '', 'required');
    $hintId = ! empty($field['help']) ? $id.'_hint' : null;
@endphp
<div class="mb-3">
    @if ($type === 'toggle')
        <label class="form-check form-switch">
            <input type="hidden" name="{{ $name }}" value="0">
            <input class="form-check-input" type="checkbox" name="{{ $name }}" value="1" id="{{ $id }}" @checked($value) @if ($hintId) aria-describedby="{{ $hintId }}" @endif>
            <span class="form-check-label">{{ $field['label'] }}</span>
        </label>
    @else
        <label class="form-label {{ $required ? 'required' : '' }}" for="{{ $id }}">{{ $field['label'] }}</label>

        @switch($type)
            @case('textarea')
                <textarea class="form-control @error($name) is-invalid @enderror" id="{{ $id }}" name="{{ $name }}" rows="{{ $field['rows'] ?? 3 }}" @if ($hintId) aria-describedby="{{ $hintId }}" @endif>{{ $value }}</textarea>
                @break

            @case('money')
                <div class="input-group">
                    <span class="input-group-text">{{ \App\Support\CompanyContext::current()?->base_currency ?? 'BDT' }}</span>
                    <input type="number" step="0.01" min="0" inputmode="decimal" class="form-control text-end @error($name) is-invalid @enderror" id="{{ $id }}" name="{{ $name }}" value="{{ $value !== null && $value !== '' ? (float) $value : '' }}">
                </div>
                @break

            @case('number')
                <input type="number" inputmode="numeric" class="form-control @error($name) is-invalid @enderror" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" @if ($hintId) aria-describedby="{{ $hintId }}" @endif>
                @break

            @case('decimal')
                <input type="number" step="{{ 1 / (10 ** ($field['precision'] ?? 3)) }}" inputmode="decimal" class="form-control @error($name) is-invalid @enderror" id="{{ $id }}" name="{{ $name }}" value="{{ $value !== null && $value !== '' ? (float) $value : '' }}" @if ($hintId) aria-describedby="{{ $hintId }}" @endif>
                @break

            @case('date')
                <input type="date" class="form-control @error($name) is-invalid @enderror" id="{{ $id }}" name="{{ $name }}" value="{{ $value ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d') : '' }}">
                @break

            @case('email')
            @case('url')
                <input type="{{ $type }}" class="form-control @error($name) is-invalid @enderror" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" @if ($hintId) aria-describedby="{{ $hintId }}" @endif>
                @break

            @case('code')
                <input type="text" class="form-control text-uppercase @error($name) is-invalid @enderror" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" maxlength="20" autocapitalize="characters" spellcheck="false" @if ($hintId) aria-describedby="{{ $hintId }}" @endif>
                @break

            @case('slug')
                <input type="text" class="form-control" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" placeholder="Made from the name if left empty">
                @break

            @case('select')
                <select class="form-select @error($name) is-invalid @enderror" id="{{ $id }}" name="{{ $name }}" @if ($hintId) aria-describedby="{{ $hintId }}" @endif>
                    @unless ($required)<option value="">None</option>@endunless
                    @foreach (isset($field['options_from']) ? call_user_func($field['options_from']) : $field['options'] as $optionValue => $optionLabel)
                        <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                    @endforeach
                </select>
                @break

            @case('belongs')
                @php
                    $options = isset($field['options_from'])
                        ? call_user_func($field['options_from'])
                        : $field['model']::orderBy($field['display'])->pluck($field['display'], 'id');
                @endphp
                <select class="form-select @error($name) is-invalid @enderror" id="{{ $id }}" name="{{ $name }}" @if ($hintId) aria-describedby="{{ $hintId }}" @endif>
                    <option value="">{{ $required ? 'Choose' : 'None' }}</option>
                    @foreach ($options as $optionValue => $optionLabel)
                        <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                    @endforeach
                </select>
                @php
                    $quick = $field['quick_add'] ?? null;
                    $quickRes = $quick ? config('admin.resources.'.$quick) : null;
                    $quickTitle = $quickRes ? 'New '.strtolower($quickRes['singular']) : null;
                    $quickUrl = $quickRes && $me->canDo($quickRes['module'], 'create') ? route('admin.resource.store', $quick) : null;
                @endphp
                @if ($quickUrl)
                    <x-admin.quick-add :url="$quickUrl" :target="$id" :title="$quickTitle">
                        @include('admin.partials.quick-fields', ['quick' => $quick])
                    </x-admin.quick-add>
                @endif
                @break

            @case('image')
                <div class="image-field">
                    <img src="{{ media($value) }}" id="{{ $id }}_preview" class="image-preview {{ $value ? '' : 'd-none' }}" alt="">
                    <div class="flex-fill min-w-0">
                        <input type="file" class="form-control" id="{{ $id }}" name="{{ $name }}" accept="image/jpeg,image/png,image/webp" data-preview="{{ $id }}_preview">
                        @if ($value)
                            <label class="form-check mt-2 mb-0">
                                <input type="checkbox" class="form-check-input" name="remove_{{ $name }}" value="1">
                                <span class="form-check-label small text-secondary">Remove current image</span>
                            </label>
                        @endif
                    </div>
                </div>
                @break

            @default
                <input type="text" class="form-control @error($name) is-invalid @enderror" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" @if ($hintId) aria-describedby="{{ $hintId }}" @endif>
        @endswitch
    @endif

    @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    @if ($hintId)
        <div class="form-hint" id="{{ $hintId }}">{{ $field['help'] }}</div>
    @endif
</div>
