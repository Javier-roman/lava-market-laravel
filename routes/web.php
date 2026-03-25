<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\SecurityController as AdminSecurityController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\SupportController;
use App\Models\Product;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// ============================================================
// RUTAS PÚBLICAS
// ============================================================

Route::get('/', function () {
    return view('welcome', ['products' => Product::all()]);
})->name('home');

Route::get('/market', [ProductController::class, 'index'])->name('products.index');

Route::get('/api/session-check', function () {
    return response()->json([
        'authenticated' => Auth::check(),
        'user_id'       => Auth::id(),
    ]);
})->middleware('web');

// ============================================================
// LICENSE VALIDATION API
// ============================================================

Route::post('/api/licenses/validate', [\App\Http\Controllers\LicenseController::class, 'check'])
    ->middleware('throttle:5,1')
    ->name('licenses.validate');

// ============================================================
// STRIPE WEBHOOK — excluido de CSRF (ver VerifyCsrfToken.php)
// ============================================================

Route::post('/stripe/webhook', [StripeWebhookController::class, 'handle'])
    ->name('stripe.webhook');

// ============================================================
// SOLO INVITADOS
// ============================================================

Route::middleware(['guest', 'throttle:6,1'])->group(function () {
    Route::get('/login',     [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login',    [AuthController::class, 'login'])->middleware('honeypot');
    Route::get('/register',  [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('honeypot');
});

Route::middleware('guest')->group(function () {
    Route::get('/forgot-password',        [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password',       [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password',        [AuthController::class, 'updatePassword'])->name('password.update');
});

// ============================================================
// VERIFICACIÓN DE EMAIL (requiere estar autenticado)
// ============================================================

Route::middleware('auth')->group(function () {
    // Vista "verifica tu email"
    // Si ya está verificado, redirige directamente al perfil
    Route::get('/email/verify', function () {
        if (auth()->user()->hasVerifiedEmail()) {
            return redirect()->route('profile.edit')
                ->with('status', 'EMAIL_ALREADY_VERIFIED');
        }
        return view('auth.verify-email');
    })->name('verification.notice');

    // Clic en el enlace del email
    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();
        return redirect('/profile')->with('status', 'EMAIL_VERIFIED_NODE_ACTIVATED');
    })->middleware('signed')->name('verification.verify');

    // Reenviar email de verificación
    Route::post('/email/verification-notification', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();
        return back()->with('status', 'VERIFICATION_LINK_TRANSMITTED');
    })->middleware('throttle:6,1')->name('verification.send');
});

// ============================================================
// AUTENTICADO — solo logout (sin verificación)
// ============================================================

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// ============================================================
// AUTENTICADO + EMAIL VERIFICADO
// Sin verificar: solo pueden ver home y market.
// Todo lo demás requiere email confirmado.
// ============================================================

Route::middleware(['auth', 'verified'])->group(function () {

    // ── TERMINAL_CORE ──────────────────────────────────────────────
    Route::get('/profile',                    [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/update',             [ProfileController::class, 'update'])->name('profile.update')->middleware('throttle:10,1');
    Route::put('/profile/security',           [ProfileController::class, 'updatePassword'])->name('profile.password.update')->middleware('throttle:5,1');
    Route::get('/profile/download/{product}', [ProfileController::class, 'downloadAsset'])->name('profile.download')->middleware('throttle:10,1');
    Route::delete('/profile/terminate',       [ProfileController::class, 'destroy'])->name('profile.terminate')->middleware('throttle:3,5');

    // ── API PARA ALPINE (polling sin F5) ───────────────────────────
    Route::get('/api/my-tickets', [ProfileController::class, 'ticketsApi'])->name('api.my-tickets')->middleware('throttle:30,1');

    // ── SOPORTE ────────────────────────────────────────────────────
    Route::post('/support/store', [SupportController::class, 'store'])->name('support.store')->middleware(['throttle:5,1', 'honeypot']);

    // ── MÓDULOS ────────────────────────────────────────────────────
    Route::get('/my-modules', [ProductController::class, 'myModules'])->name('modules.owned');

    // ── CHECKOUT ───────────────────────────────────────────────────
    Route::post('/checkout/create-intent', [CheckoutController::class, 'createIntent'])->name('checkout.intent');
    Route::get('/payment/success',         [CheckoutController::class, 'success'])->name('payment.success');
});

// ============================================================
// PANEL ADMINISTRADOR (auth + is_admin)
// ============================================================

Route::middleware(['auth', 'admin'])->prefix('lava-admin')->group(function () {

    Route::get('/dashboard',                      [DashboardController::class, 'index'])->name('admin.dashboard');
    Route::post('/tickets/{id}/reply',             [DashboardController::class, 'reply'])->name('admin.tickets.reply');
    Route::post('/commissions/{id}/pay',           [DashboardController::class, 'payCommission'])->name('admin.commissions.pay');

    // ── GESTIÓN DE PRODUCTOS ───────────────────────────────────────
    Route::get('/products',                  [AdminProductController::class, 'index'])->name('admin.products.index');
    Route::get('/products/create',           [AdminProductController::class, 'create'])->name('admin.products.create');
    Route::post('/products',                 [AdminProductController::class, 'store'])->name('admin.products.store');
    Route::get('/products/{product}/edit',   [AdminProductController::class, 'edit'])->name('admin.products.edit');
    Route::put('/products/{product}',        [AdminProductController::class, 'update'])->name('admin.products.update');
    Route::delete('/products/{product}',     [AdminProductController::class, 'destroy'])->name('admin.products.destroy');

    // ── GESTIÓN DE USUARIOS ────────────────────────────────────────
    Route::get('/users',                       [AdminUserController::class, 'index'])->name('admin.users.index');
    Route::post('/users/{user}/toggle-admin',  [AdminUserController::class, 'toggleAdmin'])->name('admin.users.toggle-admin');
    Route::delete('/users/{user}',             [AdminUserController::class, 'destroy'])->name('admin.users.destroy');

    // ── MONITOR DE SEGURIDAD ──────────────────────────────────────────────
    Route::get('/security', [AdminSecurityController::class, 'index'])->name('admin.security');
});
