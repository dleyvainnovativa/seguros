<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\FirebaseService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyFirebaseToken
{
    public function __construct(private FirebaseService $firebase) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Try to find a logged-in user via Laravel session first (set after /auth/firebase login)
        if ($request->session()->has('user_id')) {
            $user = User::find($request->session()->get('user_id'));
            if ($user && $user->active) {
                $request->setUserResolver(fn() => $user);
                return $next($request);
            }
            $request->session()->forget('user_id');
        }

        // Fallback: check Authorization header (for AJAX requests with Firebase token)
        $authHeader = $request->header('Authorization', '');
        if (str_starts_with($authHeader, 'Bearer ')) {
            $idToken = substr($authHeader, 7);
            $verified = $this->firebase->verifyIdToken($idToken);

            if ($verified) {
                $claims = $this->firebase->getClaims($verified);
                $user = User::where('firebase_uid', $claims['uid'])->first();

                if ($user && $user->active) {
                    $request->setUserResolver(fn() => $user);
                    $request->session()->put('user_id', $user->id);
                    return $next($request);
                }
            }
        }

        // Not authenticated
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        return redirect()->route('login');
    }
}
