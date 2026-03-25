<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * LAVA_ADMIN_USER_CONTROLLER
 *
 * Gestión de usuarios desde el panel GOD_MODE.
 * Protegido por middleware 'auth' + 'admin'.
 */
class UserController extends Controller
{
    public function index(Request $request): \Illuminate\View\View
    {
        $query = User::withCount('orders')->with('roles');

        if ($request->filled('search')) {
            $search = substr($request->search ?? '', 0, 100);
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('email', 'like', '%' . $search . '%');
            });
        }

        $users = $query->latest()->paginate(25);

        return view('admin.users.index', compact('users'));
    }

    /**
     * Activa o desactiva el rol de administrador de un usuario.
     * El admin actual no puede quitarse a sí mismo el rol.
     */
    public function toggleAdmin(Request $request, User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'SELF_DEMOTION_DENIED: Cannot remove your own admin access.');
        }

        $adminRole = Role::where('name', 'admin')->firstOrCreate(['name' => 'admin', 'label' => 'Administrator']);

        if ($user->hasRole('admin')) {
            $user->roles()->detach($adminRole->id);
            $status = 'ADMIN_ACCESS_REVOKED';
            $roleLabel = 'user';
        } else {
            $user->roles()->syncWithoutDetaching([$adminRole->id => ['granted_by_id' => Auth::id(), 'granted_at' => now()]]);
            $status = 'ADMIN_ACCESS_GRANTED';
            $roleLabel = 'admin';
        }

        ActivityLogService::logRequest(
            $request,
            Auth::id(),
            'admin_role_changed',
            "Rol de {$user->name} cambiado a {$roleLabel} por admin #" . Auth::id()
        );

        return back()->with('success', "{$status}: {$user->name}");
    }

    /**
     * Elimina (soft delete) un usuario y sus datos relacionados.
     * No se puede eliminar al admin actual.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'SELF_TERMINATION_DENIED.');
        }

        $name   = $user->name;
        $userId = $user->id;

        try {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        } catch (\Throwable $e) {
            // Sessions table may not exist in all environments
        }

        $user->delete();

        ActivityLogService::logRequest(
            $request,
            Auth::id(),
            'admin_user_deleted',
            "Usuario {$name} (#{$userId}) eliminado por admin #" . Auth::id()
        );

        return back()->with('success', "NODE_TERMINATED: {$name}");
    }
}
