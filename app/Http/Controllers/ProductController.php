<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;

class ProductController extends Controller
{
    /**
     * Muestra el Marketplace de Assets (Nodos de Lava)
     */
    public function index()
    {
        // 1. Recuperamos todos los productos de la base de datos
        $products = Product::all();

        // 2. Obtenemos los IDs de los productos que ya tiene el usuario
        // para que el JS (nexus-ui.js) los filtre y no los dibuje
        $ownedIds = Auth::check()
            ? Auth::user()->licenses()->where('status', 'active')->pluck('product_id')->toArray()
            : [];

        // Importante: Verifica que tu vista se llame 'products.index' o 'market.index'
        return view('products.index', compact('products', 'ownedIds'));
    }

    /**
     * Muestra la Terminal de Módulos Adquiridos (Inventario Personal)
     * Esta es la lógica que faltaba para la nueva ruta /my-modules
     */
    public function myModules()
    {
        $user = Auth::user();

        // Obtenemos los productos comprados (relación órdenes -> productos)
        // Usamos 'with' para que la carga sea instantánea y eficiente
        $ownedProducts = $user->licenses()
            ->where('status', 'active')
            ->with('product')
            ->get()
            ->pluck('product');

        return view('modules.owned', compact('ownedProducts'));
    }

    /**
     * Pantalla de éxito tras el pago con Stripe
     */
    public function success(Request $request)
    {
        // Buscamos el producto comprado
        $product = Product::find($request->product_id);

        if (!$product) {
            return redirect()->route('products.index');
        }

        return view('payment.success', [
            'clear_cart' => true,
            'product' => $product
        ]);
    }
}