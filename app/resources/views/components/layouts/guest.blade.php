<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Staff Sign In' }} — {{ \App\Models\ShopSetting::current()->shop_name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-neutral-950 text-neutral-900 antialiased">
    <main class="flex min-h-screen flex-col items-center justify-center bg-[radial-gradient(circle_at_top_right,rgba(250,204,21,0.16),transparent_45%)] p-4 sm:p-8">
        {{ $slot }}
    </main>
</body>
</html>
