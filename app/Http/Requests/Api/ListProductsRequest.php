<?php

namespace App\Http\Requests\Api;

use App\Enums\ProductSort;
use App\Support\ProductFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListProductsRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'color' => ['nullable', 'string', 'max:50'],
            'size' => ['nullable', 'string', 'max:50'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'sort' => ['nullable', Rule::enum(ProductSort::class)],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ];
    }

    public function filters(): ProductFilters
    {
        return new ProductFilters(
            category: $this->string('category')->toString(),
            brand: $this->string('brand')->toString(),
            min: $this->string('min_price')->toString(),
            max: $this->string('max_price')->toString(),
            color: $this->string('color')->toString(),
            size: $this->string('size')->toString(),
            rating: $this->string('rating')->toString(),
        );
    }

    public function sort(): ProductSort
    {
        return $this->enum('sort', ProductSort::class) ?? ProductSort::Newest;
    }
}
