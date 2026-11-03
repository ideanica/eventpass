<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — EventPass</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: #f1f5f9; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .auth-wrap { width: 100%; max-width: 420px; }
        .brand { text-align: center; margin-bottom: 28px; }
        .brand-logo { display: inline-flex; align-items: center; gap: 10px; }
        .brand-icon { width: 42px; height: 42px; background: #3c50e0; border-radius: 10px; display: grid; place-items: center; color: #fff; font-size: 18px; }
        .brand-name { font-size: 22px; font-weight: 700; color: #1c2434; }
        .brand-name span { color: #7c8edc; }
        .auth-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 36px; box-shadow: 0 8px 30px rgba(0,0,0,.07); }
        .auth-card h1 { font-size: 22px; font-weight: 700; color: #1c2434; margin-bottom: 6px; }
        .auth-card p { font-size: 13.5px; color: #64748b; margin-bottom: 26px; }
        .form-group { margin-bottom: 16px; }
        label { display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 6px; }
        .input-wrap { position: relative; }
        .input-icon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 13px; }
        input[type=email], input[type=password], input[type=text] {
            width: 100%; border: 1px solid #dde2ea; border-radius: 8px; padding: 11px 12px 11px 36px;
            font-size: 13.5px; font-family: inherit; outline: none; color: #1c2434; transition: border-color .15s;
        }
        input:focus { border-color: #3c50e0; box-shadow: 0 0 0 3px rgba(60,80,224,.1); }
        .error-msg { font-size: 11.5px; color: #dc2626; margin-top: 5px; display: flex; align-items: center; gap: 4px; }
        .checkbox-row { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #475569; margin-bottom: 20px; }
        .btn-submit { width: 100%; background: #3c50e0; color: #fff; border: none; border-radius: 8px; padding: 12px; font-size: 14px; font-weight: 600; font-family: inherit; cursor: pointer; transition: background .15s; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-submit:hover { background: #2d3db8; }
        .auth-footer { text-align: center; margin-top: 22px; font-size: 13px; color: #64748b; }
        .auth-footer a { color: #3c50e0; font-weight: 600; }
        .alert { display: flex; align-items: center; gap: 8px; padding: 11px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 18px; background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
    </style>
</head>
<body>
    <div class="auth-wrap">
        <div class="brand">
            <div class="brand-logo">
                <div class="brand-icon"><i class="fa-solid fa-ticket"></i></div>
                <div class="brand-name">Event<span>Pass</span></div>
            </div>
        </div>

        <div class="auth-card">
            <h1>Selamat Datang!</h1>
            <p>Masuk untuk mengelola undangan & QR code</p>

            @if($errors->any())
                <div class="alert">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label for="email">Email</label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-envelope input-icon"></i>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-lock input-icon"></i>
                        <input type="password" id="password" name="password" placeholder="••••••••" required>
                    </div>
                </div>
                <div class="checkbox-row">
                    <input type="checkbox" id="remember" name="remember" style="width:auto;">
                    <label for="remember" style="margin:0;font-weight:400;">Ingat saya</label>
                </div>
                <button type="submit" class="btn-submit">
                    <i class="fa-solid fa-right-to-bracket"></i> Masuk
                </button>
            </form>
        </div>

        <div class="auth-footer">
            Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a>
        </div>
    </div>
</body>
</html>
