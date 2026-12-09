<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — SIPP Diskominfo Lampung Utara</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background-color: #f6f9fc;
            background-image: radial-gradient(circle at 50% 100%, rgba(56, 189, 248, 0.1), transparent 60%);
            color: #0f172a;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 1.25rem;
            -webkit-font-smoothing: antialiased;
        }
        .auth-box {
            width: 100%;
            max-width: 400px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-top: 3px solid #0052cc;
            border-radius: 12px;
            padding: 2rem 1.75rem;
            box-shadow: 0 10px 28px -14px rgba(15, 23, 42, 0.08);
        }
        .brand-mark {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            background: #18181b;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .form-label {
            font-size: 0.82rem;
            font-weight: 500;
            color: #334155;
            margin-bottom: 0.35rem;
        }
        .form-control {
            border-color: #cbd5e1;
            border-radius: 8px;
            font-size: 0.88rem;
            padding: 0.55rem 0.75rem;
            color: #0f172a;
        }
        .form-control:focus {
            border-color: #0284c7;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.12);
        }
        .form-check-input:checked {
            background-color: #0052cc;
            border-color: #0052cc;
        }
        .btn-submit {
            background-color: #0052cc;
            border-color: #0052cc;
            color: #ffffff;
            border-radius: 8px;
            font-size: 0.88rem;
            font-weight: 500;
            padding: 0.58rem 1rem;
        }
        .btn-submit:hover,
        .btn-submit:focus {
            background-color: #003fa3;
            border-color: #003fa3;
            color: #ffffff;
        }
        .demo-chip {
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            border-radius: 6px;
            padding: 0.35rem 0.55rem;
            font-size: 0.75rem;
            color: #334155;
            text-align: left;
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: border-color 0.12s ease, background-color 0.12s ease, color 0.12s ease;
        }
        .demo-chip:hover {
            border-color: #93c5fd;
            background: #eff6ff;
            color: #003fa3;
        }
    </style>
</head>
<body>
    @include('layouts.partials.page-loader')
    <div class="auth-box">
        <div class="mb-4">
            <img src="{{ asset('logo-full.png') }}" alt="Diskominfo Lampung Utara" style="height: 76px; width: auto; object-fit: contain;" class="mb-3 d-block">
            <h1 class="h5 fw-semibold mb-1" style="letter-spacing: -0.015em;">Masuk ke SIPP Aplikasi</h1>
            <p class="text-muted mb-0" style="font-size: 0.82rem;">
                Pengelolaan permintaan pengembangan aplikasi perangkat daerah Kabupaten Lampung Utara.
            </p>
        </div>

        @if(session('success'))
            <div class="alert alert-light border py-2 px-3 small mb-3">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger border-0 py-2 px-3 small mb-3" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login.submit') }}" method="POST" class="needs-validation" novalidate id="loginForm">
            @csrf
            <div class="mb-3">
                <label for="username" class="form-label">Username atau Email</label>
                <input
                    type="text"
                    name="username"
                    id="username"
                    value="{{ old('username') }}"
                    class="form-control @error('username') is-invalid @enderror"
                    placeholder="nama.pengguna"
                    required
                    autofocus
                >
                <div class="invalid-feedback">
                    @error('username') {{ $message }} @else Masukkan username atau email Anda. @enderror
                </div>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label for="password" class="form-label">Kata Sandi</label>
                    <button type="button" id="togglePwd" class="btn btn-link p-0 text-decoration-none text-muted" style="font-size: 0.75rem;">
                        Tampilkan
                    </button>
                </div>
                <input
                    type="password"
                    name="password"
                    id="password"
                    class="form-control @error('password') is-invalid @enderror"
                    placeholder="••••••••"
                    required
                >
                <div class="invalid-feedback">
                    @error('password') {{ $message }} @else Masukkan kata sandi Anda. @enderror
                </div>
            </div>

            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                <label class="form-check-label text-muted" for="remember" style="font-size: 0.8rem;">Tetap masuk di perangkat ini</label>
            </div>

            <button type="submit" class="btn btn-submit w-100">Masuk</button>
        </form>

        <div class="mt-4 pt-3 border-top">
            <a class="text-decoration-none text-muted d-flex justify-content-between align-items-center" style="font-size: 0.76rem;" data-bs-toggle="collapse" href="#akunUji" role="button" aria-expanded="false">
                <span>Akun pengujian</span>
                <span>Pilih ▾</span>
            </a>
            <div class="collapse mt-2" id="akunUji">
                <div class="d-flex flex-column gap-1">
                    <button type="button" class="demo-chip quick-fill" data-u="admin" data-p="Admin#2026">
                        <span><strong>admin</strong> · Admin#2026</span>
                        <span class="text-muted">Admin</span>
                    </button>
                    <button type="button" class="demo-chip quick-fill" data-u="dev1" data-p="Dev#2026">
                        <span><strong>dev1</strong> · Dev#2026</span>
                        <span class="text-muted">Developer</span>
                    </button>
                    <button type="button" class="demo-chip quick-fill" data-u="dev2" data-p="Dev#2026">
                        <span><strong>dev2</strong> · Dev#2026</span>
                        <span class="text-muted">Developer</span>
                    </button>
                    <button type="button" class="demo-chip quick-fill" data-u="operator.dinas" data-p="Operator#2026">
                        <span><strong>operator.dinas</strong> · Operator#2026</span>
                        <span class="text-muted">Dinas A</span>
                    </button>
                    <button type="button" class="demo-chip quick-fill" data-u="operator.kecamatan" data-p="Operator#2026">
                        <span><strong>operator.kecamatan</strong> · Operator#2026</span>
                        <span class="text-muted">Kecamatan B</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-3 text-muted" style="font-size: 0.75rem;">
        Diskominfo Kabupaten Lampung Utara
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('togglePwd').addEventListener('click', function () {
            const input = document.getElementById('password');
            const isPwd = input.type === 'password';
            input.type = isPwd ? 'text' : 'password';
            this.textContent = isPwd ? 'Sembunyikan' : 'Tampilkan';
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
