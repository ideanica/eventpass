<?php

use App\Http\Controllers\Admin\EntitlementController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RsvpController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffPortalController;
use App\Http\Controllers\SubscriptionController;
use App\Models\Plan;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Route;

// Landing page publik — pengguna yang sudah login diarahkan ke dashboard
Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    try {
        $plans = Plan::available()->get();
    } catch (QueryException) {
        // Landing harus tetap tampil meski basis data sedang tidak bisa diakses.
        $plans = collect();
    }

    return view('landing', ['plans' => $plans]);
})->name('landing');

// Auth
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Language switch (public, no auth needed)
Route::post('/lang', [ProfileController::class, 'switchLanguage'])->name('lang.switch');

// Profile / account settings
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

// Public guest ticket page (no auth required)
Route::get('/invitation/{token}', [GuestController::class, 'publicGuest'])->name('guest.public');
// Public QR image (no auth needed — called from the ticket page itself)
Route::get('/qr/{token}', [GuestController::class, 'publicQrImage'])->name('guests.qr.public');
Route::get('/qr/{token}/download', [GuestController::class, 'publicQrDownload'])->name('guests.qr.public.download');
// Public RSVP
Route::get('/invitation/{token}/rsvp', [RsvpController::class, 'form'])->name('rsvp.form');
Route::post('/invitation/{token}/rsvp', [RsvpController::class, 'submit'])->name('rsvp.submit');

// Staff invitation (publik; attach butuh login akun staff)
Route::get('/staff-invitation/{token}', [StaffPortalController::class, 'inviteForm'])->name('staff.invite.form');
Route::post('/staff-invitation/{token}/register', [StaffPortalController::class, 'register'])->name('staff.invite.register');
Route::post('/staff-invitation/{token}/attach', [StaffPortalController::class, 'attach'])->middleware('auth')->name('staff.invite.attach');

// Staff zone — hanya daftar event + akses scanner (rutenya ikut di grup organizer di bawah)
Route::middleware(['auth', 'staff-only'])->group(function () {
    Route::get('/staff/events', [StaffPortalController::class, 'events'])->name('staff.events.index');
});

// Scanner: organizer pemilik event ATAU staf aktif event tsb (assert di controller)
Route::middleware('auth')->group(function () {
    Route::get('/events/{event}/scanner', [EventController::class, 'scanner'])->name('events.scanner');
    Route::post('/events/{event}/scan', [EventController::class, 'scanResult'])->name('events.scan');
    Route::post('/events/{event}/check-in', [EventController::class, 'scanCheckIn'])->name('events.scan.checkin');
    Route::get('/events/{event}/scan-stats', [EventController::class, 'scanStats'])->name('events.scan.stats');
});

// Authenticated routes — workspace organizer/admin
Route::middleware(['auth', 'organizer-zone'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Search
    Route::get('/search', [SearchController::class, 'index'])->name('search');

    // Events (create/delete = wewenang admin; member: lihat/edit via whitelist)
    Route::resource('events', EventController::class)->except(['create', 'store'])->where(['event' => '[0-9]+']);
    // Member tidak punya jalur pembuatan event — akses eksplisit ditolak dengan 403.
    Route::match(['get', 'post'], '/events/create', function () {
        abort(403, 'Pembuatan event adalah wewenang admin. Gunakan menu Kelola Event di panel admin.');
    })->name('events.create.blocked');

    // Guests
    Route::post('/events/{event}/guests', [GuestController::class, 'store'])->name('guests.store');
    Route::put('/guests/{guest}', [GuestController::class, 'update'])->name('guests.update');
    Route::delete('/guests/{guest}', [GuestController::class, 'destroy'])->name('guests.destroy');
    Route::post('/guests/{guest}/check-in', [GuestController::class, 'checkIn'])->name('guests.checkin');
    Route::get('/guests/{guest}/qr', [GuestController::class, 'qrCode'])->name('guests.qr');
    Route::get('/guests/{guest}/download-qr', [GuestController::class, 'downloadQr'])->name('guests.downloadQr');
    Route::get('/events/{event}/guests/export', [GuestController::class, 'export'])->name('guests.export');

    // Import CSV
    Route::get('/events/{event}/import', [GuestController::class, 'importForm'])->name('guests.import.form');
    Route::post('/events/{event}/import', [GuestController::class, 'import'])->name('guests.import');

    // Staff
    Route::post('/events/{event}/staff', [StaffController::class, 'store'])->name('staff.store');
    Route::put('/staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
    Route::delete('/staff/{staff}', [StaffController::class, 'destroy'])->name('staff.destroy');

    // Reports
    Route::get('/events/{event}/reports', [ReportController::class, 'attendance'])->name('events.reports');

    // Subscription & usage (organizer — baca-saja; perubahan paket wewenang admin)
    Route::get('/paket', [SubscriptionController::class, 'overview'])->name('plans.usage');
    Route::get('/events/{event}/subscription', [SubscriptionController::class, 'index'])->name('events.subscription');

    // Admin
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('plans', PlanController::class);
        Route::post('plans/{plan}/archive', [PlanController::class, 'archive'])->name('plans.archive');
        Route::resource('users', UserController::class)->except(['show', 'create', 'edit']);

        // Event provisioning (admin satu-satunya yg membuat/menghapus event)
        Route::resource('events', App\Http\Controllers\Admin\EventController::class)->except('show');

        // Entitlement management
        Route::get('entitlements', [EntitlementController::class, 'index'])->name('entitlements.index');
        Route::get('entitlements/assign', [EntitlementController::class, 'assignForm'])->name('entitlements.assign.form');
        Route::get('entitlements/{entitlement}', [EntitlementController::class, 'show'])->name('entitlements.show');
        Route::post('entitlements/assign', [EntitlementController::class, 'assign'])->name('entitlements.assign');
        Route::post('entitlements/{entitlement}/suspend', [EntitlementController::class, 'suspend'])->name('entitlements.suspend');
        Route::post('entitlements/{entitlement}/reactivate', [EntitlementController::class, 'reactivate'])->name('entitlements.reactivate');
        Route::post('entitlements/{entitlement}/extend', [EntitlementController::class, 'extend'])->name('entitlements.extend');
        Route::post('entitlements/{entitlement}/change-plan', [EntitlementController::class, 'changePlan'])->name('entitlements.change-plan');
    });
});
