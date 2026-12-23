<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('assets/img/sdnicon.png') }}">
    <title>Login | SDN OCR Storage</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/styles.css') }}">

    <style>
        .login-page-bg {
            min-height: 100vh;
            background:
                radial-gradient(circle at 15% 20%, rgba(16, 185, 129, 0.16), transparent 45%),
                radial-gradient(circle at 85% 80%, rgba(59, 130, 246, 0.2), transparent 45%),
                linear-gradient(135deg, #060a14 0%, #0f172a 55%, #111c33 100%);
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .login-brand-icon {
            width: 52px;
            height: 52px;
            background: linear-gradient(135deg, #15803d, #10b981);
            color: #ffffff;
        }
    </style>
</head>

<body class="login-page-bg d-flex align-items-center justify-content-center p-3">

    <div class="card login-card rounded-4 shadow-lg bg-white p-4 p-sm-5">
        <div class="text-center mb-4">
            <div class="login-brand-icon rounded-3 d-inline-flex align-items-center justify-content-center shadow-sm mb-3">
                <i class="fa-solid fa-folder-tree fs-4"></i>
            </div>
            <h4 class="fw-extrabold text-dark mb-1">SDN OCR Storage</h4>
            <p class="text-muted fs-7 mb-0">Masuk untuk mengakses penyimpanan dokumen lokal</p>
        </div>

        @if(session('error'))
            <div class="alert alert-danger py-2 px-3 fs-8 rounded-3 d-flex align-items-center gap-2" role="alert">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if(session('success'))
            <div class="alert alert-success py-2 px-3 fs-8 rounded-3 d-flex align-items-center gap-2" role="alert">
                <i class="fa-solid fa-circle-check"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger py-2 px-3 fs-8 rounded-3" role="alert">
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('login.post') }}" method="POST" autocomplete="off">
            @csrf
            <div class="mb-3">
                <label for="username" class="form-label fs-8 fw-semibold text-dark">Username</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted">
                        <i class="fa-regular fa-user"></i>
                    </span>
                    <input type="text"
                           class="form-control border-start-0 ps-0"
                           id="username"
                           name="username"
                           value="{{ old('username') }}"
                           placeholder="Masukkan username"
                           required
                           autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label fs-8 fw-semibold text-dark">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted">
                        <i class="fa-solid fa-lock"></i>
                    </span>
                    <input type="password"
                           class="form-control border-start-0 border-end-0 ps-0"
                           id="password"
                           name="password"
                           placeholder="Masukkan password"
                           required>
                    <button type="button" class="input-group-text bg-light border-start-0 text-muted" id="togglePassword" title="Lihat/Sembunyikan Password">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-success w-100 py-2 fw-semibold rounded-3 shadow-xs">
                <i class="fa-solid fa-right-to-bracket me-1"></i> Masuk
            </button>
        </form>

        <div class="mt-4 pt-3 border-top text-center">
            <small class="text-muted fs-9 d-block">
                Akun default: <code class="text-dark">admin / admin123</code> atau <code class="text-dark">operator / operator123</code>
            </small>
        </div>
    </div>

    <script>
        document.getElementById('togglePassword').addEventListener('click', function () {
            const pwd = document.getElementById('password');
            const icon = this.querySelector('i');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                pwd.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });
    </script>
</body>

</html>
