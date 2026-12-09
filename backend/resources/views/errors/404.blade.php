<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 Halaman Tidak Ditemukan — SIPP-APP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card shadow-sm border-0 p-4 text-center" style="max-width: 480px;">
        <div class="display-4 fw-bold text-secondary mb-2">404</div>
        <h1 class="h5 fw-bold">Halaman Tidak Ditemukan</h1>
        <p class="text-muted small mb-4">Data atau halaman yang Anda tuju tidak tersedia di sistem.</p>
        <a href="{{ url('/dashboard') }}" class="btn btn-primary btn-sm px-4">Kembali ke Dashboard</a>
    </div>
</body>
</html>
