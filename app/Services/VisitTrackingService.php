<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\InvitationView;
use App\Models\InvitationVisitor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VisitTrackingService
{
    /**
     * Catat kunjungan halaman undangan tanpa menyimpan IP atau data pribadi.
     *
     * Token acak disimpan di cookie pengunjung; database hanya menyimpan hash
     * SHA-256 token tersebut beserta waktu kunjungan.
     *
     * @return string Token asli untuk disimpan kembali di cookie pengunjung.
     */
    public function record(Invitation $invitation, mixed $cookieToken = null): string
    {
        $plainToken = $this->validToken($cookieToken) ?? Str::random(48);
        $tokenHash = hash('sha256', $plainToken);
        $now = now();

        DB::transaction(function () use ($invitation, $tokenHash, $now): void {
            $visitor = InvitationVisitor::query()->firstOrCreate(
                [
                    'invitation_id' => $invitation->id,
                    'visitor_token' => $tokenHash,
                ],
                [
                    'first_seen_at' => $now,
                    'last_seen_at' => $now,
                    'visit_count' => 0,
                ]
            );

            $visitor->increment('visit_count', 1, ['last_seen_at' => $now]);

            InvitationView::query()->create([
                'invitation_id' => $invitation->id,
                'visitor_id' => $visitor->id,
                'viewed_at' => $now,
                'metadata' => null,
            ]);
        });

        return $plainToken;
    }

    private function validToken(mixed $token): ?string
    {
        if (! is_string($token) || preg_match('/\A[A-Za-z0-9]{32,64}\z/', $token) !== 1) {
            return null;
        }

        return $token;
    }
}
