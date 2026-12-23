<?php

namespace App\Actions\Category;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Validation\ValidationException;

class DeleteCategory
{
    /**
     * @throws ValidationException alt kategorisi veya ürünü varsa
     */
    public function handle(Category $category): void
    {
        if ($category->children()->exists()) {
            throw ValidationException::withMessages([
                'delete' => "\"{$category->name}\" silinemez: önce alt kategorilerini silin veya taşıyın.",
            ]);
        }

        // Silinmiş ürünler de eski siparişler için saklandığından kategorilerini korur.
        if (Product::withTrashed()->whereBelongsTo($category)->exists()) {
            throw ValidationException::withMessages([
                'delete' => "\"{$category->name}\" silinemez: bu kategoriye bağlı ürünler var.",
            ]);
        }

        $category->delete();
    }
}
