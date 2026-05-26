<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\FirebaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function __construct(private FirebaseService $firebase) {}

    public function main()
    {
        return view('polizas.index');
    }
    public function showLogin()
    {
        return view('auth.login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    /**
     * Handle the Firebase token exchange:
     *  - Verify the ID token sent from the frontend
     *  - Create or update the local User record
     *  - Start a Laravel session
     */
    public function firebaseLogin(Request $request): JsonResponse
    {
        $request->validate([
            'id_token' => 'required|string',
        ]);

        $verified = $this->firebase->verifyIdToken($request->input('id_token'));

        if (! $verified) {
            return response()->json(['message' => 'Token inválido o expirado.'], 401);
        }

        $claims = $this->firebase->getClaims($verified);

        // Sync user into our local DB
        $user = DB::transaction(function () use ($claims, $request) {
            $user = User::updateOrCreate(
                ['firebase_uid' => $claims['uid']],
                [
                    'name'          => $claims['name'] ?? $request->input('name') ?? explode('@', $claims['email'])[0],
                    'email'         => $claims['email'],
                    'photo_url'     => $claims['picture'] ?? null,
                    'last_login_at' => now(),
                    'active'     => true,
                    // Role is NOT overwritten on subsequent logins.
                    // Only set role on first creation:
                ]
            );


            return $user;
        });

        if (! $user->active) {
            return response()->json(['message' => 'Cuenta desactivada.'], 403);
        }

        // Start Laravel session
        $request->session()->regenerate();
        $request->session()->put('user_id', $user->id);

        return response()->json([
            'message' => 'Login exitoso',
            'user'    => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'role'  => $user->role,
            ],
            'redirect' => route('polizas.index'),
        ]);
    }

    public function logout(Request $request)
    {
        $request->session()->forget('user_id');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Sesión cerrada']);
        }

        return redirect()->route('login');
    }
}
