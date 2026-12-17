<?php

namespace App\Http\Controllers\Customer;

use App\Enums\AttendanceStatus;
use App\Enums\CommentStatus;
use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\InvitationComment;
use App\Services\GuestbookService;
use App\Services\RsvpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvitationResponseController extends Controller
{
    public function __construct(
        private readonly RsvpService $rsvpService,
        private readonly GuestbookService $guestbookService
    ) {}

    public function index(Request $request, Invitation $invitation): View
    {
        Gate::authorize('update', $invitation);

        $attendanceFilter = AttendanceStatus::tryFrom((string) $request->query('attendance', ''));
        $statusFilter = CommentStatus::tryFrom((string) $request->query('status', ''));

        return view('customer.invitations.responses.index', [
            'invitation' => $invitation,
            'rsvps' => $this->rsvpService->paginateForInvitation(
                $invitation,
                $attendanceFilter?->value
            ),
            'comments' => $this->guestbookService->paginateForInvitation(
                $invitation,
                $statusFilter?->value
            ),
            'rsvpStats' => $this->rsvpService->statsForInvitation($invitation),
            'commentStats' => $this->guestbookService->statsForInvitation($invitation),
            'attendanceFilter' => $attendanceFilter?->value,
            'statusFilter' => $statusFilter?->value,
        ]);
    }

    public function approveComment(Invitation $invitation, InvitationComment $comment): RedirectResponse
    {
        Gate::authorize('update', $invitation);
        $this->ensureCommentBelongsToInvitation($invitation, $comment);

        $this->guestbookService->approve($comment);

        return redirect()->route('customer.invitations.responses.index', $invitation)
            ->with('success', 'Ucapan berhasil disetujui dan ditampilkan di halaman publik.');
    }

    public function rejectComment(Invitation $invitation, InvitationComment $comment): RedirectResponse
    {
        Gate::authorize('update', $invitation);
        $this->ensureCommentBelongsToInvitation($invitation, $comment);

        $this->guestbookService->reject($comment);

        return redirect()->route('customer.invitations.responses.index', $invitation)
            ->with('success', 'Ucapan berhasil ditolak dan tidak ditampilkan di halaman publik.');
    }

    private function ensureCommentBelongsToInvitation(Invitation $invitation, InvitationComment $comment): void
    {
        abort_if($comment->invitation_id !== $invitation->id, 404);
    }
}
