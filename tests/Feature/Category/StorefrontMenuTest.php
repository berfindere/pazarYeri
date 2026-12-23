<?php

use App\Models\Category;

test('mega menü kategorileri veritabanından sırayla gelir', function () {
    $second = Category::factory()->create(['name' => 'Giyim', 'sort' => 2]);
    $first = Category::factory()->create(['name' => 'Elektronik', 'sort' => 1]);
    $child = Category::factory()->create(['name' => 'Telefon', 'parent_id' => $first->id]);

    $this->get('/')
        ->assertOk()
        ->assertSeeInOrder(['id="mega-menu"', 'Elektronik', 'Telefon', 'Giyim'], false)
        ->assertSee(route('categories.show', $child));

    $second->update(['name' => 'Moda']);

    $this->get('/')->assertSee('Moda')->assertDontSee('Giyim');
});

test('kategori sayfası slug ile açılır', function () {
    $category = Category::factory()->create(['slug' => 'ev-ve-yasam']);

    $this->get('/kategori/ev-ve-yasam')->assertOk()->assertSee($category->name);
    $this->get('/kategori/olmayan')->assertNotFound()->assertSee('Sayfa bulunamadı');
});

test('var olmayan adres Türkçe 404 sayfası gösterir', function () {
    $this->get('/boyle-bir-sayfa-yok')->assertNotFound()->assertSee('Sayfa bulunamadı');
});

test('arama ve sepet sayfaları ziyaretçiye açıktır', function () {
    $this->get('/arama?q=telefon')->assertOk();
    $this->get('/sepet')->assertOk();
});
