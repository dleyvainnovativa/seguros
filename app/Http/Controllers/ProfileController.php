<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Kreait\Firebase\Contract\Auth as FirebaseAuth;
use Throwable;

class ProfileController extends Controller
{
    /**
     * GET /perfil
     *
     * Show the profile edit page. Name is editable here; password is
     * changed client-side through the Firebase SDK (see the blade view).
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * PATCH /perfil
     *
     * Update the user's display name. Saves to the local users table and
     * mirrors the change to Firebase so the two stay in sync.
     */
    public function update(Request $request, FirebaseAuth $firebaseAuth): RedirectResponse
    {
        $validated = $request->validate([
            'name'  => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);

        $user = $request->user();

        // Local update first — this is the source of truth for the app's FKs.
        $user->update($validated);

        // Best-effort sync of the display name to Firebase. If Firebase is
        // unreachable, we don't fail the whole request — the local record
        // is already saved and is what the app uses day to day.
        try {
            $firebaseAuth->updateUser($user->firebase_uid, [
                'displayName' => $validated['name'],
            ]);
        } catch (Throwable $e) {
            Log::warning('Could not sync profile name to Firebase', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);

            return back()->with(
                'warning',
                'Tu perfil se actualizó localmente, pero no se pudo sincronizar con Firebase. Intenta de nuevo más tarde.'
            );
        }

        return back()->with('success', 'Perfil actualizado correctamente.');
    }
}
