<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\Invitation;
use App\Models\InvitationGuest;
use App\Models\InvitationRsvp;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RsvpService
{
    /**
     * @param  array{guest_name: string, attendance_status: string, guest_count?: int|string|null, message?: ?string}  $data
     */
    public function submit(Invitation $invitation, array $data, ?InvitationGuest $guest = null): InvitationRsvp
    {
        $status = AttendanceStatus::from($data['attendance_status']);
        $guestCount = $status === AttendanceStatus::Attending
            ? (int) ($data['guest_count'] ?? 1)
            : 0;
        $message = trim((string) ($data['message'] ?? ''));

        return $invitation->rsvps()->create([
            'guest_id' => $this->validGuestId($invitation, $guest),
            'guest_name' => trim($data['guest_name']),
            'attendance_status' => $status,
            'guest_count' => max(0, $guestCount),
            'message' => $message === '' ? null : $message,
            'submitted_at' => now(),
        ]);
    }

    public function paginateForInvitation(
        Invitation $invitation,
        ?string $attendanceStatus = null,
        int $perPage = 10
    ): LengthAwarePaginator {
        $filter = $attendanceStatus !== null
            ? AttendanceStatus::tryFrom($attendanceStatus)
            : null;

        return $invitation->rsvps()
            ->with('guest:id,guest_name')
            ->when($filter !== null, fn ($query) => $query->where('attendance_status', $filter->value))
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'rsvp_page')
            ->withQueryString();
    }

    /**
     * @return array{attending_submissions: int, not_attending_submissions: int, total_attending_guests: int}
     */
    public function statsForInvitation(Invitation $invitation): array
    {
        $attending = (clone $invitation->rsvps())
            ->where('attendance_status', AttendanceStatus::Attending->value);

        return [
            'attending_submissions' => (clone $attending)->count(),
            'not_attending_submissions' => $invitation->rsvps()
                ->where('attendance_status', AttendanceStatus::NotAttending->value)
                ->count(),
            'total_attending_guests' => (int) (clone $attending)->sum('guest_count'),
        ];
    }

    private function validGuestId(Invitation $invitation, ?InvitationGuest $guest): ?int
    {
        if ($guest === null || $guest->invitation_id !== $invitation->id) {
            return null;
        }

        return $guest->id;
    }
}
