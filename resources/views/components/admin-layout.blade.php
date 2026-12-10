<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Panel Admin Travelin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="travel-theme min-h-screen bg-slate-100 text-slate-900">
    <nav class="bg-white shadow-sm">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-4">
            <a href="{{ route('admin.dashboard') }}" class="text-lg font-bold text-indigo-700">Travelin Admin</a>
            <div class="flex flex-wrap items-center gap-4 text-sm">
                <x-notification-bell />
                <a href="{{ route('admin.dashboard') }}" class="hover:text-indigo-700">Dashboard</a>
                <a href="{{ route('admin.drivers.index', ['status' => 'pending']) }}" class="hover:text-indigo-700">Pendaftar Driver</a>
                <a href="{{ route('admin.drivers.index') }}" class="hover:text-indigo-700">Semua Driver</a>
                <a href="{{ route('admin.users.index') }}" class="hover:text-indigo-700">Pengguna</a>
                <a href="{{ route('admin.bookings.index') }}" class="hover:text-indigo-700">Pesanan</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="font-medium text-slate-600 hover:text-red-700">Keluar</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="mx-auto max-w-7xl px-4 py-8">
        @if (session('status'))
            <div class="mb-6 rounded-md bg-green-50 p-4 text-green-800">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-md bg-red-50 p-4 text-red-800">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{ $slot }}
    </main>
</body>
</html>
