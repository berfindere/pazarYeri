<?php

use App\Livewire\Account\Addresses;
use App\Models\Address;
use App\Models\User;
use App\Support\TurkeyLocations;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->customer()->create();
    $this->actingAs($this->user);
});

function fillAddress(array $overrides = []): array
{
    return collect(['title' => 'Ev', 'city' => 'İzmir', 'district' => 'Bornova', 'full_address' => 'Örnek Mah. 1. Sok. No: 2', ...$overrides])
        ->mapWithKeys(fn ($value, $key) => ["form.{$key}" => $value])->all();
}

test('il listesi 81 ildir', function () {
    expect(TurkeyLocations::cities())->toHaveCount(81)
        ->and(TurkeyLocations::districts('İstanbul'))->toHaveCount(39);
});

test('ilk adres varsayılan olur, varsayılan adres tektir', function () {
    Livewire::test(Addresses::class)->set(fillAddress())->call('save')->assertHasNoErrors();
    expect($this->user->addresses()->sole()->is_default)->toBeTrue();

    Livewire::test(Addresses::class)->set(fillAddress(['title' => 'İş', 'is_default' => true]))->call('save')->assertHasNoErrors();
    expect($this->user->addresses()->where('is_default', true)->pluck('title')->all())->toBe(['İş']);
});

test('ilçe seçilen ile ait olmalıdır', function () {
    Livewire::test(Addresses::class)->set(fillAddress(['district' => 'Kadıköy']))->call('save')->assertHasErrors('form.district');
});

test('il değişince ilçe seçimi sıfırlanır', function () {
    Livewire::test(Addresses::class)->set(fillAddress())->set('form.city', 'Ankara')->assertSet('form.district', '');
});

test('varsayılan adres silinince başka adres varsayılan olur', function () {
    $default = Address::factory()->for($this->user)->default()->create();
    $other = Address::factory()->for($this->user)->create();

    Livewire::test(Addresses::class)->call('delete', $default->id);

    expect($other->refresh()->is_default)->toBeTrue();
});

test('başkasının adresi düzenlenemez ve silinemez', function () {
    $other = Address::factory()->create();

    Livewire::test(Addresses::class)->call('edit', $other->id)->assertForbidden();
    Livewire::test(Addresses::class)->call('delete', $other->id)->assertForbidden();
    Livewire::test(Addresses::class)->call('makeDefault', $other->id)->assertForbidden();
});
