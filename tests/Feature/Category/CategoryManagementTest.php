<?php

use App\Livewire\Admin\Categories;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('admin kategori ekler ve adres addan oluşturulur', function () {
    $parent = Category::factory()->create();

    Livewire::test(Categories::class)
        ->call('create', $parent->id)
        ->set('form.name', 'Çocuk Giyim')
        ->set('form.commission_rate', '12.5')
        ->call('save')
        ->assertHasNoErrors();

    $category = Category::query()->where('slug', 'cocuk-giyim')->sole();

    expect($category->parent_id)->toBe($parent->id)
        ->and($category->commission_rate)->toBe('12.50');
});

test('admin kategoriyi düzenler', function () {
    $category = Category::factory()->create();

    Livewire::test(Categories::class)
        ->call('edit', $category->id)
        ->assertSet('form.name', $category->name)
        ->set('form.name', 'Yeni Ad')
        ->call('save')
        ->assertHasNoErrors();

    expect($category->refresh()->name)->toBe('Yeni Ad')
        ->and(Category::count())->toBe(1);
});

test('form hataları Türkçe görünür', function () {
    $existing = Category::factory()->create();

    Livewire::test(Categories::class)
        ->call('create')
        ->set('form.slug', $existing->slug)
        ->set('form.commission_rate', '150')
        ->call('save')
        ->assertSee('Ad alanı zorunludur.')
        ->assertSee('Bu Adres (slug) zaten kullanılıyor.')
        ->assertSee('Komisyon oranı alanı 0 ile 100 arasında olmalıdır.');
});

test('kategori ağacı iki seviyeyi aşamaz', function () {
    $root = Category::factory()->create();
    $child = Category::factory()->create(['parent_id' => $root->id]);
    $other = Category::factory()->create();

    // Alt kategorinin altına ekleme
    Livewire::test(Categories::class)
        ->call('create', $child->id)->set('form.name', 'Üçüncü seviye')->call('save')
        ->assertHasErrors('form.parent_id');

    // Kendisini üst kategori seçme ve alt kategorisi olan kategoriyi taşıma
    foreach ([$root->id, $other->id] as $parentId) {
        Livewire::test(Categories::class)
            ->call('edit', $root->id)->set('form.parent_id', (string) $parentId)->call('save')
            ->assertHasErrors('form.parent_id');
    }
});

test('boş kategori silinir', function () {
    $category = Category::factory()->create();

    Livewire::test(Categories::class)->call('delete', $category->id)->assertHasNoErrors();

    expect($category->fresh())->toBeNull();
});

test('ürünü veya alt kategorisi olan kategori silinemez', function () {
    $product = Product::factory()->create();
    $product->delete();
    $parent = Category::factory()->create();
    Category::factory()->create(['parent_id' => $parent->id]);

    foreach ([$product->category_id, $parent->id] as $id) {
        Livewire::test(Categories::class)->call('delete', $id)->assertHasErrors('delete');

        expect(Category::query()->find($id))->not->toBeNull();
    }
});

test('admin olmayan kullanıcı kategori ekranını kullanamaz', function () {
    $this->actingAs(User::factory()->customer()->create());

    Livewire::test(Categories::class)->assertForbidden();
});
