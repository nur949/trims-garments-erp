<!DOCTYPE html>
<html lang="en" data-bs-theme="light" data-theme-pref="{{ $me->theme ?? 'system' }}">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex, nofollow">
<title>@yield('title', 'Dashboard') | {{ setting('site_name', config('app.name')) }}</title>
<link rel="icon" href="{{ brand_favicon() }}">
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
  var root = document.documentElement, pref = root.dataset.themePref || 'system';
  try { pref = localStorage.getItem('erp-theme') || pref; if (localStorage.getItem('erp-sidebar') === 'collapsed') root.classList.add('sidebar-collapsed'); } catch (e) {}
  var dark = pref === 'dark' || (pref === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
  root.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
  root.dataset.themePref = pref;
})();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0/dist/css/tabler.min.css">
<link rel="stylesheet" href="{{ asset('assets/admin/admin.css') }}?v={{ filemtime(public_path('assets/admin/admin.css')) }}">
@stack('styles')
</head>
<body class="@yield('body_class')" x-data="adminShell"
      data-base="/{{ trim(config('app.admin_path'), '/') }}"
      data-theme-url="{{ route('admin.theme') }}">
<a href="#admin-content" class="visually-hidden-focusable skip-link">Skip to content</a>
<div class="nav-progress" x-show="loading" x-cloak aria-hidden="true"></div>

<div class="app">
    <aside class="sidebar" id="sidebar" aria-label="Main menu">
        <div class="sidebar-brand">
            <a href="{{ $me->canDo('dashboard') ? route('admin.dashboard') : $me->homeUrl() }}" class="sidebar-brand-link">
                @if (logo_url())
                    <img src="{{ logo_url() }}" alt="" class="sidebar-logo">
                @else
                    <span class="sidebar-mark" aria-hidden="true">{{ mb_substr($currentCompany?->code ?? 'T', 0, 2) }}</span>
                @endif
                <span class="sidebar-brand-text">
                    <span class="sidebar-brand-name">{{ $currentCompany?->name ?? setting('site_name', config('app.name')) }}</span>
                    <span class="sidebar-brand-sub">{{ setting('site_name', 'Trims ERP') }}</span>
                </span>
            </a>
            <button type="button" class="sidebar-close d-lg-none" data-sidebar-close aria-label="Close menu">{!! icon('x') !!}</button>
        </div>

        <nav class="sidebar-nav" id="admin-nav">
            @foreach ($navTree as $entry)
                @if ($entry['type'] === 'link')
                    <a href="{{ $entry['url'] }}" class="side-link {{ $entry['active'] ? 'is-active' : '' }}" @if ($entry['active']) aria-current="page" @endif title="{{ $entry['label'] }}">
                        <span class="side-icon">{!! icon($entry['icon']) !!}</span>
                        <span class="side-label">{{ $entry['label'] }}</span>
                    </a>
                @else
                    <details class="side-group" @if ($entry['active']) open @endif>
                        <summary class="side-link {{ $entry['active'] ? 'has-active' : '' }}" title="{{ $entry['label'] }}">
                            <span class="side-icon">{!! icon($entry['icon']) !!}</span>
                            <span class="side-label">{{ $entry['label'] }}</span>
                            <span class="side-chevron">{!! icon('chevron-down') !!}</span>
                        </summary>
                        <div class="side-items">
                            @foreach ($entry['items'] as $item)
                                <a href="{{ $item['url'] }}" class="side-item {{ $item['active'] ? 'is-active' : '' }}" @if ($item['active']) aria-current="page" @endif>
                                    {{ $item['label'] }}
                                    @if (! empty($item['badge']))
                                        <span class="side-badge" data-badge="{{ $item['badge'] }}" hidden></span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </details>
                @endif
            @endforeach
        </nav>
    </aside>
    <div class="sidebar-overlay" data-sidebar-close aria-hidden="true"></div>

    <div class="app-main">
        <header class="topbar d-print-none">
            <button type="button" class="topbar-btn" data-sidebar-toggle aria-controls="sidebar" aria-label="Show or hide the menu" title="Menu (Ctrl+B)">{!! icon('menu') !!}</button>

            <nav class="topbar-trail" id="admin-trail" aria-label="Breadcrumb">
                @foreach ($trail as $crumb)
                    @if ($loop->last && ! View::hasSection('crumb'))
                        <strong>{{ $crumb }}</strong>
                    @else
                        <span>{{ $crumb }}</span>{!! icon('chevron-right', 'icon trail-sep') !!}
                    @endif
                @endforeach
                @hasSection('crumb')<strong>@yield('crumb')</strong>@endif
            </nav>

            @if (Route::has('admin.search'))
                <form action="{{ route('admin.search') }}" class="topbar-search d-none d-md-flex" role="search">
                    <label class="visually-hidden" for="global-search">Search everything</label>
                    <input type="search" id="global-search" name="q" class="form-control" placeholder="Search products, buyers, invoices" autocomplete="off">
                </form>
            @endif

            <div class="topbar-actions" id="admin-switchers">
                @if ($adminCompanies->isNotEmpty())
                    <form method="POST" action="{{ route('admin.company.switch') }}" class="switcher">
                        @csrf
                        <label class="visually-hidden" for="company-switch">Company</label>
                        <select id="company-switch" name="company" class="form-select" data-autosubmit>
                            @foreach ($adminCompanies as $companyOption)
                                <option value="{{ $companyOption->id }}" @selected($currentCompany?->id === $companyOption->id)>{{ $companyOption->name }}</option>
                            @endforeach
                        </select>
                    </form>
                @endif

                <div class="dropdown">
                    <button type="button" class="topbar-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Appearance">
                        <span class="theme-icon-light">{!! icon('sun') !!}</span><span class="theme-icon-dark">{!! icon('moon') !!}</span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                        <h6 class="dropdown-header">Appearance</h6>
                        <button type="button" class="dropdown-item" data-theme-set="light">{!! icon('sun') !!} Light</button>
                        <button type="button" class="dropdown-item" data-theme-set="dark">{!! icon('moon') !!} Dark</button>
                        <button type="button" class="dropdown-item" data-theme-set="system">{!! icon('monitor') !!} Same as device</button>
                    </div>
                </div>

                <div class="dropdown">
                    <button type="button" class="topbar-user" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
                        <span class="avatar avatar-sm">{{ strtoupper(mb_substr($me->name, 0, 1)) }}</span>
                        <span class="topbar-user-text d-none d-xl-flex">
                            <span>{{ $me->name }}</span>
                            <small>{{ $me->role_label }}</small>
                        </span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                        <span class="dropdown-header text-truncate">{{ $me->email }}</span>
                        <a href="{{ route('admin.profile') }}" class="dropdown-item">{!! icon('user') !!} My profile</a>
                        <div class="dropdown-divider"></div>
                        <form action="{{ route('admin.logout') }}" method="POST" data-no-ajax>
                            @csrf
                            <button class="dropdown-item" type="submit">{!! icon('log-out') !!} Sign out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="page-body">
            <div class="container-xl" id="admin-content" data-refresh="@yield('refresh', '0')">
                {{-- Letterhead, only on paper. --}}
                <div class="print-header" aria-hidden="true">
                    <div class="print-company">
                        @if (logo_url())
                            <img src="{{ logo_url() }}" alt="" class="print-logo">
                        @endif
                        <div>
                            <div class="print-company-name">{{ $currentCompany?->legal_name ?: $currentCompany?->name }}</div>
                            <div class="print-company-meta">{{ $currentCompany?->address }}</div>
                            <div class="print-company-meta">
                                {{ collect([$currentCompany?->phone, $currentCompany?->email, $currentCompany?->bin_number ? 'BIN '.$currentCompany->bin_number : null])->filter()->implode('  |  ') }}
                            </div>
                        </div>
                    </div>
                    <div class="print-doc">
                        <div class="print-doc-title">@yield('title')</div>
                        @hasSection('subtitle')<div class="print-doc-meta">@yield('subtitle')</div>@endif
                        <div class="print-doc-meta">Printed {{ dhaka_time(now()) }} by {{ $me->name }}</div>
                    </div>
                </div>

                @hasSection('page_header')
                    @yield('page_header')
                @else
                    <div class="page-header d-print-none">
                        <div class="page-header-text">
                            @hasSection('pretitle')<div class="page-pretitle">@yield('pretitle')</div>@endif
                            <h1 class="page-title">@yield('title')</h1>
                            @hasSection('subtitle')<p class="page-subtitle">@yield('subtitle')</p>@endif
                        </div>
                        <div class="btn-list page-actions">
                            @yield('actions')
                            <button type="button" class="btn btn-outline-secondary" data-print title="Print or save as PDF">{!! icon('printer') !!} Print</button>
                        </div>
                    </div>
                @endif

                @include('admin.partials.alerts')
                @yield('content')

                <div class="print-footer" aria-hidden="true">
                    <span>{{ $currentCompany?->name }}, {{ setting('site_name', 'Trims ERP') }}</span>
                    <span>Developed by Fara IT Fusion Ltd.</span>
                </div>
            </div>
        </main>

        <footer class="app-footer d-print-none">
            <span>{{ setting('site_name', 'Trims ERP') }}</span>
            <span>Developed by <a href="https://faraitltd.com" target="_blank" rel="noopener">Fara IT Fusion Ltd.</a></span>
        </footer>
    </div>
