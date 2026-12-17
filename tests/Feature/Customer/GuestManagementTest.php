<?php

namespace Tests\Feature\Customer;

use App\Enums\InvitationStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Invitation;
use App\Models\InvitationGuest;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\Template;
use App\Models\User;
use App\Services\PackageFeatureService;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class GuestManagementTest extends TestCase
{
    use RefreshDatabase;

    private function makeInvitation(User $customer, array $overrides = []): Invitation
    {
        $template = Template::factory()->create([
            'status' => 'active',
            'minimum_package_id' => null,
            'view_path' => 'templates.elegant-01.index',
        ]);

        return Invitation::factory()->create(array_merge([
            'user_id' => $customer->id,
            'template_id' => $template->id,
            'title' => 'Andi & Sari',
            'slug' => 'andi-sari',
            'status' => InvitationStatus::Draft,
        ], $overrides));
    }

    public function test_owner_can_add_edit_delete_search_and_paginate_guests(): void
    {
        $this->seed(PackageSeeder::class);
        $customer = User::factory()->create();
        $invitation = $this->makeInvitation($customer);

        // Tambah tamu
        $this->actingAs($customer)
            ->post(route('customer.invitations.guests.store', $invitation), [
                'guest_name' => 'Budi Santoso',
                'phone' => '081234567890',
            ])
            ->assertRedirect(route('customer.invitations.guests.index', $invitation));

        $budi = InvitationGuest::where('guest_name', 'Budi Santoso')->firstOrFail();
        $this->assertSame(48, strlen($budi->guest_token));
        $this->assertTrue(ctype_xdigit($budi->guest_token));
        $this->assertNotSame((string) $budi->id, $budi->guest_token);

        // Validasi nama wajib diisi
        $this->actingAs($customer)
            ->post(route('customer.invitations.guests.store', $invitation), [
                'guest_name' => '',
                'phone' => '0812',
            ])
            ->assertSessionHasErrors('guest_name');

        // Token setiap tamu berbeda dan acak
        $this->actingAs($customer)
            ->post(route('customer.invitations.guests.store', $invitation), [
                'guest_name' => 'Sari Lestari',
                'phone' => '089876543210',
            ])
            ->assertRedirect();

        $sari = InvitationGuest::where('guest_name', 'Sari Lestari')->firstOrFail();
        $this->assertNotSame($budi->guest_token, $sari->guest_token);

        // Daftar tamu & pencarian
        $this->actingAs($customer)
            ->get(route('customer.invitations.guests.index', $invitation))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Sari Lestari')
            ->assertSee('?to='.$budi->guest_token, false);

        $this->actingAs($customer)
            ->get(route('customer.invitations.guests.index', ['invitation' => $invitation, 'search' => 'Budi']))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Sari Lestari');

        $this->actingAs($customer)
            ->get(route('customer.invitations.guests.index', ['invitation' => $invitation, 'search' => '089876']))
            ->assertOk()
            ->assertSee('Sari Lestari')
            ->assertDontSee('Budi Santoso');

        // Pagination: 12 tamu tambahan -> total 14, 10 per halaman
        InvitationGuest::factory()->count(12)->create(['invitation_id' => $invitation->id]);

        $this->actingAs($customer)
            ->get(route('customer.invitations.guests.index', $invitation))
            ->assertOk()
            ->assertViewHas('guests', function ($guests) {
                return $guests->total() === 14 && $guests->perPage() === 10 && $guests->count() === 10;
            });

        $this->actingAs($customer)
            ->get(route('customer.invitations.guests.index', ['invitation' => $invitation, 'page' => 2]))
            ->assertOk()
            ->assertViewHas('guests', fn ($guests) => $guests->count() === 4);

        // Edit tamu: token tetap sama
        $originalToken = $budi->guest_token;

        $this->actingAs($customer)
            ->get(route('customer.invitations.guests.edit', [$invitation, $budi]))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('?to='.$originalToken, false);

        $this->actingAs($customer)
            ->put(route('customer.invitations.guests.update', [$invitation, $budi]), [
                'guest_name' => 'Budi Santoso Updated',
                'phone' => '081111111111',
            ])
            ->assertRedirect(route('customer.invitations.guests.index', $invitation));

        $budi->refresh();
        $this->assertSame('Budi Santoso Updated', $budi->guest_name);
        $this->assertSame('081111111111', $budi->phone);
        $this->assertSame($originalToken, $budi->guest_token);

        // Hapus tamu
        $this->actingAs($customer)
            ->delete(route('customer.invitations.guests.destroy', [$invitation, $sari]))
            ->assertRedirect(route('customer.invitations.guests.index', $invitation));

        $this->assertDatabaseMissing('invitation_guests', ['id' => $sari->id]);
    }

    public function test_guest_management_is_private_and_isolated_per_tenant(): void
    {
        $this->seed(PackageSeeder::class);
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $invitation = $this->makeInvitation($owner);
        $otherInvitation = $this->makeInvitation($owner, ['slug' => 'undangan-lain']);

        $guest = InvitationGuest::factory()->create([
            'invitation_id' => $invitation->id,
            'guest_name' => 'Tamu Rahasia',
        ]);
        $otherGuest = InvitationGuest::factory()->create([
            'invitation_id' => $otherInvitation->id,
            'guest_name' => 'Tamu Undangan Lain',
        ]);

        // Belum login -> diarahkan ke login, bukan daftar tamu publik
        $this->get(route('customer.invitations.guests.index', $invitation))
            ->assertRedirect(route('login'));

        // Customer lain ditolak total
        $this->actingAs($otherCustomer)
            ->get(route('customer.invitations.guests.index', $invitation))
            ->assertForbidden();
        $this->actingAs($otherCustomer)
            ->post(route('customer.invitations.guests.store', $invitation), ['guest_name' => 'Hacker'])
            ->assertForbidden();
        $this->actingAs($otherCustomer)
            ->get(route('customer.invitations.guests.export', $invitation))
            ->assertForbidden();
        $this->actingAs($otherCustomer)
            ->put(route('customer.invitations.guests.update', [$invitation, $guest]), ['guest_name' => 'Hacked'])
            ->assertForbidden();
        $this->actingAs($otherCustomer)
            ->delete(route('customer.invitations.guests.destroy', [$invitation, $guest]))
            ->assertForbidden();

        // Guest dari undangan lain tidak boleh diakses lewat undangan yang salah
        $this->actingAs($owner)
            ->get(route('customer.invitations.guests.edit', [$invitation, $otherGuest]))
            ->assertNotFound();
        $this->actingAs($owner)
            ->put(route('customer.invitations.guests.update', [$invitation, $otherGuest]), ['guest_name' => 'Salah'])
            ->assertNotFound();
        $this->actingAs($owner)
            ->delete(route('customer.invitations.guests.destroy', [$invitation, $otherGuest]))
            ->assertNotFound();

        // Link personal hanya menampilkan nama tamu yang tokennya valid milik undangan tersebut
        $invitation->update([
            'status' => InvitationStatus::Published,
            'published_at' => now(),
        ]);

        $this->get('/andi-sari')->assertOk()
            ->assertDontSee('Tamu Rahasia')
            ->assertDontSee('Tamu Undangan Lain');

        $this->get('/andi-sari?to='.$guest->guest_token)
            ->assertOk()
            ->assertSee('Tamu Rahasia')
            ->assertDontSee('Tamu Undangan Lain');

        // Token milik undangan lain tidak boleh tampil
        $this->get('/andi-sari?to='.$otherGuest->guest_token)
            ->assertOk()
            ->assertDontSee('Tamu Undangan Lain')
            ->assertDontSee('Tamu Rahasia');

        // Token asal-asalan diabaikan
        $this->get('/andi-sari?to=token-tidak-valid')
            ->assertOk()
            ->assertDontSee('Tamu Rahasia');
    }

    public function test_guest_quota_and_csv_import_validation_with_transaction(): void
    {
        $this->seed(PackageSeeder::class); // Free: max_guests = 25
        $customer = User::factory()->create();
        $invitation = $this->makeInvitation($customer);

        InvitationGuest::factory()->count(22)->create(['invitation_id' => $invitation->id]);

        // Import valid dengan header
        $validCsv = "guest_name,phone\nSiti Aminah,081200001111\nAhmad Fauzi,\n";
        $this->actingAs($customer)
            ->post(route('customer.invitations.guests.import', $invitation), [
                'file' => UploadedFile::fake()->createWithContent('tamu.csv', $validCsv),
            ])
            ->assertRedirect(route('customer.invitations.guests.index', $invitation))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('invitation_guests', [
            'invitation_id' => $invitation->id,
            'guest_name' => 'Siti Aminah',
            'phone' => '081200001111',
        ]);
        $this->assertDatabaseHas('invitation_guests', [
            'invitation_id' => $invitation->id,
            'guest_name' => 'Ahmad Fauzi',
            'phone' => null,
        ]);
        $this->assertSame(24, $invitation->guests()->count());

        // Import melebihi kuota -> ditolak seluruhnya, tidak ada partial insert
        $overQuotaCsv = "guest_name,phone\nTamu 1,0811\nTamu 2,0812\n";
        $this->actingAs($customer)
            ->post(route('customer.invitations.guests.import', $invitation), [
                'file' => UploadedFile::fake()->createWithContent('tamu.csv', $overQuotaCsv),
            ])
            ->assertSessionHasErrors('file');
        $this->assertSame(24, $invitation->guests()->count());
        $this->assertDatabaseMissing('invitation_guests', ['guest_name' => 'Tamu 1']);

        // Import 1 tamu -> pas di kuota 25
        $oneCsv = "guest_name,phone\nTamu Terakhir,0813\n";
        $this->actingAs($customer)
            ->post(route('customer.invitations.guests.import', $invitation), [
                'file' => UploadedFile::fake()->createWithContent('tamu.csv', $oneCsv),
            ])
            ->assertRedirect();
        $this->assertSame(25, $invitation->guests()->count());

        // Tambah manual saat kuota penuh -> ditolak
        $this->actingAs($customer)
            ->post(route('customer.invitations.guests.store', $invitation), [
                'guest_name' => 'Tamu Kelebihan',
            ])
            ->assertSessionHasErrors('guest_name');
        $this->assertSame(25, $invitation->guests()->count());

        // File bukan CSV -> ditolak validasi
        $this->actingAs($customer)
            ->post(route('customer.invitations.guests.import', $invitation), [
                'file' => UploadedFile::fake()->create('tamu.php', 10, 'application/x-php'),
            ])
            ->assertSessionHasErrors('file');

        // Baris tidak valid -> rollback semua, baris valid sebelumnya tidak masuk
        InvitationGuest::query()->where('invitation_id', $invitation->id)->where('guest_name', 'Tamu Terakhir')->delete();
        $this->assertSame(24, $invitation->guests()->count());

        $invalidCsv = "guest_name,phone\nBaris Valid,0811\n,0812\n";
        $this->actingAs($customer)
            ->post(route('customer.invitations.guests.import', $invitation), [
                'file' => UploadedFile::fake()->createWithContent('tamu.csv', $invalidCsv),
            ])
            ->assertSessionHasErrors('file');
        $this->assertSame(24, $invitation->guests()->count());
        $this->assertDatabaseMissing('invitation_guests', ['guest_name' => 'Baris Valid']);

        // CSV kosong -> ditolak
        $this->actingAs($customer)
            ->post(route('customer.invitations.guests.import', $invitation), [
                'file' => UploadedFile::fake()->createWithContent('kosong.csv', "guest_name,phone\n"),
            ])
            ->assertSessionHasErrors('file');
    }

    public function test_csv_export_prevents_formula_injection_and_includes_personal_links(): void
    {
        $this->seed(PackageSeeder::class);
        $customer = User::factory()->create();
        $invitation = $this->makeInvitation($customer);

        InvitationGuest::create([
            'invitation_id' => $invitation->id,
            'guest_name' => '=SUM(A1:A2)',
            'phone' => '+628123456789',
            'guest_token' => str_repeat('a', 48),
        ]);
        InvitationGuest::create([
            'invitation_id' => $invitation->id,
            'guest_name' => '@evil',
            'phone' => '-12345',
            'guest_token' => str_repeat('b', 48),
        ]);
        InvitationGuest::create([
            'invitation_id' => $invitation->id,
            'guest_name' => 'Budi Normal',
            'phone' => '08123456789',
            'guest_token' => str_repeat('c', 48),
        ]);

        $response = $this->actingAs($customer)
            ->get(route('customer.invitations.guests.export', $invitation));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));

        $content = $response->streamedContent();
        $lines = array_values(array_filter(preg_split('/\r\n|\n|\r/', trim($content))));
        $rows = array_map(fn (string $line) => str_getcsv($line, ',', '"', '\\'), $lines);

        $this->assertSame(['guest_name', 'phone', 'personal_link'], $rows[0]);

        $byName = collect(array_slice($rows, 1))->keyBy(fn ($row) => $row[0]);

        $this->assertTrue($byName->has("'=SUM(A1:A2)"));
        $this->assertSame("'+628123456789", $byName["'=SUM(A1:A2)"][1]);
        $this->assertStringContainsString('?to='.str_repeat('a', 48), $byName["'=SUM(A1:A2)"][2]);

        $this->assertTrue($byName->has("'@evil"));
        $this->assertSame("'-12345", $byName["'@evil"][1]);

        $this->assertTrue($byName->has('Budi Normal'));
        $this->assertSame('08123456789', $byName['Budi Normal'][1]);
        $this->assertStringContainsString('?to='.str_repeat('c', 48), $byName['Budi Normal'][2]);

        $this->assertStringNotContainsString("\n=SUM", $content);
        $this->assertStringNotContainsString("\n@evil", $content);
    }

    public function test_qr_code_is_available_only_when_package_supports_it(): void
    {
        $this->seed(PackageSeeder::class);
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $invitation = $this->makeInvitation($customer);
        $otherInvitation = $this->makeInvitation($customer, ['slug' => 'undangan-kedua']);
        $guest = InvitationGuest::factory()->create([
            'invitation_id' => $invitation->id,
            'guest_name' => 'Budi Santoso',
        ]);
        $otherGuest = InvitationGuest::factory()->create([
            'invitation_id' => $otherInvitation->id,
        ]);

        // Paket Free: fitur qr_code = false
        $this->actingAs($customer)
            ->get(route('customer.invitations.guests.index', $invitation))
            ->assertOk()
            ->assertDontSee(route('customer.invitations.guests.qr', [$invitation, $guest]));

        $this->actingAs($customer)
            ->get(route('customer.invitations.guests.qr', [$invitation, $guest]))
            ->assertForbidden();

        // Aktifkan paket Premium dengan snapshot fitur (qr_code = true)
        $premium = Package::where('slug', 'premium')->firstOrFail();
        Subscription::create([
            'user_id' => $customer->id,
            'invitation_id' => $invitation->id,
            'package_id' => $premium->id,
            'start_at' => now(),
            'end_at' => now()->addDays(365),
            'status' => SubscriptionStatus::Active,
            'price_snapshot' => $premium->price,
            'features_snapshot' => app(PackageFeatureService::class)->buildFeaturesSnapshot($premium),
        ]);

        $this->actingAs($customer)
            ->get(route('customer.invitations.guests.index', $invitation))
            ->assertOk()
            ->assertSee(route('customer.invitations.guests.qr', [$invitation, $guest]));

        $qrResponse = $this->actingAs($customer)
            ->get(route('customer.invitations.guests.qr', [$invitation, $guest]));

        $qrResponse->assertOk();
        $this->assertSame('image/svg+xml; charset=UTF-8', $qrResponse->headers->get('Content-Type'));
        $this->assertStringContainsString('<svg', $qrResponse->getContent());

        // Customer lain & guest milik undangan lain tetap ditolak
        $this->actingAs($otherCustomer)
            ->get(route('customer.invitations.guests.qr', [$invitation, $guest]))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('customer.invitations.guests.qr', [$invitation, $otherGuest]))
            ->assertNotFound();
    }
}
