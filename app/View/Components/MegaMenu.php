<?php

namespace App\View\Components;

use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class MegaMenu extends Component
{
    public function render(): View
    {
        return view('components.mega-menu', [
            'categories' => Category::query()->roots()->with('children')->get(),
        ]);
    }
}
