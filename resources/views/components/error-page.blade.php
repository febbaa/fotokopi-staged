@props(['kode', 'judul', 'pesan'])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judul }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-dvh items-center justify-center bg-canvas p-4 font-sans text-ink antialiased">
    <main class="panel max-w-sm space-y-3 p-8">
        <div class="text-5xl font-extrabold tracking-tight">{{ $kode }}</div>
        <h1 class="text-lg font-bold">{{ $judul }}</h1>
        <p class="text-muted">{{ $pesan }}</p>
        <a href="{{ url('/') }}" class="btn btn-primary">Kembali ke halaman utama</a>
    </main>
</body>
</html>
