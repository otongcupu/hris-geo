<!DOCTYPE html>
<html lang="id" data-bs-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Login')</title>
    @vite(['resources/scss/adminlte.scss', 'resources/js/app.js'])
</head>

<body class="login-page bg-body-tertiary" style="min-height: 100vh;">
    <div class="login-box">
        @yield('content')
    </div>
</body>

</html>
