<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ModerationController as AdminModerationController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PlantController as AdminPlantController;
use App\Http\Controllers\Admin\StoreController as AdminStoreController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PlantController;
use App\Http\Controllers\ProfileAddressController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\Seller\DashboardController as SellerDashboardController;
use App\Http\Controllers\Seller\OrderController as SellerOrderController;
use App\Http\Controllers\Seller\PlantController as SellerPlantController;
use App\Http\Controllers\Seller\StoreController as SellerStoreController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\TanamAiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — TanamKu (marketplace)
|--------------------------------------------------------------------------
| Tiga peran: admin, seller, buyer.
*/

// ============================================================ PUBLIK
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/katalog', [PlantController::class, 'index'])->name('plants.index');
Route::get('/tanaman/{plant:slug}', [PlantController::class, 'show'])->name('plants.show');
Route::get('/toko/{store:slug}', [StoreController::class, 'show'])->name('stores.show');
Route::post('/tanam-ai/tanya', [TanamAiController::class, 'ask'])->middleware('throttle:25,1')->name('tanam-ai.ask');
Route::post('/midtrans/callback', [MidtransController::class, 'callback'])->name('midtrans.callback');

// Pintu masuk panel: tidak ada tautan di UI publik.
Route::get('/masuk', function () {
    $user = auth()->user();

    if (! $user) {
        return redirect()->route('login');
    }

    return match ($user->role) {
        'admin' => redirect()->route('admin.dashboard'),
        'seller' => redirect()->route('seller.dashboard'),
        default => redirect()->route('home'),
    };
})->name('masuk');

// ======================================================== AUTENTIKASI
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');

    // SMS OTP Registrasi
    Route::get('/register/otp', [AuthController::class, 'showOtp'])->name('register.otp');
    Route::post('/register/otp', [AuthController::class, 'verifyOtp'])->name('register.otp.verify');
    Route::post('/register/otp/resend', [AuthController::class, 'resendOtp'])->name('register.otp.resend');

    // Lupa & Reset Password
    Route::get('/lupa-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/lupa-password', [AuthController::class, 'sendResetLink'])->name('password.email');

    // Step 2: Input Kode OTP dari Email
    Route::get('/reset-password', [AuthController::class, 'showResetOtp']);
    Route::get('/reset-password/kode', [AuthController::class, 'showResetOtp'])->name('password.otp.form');
    Route::post('/reset-password/kode', [AuthController::class, 'verifyResetOtp'])->name('password.otp.verify');

    // Step 3: Input Password Baru (setelah kode benar)
    Route::get('/reset-password/baru', [AuthController::class, 'showResetPassword'])->name('password.reset.form');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Verifikasi Email
    Route::get('/email/verifikasi', [AuthController::class, 'showEmailVerification'])->name('verification.notice');
    Route::post('/email/verifikasi/kirim', [AuthController::class, 'sendEmailVerificationOtp'])->name('verification.send');
    Route::post('/email/verifikasi/cek', [AuthController::class, 'verifyEmailOtp'])->name('verification.check');

    // Profil Saya (Menu Akun + Sub-halaman Biodata, Alamat, Keamanan & Keluar)
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/profil/biodata', [ProfileController::class, 'biodata'])->name('profile.biodata');
    Route::post('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profil/daftar-alamat', [ProfileController::class, 'addresses'])->name('profile.addresses.index');
    Route::post('/profil/alamat-baru', [ProfileController::class, 'storeAddress'])->name('profile.addresses.store');
    Route::patch('/profil/alamat-baru/{address}/utama', [ProfileController::class, 'setPrimaryAddress'])->name('profile.addresses.primary');
    Route::delete('/profil/alamat-baru/{address}', [ProfileController::class, 'destroyAddress'])->name('profile.addresses.destroy');
    Route::get('/profil/keamanan', [ProfileController::class, 'security'])->name('profile.security');
    Route::post('/profil/keamanan', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // Profil Alamat & Titik Peta Pembeli (langsung setelah verifikasi)
    Route::get('/profil/alamat', [ProfileAddressController::class, 'edit'])->name('profile.address');
    Route::post('/profil/alamat', [ProfileAddressController::class, 'update'])->name('profile.address.update');

    // ------------------------------------------------ Pembeli (buyer)
    Route::get('/keranjang', [CartController::class, 'index'])->name('carts.index');
    Route::post('/keranjang/{plant:slug}', [CartController::class, 'store'])->name('carts.store');
    Route::patch('/keranjang/{cartItem}', [CartController::class, 'update'])->name('carts.update');
    Route::delete('/keranjang/{cartItem}', [CartController::class, 'destroy'])->name('carts.destroy');

    Route::post('/checkout/cek-ongkir', [CheckoutController::class, 'quoteShipping'])->name('checkout.shipping.quote');
    Route::get('/checkout', [CheckoutController::class, 'createMulti'])->name('checkout.multi');
    Route::post('/checkout', [CheckoutController::class, 'storeMulti'])->middleware('throttle:15,1')->name('checkout.multi.store');
    Route::get('/checkout/{store:slug}', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout/{store:slug}', [CheckoutController::class, 'store'])->middleware('throttle:15,1')->name('checkout.store');

    Route::get('/pesanan', [OrderController::class, 'mine'])->name('orders.mine');
    Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/pesanan/{order}/midtrans/token', [MidtransController::class, 'createToken'])->name('orders.midtrans.token');
    Route::post('/pesanan/{order}/midtrans/sync', [MidtransController::class, 'syncStatus'])->name('orders.midtrans.sync');
    Route::patch('/pesanan/{order}/selesai', [OrderController::class, 'markCompleted'])->name('orders.complete');
    Route::post('/pesanan/{order}/ulasan', [ReviewController::class, 'store'])->name('reviews.store');

    // Chat Pembeli <-> Penjual (dalam platform)
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/widget/list', [ChatController::class, 'widgetList'])->name('chat.widget.list');
    Route::post('/chat/mulai/{store:slug}', [ChatController::class, 'start'])->name('chat.start');
    Route::get('/chat/{conversation}', [ChatController::class, 'show'])->name('chat.show');
    Route::post('/chat/{conversation}/kirim', [ChatController::class, 'store'])->middleware('throttle:30,1')->name('chat.store');
    Route::get('/chat/{conversation}/pesan', [ChatController::class, 'poll'])->name('chat.poll');
});

