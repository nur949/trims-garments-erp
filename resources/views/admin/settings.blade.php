@extends('admin.layout')
@section('title', 'Settings')

@section('content')
<div class="row row-cards">
    <div class="col-lg-3">
        <div class="card">
            <nav class="list-group list-group-flush" aria-label="Settings sections">
                @foreach ($groups as $key => $g)
                    <a href="{{ route('admin.settings', $key) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-2 {{ $key === $current ? 'active' : '' }}" @if ($key === $current) aria-current="page" @endif>{!! icon($g['icon']) !!} {{ $g['title'] }}</a>
                @endforeach
            </nav>
        </div>
    </div>
    <div class="col-lg-9">
        <form method="POST" action="{{ route('admin.settings.update', $current) }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="card">
                <div class="card-header"><h2 class="card-title">{{ $group['title'] }}</h2></div>
                <div class="card-body">
                    @foreach ($group['fields'] as $name => $field)
                        @if ($field['type'] === 'secret')
                            {{-- Secrets are stored encrypted and never printed back into the page. --}}
                            <div class="mb-3">
                                <label class="form-label" for="f_{{ $name }}">{{ $field['label'] }}</label>
                                <input type="password" class="form-control @error($name) is-invalid @enderror" id="f_{{ $name }}" name="{{ $name }}" autocomplete="new-password"
                                       placeholder="{{ filled($values[$name] ?? null) ? 'Saved. Type a new one to replace it.' : 'Not set' }}">
                                @if (filled($values[$name] ?? null))
                                    <label class="form-check mt-2 mb-0">
                                        <input type="checkbox" class="form-check-input" name="clear_{{ $name }}" value="1">
                                        <span class="form-check-label small text-secondary">Remove the saved value</span>
                                    </label>
                                @endif
                                @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        @else
                            @include('admin.partials.field', ['name' => $name, 'field' => $field, 'value' => $values[$name] ?? ($field['default'] ?? null)])
                        @endif
                    @endforeach
                </div>
            </div>
            @can('settings.edit')
                <div class="form-actions">
                    <button class="btn btn-primary">Save {{ strtolower($group['title']) }}</button>
                </div>
            @endcan
        </form>

        @if (! empty($group['test']) && Route::has('admin.settings.test'))
            @can('settings.edit')
                <form method="POST" action="{{ route('admin.settings.test', $group['test']) }}" class="card mt-3">
                    @csrf
                    <div class="card-body">
                        <h2 class="card-title mb-1">Send a test</h2>
                        <p class="text-secondary small mb-3">Save the settings first, then send a short test message to check they work.</p>
                        <div class="d-flex flex-wrap gap-2">
                            <label class="visually-hidden" for="test_to">{{ $group['test'] === 'mail' ? 'Email address' : 'Mobile number' }}</label>
                            <input id="test_to" name="to" class="form-control flex-fill settings-test-to" required maxlength="190"
                                   type="{{ $group['test'] === 'mail' ? 'email' : 'text' }}"
                                   placeholder="{{ $group['test'] === 'mail' ? $me->email : ($group['test'] === 'whatsapp' ? '8801711000000' : '01711000000') }}">
                            <button class="btn btn-outline-primary">{!! icon('send') !!} Send test</button>
                        </div>
                    </div>
                </form>
            @endcan
        @endif
    </div>
</div>
@endsection
