<?php

use App\Models\SupportTicket;
use App\Models\User;
use Database\Seeders\DemoScenarioSeeder;
use Illuminate\Support\Facades\Schema;

function supportTicketDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

beforeEach(function () {
    if (supportTicketDatabaseTestsEnabled()) {
        config()->set('demo.seed_enabled', true);
        config()->set('demo.password', 'DemoAmanSekali#123');
        config()->set('commerce.entitlement_cache_store', 'array');
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(DemoScenarioSeeder::class);
    }
});

it('migrates and rolls back the support ticket ledger cleanly', function () {
    expect(Schema::hasTable('support_tickets'))->toBeTrue();
    $this->artisan('migrate:rollback', ['--path' => 'database/migrations/2026_08_24_219000_create_support_tickets_table.php'])->assertSuccessful();
    expect(Schema::hasTable('support_tickets'))->toBeFalse();
    $this->artisan('migrate')->assertSuccessful();
    expect(Schema::hasTable('support_tickets'))->toBeTrue();
})->skip(fn (): bool => ! supportTicketDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('seeds real support tickets idempotently and lists them in the support backoffice', function () {
    $this->seed(DemoScenarioSeeder::class);
    expect(SupportTicket::query()->count())->toBe(3);

    $cs = User::query()->where('email', 'cs@career.test')->firstOrFail();
    $this->actingAs($cs)->get(route('admin.support.index'))->assertOk()
        ->assertSee('Perlu bantuan memperbarui nomor WhatsApp')
        ->assertDontSee('answer key');
})->skip(fn (): bool => ! supportTicketDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('lets a member create and revisit a ticket while preventing cross-user access', function () {
    $member = User::query()->where('email', 'member.free@career.test')->firstOrFail();
    $other = User::query()->where('email', 'member.sample@career.test')->firstOrFail();

    $this->actingAs($member)->post(route('member.support.store'), [
        'category' => 'learning',
        'subject' => 'Materi demo tidak dapat saya buka',
        'message' => 'Saya sudah melengkapi profil, tetapi materi demo belum dapat dibuka dari halaman tahap.',
    ])->assertRedirect()->assertSessionHas('status', 'Tiket bantuan berhasil dibuat.');
    $ticket = SupportTicket::query()->where('subject', 'Materi demo tidak dapat saya buka')->firstOrFail();
    expect($ticket->user_id)->toBe($member->getKey())->and($ticket->status)->toBe('open');

    $this->actingAs($member)->get(route('member.support.show', $ticket))->assertOk()->assertSee($ticket->public_id);
    $this->actingAs($other)->get(route('member.support.show', $ticket))->assertForbidden();
})->skip(fn (): bool => ! supportTicketDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('shows inline validation and protects support routes from guests', function () {
    $member = User::query()->where('email', 'member.free@career.test')->firstOrFail();
    $this->actingAs($member)->post(route('member.support.store'), ['category' => 'other', 'subject' => 'Pendek', 'message' => 'Terlalu pendek'])
        ->assertSessionHasErrors(['subject', 'message']);
    auth()->logout();
    $this->get(route('member.support.index'))->assertRedirect(route('login'));
})->skip(fn (): bool => ! supportTicketDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
