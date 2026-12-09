<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Sistem — SIPP-APP Diskominfo Lampung Utara</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #0f2942 0%, #154268 55%, #0d9488 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        .login-card {
            max-width: 460px;
            width: 100%;
            border-radius: 1rem;
            border: none;
            box-shadow: 0 20px 40px rgba(15, 23, 42, 0.35);
        }
    </style>
</head>
<body>
    <div class="card login-card p-3 p-sm-4">
        <div class="card-body">
            <div class="text-center mb-4">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary bg-opacity-10 text-primary mb-2" style="width: 56px; height: 56px;">
                    <i class="bi bi-layers-half fs-3"></i>
                </div>
                <h1 class="h5 fw-bold text-dark mb-1">SIPP-APP Diskominfo</h1>
                <p class="text-muted small mb-0">Sistem Pengelolaan Permintaan Pengembangan Aplikasi Perangkat Daerah — Kab. Lampung Utara</p>
            </div>

            @if(session('success'))
                <div class="alert alert-success small py-2">
                    <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger small py-2" role="alert">
                    <i class="bi bi-exclamation-octagon-fill me-1"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login.submit') }}" method="POST" class="needs-validation" novalidate id="loginForm">
                @csrf
                <div class="mb-3">
                    <label for="username" class="form-label fw-semibold small">Username atau Email</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                        <input
                            type="text"
                            name="username"
                            id="username"
                            value="{{ old('username') }}"
                            class="form-control @error('username') is-invalid @enderror"
                            placeholder="Masukkan username atau email"
                            required
                            autofocus
                        >
                        <div class="invalid-feedback">
                            @error('username') {{ $message }} @else Username atau email wajib diisi. @enderror
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold small">Kata Sandi</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-control @error('password') is-invalid @enderror"
                            placeholder="Masukkan kata sandi"
                            required
                        >
                        <button class="btn btn-outline-secondary" type="button" id="togglePwd" aria-label="Tampilkan password">
                            <i class="bi bi-eye" id="togglePwdIcon"></i>
                        </button>
                        <div class="invalid-feedback">
                            @error('password') {{ $message }} @else Kata sandi wajib diisi. @enderror
                        </div>
                    </div>
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                    <label class="form-check-label small text-muted" for="remember">Ingat sesi saya di perangkat ini</label>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Sistem
                </button>
            </form>

            <div class="mt-4 pt-3 border-top">
                <a class="small text-decoration-none d-flex justify-content-between align-items-center text-secondary" data-bs-toggle="collapse" href="#akunUjiCollapse" role="button" aria-expanded="false">
                    <span><i class="bi bi-info-circle me-1"></i>Daftar Akun Uji Prototipe (Klik untuk isi cepat)</span>
                    <i class="bi bi-chevron-down"></i>
                </a>
                <div class="collapse mt-2" id="akunUjiCollapse">
                    <div class="list-group list-group-flush small border rounded">
                        <button type="button" class="list-group-item list-group-item-action py-1 px-2 quick-fill" data-u="admin" data-p="Admin#2026">
                            <strong>admin</strong> / <code>Admin#2026</code> <span class="badge text-bg-dark float-end">Admin</span>
                        </button>
                        <button type="button" class="list-group-item list-group-item-action py-1 px-2 quick-fill" data-u="dev1" data-p="Dev#2026">
                            <strong>dev1</strong> / <code>Dev#2026</code> <span class="badge text-bg-info float-end">Developer 1</span>
                        </button>
                        <button type="button" class="list-group-item list-group-item-action py-1 px-2 quick-fill" data-u="dev2" data-p="Dev#2026">
                            <strong>dev2</strong> / <code>Dev#2026</code> <span class="badge text-bg-info float-end">Developer 2</span>
                        </button>
                        <button type="button" class="list-group-item list-group-item-action py-1 px-2 quick-fill" data-u="operator.dinas" data-p="Operator#2026">
                            <strong>operator.dinas</strong> / <code>Operator#2026</code> <span class="badge text-bg-secondary float-end">Dinas A</span>
                        </button>
                        <button type="button" class="list-group-item list-group-item-action py-1 px-2 quick-fill" data-u="operator.kecamatan" data-p="Operator#2026">
                            <strong>operator.kecamatan</strong> / <code>Operator#2026</code> <span class="badge text-bg-secondary float-end">Kecamatan B</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('togglePwd').addEventListener('click', function () {
            const input = document.getElementById('password');
            const icon = document.getElementById('togglePwdIcon');
            const isPwd = input.type === 'password';
            input.type = isPwd ? 'text' : 'password';
            icon.className = isPwd ? 'bi bi-eye-slash' : 'bi bi-eye';
        });

        document.querySelectorAll('.quick-fill').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('username').value = this.dataset.u;
                document.getElementById('password').value = this.dataset.p;
            });
        });

        document.getElementById('loginForm').addEventListener('submit', function (event) {
            if (!this.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            this.classList.add('was-validated');
        });
    </script>
</body>
</html>
