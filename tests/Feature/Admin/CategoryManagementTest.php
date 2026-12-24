<?php

use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('admin kategori ekler ve adres addan oluşur', function () {
    $parent = Category::factory()->create();

    Livewire::test(ManageCategories::class)
        ->mountAction('create')
        ->fillForm(['name' => 'Çocuk Giyim', 'parent_id' => $parent->id, 'commission_rate' => 12.5, 'sort' => 1])
        ->callMountedAction()
        ->assertHasNoFormErrors();

    expect(Category::query()->where('slug', 'cocuk-giyim')->sole())->parent_id->toBe($parent->id)->commission_rate->toBe('12.50');
});

test('form hataları Türkçe görünür', function () {
    $existing = Category::factory()->create();

    $page = Livewire::test(ManageCategories::class)
        ->callAction('create', ['name' => '', 'slug' => $existing->slug, 'commission_rate' => 150])
        ->assertHasFormErrors(['name' => 'required', 'slug' => 'unique', 'commission_rate' => 'max']);

    expect(implode(' ', $page->errors()->all()))->toContain('zorunludur');
});

test('kategori ağacı iki seviyeyi aşamaz', function () {
    $root = Category::factory()->create();
    $child = Category::factory()->create(['parent_id' => $root->id]);

    Livewire::test(ManageCategories::class)
        ->callAction('create', ['name' => 'Üçüncü seviye', 'slug' => 'ucuncu', 'parent_id' => $child->id])
        ->assertHasFormErrors(['parent_id']);

    // Alt kategorisi olan kategori başka bir kategorinin altına taşınamaz
    Livewire::test(ManageCategories::class)->callTableAction('edit', $root, ['parent_id' => Category::factory()->create()->id]);
    expect($root->refresh()->parent_id)->toBeNull();
});

test('ürünü veya alt kategorisi olan kategori silinemez, boş kategori silinir', function () {
    $product = Product::factory()->create();
    $parent = Category::factory()->create();
    Category::factory()->create(['parent_id' => $parent->id]);
    $empty = Category::factory()->create();

    Livewire::test(ManageCategories::class)->callTableAction('delete', $product->category)->assertNotified();
    Livewire::test(ManageCategories::class)->callTableAction('delete', $parent);
    Livewire::test(ManageCategories::class)->callTableAction('delete', $empty);

    expect($product->category->fresh())->not->toBeNull()
        ->and($parent->fresh())->not->toBeNull()
        ->and($empty->fresh())->toBeNull();
});
