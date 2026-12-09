<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Akses Ditolak — SIPP-APP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card shadow-sm border-0 p-4 text-center" style="max-width: 480px;">
        <div class="display-4 fw-bold text-danger mb-2">403</div>
        <h1 class="h5 fw-bold">Akses Ditolak</h1>
        <p class="text-muted small mb-4">
            {{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka halaman atau data perangkat daerah tersebut.' }}
        </p>
        <a href="{{ url('/dashboard') }}" class="btn btn-primary btn-sm px-4">Kembali ke Dashboard</a>
    </div>
</body>
</html>
