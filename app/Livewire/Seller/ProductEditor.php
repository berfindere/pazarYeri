<?php

namespace App\Livewire\Seller;

use App\Actions\Product\SaveProduct;
use App\Livewire\Forms\ProductForm;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Seller;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class ProductEditor extends Component
{
    use WithFileUploads;

    private const MAX_IMAGES = 8;

    #[Locked]
    public ?Product $product = null;

    public ProductForm $form;

    /** @var array<int, UploadedFile> */
    public array $images = [];

    public function mount(?Product $product = null): void
    {
        $this->product = $product?->exists ? $product : null;
        $this->authorizeProduct();

        $this->product === null
            ? $this->form->addVariant()
            : $this->form->setProduct($this->product);
    }

    public function updatedImages(): void
    {
        $this->validateImages();
    }

    public function removeUpload(int $index): void
    {
        unset($this->images[$index]);
        $this->images = array_values($this->images);
    }

    public function deleteImage(int $mediaId): void
    {
        $this->authorizeProduct();

        $this->product?->media()->whereKey($mediaId)->first()?->delete();
        $this->product?->unsetRelation('media');
    }

    public function addVariant(): void
    {
        $this->form->addVariant();
    }

    public function removeVariant(int $index): void
    {
        $this->form->removeVariant($index);
    }

    public function save(SaveProduct $saveProduct): void
    {
        $this->authorizeProduct();
        $this->validateImages();

        /** @var Seller $seller */
        $seller = Auth::user()->seller()->firstOrFail();
        $product = $this->form->save($seller, $this->product, $this->images, $saveProduct);

        Flux::toast(variant: 'success', text: "\"{$product->name}\" kaydedildi.");

        $this->redirectRoute('seller.products', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.seller.product-editor', [
            'categories' => Category::query()->roots()->with('children')->get(),
            'brands' => Brand::query()->orderBy('name')->get(),
        ])->title($this->product === null ? 'Yeni ürün' : 'Ürünü düzenle');
    }

    private function authorizeProduct(): void
    {
        $this->product === null
            ? $this->authorize('create', Product::class)
            : $this->authorize('update', $this->product);
    }

    private function validateImages(): void
    {
        $remaining = self::MAX_IMAGES - ($this->product?->getMedia('images')->count() ?? 0);

        $this->validate([
            'images' => ['array', "max:{$remaining}"],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=6000,max_height=6000'],
        ], [
            'images.max' => 'Bir ürüne en fazla '.self::MAX_IMAGES.' görsel eklenebilir.',
        ], [
            'images.*' => 'Görsel',
        ]);
    }
}
