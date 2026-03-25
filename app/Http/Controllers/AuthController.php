<?php

namespace App\Http\Controllers;

use App\Rules\NoPersonalInfo;
use App\Rules\NotCommonPassword;
use App\Services\ActivityLogService;
use App\Services\AffiliateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use App\Models\User;

/**
 * LAVA_AUTH_CONTROLLER
 *
 * Responsabilidad única: autenticación, registro y recuperación de contraseña.
 * Registra eventos de seguridad en activity_logs.
 */
class AuthController extends Controller
{
    // ──────────────────────────────────────────────
    // VISTAS
    // ──────────────────────────────────────────────

    public function showLogin(): \Illuminate\View\View
    {
        return view('auth.login');
    }

    public function showRegister(): \Illuminate\View\View
    {
        return view('auth.register');
    }

    public function showForgotPassword(): \Illuminate\View\View
    {
        return view('auth.forgot-password');
    }

    public function showResetPassword(Request $request, string $token): \Illuminate\View\View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->email]);
    }

    // ──────────────────────────────────────────────
    // ACCIONES
    // ──────────────────────────────────────────────

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            $user = Auth::user();

            // Captura opcional del lava_stamp
            if ($request->filled('movement_seed')) {
                $user->update(['lava_stamp' => $request->input('movement_seed')]);
            }

            // Registrar login exitoso
            ActivityLogService::logRequest($request, $user->id, 'login', "Login exitoso desde {$request->ip()}");

            $intended = redirect()->intended('/')->getTargetUrl();
            // Block external redirects
            if (!str_starts_with($intended, config('app.url')) && !str_starts_with($intended, '/')) {
                $intended = '/';
            }
            // Block protocol-relative URLs (//evil.com)
            if (str_starts_with($intended, '//')) {
                $intended = '/';
            }
            return redirect($intended);
        }

        // Registrar intento fallido (sin user_id)
        ActivityLogService::logRequest($request, null, 'login_failed', "Login fallido para: {$request->email}");

        return back()->withErrors(['email' => 'IDENTITY_MISMATCH: Credenciales no verificadas.'])->onlyInput('email');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                new NotCommonPassword(),
                new NoPersonalInfo($request->input('name', ''), $request->input('email', '')),
            ],
        ]);

        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user);

        // Generar código de referido único
        $affiliateService = new AffiliateService();
        $affiliateService->generateReferralCode($user);

        // Trackear si vino con ?ref= en la URL
        if ($request->filled('ref')) {
            $affiliateService->trackReferral($user, $request->input('ref'));
        }

        // Enviar email de verificación
        $user->sendEmailVerificationNotification();

        // Registrar nuevo registro
        ActivityLogService::logRequest($request, $user->id, 'register', "Nuevo nodo creado: {$user->email}");

        return redirect('/')
            ->with('status', 'IDENTITY_CREATED: Revisa tu email para activar el nodo.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $userId = Auth::id();

        ActivityLogService::logRequest($request, $userId, 'logout', 'Sesión cerrada');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function sendResetLink(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $start = microtime(true);

        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_LINK_SENT) {
            ActivityLogService::logRequest($request, null, 'password_reset_requested', "Reset solicitado para: {$request->email}");
        }

        // Normalize response time to prevent timing-based email enumeration
        $elapsed = microtime(true) - $start;
        if (!app()->runningUnitTests() && $elapsed < 0.5) {
            usleep((int) ((0.5 - $elapsed) * 1_000_000));
        }

        // Always return same response regardless of whether email exists
        if ($request->expectsJson()) {
            return response()->json(['message' => 'PASSWORD_RESET_SENT']);
        }
        return back()->with(['status' => $status]); // clave cruda para que la vista la mapee a LINK_TRANSMITTED
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token'    => ['required'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) use ($request) {
                $user->forceFill([
                    'password'       => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                ActivityLogService::logRequest($request, $user->id, 'password_reset', 'Contraseña restablecida vía email');
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withErrors(['email' => [__($status)]]);
    }
}
