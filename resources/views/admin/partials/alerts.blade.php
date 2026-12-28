{{-- Success and error messages show as toasts (admin.js reads these and removes them). --}}
@if (session('success'))
    <div data-flash="success" hidden>{{ session('success') }}</div>
@endif
@if (session('error'))
    <div data-flash="error" hidden>{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        @if ($errors->count() === 1)
            {{ $errors->first() }}
        @else
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endif
