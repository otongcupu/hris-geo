<!doctype html>
<html lang="id" data-bs-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'HRIS')</title>

    {{-- Pastikan input Vite sesuai vite.config.js --}}
    @vite(['resources/scss/adminlte.scss', 'resources/js/app.js'])
    @stack('head')
</head>

{{-- body classes v4 (jangan pakai sidebar-mini) --}}

<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <div class="app-wrapper">

        {{-- HEADER v4 --}}
        @include('layouts.partials.header')

        {{-- SIDEBAR v4 --}}
        @include('layouts.partials.sidebar')

        {{-- MAIN v4 --}}
        <main class="app-main">
            <div class="app-content">
                <div class="container-fluid">

                    @hasSection('page-title')
                        <div class="app-page-title mb-3">
                            <h1 class="m-0">@yield('page-title')</h1>
                            @stack('breadcrumb')
                        </div>
                    @endif

                    @yield('content')

                </div>
            </div>
        </main>

        {{-- FOOTER v4 --}}
        @include('layouts.partials.footer')

    </div>

    @stack('scripts')
</body>

</html>
