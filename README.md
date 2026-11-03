<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## EventPass — Manajemen Undangan QR Code

Aplikasi undangan digital berbasis QR dengan kontrol akses per event (entitlement), paket dinamis, dan penggunaan tersimulasi.

### Model akses (Phase 4)

- **Entitlement per event** — batas & fitur ditegakkan dari snapshot paket pada entitlement event terkait (`event_entitlements`), bukan dari `users.plan_id`. Kolom `plan_id` pada user hanyalah *preferensi default* saat admin membuat event.
- **Admin adalah satu-satunya peran** yang membuat/menghapus event, mengalokasikan/mengganti paket, aktivasi, perpanjangan, suspensi, dan mengubah batas/fitur/ekspirasi (menu: Kelola Event, Kelola Entitlement, Kelola Plan).
- **Organizer (member)** dapat melihat informasi paket, pemakaian & sisa kuota, status & tanggal kedaluwarsa entitlement melalui halaman Events dan **Subscription (baca-saja)**; mengubah hanya field non-otoritas event miliknya (whitelist di `MemberEventUpdateRequest`).
- **Aturan perubahan tanggal:** saat member mengubah `ends_at`, `expires_at` dihitung ulang = `ends_at + post_event_access_duration_days` (entitlement bertipe `event_grace`); `activated_at`, snapshot paket, riwayat, dan pemakaian tetap utuh.
- **Siklus hidup:** `pending → active → grace → expired` (suspend/cancel oleh admin). Saat kedaluwarsa: operasi tulis (tamu, check-in, RSVP, import) diblokir; akses baca, tiket publik, dan laporan tetap berjalan sampai batas baca.
- **Tanpa billing** — pembayaran bersifat simulasi internal; tidak ada checkout/transaksi bagi member. Semua perubahan paket dieksekusi langsung oleh admin.
- Batas kuota bersifat **independen per event**; import CSV bersifat atomik (divalidasi terhadap sisa kuota sebelum insert, rollback penuh bila overflow).

### Perintah berguna

```bash
php artisan entitlements:backfill --dry-run   # cek event tanpa entitlement
php artisan entitlements:backfill             # buat baseline entitlement (idempoten)
php artisan expiration:reconcile              # sinkronkan status expired/grace (scheduler tiap 10 menit)
php artisan db:seed --class=Database\\Seeders\\Phase4DemoSeeder  # data demo 4 status entitlement (manual)
```

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
