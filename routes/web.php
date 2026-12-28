<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AssignedBookingController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Manage\FlightController;
use App\Http\Controllers\Manage\HotelController;
use App\Http\Controllers\Manage\ProductController;
use App\Http\Controllers\Manage\TourController;
use App\Http\Controllers\PaymentProofController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\SyncDueBookings;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

Route::controller(CatalogController::class)->name('catalog.')->middleware(SyncDueBookings::class)->group(function () {
    Route::get('/penerbangan', 'flights')->name('flights');
    Route::get('/hotel', 'hotels')->name('hotels');
    Route::get('/hotel/{hotel}', 'hotel')->whereNumber('hotel')->name('hotel');
    Route::get('/tur', 'tours')->name('tours');
    Route::get('/tur/{tour}', 'tour')->whereNumber('tour')->name('tour');
});

Route::controller(CartController::class)->prefix('keranjang')->name('cart.')->middleware(SyncDueBookings::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::delete('/{key}', 'destroy')->name('destroy');
});

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [LoginController::class, 'create'])->name('login');
    Route::post('/masuk', [LoginController::class, 'store'])->name('login.store');
    Route::get('/daftar', [RegisterController::class, 'create'])->name('register');
    Route::post('/daftar', [RegisterController::class, 'store'])->middleware('throttle:10,1')->name('register.store');

    Route::get('/lupa-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/lupa-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/atur-ulang-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/atur-ulang-password', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dasbor', DashboardController::class)->middleware(SyncDueBookings::class)->name('dashboard');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:10,1')->name('profile.password');

    // block() membuat klik ganda diproses bergantian, sehingga keranjang tidak dipesan dua kali.
    Route::controller(BookingController::class)->prefix('booking')->name('bookings.')->middleware(['can:book', SyncDueBookings::class])->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->block(10, 10)->name('store');
        Route::redirect('/checkout', '/keranjang')->name('checkout');
        Route::get('/{code}', 'show')->name('show');
        Route::post('/{code}/batal', 'cancel')->name('cancel');
        Route::post('/{code}/bayar', 'pay')->middleware('throttle:10,1')->name('pay');
        Route::post('/{code}/ajukan-pembatalan', 'requestCancellation')->name('request-cancellation');
    });

    Route::get('/bukti-bayar/{payment}', PaymentProofController::class)->name('payments.proof');
    Route::controller(AssignedBookingController::class)->prefix('booking-ditugaskan')->middleware(['can:bookings.view_assigned', SyncDueBookings::class])->group(function () {
        Route::get('/', 'index')->name('bookings.assigned');
        Route::get('/{item}/batal', 'createCancellation')->whereNumber('item')->name('bookings.assigned.cancel');
        Route::post('/{item}/batal', 'storeCancellation')->whereNumber('item')->name('bookings.assigned.cancel.store');
    });

    Route::prefix('kelola')->name('manage.')->middleware('can:products.manage_own')->group(function () {
        Route::get('/', [ProductController::class, 'index'])->name('index');

        foreach (['flights' => ['penerbangan', 'flight', FlightController::class], 'hotels' => ['hotel', 'hotel', HotelController::class], 'tours' => ['tur', 'tour', TourController::class]] as $product => [$path, $parameter, $controller]) {
            Route::controller($controller)->prefix($path)->name("{$product}.")->middleware("can:{$product}.manage")->whereNumber([$parameter, 'room', 'departure'])->group(function () use ($parameter, $product) {
                Route::get('/', 'list')->name('index');
                Route::get('/tambah', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get("/{{$parameter}}", 'edit')->name('edit');
                Route::put("/{{$parameter}}", 'update')->name('update');

                if ($product === 'hotels') {
                    Route::get('/{hotel}/kamar/tambah', 'createRoom')->name('rooms.create');
                    Route::post('/{hotel}/kamar', 'storeRoom')->name('rooms.store');
                    Route::get('/{hotel}/kamar/{room}', 'editRoom')->name('rooms.edit');
                    Route::put('/{hotel}/kamar/{room}', 'updateRoom')->name('rooms.update');
                }

                if ($product === 'tours') {
                    Route::get('/{tour}/keberangkatan/tambah', 'createDeparture')->name('departures.create');
                    Route::post('/{tour}/keberangkatan', 'storeDeparture')->name('departures.store');
                    Route::get('/{tour}/keberangkatan/{departure}', 'editDeparture')->name('departures.edit');
                    Route::put('/{tour}/keberangkatan/{departure}', 'updateDeparture')->name('departures.update');
                }
            });
        }
    });

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::middleware('can:users.manage')->group(function () {
            Route::resource('pengguna', UserController::class)
                ->only(['index', 'create', 'store', 'edit', 'update'])
                ->parameters(['pengguna' => 'user'])
                ->names('users');
            Route::patch('/pengguna/{user}/status', [UserController::class, 'toggleStatus'])->name('users.status');
        });

        Route::controller(AdminBookingController::class)->middleware(['can:payments.validate', SyncDueBookings::class])->group(function () {
            Route::get('/booking', 'index')->name('bookings.index');
            Route::get('/booking/{booking}', 'show')->name('bookings.show');
            Route::post('/pembayaran/{payment}/setujui', 'approvePayment')->name('payments.approve');
            Route::post('/pembayaran/{payment}/tolak', 'rejectPayment')->name('payments.reject');
            Route::post('/pembatalan/{cancellation}', 'decideCancellation')->name('cancellations.decide');
        });

        Route::middleware('can:settings.manage')->group(function () {
            Route::get('/pengaturan', [SettingController::class, 'edit'])->name('settings.edit');
            Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');
        });

        Route::controller(ReportController::class)->prefix('laporan')->name('reports.')->middleware('can:reports.view')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/unduh', 'export')->name('export');
        });

        Route::get('/jejak-audit', AuditLogController::class)->middleware('can:reports.view')->name('audit.index');
    });
});
