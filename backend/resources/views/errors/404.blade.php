<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 — Tidak Ditemukan</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #fafafa; color: #18181b; font-family: system-ui, -apple-system, sans-serif; }
        .box { max-width: 420px; background: #fff; border: 1px solid #e4e4e7; border-radius: 12px; padding: 2rem; }
        .btn-dark-min { background: #18181b; color: #fff; border-radius: 7px; font-size: 0.85rem; padding: 0.45rem 1rem; text-decoration: none; display: inline-block; }
        .btn-dark-min:hover { background: #27272a; color: #fff; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="box text-center">
        <div class="text-muted small fw-semibold mb-1">404</div>
        <h1 class="h6 fw-semibold mb-2">Halaman Tidak Ditemukan</h1>
        <p class="text-muted small mb-4">Data atau alamat yang Anda buka tidak tersedia di sistem.</p>
        <a href="{{ url('/dashboard') }}" class="btn-dark-min">Kembali ke Ringkasan</a>
    </div>
</body>
</html>
