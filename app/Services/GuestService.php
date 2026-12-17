<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\InvitationGuest;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\QRCode;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GuestService
{
    public function __construct(
        private readonly PackageFeatureService $packageFeatureService
    ) {}

    public function paginateForInvitation(Invitation $invitation, ?string $search = null, int $perPage = 10): LengthAwarePaginator
    {
        $search = trim((string) $search);

        return $invitation->guests()
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($subQuery) use ($like) {
                    $subQuery->where('guest_name', 'like', $like)
                        ->orWhere('phone', 'like', $like);
                });
            })
            ->orderBy('guest_name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @throws ValidationException
     */
    public function createGuest(Invitation $invitation, array $data): InvitationGuest
    {
        return DB::transaction(function () use ($invitation, $data) {
            $locked = Invitation::query()->whereKey($invitation->getKey())->lockForUpdate()->firstOrFail();
            $maxGuests = $this->packageFeatureService->getLimit($locked, 'max_guests', 25);
            $currentCount = $locked->guests()->count();

            if ($currentCount >= $maxGuests) {
                throw ValidationException::withMessages([
                    'guest_name' => "Batas maksimal tamu ({$maxGuests}) untuk paket Anda telah tercapai.",
                ]);
            }

            return $this->createGuestRecord($locked, $data);
        });
    }

    public function updateGuest(InvitationGuest $guest, array $data): InvitationGuest
    {
        $guest->update([
            'guest_name' => trim((string) $data['guest_name']),
            'phone' => $this->normalizePhone($data['phone'] ?? null),
        ]);

        return $guest->fresh();
    }

    public function deleteGuest(InvitationGuest $guest): void
    {
        $guest->delete();
    }

    /**
     * @throws ValidationException
     */
    public function importFromCsv(Invitation $invitation, UploadedFile $file): int
    {
        $rows = $this->parseCsvRows($file);

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'File CSV tidak berisi data tamu yang valid.',
            ]);
        }

        return DB::transaction(function () use ($invitation, $rows) {
            $locked = Invitation::query()->whereKey($invitation->getKey())->lockForUpdate()->firstOrFail();
            $maxGuests = $this->packageFeatureService->getLimit($locked, 'max_guests', 25);
            $currentCount = $locked->guests()->count();

            if ($currentCount + count($rows) > $maxGuests) {
                $remaining = max(0, $maxGuests - $currentCount);

                throw ValidationException::withMessages([
                    'file' => "Import melebihi batas maksimal tamu ({$maxGuests}). Sisa kuota tamu Anda: {$remaining}.",
                ]);
            }

            foreach ($rows as $row) {
                $this->createGuestRecord($locked, $row);
            }

            return count($rows);
        });
    }

    public function exportCsv(Invitation $invitation): StreamedResponse
    {
        $fileName = 'tamu-'.($invitation->slug ?: $invitation->id).'.csv';

        return response()->streamDownload(function () use ($invitation) {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                return;
            }

            fputcsv($output, ['guest_name', 'phone', 'personal_link']);

            $invitation->guests()
                ->orderBy('guest_name')
                ->orderBy('id')
                ->chunk(200, function ($guests) use ($output, $invitation) {
                    foreach ($guests as $guest) {
                        fputcsv($output, [
                            self::sanitizeCsvCell($guest->guest_name),
                            self::sanitizeCsvCell($guest->phone ?? ''),
                            self::sanitizeCsvCell($this->personalLink($invitation, $guest)),
                        ]);
                    }
                });

            fclose($output);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Cegah CSV formula injection saat file dibuka di aplikasi spreadsheet.
     */
    public static function sanitizeCsvCell(?string $value): string
    {
        $value = (string) $value;
        if ($value === '') {
            return '';
        }

        $firstChar = $value[0];
        $trimmedFirstChar = ltrim($value) !== '' ? ltrim($value)[0] : '';

        if (
            in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)
            || in_array($trimmedFirstChar, ['=', '+', '-', '@'], true)
        ) {
            return "'".$value;
        }

        return $value;
    }

    public function personalLink(Invitation $invitation, InvitationGuest $guest): string
    {
        return route('public.invitation.show', [
            'slug' => $invitation->slug,
            'to' => $guest->guest_token,
        ]);
    }

    public function findByTokenForInvitation(Invitation $invitation, string $token): ?InvitationGuest
    {
        $token = trim($token);

        if ($token === '' || strlen($token) > 64) {
            return null;
        }

        return $invitation->guests()
            ->where('guest_token', $token)
            ->first();
    }

    /**
     * @throws ValidationException
     */
    public function resolveOptionalGuest(
        Invitation $invitation,
        ?string $token,
        string $errorBag = 'default'
    ): ?InvitationGuest {
        $token = trim((string) $token);

        if ($token === '') {
            return null;
        }

        $guest = $this->findByTokenForInvitation($invitation, $token);

        if ($guest === null) {
            throw ValidationException::withMessages([
                'guest_token' => 'Token tamu tidak valid untuk undangan ini.',
            ])->errorBag($errorBag);
        }

        return $guest;
    }

    public function qrCodeSvg(Invitation $invitation, InvitationGuest $guest): string
    {
        $options = new QROptions([
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
            'addQuietzone' => true,
        ]);

        return (string) (new QRCode($options))->render($this->personalLink($invitation, $guest));
    }

    public function generateUniqueGuestToken(): string
    {
        do {
            $token = bin2hex(random_bytes(24));
        } while (InvitationGuest::query()->where('guest_token', $token)->exists());

        return $token;
    }

    /**
     * @return list<array{guest_name: string, phone: ?string}>
     *
     * @throws ValidationException
     */
    private function parseCsvRows(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        $handle = is_string($path) ? fopen($path, 'rb') : false;

        if ($handle === false) {
            throw ValidationException::withMessages([
                'file' => 'File CSV tidak dapat dibaca.',
            ]);
        }

        $rows = [];
        $lineNumber = 0;

        try {
            while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                $lineNumber++;

                if ($row === [null] || $row === []) {
                    continue;
                }

                $name = (string) ($row[0] ?? '');
                $phone = (string) ($row[1] ?? '');

                if ($lineNumber === 1) {
                    $name = preg_replace('/^\xEF\xBB\xBF/', '', $name) ?? $name;
                }

                $name = trim($name);
                $phone = trim($phone);

                if ($lineNumber === 1 && $this->isHeaderRow($name, $phone)) {
                    continue;
                }

                if ($name === '' && $phone === '') {
                    continue;
                }

                if ($name === '') {
                    throw ValidationException::withMessages([
                        'file' => "Baris {$lineNumber}: nama tamu wajib diisi.",
                    ]);
                }

                if (mb_strlen($name) > 150) {
                    throw ValidationException::withMessages([
                        'file' => "Baris {$lineNumber}: nama tamu maksimal 150 karakter.",
                    ]);
                }

                if ($phone !== '' && mb_strlen($phone) > 30) {
                    throw ValidationException::withMessages([
                        'file' => "Baris {$lineNumber}: nomor telepon maksimal 30 karakter.",
                    ]);
                }

                if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $name.$phone)) {
                    throw ValidationException::withMessages([
                        'file' => "Baris {$lineNumber}: data mengandung karakter yang tidak valid.",
                    ]);
                }

                $rows[] = [
                    'guest_name' => $name,
                    'phone' => $phone !== '' ? $phone : null,
                ];
            }
        } finally {
            fclose($handle);
        }

        return $rows;
    }

    private function isHeaderRow(string $name, string $phone): bool
    {
        $nameHeader = in_array(strtolower($name), ['guest_name', 'nama', 'name'], true);
        $phoneHeader = in_array(strtolower($phone), ['phone', 'telepon', 'no_hp', 'no_telp', 'wa', 'phone_number', ''], true);

        return $nameHeader && $phoneHeader;
    }

    /**
     * @param  array{guest_name: string, phone?: ?string}  $data
     */
    private function createGuestRecord(Invitation $invitation, array $data): InvitationGuest
    {
        return InvitationGuest::create([
            'invitation_id' => $invitation->id,
            'guest_name' => trim((string) $data['guest_name']),
            'phone' => $this->normalizePhone($data['phone'] ?? null),
            'guest_token' => $this->generateUniqueGuestToken(),
        ]);
    }

    private function normalizePhone(?string $phone): ?string
    {
        $phone = trim((string) $phone);

        return $phone === '' ? null : $phone;
    }
}
