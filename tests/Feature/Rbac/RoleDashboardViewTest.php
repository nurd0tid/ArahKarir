<?php

it('renders the Superadmin preview with IAM and system navigation', function () {
    $this->get('/ui/admin')
        ->assertOk()
        ->assertSee('Dashboard Superadmin')
        ->assertSee('Roles &amp; Permissions', false)
        ->assertSee('System Health')
        ->assertSee('Lihat kesehatan sistem')
        ->assertSee('href="'.route('admin.system.health').'"', false)
        ->assertSee('name="robots" content="noindex,nofollow"', false)
        ->assertSee('aria-label="Navigasi backoffice"', false)
        ->assertSee('ui-hover-scrollbar', false)
        ->assertSee('aria-label="Legal backoffice"', false)
        ->assertSee('Operasional terlindungi oleh otorisasi server.');
});
it('keeps favicons and explicit dashboard detail actions in every protected shell', function () {
    foreach (['/ui/member/dashboard-free', '/ui/admin', '/login', '/ui/member/exam-attempts/verbal'] as $path) {
        $this->get($path)->assertOk()
            ->assertSee('rel="icon"', false)
            ->assertSee('images/brand-mark.svg', false);
    }

    $this->get('/ui/member/dashboard-free')->assertOk()
        ->assertSee('Pilih detail tahap')
        ->assertSee('Lihat detail Tahap 1')
        ->assertSee('Buka kalender')
        ->assertSee('Buka detail');
});

it('renders permission-derived Admin and Staff menus without privileged system actions', function () {
    $this->get('/ui/admin/role/admin')
        ->assertOk()
        ->assertSee('Dashboard Admin')
        ->assertSee('Orders &amp; Payments', false)
        ->assertSee('Question Bank')
        ->assertDontSee('System Health')
        ->assertDontSee('Settings');

    $this->get('/ui/admin/role/staff')
        ->assertOk()
        ->assertSee('Dashboard Staff')
        ->assertSee('Learning Content')
        ->assertSee('Question Reports')
        ->assertDontSee('Orders &amp; Payments', false)
        ->assertDontSee('Roles &amp; Permissions', false);
});

it('renders least-privilege Customer Service and Mentor workspaces', function () {
    $this->get('/ui/admin/role/customer-service')
        ->assertOk()
        ->assertSee('Dashboard Customer Service')
        ->assertSee('Member Lookup')
        ->assertSee('Support Tickets')
        ->assertDontSee('Question Bank')
        ->assertDontSee('Roles &amp; Permissions', false);

    $this->get('/ui/admin/role/mentor')
        ->assertOk()
        ->assertSee('Dashboard Mentor')
        ->assertSee('My Schedule')
        ->assertSee('Assigned Cohorts')
        ->assertDontSee('Orders &amp; Payments', false)
        ->assertDontSee('Users');
});

it('keeps the backoffice drawer and all primary actions touch accessible', function () {
    $response = $this->get('/ui/admin/role/staff');

    $response->assertOk()
        ->assertSee('id="admin-navigation"', false)
        ->assertSee('min-h-11', false)
        ->assertSee('Lewati ke konten');
});
