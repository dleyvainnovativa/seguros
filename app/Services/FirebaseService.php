<?php

namespace App\Services;

use Kreait\Firebase\Auth as FirebaseAuth;
use Kreait\Firebase\Exception\Auth\FailedToVerifyToken;
use Kreait\Firebase\Exception\Auth\RevokedIdToken;
use Lcobucci\JWT\Token\Plain;

class FirebaseService
{
    public function __construct(private FirebaseAuth $auth) {}

    /**
     * Verify a Firebase ID token sent from the frontend.
     * Returns the decoded token (with uid, email, name, etc.) or null if invalid.
     */
    public function verifyIdToken(string $idToken): ?Plain
    {
        try {
            return $this->auth->verifyIdToken($idToken);
        } catch (FailedToVerifyToken | RevokedIdToken $e) {
            logger()->warning('Firebase token verification failed', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Extract useful claims from a verified token.
     */
    public function getClaims(Plain $token): array
    {
        $claims = $token->claims();

        return [
            'uid'           => $claims->get('sub'),
            'email'         => $claims->get('email'),
            'name'          => $claims->get('name'),
            'picture'       => $claims->get('picture'),
            'email_verified' => $claims->get('email_verified', false),
        ];
    }

    /**
     * Get the underlying Firebase Auth instance if needed elsewhere.
     */
    public function auth(): FirebaseAuth
    {
        return $this->auth;
    }
}
