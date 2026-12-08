<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\ImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private ImageService $imageService) {}

    /**
     * Display a listing of products with eager loading, search, and filters.
     */
    public function index(Request $request): View
    {
        $query = Product::with('category');
        $search = trim((string) $request->input('search', ''));

        if ($search !== '') {
            $query->search($search);
        }

        if ($request->filled('category_id')) {
            $query->category($request->input('category_id'));
        }

        if ($request->filled('stock_status')) {
            $query->stockStatus($request->input('stock_status'));
        }

        if ($request->has('is_active') && $request->input('is_active') !== '' && $request->input('is_active') !== null) {
            $query->active($request->input('is_active'));
        }

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $query->orderByRaw(
                'CASE WHEN LOWER(name) = ? THEN 0 WHEN LOWER(name) LIKE ? THEN 1 WHEN LOWER(name) LIKE ? THEN 2 ELSE 3 END',
                [$needle, $needle.'%', '%'.$needle.'%']
            );
        }

        $products = $query->orderBy('name', 'asc')
            ->paginate(12)
            ->withQueryString();

        if ($request->ajax()) {
            return view('products.partials.product-list', compact('products'));
        }

        $categories = Category::orderBy('name', 'asc')->get();
        $totalProductsCount = Product::count();
        $lowStockCount = Product::where('stock', '<=', 10)->count();

        return view('products.index', compact('products', 'categories', 'totalProductsCount', 'lowStockCount'));
    }

    /**
     * Show the form for creating a new product.
     */
    public function create(): View
    {
        $categories = Category::orderBy('name', 'asc')->get();

        return view('products.create', compact('categories'));
    }

    /**
     * Show the form for editing the specified product.
     */
    public function edit(Product $product): View
    {
        $categories = Category::orderBy('name', 'asc')->get();

        return view('products.edit', compact('product', 'categories'));
    }

    /**
     * Store a newly created product in storage.
     */
    public function store(StoreProductRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $disk = config('filesystems.product_disk', 'public');

        if ($request->hasFile('image')) {
            $validated['image'] = $this->imageService->storeAsWebp($request->file('image'), 'products', $disk);
        }

        $validated['is_active'] = $request->boolean('is_active', true);

        Product::create($validated);

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk baru berhasil ditambahkan.');
    }

    /**
     * Update the specified product in storage.
     */
    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();
        $disk = config('filesystems.product_disk', 'public');

        if ($request->hasFile('image')) {
            if ($product->image && Storage::disk($disk)->exists($product->image)) {
                Storage::disk($disk)->delete($product->image);
            }
            $validated['image'] = $this->imageService->storeAsWebp($request->file('image'), 'products', $disk);
        }

        $validated['is_active'] = $request->boolean('is_active', true);

        $product->update($validated);

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk berhasil diperbarui.');
    }

    /**
     * Remove the specified product from storage.
     */
    public function destroy(Request $request, Product $product): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin() ?? false, 403);

        $hasHistory = $product->saleDetails()->exists()
            || $product->restockDetails()->exists()
            || $product->stockMovements()->exists();

        $productName = $product->name;

        if ($hasHistory) {
            $product->delete();

            return redirect()
                ->route('products.index')
                ->with('success', "Produk '{$productName}' berhasil dihapus dari daftar aktif.");
        }

        $disk = config('filesystems.product_disk', 'public');

        if ($product->image && Storage::disk($disk)->exists($product->image)) {
            Storage::disk($disk)->delete($product->image);
        }

        $product->forceDelete();

        return redirect()
            ->route('products.index')
            ->with('success', "Produk '{$productName}' berhasil dihapus.");
    }
}
