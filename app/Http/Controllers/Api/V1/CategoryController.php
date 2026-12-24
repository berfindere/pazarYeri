<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Services\StorefrontCache;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    public function index(StorefrontCache $cache): AnonymousResourceCollection
    {
        return CategoryResource::collection($cache->categoryTree());
    }
}
