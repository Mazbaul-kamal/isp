<?php

it('uses Bangla by default', function () {
    $this->get('/login')->assertOk()->assertSee('lang="bn"', false)->assertSee('আবার স্বাগতম');
});

it('switches language for guests and saves it for users', function () {
    $this->post(route('locale.update', 'en'))->assertRedirect();
    $this->get('/login')->assertSee('lang="en"', false)->assertSee('Welcome back');

    $user = userWithRole();
    $this->actingAs($user)->post(route('locale.update', 'bn'));
    expect($user->fresh()->locale)->toBe('bn');
});

it('rejects unsupported locales', function () {
    $this->post('/locale/fr')->assertNotFound();
});

it('saves the theme per user', function () {
    $user = userWithRole();

    $this->actingAs($user)->postJson(route('theme.update'), ['theme' => 'dark'])->assertJson(['theme' => 'dark']);
    expect($user->fresh()->theme)->toBe('dark');

    $this->actingAs($user->fresh())->get(route('dashboard'))->assertSee('data-bs-theme="dark"', false);
});

it('shows bilingual page titles in Bangla', function () {
    app()->setLocale('bn');
    expect(bi('Dashboard'))->toBe('ড্যাশবোর্ড · Dashboard');

    app()->setLocale('en');
    expect(bi('Dashboard'))->toBe('Dashboard');
});

it('shows Bangla validation messages', function () {
    $this->from('/login')->post('/login', ['login' => '', 'password' => ''])
        ->assertSessionHasErrors(['login' => 'ইমেইল বা মোবাইল নম্বর ঘরটি পূরণ করুন।']);
});
