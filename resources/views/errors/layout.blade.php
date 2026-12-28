<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>@yield('title') | {{ setting('site_name', config('app.name')) }}</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0/dist/css/tabler.min.css">
<link rel="stylesheet" href="{{ asset('assets/admin/admin.css') }}">
</head>
<body>
<main class="error-page">
    <div class="error-box">
        <div class="error-code">Error @yield('code')</div>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a href="{{ url(config('app.admin_path')) }}" class="btn btn-primary">Back to the dashboard</a>
    </div>
</main>
</body>
</html>
