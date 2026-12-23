<?php

namespace App\Livewire\Forms;

use App\Actions\Product\SaveProduct;
use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Seller;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

class ProductForm extends Form
{
    #[Locked]
    public ?int $id = null;

    public string $name = '';

    public string $category_id = '';

    public string $brand_id = '';

    public string $description = '';

    public bool $is_active = true;

    /** @var array<int, array<string, mixed>> */
    public array $variants = [];

    public function setProduct(Product $product): void
    {
        $this->id = $product->id;
        $this->name = $product->name;
        $this->category_id = (string) $product->category_id;
        $this->brand_id = (string) $product->brand_id;
        $this->description = (string) $product->description;
        $this->is_active = $product->status === ProductStatus::Active;
        $this->variants = $product->variants
            ->map(fn (ProductVariant $variant): array => array_map(strval(...), $variant->only(['id', 'color', 'size', 'price', 'discount_price', 'stock'])))
            ->all();
    }

    public function addVariant(): void
    {
        $this->variants[] = ['id' => '', 'color' => '', 'size' => '', 'price' => '', 'discount_price' => '', 'stock' => ''];
    }

    public function removeVariant(int $index): void
    {
        unset($this->variants[$index]);
        $this->variants = array_values($this->variants);
    }

    /**
     * @param  array<int, UploadedFile>  $images
     */
    public function save(Seller $seller, ?Product $product, array $images, SaveProduct $saveProduct): Product
    {
        $this->normalizeNumbers();
        $data = $this->validate();

        return $saveProduct->handle($seller, $product, [
            'name' => $data['name'],
            'category_id' => $data['category_id'],
            'brand_id' => $data['brand_id'] ?: null,
            'description' => $data['description'],
            'status' => $data['is_active'] ? ProductStatus::Active : ProductStatus::Passive,
        ], $data['variants'], $images);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', Rule::exists(Category::class, 'id')],
            'brand_id' => ['nullable', Rule::exists(Brand::class, 'id')],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['boolean'],
            'variants' => ['required', 'array', 'max:50', $this->distinctVariants()],
            // Başka bir ürünün varyantı gönderilemez.
            'variants.*.id' => ['nullable', Rule::exists(ProductVariant::class, 'id')->where('product_id', $this->id)],
            'variants.*.color' => ['nullable', 'string', 'max:50'],
            'variants.*.size' => ['nullable', 'string', 'max:50'],
            'variants.*.price' => ['required', 'numeric', 'decimal:0,2', 'between:0.01,99999999'],
            'variants.*.discount_price' => ['nullable', 'numeric', 'decimal:0,2', 'min:0.01', 'lt:variants.*.price'],
            'variants.*.stock' => ['required', 'integer', 'between:0,1000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'variants.required' => 'En az bir varyant ekleyin.',
            'variants.*.discount_price.lt' => 'İndirimli fiyat normal fiyattan düşük olmalıdır.',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'name' => 'Ürün adı',
            'category_id' => 'Kategori',
            'brand_id' => 'Marka',
            'description' => 'Açıklama',
            'variants.*.color' => 'Renk',
            'variants.*.size' => 'Beden',
            'variants.*.price' => 'Fiyat',
            'variants.*.discount_price' => 'İndirimli fiyat',
            'variants.*.stock' => 'Stok',
        ];
    }

    /**
     * "249,90" ve "07" gibi yazımlar da kabul edilir.
     */
    private function normalizeNumbers(): void
    {
        foreach ($this->variants as $index => $variant) {
            foreach (['price', 'discount_price'] as $field) {
                $this->variants[$index][$field] = str_replace(',', '.', trim((string) $variant[$field]));
            }

            $this->variants[$index]['stock'] = (string) preg_replace('/^0+(?=\d)/', '', trim((string) $variant['stock']));
        }
    }

    private function distinctVariants(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $keys = collect($this->variants)->map(fn (array $variant): string => Str::lower(trim((string) $variant['color']).'|'.trim((string) $variant['size'])));

            if ($keys->duplicates()->isNotEmpty()) {
                $fail('Aynı renk ve beden birden fazla kez eklenmiş.');
            }
        };
    }
}
