<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;

class ProductController extends Controller
{
    public function index(): Collection
    {
        return Product::query()->latest()->get();
    }

    public function show(int $id): Product
    {
        return Product::findOrFail($id);
    }
}
