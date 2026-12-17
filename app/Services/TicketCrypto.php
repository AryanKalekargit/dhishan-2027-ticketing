<?php
namespace App\Services;

class TicketCrypto {
    private static function secret(): string {
        $secret = app_config('qr_signing_secret', '');
        if ($secret === '') {
            // Deterministic fallback only for local non-production dev when .env lacks secret
            if (app_config('app_env') === 'production') {
                throw new \RuntimeException('QR_SIGNING_SECRET must be configured in production.');
            }
            $secret = 'dhishan-dev-local-ephemeral-secret-key-2027';
        }
        return $secret;
    }

    /**
     * Generates an opaque signed QR token containing NO personal information.
     * Format: DH27.<ticket_reference>.<base64url(hmac)>
     */
    public static function generateToken(string $ticketId, string $ticketReference): array {
        $sig = hash_hmac('sha256', $ticketId . '|' . $ticketReference, self::secret(), true);
        $rawToken = 'DH27.' . $ticketReference . '.' . base64url_encode($sig);
        $tokenHash = hash('sha256', $rawToken);
        return [
            'raw_token' => $rawToken,
            'token_hash' => $tokenHash,
        ];
    }

    public static function hashToken(string $rawToken): string {
        return hash('sha256', trim($rawToken));
    }

    public static function deriveVerifiedTokenForOwner(string $ticketId, string $ticketReference, string $storedHash): ?string {
        $generated = self::generateToken($ticketId, $ticketReference);
        if (!hash_equals($storedHash, $generated['token_hash'])) {
            return null;
        }
        return $generated['raw_token'];
    }
}
