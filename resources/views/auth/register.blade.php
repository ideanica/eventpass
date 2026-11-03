<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar — EventPass</title>
    <script>try{if(JSON.parse(localStorage.getItem('darkMode'))===true)document.documentElement.classList.add('dark')}catch(e){}</script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --brand: #465fff; --brand-600: #3641f5; --brand-950: #11184f;
            --gray-300: #d1d5db; --gray-400: #99a1b5; --gray-500: #667085;
            --gray-700: #344054; --gray-800: #1d2939; --gray-900: #101828;
        }
        html.dark {
            --gray-300: #2c3a4f; --gray-400: rgba(255,255,255,.3); --gray-500: #99a1b5; --gray-700: #99a1b5;
            --gray-800: rgba(255,255,255,.9); --gray-900: #101828;
        }
        body { font-family: 'Outfit', sans-serif; background: #fff; min-height: 100vh; color: var(--gray-900); }
        html.dark body { background: #101828; }
        .auth-shell { display: flex; flex-direction: column; min-height: 100vh; }

        /* Left — form */
        .auth-form-side { flex: 1; display: flex; flex-direction: column; padding: 24px; }
        .auth-form-inner { width: 100%; max-width: 448px; margin: 0 auto; display: flex; flex-direction: column; justify-content: center; flex: 1; }
        .auth-brand { display: inline-flex; align-items: center; gap: 10px; margin-bottom: 32px; }
        .auth-brand-icon { width: 40px; height: 40px; background: var(--brand); border-radius: 10px; display: grid; place-items: center; color: #fff; font-size: 17px; }
        .auth-brand-name { font-size: 20px; font-weight: 700; color: var(--gray-900); }
        html.dark .auth-brand-name { color: #fff; }
        .auth-form-inner h1 { font-size: 24px; font-weight: 600; color: var(--gray-800); margin-bottom: 8px; }
        .auth-form-inner .sub { font-size: 14px; color: var(--gray-500); margin-bottom: 28px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 14px; font-weight: 500; color: var(--gray-700); margin-bottom: 6px; }
        .req { color: #f04438; }
        .input-wrap { position: relative; }
        .form-control {
            width: 100%; height: 44px; border: 1px solid var(--gray-300); border-radius: 8px;
            padding: 10px 16px; font-size: 14px; font-family: inherit; color: var(--gray-800);
            background: transparent; outline: none; transition: border-color .15s, box-shadow .15s;
            box-shadow: 0 1px 2px rgba(16,24,40,.05);
        }
        html.dark .form-control { color: rgba(255,255,255,.9); background: #101828; }
        .form-control::placeholder { color: var(--gray-400); }
        .form-control:focus { border-color: #bfd3ff; box-shadow: 0 0 0 4px rgba(70,95,255,.1); }
        .toggle-pass { position: absolute; top: 50%; right: 14px; transform: translateY(-50%); background: none; border: none; color: var(--gray-500); cursor: pointer; font-size: 14px; padding: 4px; }
        .error-msg { font-size: 12px; color: #f04438; margin-top: 6px; }
        .btn-primary {
            width: 100%; height: 46px; background: var(--brand); color: #fff; border: none; border-radius: 8px;
            font-size: 15px; font-weight: 500; font-family: inherit; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;
            transition: background .15s;
        }
        .btn-primary:hover { background: var(--brand-600); }
        .alert { display: flex; gap: 8px; align-items: center; background: #fef3f2; color: #d92d20; border: 1px solid #fecdca; border-radius: 8px; padding: 12px 14px; font-size: 13.5px; margin-bottom: 22px; }
        .auth-foot { margin-top: 22px; font-size: 14px; color: var(--gray-500); }
        .auth-foot a { color: var(--brand); font-weight: 500; }
        .auth-foot a:hover { color: var(--brand-600); }

        /* Right — cover */
        .auth-cover { display: none; }
        @media (min-width: 1024px) {
            .auth-shell { flex-direction: row; }
            .auth-form-side { width: 50%; }
            .auth-cover {
                display: grid; place-items: center; width: 50%; position: relative; overflow: hidden;
                background: var(--brand-950);
                background-image:
                    linear-gradient(rgba(255,255,255,.05) 1px, transparent 1px),
                    linear-gradient(90deg, rgba(255,255,255,.05) 1px, transparent 1px);
                background-size: 42px 42px;
            }
            html.dark .auth-cover { background-color: #0b1030; }
        }
        .cover-inner { max-width: 320px; text-align: center; padding: 24px; }
        .cover-logo { display: inline-flex; align-items: center; gap: 10px; margin-bottom: 16px; color: #fff; font-size: 22px; font-weight: 700; }
        .cover-logo .dot { color: #8f9bff; }
        .cover-text { color: #99a1b5; font-size: 14px; line-height: 1.6; }
    </style>
</head>
<body>
    <div class="auth-shell">
        <div class="auth-form-side">
            <div class="auth-form-inner">
                <div class="auth-brand">
                    <div class="auth-brand-icon"><i class="fa-solid fa-ticket"></i></div>
                    <div class="auth-brand-name">EventPass</div>
                </div>

                <h1>Buat Akun</h1>
                <p class="sub">Daftar untuk mulai mengelola undangan &amp; check-in event Anda</p>

                @if($errors->any())
                    <div class="alert">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('register') }}" method="POST">
                    @csrf
                    <div class="form-group">
                        <label for="name">Nama Lengkap <span class="req">*</span></label>
                        <input type="text" id="name" name="name" class="form-control" value="{{ old('name') }}" placeholder="Masukkan nama Anda" required>
                        @error('name')<div class="error-msg">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group">
                        <label for="email">Email <span class="req">*</span></label>
                        <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="name@email.com" required>
                        @error('email')<div class="error-msg">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group">
                        <label for="password">Password <span class="req">*</span></label>
                        <div class="input-wrap">
                            <input type="password" id="password" name="password" class="form-control" placeholder="Minimal 8 karakter" required style="padding-right:44px;">
                            <button type="button" class="toggle-pass" data-target="password" aria-label="Tampilkan password"><i class="fa-regular fa-eye"></i></button>
                        </div>
                        @error('password')<div class="error-msg">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group">
                        <label for="password_confirmation">Konfirmasi Password <span class="req">*</span></label>
                        <div class="input-wrap">
                            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Ulangi password" required style="padding-right:44px;">
                            <button type="button" class="toggle-pass" data-target="password_confirmation" aria-label="Tampilkan password"><i class="fa-regular fa-eye"></i></button>
                        </div>
                        @error('password_confirmation')<div class="error-msg">{{ $message }}</div>@enderror
                    </div>

                    <button type="submit" class="btn-primary">
                        <i class="fa-solid fa-user-plus"></i> Daftar Sekarang
                    </button>

                    <div class="auth-foot">
                        Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="auth-cover">
            <div class="cover-inner">
                <div class="cover-logo">
                    <i class="fa-solid fa-ticket"></i> Event<span class="dot">Pass</span>
                </div>
                <p class="cover-text">Sistem undangan digital dengan QR code — kelola event, data tamu, dan check-in dalam satu tempat.</p>
            </div>
        </div>
    </div>

    <script>
        document.querySelectorAll('.toggle-pass').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById(btn.dataset.target);
                var icon = btn.querySelector('i');
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                icon.className = show ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
            });
        });
    </script>
</body>
</html>