</div>

<div class="admin-toasts" id="admin-toasts" aria-live="polite"></div>

<div class="confirm-backdrop" x-show="confirmOpen" x-cloak x-on:keydown.escape.window="confirmNo">
    <div class="confirm-card" role="alertdialog" aria-modal="true" aria-labelledby="confirm-text">
        <p id="confirm-text" class="mb-3" x-text="confirmText"></p>
        <div class="d-flex gap-2 justify-content-end">
            <button type="button" class="btn btn-outline-secondary" x-on:click="confirmNo">Keep it</button>
            <button type="button" class="btn btn-danger" x-on:click="confirmYes" data-confirm-yes>Yes, go ahead</button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0/dist/js/tabler.min.js" nonce="{{ $cspNonce ?? '' }}"></script>
<script src="{{ asset('assets/admin/admin.js') }}?v={{ filemtime(public_path('assets/admin/admin.js')) }}" nonce="{{ $cspNonce ?? '' }}"></script>
@foreach (['documents', 'stock', 'accounts', 'hr', 'system'] as $moduleScript)
    @if (file_exists(public_path('assets/admin/'.$moduleScript.'.js')))
        <script src="{{ asset('assets/admin/'.$moduleScript.'.js') }}?v={{ filemtime(public_path('assets/admin/'.$moduleScript.'.js')) }}" nonce="{{ $cspNonce ?? '' }}"></script>
    @endif
@endforeach
<script src="https://cdn.jsdelivr.net/npm/@alpinejs/csp@3.14.9/dist/cdn.min.js" defer nonce="{{ $cspNonce ?? '' }}"></script>
</body>
</html>
