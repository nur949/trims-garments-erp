<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Sign in | {{ setting('site_name', config('app.name')) }}</title>
<link rel="icon" href="{{ brand_favicon() }}">
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
  var pref = 'system';
  try { pref = localStorage.getItem('erp-theme') || pref; } catch (e) {}
  var dark = pref === 'dark' || (pref === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
  document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
})();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0/dist/css/tabler.min.css">
<link rel="stylesheet" href="{{ asset('assets/admin/admin.css') }}?v={{ filemtime(public_path('assets/admin/admin.css')) }}">
</head>
<body>
<div class="login-page">
    <main class="login-panel">
        <div class="login-brand">
            @if (logo_url())
                <img src="{{ logo_url() }}" alt="{{ setting('site_name') }}" class="login-logo">
            @else
                <span class="sidebar-mark" aria-hidden="true">T</span>
                <span class="h3 m-0">{{ setting('site_name', 'Trims ERP') }}</span>
            @endif
        </div>

        <h1 class="h2 mb-4">Sign in</h1>

        @if (session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif

        <form action="{{ route('admin.login.submit') }}" method="POST" autocomplete="on" novalidate>
            @csrf
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" autocomplete="username" required autofocus>
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" autocomplete="current-password" required>
            </div>
            <label class="form-check mb-4">
                <input type="checkbox" class="form-check-input" name="remember" value="1">
                <span class="form-check-label">Keep me signed in on this device</span>
            </label>
            <button type="submit" class="btn btn-primary w-100">Sign in</button>
        </form>

        <p class="login-note">{{ setting('support_contact', 'Forgot your password? Ask your administrator to reset it.') }}</p>
    </main>
    <p class="login-credit">Developed by <a href="https://faraitltd.com" target="_blank" rel="noopener">Fara IT Fusion Ltd.</a></p>
</div>
</body>
</html>
