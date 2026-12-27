<?php

namespace App\Http\Controllers;

use App\Services\Auth\UserRedirectService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class AuthController extends Controller
{


    public function __construct(
        private readonly UserRedirectService $redirectService
    ) {}

    public function index(): RedirectResponse
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        $route = $this->redirectService->getRedirectRouteForUser($user);

        return redirect()->route($route);
    }


    public function showLoginForm(): View
    {
        $mostrarRegistro = User::count() === 0;
        return view('auth.login', compact('mostrarRegistro'));
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (!Auth::attempt($credentials)) {
            return back()
                ->withErrors(['email' => __('common.invalid_credentials')])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = Auth::user();

        if (!$this->redirectService->isUserActive($user)) {
            Auth::logout();

            return back()
                ->withErrors(['email' => __('common.user_disabled')])
                ->onlyInput('email');
        }

        $route = $this->redirectService->getRedirectRouteForUser($user);

        return redirect()->route($route);
    }


    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showRegisterForm(): View
    {
        // Solo permitir registro si no hay usuarios en la base de datos
        if (User::count() > 0) {
            abort(404);
        }

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        // Solo permitir registro si no hay usuarios en la base de datos
        if (User::count() > 0) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'regex:/^[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s]+$/u'],
            'email' => ['required', 'email:rfc,dns', 'unique:users,email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/'],
        ], [
            'name.regex' => 'El nombre solo puede contener letras y espacios.',
            'email.email' => 'El email debe ser una dirección de correo válida.',
            'password.regex' => 'La contraseña debe contener al menos una mayúscula, una minúscula y un número.',
        ]);

        DB::transaction(function () use ($validated) {
            if (User::lockForUpdate()->exists()) {
                abort(404);
            }

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'activo' => true,
            ]);

            $rolAdmin = Role::where('name', 'administrador')->first();
            if ($rolAdmin) {
                $user->assignRole($rolAdmin);
            } else {
                $rolMesero = Role::where('name', 'mesero')->first();
                if ($rolMesero) {
                    $user->assignRole($rolMesero);
                }
            }
        });

        return redirect()->route('login')
            ->with('success', __('auth.register_success'));
    }
}
