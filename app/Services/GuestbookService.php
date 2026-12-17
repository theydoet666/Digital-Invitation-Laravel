<?php

namespace App\Services;

use App\Enums\CommentStatus;
use App\Models\Invitation;
use App\Models\InvitationComment;
use App\Models\InvitationGuest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class GuestbookService
{
    /**
     * @param  array{guest_name: string, message: string}  $data
     */
    public function submit(Invitation $invitation, array $data, ?InvitationGuest $guest = null): InvitationComment
    {
        return $invitation->comments()->create([
            'guest_id' => $this->validGuestId($invitation, $guest),
            'guest_name' => trim($data['guest_name']),
            'message' => trim($data['message']),
            'status' => CommentStatus::Pending,
            'approved_at' => null,
        ]);
    }

    public function paginateForInvitation(
        Invitation $invitation,
        ?string $status = null,
        int $perPage = 10
    ): LengthAwarePaginator {
        $filter = $status !== null ? CommentStatus::tryFrom($status) : null;

        return $invitation->comments()
            ->with('guest:id,guest_name')
            ->when($filter !== null, fn ($query) => $query->where('status', $filter->value))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'comment_page')
            ->withQueryString();
    }

    /**
     * @return array{total: int, pending: int, approved: int, rejected: int}
     */
    public function statsForInvitation(Invitation $invitation): array
    {
        $counts = $invitation->comments()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'total' => (int) $counts->sum(),
            'pending' => (int) ($counts[CommentStatus::Pending->value] ?? 0),
            'approved' => (int) ($counts[CommentStatus::Approved->value] ?? 0),
            'rejected' => (int) ($counts[CommentStatus::Rejected->value] ?? 0),
        ];
    }

    public function approve(InvitationComment $comment): InvitationComment
    {
        return DB::transaction(function () use ($comment) {
            $locked = InvitationComment::query()
                ->whereKey($comment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $locked->update([
                'status' => CommentStatus::Approved,
                'approved_at' => $locked->approved_at ?? now(),
            ]);

            return $locked->fresh();
        });
    }

    public function reject(InvitationComment $comment): InvitationComment
    {
        return DB::transaction(function () use ($comment) {
            $locked = InvitationComment::query()
                ->whereKey($comment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $locked->update([
                'status' => CommentStatus::Rejected,
                'approved_at' => null,
            ]);

            return $locked->fresh();
        });
    }

    private function validGuestId(Invitation $invitation, ?InvitationGuest $guest): ?int
    {
        if ($guest === null || $guest->invitation_id !== $invitation->id) {
            return null;
        }

        return $guest->id;
    }
}
