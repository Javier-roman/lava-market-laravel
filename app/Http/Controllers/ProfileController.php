<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\License;
use App\Models\Order;
use App\Models\Ticket;
use App\Services\ActivityLogService;
use App\Services\AffiliateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * LAVA_PROFILE_CONTROLLER — TERMINAL_CORE
 */
class ProfileController extends Controller
{
    public function edit(Request $request): \Illuminate\View\View
    {
        $user = Auth::user();

        $payments = Order::where('user_id', $user->id)
            ->with('orderItems.product', 'orderItems.license')
            ->latest()
            ->paginate(15);

        $tickets = Ticket::where('user_id', $user->id)
            ->with('ticketMessages')
            ->latest()
            ->get();

        $ownedProducts = $user->licenses()
            ->where('status', 'active')
            ->with('product')
            ->get()
            ->pluck('product')
            ->filter()
            ->unique('id');

        $affiliateSummary = (new AffiliateService())->getSummary($user);

        return view('auth.profile', compact('user', 'ownedProducts', 'payments', 'tickets', 'affiliateSummary'));
    }

    /**
     * Módulo 01: IDENTITY_OVERWRITE
     */
    public function update(UpdateProfileRequest $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $user        = Auth::user();
        $emailChanged = $request->validated('email') !== $user->email;

        $user->update($request->validated());

        // Si cambia el email, invalidar verificación y enviar nuevo link
        if ($emailChanged) {
            $user->email_verified_at = null;
            $user->save();
            $user->sendEmailVerificationNotification();

            ActivityLogService::logRequest($request, Auth::id(), 'profile_updated', 'Email cambiado — verificación requerida');

            if ($request->expectsJson()) {
                return response()->json([
                    'message'  => 'EMAIL_UPDATED_VERIFICATION_REQUIRED',
                    'redirect' => route('verification.notice'),
                ]);
            }
            return redirect()->route('verification.notice')
                ->with('status', 'EMAIL_UPDATED: Verifica tu nueva dirección para continuar.');
        }

        ActivityLogService::logRequest($request, Auth::id(), 'profile_updated', 'Identidad actualizada');

        if ($request->expectsJson()) {
            return response()->json(['message' => 'IDENTITY_SYNC_COMPLETE']);
        }
        return back()->with('status', 'IDENTITY_SYNC_COMPLETE');
    }

    /**
     * Módulo 02: ACCESS_SECURITY
     */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $user = Auth::user();

        $user->update([
            'password' => Hash::make($request->validated('password')),
        ]);

        // Invalidate any pending password reset tokens
        DB::table('password_resets')->where('email', $user->email)->delete();

        ActivityLogService::logRequest($request, Auth::id(), 'password_changed', 'Clave de acceso modificada');

        if ($request->expectsJson()) {
            return response()->json(['message' => 'SECURITY_PROTOCOLS_UPDATED']);
        }
        return back()->with('status', 'SECURITY_PROTOCOLS_UPDATED');
    }

    /**
     * API: Tickets del usuario para polling de Alpine.
     */
    public function ticketsApi(): \Illuminate\Http\JsonResponse
    {
        $tickets = Ticket::where('user_id', Auth::id())
            ->with('ticketMessages')
            ->latest()
            ->get()
            ->map(fn($t) => [
                'id'             => $t->id,
                'user_id'        => $t->user_id,
                'ticket_ref'     => $t->ticket_ref,
                'subject'        => $t->subject,
                'status'         => $t->status,
                'priority'       => $t->priority,
                'created_at'     => $t->created_at,
                'admin_response' => $t->ticketMessages->where('is_staff_reply', true)->last()?->body,
            ]);
        return response()->json(['tickets' => $tickets]);
    }

    /**
     * Módulo 03: ASSET_VAULT — Descarga de activos
     */
    public function downloadAsset(int $productId): RedirectResponse
    {
        $hasAccess = Auth::user()
            ->licenses()
            ->where('product_id', $productId)
            ->where('status', 'active')
            ->exists();

        if (! $hasAccess) {
            abort(403, 'ACCESS_DENIED: Node not owned by this terminal.');
        }

        ActivityLogService::log(Auth::id(), 'asset_download_attempted', "Intento de descarga del producto #{$productId}");

        return back()->with('status', 'INITIATING_SECURE_DOWNLOAD_PROTOCOL...');
    }

    /**
     * Módulo 06: TERMINATE_NODE
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'confirm_email'    => ['required', 'email', 'in:' . Auth::user()->email],
            'current_password' => ['required', 'current_password'],
        ]);

        $user   = Auth::user();
        $userId = $user->id;
        $email  = $user->email;

        Auth::logout();
        $user->delete();

        ActivityLogService::logRequest($request, $userId, 'account_terminated', "Cuenta eliminada: {$email}");

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('status', 'NODE_TERMINATED: Rastro borrado del sistema.');
    }
}
