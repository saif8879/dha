<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recover Access - Dhanode AI Admin</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('admin/assets/images/fav.png') }}">
    <link rel="shortcut icon" href="{{ asset('admin/assets/images/fav.png') }}">
    <link href="{{ asset('admin/assets/vendor/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('admin/assets/vendor/bootstrap-icons.min.css') }}">
    <style>
        body {
            background-color: #082B54;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: system-ui, -apple-system, sans-serif;
        }
        .auth-card {
            background: #FFFFFF;
            border-radius: 1rem;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 420px;
            padding: 2.5rem;
        }
        .text-emerald { color: #08A873; }
        .btn-navy { background: #082B54; color: #fff; }
        .btn-navy:hover { background: #062040; color: #fff; }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="text-center mb-4">
            <img src="{{ asset('admin/assets/images/logo.png') }}" alt="Dhanode AI" class="mb-3 img-fluid" style="max-height: 44px; object-fit: contain;">
            <h4 class="fw-bold text-navy">Recover Account Access</h4>
            <p class="text-muted small">Enter your email or mobile to receive recovery instructions</p>
        </div>

        <form action="/admin/authentication/forgot-recover-access" method="POST">
            @csrf
            <div class="mb-3">
                <label for="login" class="form-label fw-semibold small text-secondary">Registered Email or Mobile</label>
                <input type="text" name="login" id="login" class="form-control" placeholder="name@company.com or +91..." required autofocus>
            </div>

            <button type="submit" class="btn btn-navy w-100 py-2.5 fw-semibold mb-3">
                Send Recovery Code <i class="bi bi-send ms-1"></i>
            </button>
        </form>

        <div class="text-center pt-2 border-top small">
            <a href="{{ route('admin.authentication.login-email-or-mobile') }}" class="text-decoration-none fw-semibold text-muted"><i class="bi bi-arrow-left me-1"></i> Back to Login</a>
        </div>
    </div>
</body>
</html>
