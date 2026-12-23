<?php

namespace App\Livewire\Forms;

use App\Models\Category;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

class CategoryForm extends Form
{
    #[Locked]
    public ?int $id = null;

    public string $name = '';

    public string $slug = '';

    public string $parent_id = '';

    public string $commission_rate = '10';

    public string $sort = '0';

    public function setCategory(Category $category): void
    {
        $this->id = $category->id;
        $this->name = $category->name;
        $this->slug = $category->slug;
        $this->parent_id = (string) $category->parent_id;
        $this->commission_rate = (string) $category->commission_rate;
        $this->sort = (string) $category->sort;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash:ascii', 'lowercase', Rule::unique(Category::class)->ignore($this->id)],
            'parent_id' => ['nullable', $this->validParent()],
            'commission_rate' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
            'sort' => ['required', 'integer', 'between:0,10000'],
        ];
    }

    public function save(): Category
    {
        // Adres boş bırakılırsa kategori adından üretilir.
        $this->slug = $this->slug === '' ? Str::slug($this->name) : $this->slug;

        $data = $this->validate();
        $data['parent_id'] = $data['parent_id'] ?: null;

        return Category::query()->updateOrCreate(['id' => $this->id], $data);
    }

    /**
     * Kategori ağacı iki seviyelidir: ana kategori ve alt kategori.
     */
    private function validParent(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $parent = Category::query()->whereKey($value)->first();

            if ($parent === null || $parent->parent_id !== null || $parent->id === $this->id) {
                $fail('Üst kategori olarak yalnızca başka bir ana kategori seçilebilir.');

                return;
            }

            if ($this->id !== null && Category::query()->where('parent_id', $this->id)->exists()) {
                $fail('Alt kategorileri olan bir kategori başka bir kategorinin altına taşınamaz.');
            }
        };
    }
}
