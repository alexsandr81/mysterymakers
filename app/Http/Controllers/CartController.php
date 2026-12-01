<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Cart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Cart $cart)
    {
        return view('cart.index', [
            'items' => $cart->items(),
            'total' => $cart->total(),
        ]);
    }

    public function add(Request $request, Cart $cart, Product $product)
    {
        abort_unless($product->is_active && $product->purchasable, 404);
        $cart->add($product, max(1, (int) $request->input('quantity', 1)));

        return back()->with('status', __('shop.added_to_cart'));
    }

    public function update(Request $request, Cart $cart, Product $product)
    {
        $qty = (int) $request->input('quantity', 1);
        // Менять количество можно только у товара, который уже лежит в корзине (или который можно купить):
        // иначе через PATCH в корзину попадали товары без цены и не в наличии
        abort_unless($qty < 1 || array_key_exists($product->id, $cart->raw()) || ($product->is_active && $product->purchasable), 404);
        $cart->set($product, $qty);

        return back();
    }

    public function remove(Cart $cart, int $productId)
    {
        $cart->remove($productId);

        return back();
    }
}