// ------------------------------------------------- Penjual (seller)
Route::middleware(['auth', 'role:seller'])->prefix('seller')->name('seller.')->group(function () {
    Route::get('/dashboard', [SellerDashboardController::class, 'index'])->name('dashboard');

    Route::get('/toko', [SellerStoreController::class, 'edit'])->name('store.edit');
    Route::put('/toko', [SellerStoreController::class, 'update'])->name('store.update');

    Route::get('/produk', [SellerPlantController::class, 'index'])->name('plants.index');
    Route::get('/produk/create', [SellerPlantController::class, 'create'])->name('plants.create');
    Route::post('/produk', [SellerPlantController::class, 'store'])->name('plants.store');
    Route::get('/produk/{plant:slug}/edit', [SellerPlantController::class, 'edit'])->name('plants.edit');
    Route::put('/produk/{plant:slug}', [SellerPlantController::class, 'update'])->name('plants.update');
    Route::delete('/produk/{plant:slug}', [SellerPlantController::class, 'destroy'])->name('plants.destroy');

    Route::get('/pesanan', [SellerOrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/export', [SellerOrderController::class, 'exportCsv'])->name('orders.export');
    Route::patch('/pesanan/{order}/status', [SellerOrderController::class, 'updateStatus'])->name('orders.status');
});

// --------------------------------------------------- Admin platform
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/pengguna', [AdminUserController::class, 'index'])->name('users.index');
    Route::patch('/pengguna/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.role');
    Route::patch('/pengguna/{user}/status', [AdminUserController::class, 'toggleStatus'])->name('users.status');

    Route::get('/toko', [AdminStoreController::class, 'index'])->name('stores.index');
    Route::patch('/toko/{store:slug}/status', [AdminStoreController::class, 'updateStatus'])->name('stores.status');

    Route::get('/produk', [AdminPlantController::class, 'index'])->name('plants.index');
    Route::patch('/produk/{plant:slug}/toggle', [AdminPlantController::class, 'toggleActive'])->name('plants.toggle');
    Route::delete('/produk/{plant:slug}', [AdminPlantController::class, 'destroy'])->name('plants.destroy');

    Route::get('/kategori', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::post('/kategori', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::put('/kategori/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::delete('/kategori/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('/pesanan', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/export', [AdminOrderController::class, 'exportCsv'])->name('orders.export');

    Route::get('/moderasi-chat', [AdminModerationController::class, 'index'])->name('moderation.index');
});
