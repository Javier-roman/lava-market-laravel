<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * LAVA_ADMIN_PRODUCT_CONTROLLER
 *
 * CRUD completo de productos desde el panel GOD_MODE.
 * Protegido por middleware 'auth' + 'admin'.
 */
class ProductController extends Controller
{
    public function index(): \Illuminate\View\View
    {
        $products = Product::latest()->paginate(20);
        return view('admin.products.index', compact('products'));
    }

    public function create(): \Illuminate\View\View
    {
        $categories = Category::orderBy('name')->get();
        return view('admin.products.form', ['product' => null, 'categories' => $categories]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'            => ['required', 'string', 'max:255'],
            'slug'            => ['nullable', 'string', 'max:255', 'unique:products,slug'],
            'canvas_title'    => ['required', 'string', 'max:255'],
            'canvas_subtitle' => ['nullable', 'string', 'max:255'],
            'body'            => ['required', 'string'],
            'price'           => ['required', 'numeric', 'min:0'],
            'docker_image'    => ['required', 'string', 'max:255'],
            'image_path'      => ['nullable', 'string', 'max:255'],
        ]);

        // Si el slug viene en el request ya pasó la validación de unicidad; si no, auto-generarlo
        if (empty($validated['slug'])) {
            $base = Str::slug($validated['name']);
            $slug = $base;
            $i    = 1;
            while (Product::where('slug', $slug)->exists()) {
                $slug = $base . '-' . $i++;
            }
            $validated['slug'] = $slug;
        }

        $product = Product::create($validated);

        ActivityLogService::logRequest($request, Auth::id(), 'admin_product_created',
            "Producto '{$product->name}' creado por admin #" . Auth::id());

        return redirect()->route('admin.products.index')
            ->with('success', "PRODUCT_INDEXED: {$validated['name']}");
    }

    public function edit(Product $product): \Illuminate\View\View
    {
        $categories = Category::orderBy('name')->get();
        return view('admin.products.form', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'name'            => ['required', 'string', 'max:255'],
            'slug'            => ['nullable', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($product->id)],
            'canvas_title'    => ['required', 'string', 'max:255'],
            'canvas_subtitle' => ['nullable', 'string', 'max:255'],
            'body'            => ['required', 'string'],
            'price'           => ['required', 'numeric', 'min:0'],
            'docker_image'    => ['required', 'string', 'max:255'],
            'image_path'      => ['nullable', 'string', 'max:255'],
        ]);

        // Si no se envía slug, no lo sobreescribir
        if (empty($validated['slug'])) {
            unset($validated['slug']);
        }

        $product->update($validated);

        ActivityLogService::logRequest($request, Auth::id(), 'admin_product_updated',
            "Producto '{$product->name}' actualizado por admin #" . Auth::id());

        return redirect()->route('admin.products.index')
            ->with('success', "PRODUCT_UPDATED: {$product->name}");
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $name = $product->name;
        $product->delete();

        ActivityLogService::logRequest($request, Auth::id(), 'admin_product_deleted',
            "Producto '{$name}' eliminado por admin #" . Auth::id());

        return redirect()->route('admin.products.index')
            ->with('success', "PRODUCT_TERMINATED: {$name}");
    }
}
