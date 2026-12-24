<?php

namespace App\View\Components;

use App\Services\StorefrontCache;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class MegaMenu extends Component
{
    public function __construct(private readonly StorefrontCache $cache) {}

    public function render(): View
    {
        return view('components.mega-menu', [
            'categories' => $this->cache->categoryTree(),
        ]);
    }
}
