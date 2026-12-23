<?php

namespace App\Livewire\Admin;

use App\Actions\Category\DeleteCategory;
use App\Livewire\Forms\CategoryForm;
use App\Models\Category;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Kategoriler')]
class Categories extends Component
{
    public CategoryForm $form;

    public function mount(): void
    {
        $this->authorize('viewAny', Category::class);
    }

    public function create(?int $parentId = null): void
    {
        $this->authorize('create', Category::class);

        $this->resetForm();
        $this->form->parent_id = (string) $parentId;

        Flux::modal('category-form')->show();
    }

    public function edit(Category $category): void
    {
        $this->authorize('update', $category);

        $this->resetForm();
        $this->form->setCategory($category);

        Flux::modal('category-form')->show();
    }

    public function save(): void
    {
        $this->form->id === null
            ? $this->authorize('create', Category::class)
            : $this->authorize('update', Category::query()->findOrFail($this->form->id));

        $category = $this->form->save();

        $this->resetForm();
        unset($this->categories);

        Flux::modal('category-form')->close();
        Flux::toast(variant: 'success', text: "\"{$category->name}\" kaydedildi.");
    }

    public function delete(Category $category, DeleteCategory $deleteCategory): void
    {
        $this->authorize('delete', $category);

        $this->resetErrorBag();
        $deleteCategory->handle($category);
        unset($this->categories);

        Flux::toast(variant: 'success', text: "\"{$category->name}\" silindi.");
    }

    /**
     * Ana kategoriler, alt kategorileriyle birlikte.
     *
     * @return Collection<int, Category>
     */
    #[Computed]
    public function categories(): Collection
    {
        return Category::query()->roots()
            ->withCount('products')
            ->with(['children' => fn ($query) => $query->withCount('products')])
            ->get();
    }

    private function resetForm(): void
    {
        $this->form->reset();
        $this->resetErrorBag();
    }
}
