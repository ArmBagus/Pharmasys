<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — PharmaSys</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/pharmasys-theme.css') }}" rel="stylesheet">
</head>

<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">

    <div class="ps-card p-4 p-md-5 w-100" style="max-width: 440px;">
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center rounded-3 bg-dark text-white mb-3" style="width: 48px; height: 48px;">
                <i class="bi bi-capsule-pill fs-4"></i>
            </div>
            <h4 class="fw-bold mb-1">PharmaSys</h4>
            <p class="text-muted small mb-0">Pharmacy Management System — Masuk ke akun Anda</p>
        </div>

        @if($errors->any())
        <div class="alert alert-danger border-0 small py-2">
            <i class="bi bi-exclamation-circle me-1"></i>{{ $errors->first() }}
        </div>
        @endif

        <form action="{{ route('login.authenticate') }}" method="POST">
            @csrf
            <div class="mb-3">
                <label for="email" class="form-label small fw-semibold">Alamat Email</label>
                <input type="email" name="email" id="email" class="form-control" placeholder="admin@k24tanahmas.id" value="{{ old('email') }}" required autofocus>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label small fw-semibold">Kata Sandi</label>
                <input type="password" name="password" id="password" class="form-control" placeholder="••••••••••••" required>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label small text-muted" for="remember">Ingat sesi saya</label>
                </div>
            </div>

            <button type="submit" class="btn btn-ps-primary w-100 py-2 fw-semibold">
                Masuk ke Sistem
            </button>
        </form>

        <div class="mt-4 pt-3 border-top">
            <div class="small text-muted fw-semibold mb-2">Akun Demo Cepat (Password: <code>PharmaSys@2026</code>):</div>
            <div class="d-flex flex-column gap-1 small text-muted">
                <div>• Platform: <code>superadmin@pharmasys.id</code></div>
                <div>• K24 Tanah Mas: <code>admin@k24tanahmas.id</code></div>
                <div>• K24 Simpang Kades: <code>admin@k24simpangkades.id</code></div>
            </div>
        </div>
    </div>

</body>

</html>