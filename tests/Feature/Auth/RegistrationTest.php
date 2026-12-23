<?php

use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();

    expect(auth()->user()->getRoleNames()->all())->toBe(['customer']);
});

test('kayıt formu hataları Türkçe görünür', function () {
    $this->post(route('register.store'), ['email' => 'gecersiz'])->assertSessionHasErrors([
        'name' => 'Ad alanı zorunludur.',
        'email' => 'E-posta alanı geçerli bir e-posta adresi olmalıdır.',
        'password' => 'Şifre alanı zorunludur.',
    ]);
});
