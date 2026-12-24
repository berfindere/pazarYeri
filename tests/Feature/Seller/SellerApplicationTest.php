<?php

use App\Enums\SellerStatus;
use App\Filament\Resources\Sellers\Pages\ManageSellers;
use App\Livewire\Account\SellerApplication;
use App\Livewire\Settings\DeleteUserForm;
use App\Models\Seller;
use App\Models\User;
use App\Notifications\SellerApplicationReviewed;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

const VALID_IBAN = 'TR33 0006 1005 1978 6457 8413 26';

test('müşteri başvurur, admin onaylayınca satıcı paneli açılır ve e-posta gider', function () {
    Notification::fake();
    $user = User::factory()->customer()->create();
    Seller::factory()->create(['slug' => 'ornek-magaza']);

    Livewire::actingAs($user)->test(SellerApplication::class)
        ->set(['store_name' => 'Örnek Mağaza', 'tax_number' => '1234567890', 'iban' => VALID_IBAN])
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSee('Başvurunuz inceleniyor');

    $seller = $user->seller()->sole();
    expect($seller->status)->toBe(SellerStatus::Pending)
        ->and($seller->slug)->toBe('ornek-magaza-2')
        ->and($seller->iban)->toBe('TR330006100519786457841326');

    $this->actingAs($user)->get('/satici')->assertForbidden();

    Livewire::actingAs(User::factory()->admin()->create())->test(ManageSellers::class)->callTableAction('approve', $seller);
    Notification::assertSentTo($user, SellerApplicationReviewed::class);

    $this->actingAs($user->fresh())->get('/satici')->assertOk();
});

test('geçersiz IBAN ve vergi numarası reddedilir', function (string $iban, string $taxNumber, string $field) {
    Livewire::actingAs(User::factory()->customer()->create())->test(SellerApplication::class)
        ->set(['store_name' => 'Mağaza', 'tax_number' => $taxNumber, 'iban' => $iban])
        ->call('submit')
        ->assertHasErrors($field);
})->with([
    'hatalı kontrol basamağı' => ['TR34 0006 1005 1978 6457 8413 26', '1234567890', 'iban'],
    'kısa IBAN' => ['TR33', '1234567890', 'iban'],
    'kısa vergi no' => [VALID_IBAN, '123', 'tax_number'],
]);

test('bekleyen veya onaylı satıcı yeniden başvuramaz, reddedilen başvurabilir', function () {
    $submit = fn (Seller $seller) => Livewire::actingAs($seller->user)->test(SellerApplication::class)
        ->set(['store_name' => 'Yeni Ad', 'iban' => VALID_IBAN, 'tax_number' => '1234567890'])
        ->call('submit');

    $submit(Seller::factory()->create())->assertForbidden();
    $submit(Seller::factory()->pending()->create())->assertForbidden();

    $rejected = Seller::factory()->rejected()->create();
    $submit($rejected)->assertHasNoErrors();
    expect($rejected->refresh()->status)->toBe(SellerStatus::Pending);
});

test('admin olmayan satıcı onaylayamaz', function () {
    Livewire::actingAs(Seller::factory()->create()->user)->test(ManageSellers::class)->assertForbidden();
});

test('mağazası olan kullanıcı hesabını silemez', function () {
    $user = Seller::factory()->create()->user;

    Livewire::actingAs($user)->test(DeleteUserForm::class)
        ->set('password', 'password')->call('deleteUser')
        ->assertHasErrors('password');

    expect($user->fresh())->not->toBeNull();
});
