<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Undangan Staf — EventPass</title>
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
        html.dark { --gray-300: #2c3a4f; --gray-400: rgba(255,255,255,.3); --gray-500: #99a1b5; --gray-700: #99a1b5; --gray-800: rgba(255,255,255,.9); }
        body { font-family: 'Outfit', sans-serif; background: #f6f7fb; min-height: 100vh; color: var(--gray-900); display: flex; align-items: center; justify-content: center; padding: 24px; }
        html.dark body { background: #101828; }
        .invite-card { width: 100%; max-width: 460px; background: #fff; border: 1px solid var(--gray-300); border-radius: 16px; padding: 32px; box-shadow: 0 20px 24px -12px rgba(16,24,40,.08); }
        html.dark .invite-card { background: #1a2234; border-color: #2c3a4f; }
        .brand { display: inline-flex; align-items: center; gap: 10px; margin-bottom: 20px; }
        .brand-icon { width: 40px; height: 40px; background: var(--brand); border-radius: 10px; display: grid; place-items: center; color: #fff; font-size: 17px; }
        .brand-name { font-size: 18px; font-weight: 700; color: var(--gray-900); }
        html.dark .brand-name { color: #fff; }
        h1 { font-size: 22px; font-weight: 600; color: var(--gray-800); margin-bottom: 6px; }
        .sub { font-size: 14px; color: var(--gray-500); margin-bottom: 22px; line-height: 1.5; }
        .detail-box { background: #f9fafb; border: 1px solid var(--gray-300); border-radius: 10px; padding: 14px 16px; margin-bottom: 20px; font-size: 14px; }
        html.dark .detail-box { background: rgba(255,255,255,.04); }
        .detail-row { display: flex; justify-content: space-between; gap: 12px; padding: 4px 0; }
        .detail-row span:first-child { color: var(--gray-500); }
        .detail-row span:last-child { font-weight: 600; color: var(--gray-800); text-align: right; }
        html.dark .detail-row span:last-child { color: rgba(255,255,255,.9); }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 14px; font-weight: 500; color: var(--gray-700); margin-bottom: 6px; }
        .req { color: #f04438; }
        .input-wrap { position: relative; }
        .form-control { width: 100%; height: 44px; border: 1px solid var(--gray-300); border-radius: 8px; padding: 10px 16px; font-size: 14px; font-family: inherit; color: var(--gray-800); background: transparent; outline: none; transition: border-color .15s, box-shadow .15s; }
        html.dark .form-control { color: rgba(255,255,255,.9); background: #101828; }
        .form-control[readonly] { background: #f2f4f6; color: var(--gray-500); }
        html.dark .form-control[readonly] { background: rgba(255,255,255,.05); }
        .form-control:focus { border-color: #bfd3ff; box-shadow: 0 0 0 4px rgba(70,95,255,.1); }
        .toggle-pass { position: absolute; top: 50%; right: 14px; transform: translateY(-50%); background: none; border: none; color: var(--gray-500); cursor: pointer; font-size: 14px; padding: 4px; }
        .error-msg { font-size: 12px; color: #f04438; margin-top: 6px; }
        .btn-primary { width: 100%; height: 46px; background: var(--brand); color: #fff; border: none; border-radius: 8px; font-size: 15px; font-weight: 500; font-family: inherit; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-primary:hover { background: var(--brand-600); }
        .btn-secondary { width: 100%; height: 46px; background: #fff; color: var(--gray-700); border: 1px solid var(--gray-300); border-radius: 8px; font-size: 15px; font-weight: 500; font-family: inherit; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; text-decoration: none; }
        html.dark .btn-secondary { background: transparent; }
        .alert { display: flex; gap: 8px; align-items: center; background: #fef3f2; color: #d92d20; border: 1px solid #fecdca; border-radius: 8px; padding: 12px 14px; font-size: 13.5px; margin-bottom: 18px; }
        .info-banner { display: flex; gap: 10px; align-items: flex-start; background: #eff6ff; color: #1849a9; border: 1px solid #b2ccff; border-radius: 10px; padding: 14px 16px; font-size: 14px; line-height: 1.5; margin-bottom: 20px; }
        .divider-or { text-align: center; font-size: 12px; color: var(--gray-400); margin: 14px 0; }
        .foot { margin-top: 18px; font-size: 13px; color: var(--gray-500); text-align: center; }
        .foot a { color: var(--brand); font-weight: 500; }
    </style>
</head>
<body>
    <div class="invite-card">
        <div class="brand">
            <div class="brand-icon"><i class="fa-solid fa-ticket"></i></div>
            <div class="brand-name">EventPass</div>
        </div>

        <div class="detail-box">
            <div class="detail-row"><span>Event</span><span>{{ $staff->event?->name ?? '—' }}</span></div>
            <div class="detail-row"><span>Nama</span><span>{{ $staff->name }}</span></div>
            <div class="detail-row"><span>Peran</span><span>{{ $staff->role ?: 'Panitia' }}</span></div>
            <div class="detail-row"><span>Email</span><span>{{ $staff->email }}</span></div>
        </div>

        @if($staff->status === \App\Models\Staff::STATUS_ACTIVE)
            <div class="info-banner">
                <i class="fa-solid fa-circle-check" style="margin-top:2px;"></i>
                <span>Undangan ini <strong>sudah diterima</strong>{{ $staff->user_id ? ' sebagai '.e($staff->user?->name ?? 'akun staf') : '' }}. Silakan masuk dan buka scanner event dari menu.</span>
            </div>
            <a href="{{ route('login') }}" class="btn-primary" style="text-decoration:none;"><i class="fa-solid fa-right-to-bracket"></i> Masuk</a>

        @elseif($staff->status === \App\Models\Staff::STATUS_INACTIVE)
            <div class="info-banner" style="background:#fffaeb;color:#93671a;border-color:#fec84b;">
                <i class="fa-solid fa-circle-info" style="margin-top:2px;"></i>
                <span>Akun staf untuk undangan ini <strong>sudah dinonaktifkan</strong> (event selesai atau dicabut panitia). Hubungi penyelenggara event bila akses perlu diaktifkan kembali.</span>
            </div>
            <a href="{{ route('login') }}" class="btn-secondary"><i class="fa-solid fa-right-to-bracket"></i> Ke Halaman Masuk</a>

        @elseif(auth()->check() && auth()->user()->role === 'staff')
            <h1>Undangan Staf</h1>
            <p class="sub">Halo <strong>{{ auth()->user()->name }}</strong>, Anda diundang sebagai staf untuk event di atas. Gunakan akun staff ini atau buat akun baru dengan email undangan.</p>
            <form action="{{ route('staff.invite.attach', $staff->invite_token) }}" method="POST">
                @csrf
                <button type="submit" class="btn-primary"><i class="fa-solid fa-user-check"></i> Terima dengan akun ini</button>
            </form>
            <div class="divider-or">— atau —</div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn-secondary"><i class="fa-solid fa-right-from-bracket"></i> Keluar &amp; daftar akun staff lain</button>
            </form>

        @else
            <h1>Buat Akun Staff</h1>
            <p class="sub">Anda diundang sebagai staf untuk event di atas. Email undangan sudah terisi — buat password untuk mengaktifkan akun staff Anda.</p>

            @if($errors->any())
                <div class="alert">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('staff.invite.register', $staff->invite_token) }}" method="POST">
                @csrf
                <div class="form-group">
                    <label>Nama Lengkap <span class="req">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $staff->name) }}" required>
                    @error('name')<div class="error-msg">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label>Password <span class="req">*</span></label>
                    <div class="input-wrap">
                        <input type="password" id="password" name="password" class="form-control" placeholder="Minimal 8 karakter" required style="padding-right:44px;">
                        <button type="button" class="toggle-pass" data-target="password" aria-label="Tampilkan password"><i class="fa-regular fa-eye"></i></button>
                    </div>
                    @error('password')<div class="error-msg">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label>Konfirmasi Password <span class="req">*</span></label>
                    <div class="input-wrap">
                        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Ulangi password" required style="padding-right:44px;">
                        <button type="button" class="toggle-pass" data-target="password_confirmation" aria-label="Tampilkan password"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
                <button type="submit" class="btn-primary"><i class="fa-solid fa-user-plus"></i> Daftar &amp; Terima Undangan</button>
            </form>
        @endif

        <div class="foot">Sudah punya akun staff? <a href="{{ route('login') }}">Masuk di sini</a></div>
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
