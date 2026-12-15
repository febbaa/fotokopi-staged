@props(['kode', 'judul', 'pesan'])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judul }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-canvas p-4 font-sans text-ink antialiased">
    <div class="card max-w-sm space-y-3 p-6 text-center">
        <div class="text-4xl font-bold text-brand">{{ $kode }}</div>
        <h1 class="text-lg font-bold">{{ $judul }}</h1>
        <p class="text-sm text-muted">{{ $pesan }}</p>
        <a href="{{ url('/') }}" class="btn btn-primary">Kembali ke halaman utama</a>
    </div>
</body>
</html>
