<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="/images/logo/logo-bhamada-sm.png">
    <link rel="apple-touch-icon" href="/images/logo/logo-bhamada-sm.png">

    <title inertia>SEKAR - Sistem Kepegawaian</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>

<body>
    <div id="initial-loader">
        <div class="loader-spinner"></div>
        <p>Menyiapkan Layanan...</p>
    </div>

    @inertia
</body>

</html>
