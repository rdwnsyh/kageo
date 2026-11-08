<?php

namespace App\Helpers;

use App\Models\DataKoleksi;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;

class CartManagement
{

    //add item to cart 
    static public function addItemToCart($koleksi_id)
    {
        $cart_items = self::getCartItemsFromCookie();
        //dd($cart_items);
        $existing_item = null;

        foreach ($cart_items as $key => $item) {
            if ($item['koleksi_id'] == $koleksi_id) {
                $existing_item = $key;
                break;
            }
        }
        //dd($item);
        if ($existing_item !== null) {
            $cart_items[$existing_item]['jumlah'] = 1;
            //$cart_items[$existing_item]['quantity']++;
            //$cart_items[$existing_item]['total_amount'] = $cart_items[$existing_item]['quantity'] * $cart_items[$existing_item]['unit_amount'];
        } else {
            $koleksi = DataKoleksi::where('id', $koleksi_id)->first(['id', 'nama_koleksi', 'gambar']);
            //dd($koleksi);
            $gambarKoleksi = !empty($koleksi->gambar) && is_array($koleksi->gambar) ? array_filter($koleksi->gambar) : [];
            $image = !empty($gambarKoleksi) ? reset($gambarKoleksi) : 'default.jpg'; // Gambar default jika tidak ada
            if ($koleksi) {
                $cart_items[] = [
                    'koleksi_id' => $koleksi_id,
                    'nama_koleksi' => $koleksi->nama_koleksi,
                    'gambar' => $image,
                    'jumlah' => 1
                    //'unit_amount' => $koleksi->price,
                    //'total_amount' => $koleksi->price
                ];
            }
        }
        //dd($cart_items);
        self::addCartItemsToCookie($cart_items);
        return count($cart_items);
    }

    //add item to cart with qty
    static public function addItemToCartWithQty($koleksi_id, $qty = 1)
    {
        $cart_items = self::getCartItemsFromCookie();
        //dd($cart_items);
        $existing_item = null;

        foreach ($cart_items as $key => $item) {
            if ($item['koleksi_id'] == $koleksi_id) {
                $existing_item = $key;
                break;
            }
        }
        //dd($item);
        if ($existing_item !== null) {
            // disesuaikan menjadi += awalnya =;
            $cart_items[$existing_item]['jumlah'] = $qty;
            //$cart_items[$existing_item]['total_amount'] = $cart_items[$existing_item]['quantity'] * $cart_items[$existing_item]['unit_amount'];
        } else {
            $koleksi = DataKoleksi::where('id', $koleksi_id)->first(['id', 'nama_koleksi', 'gambar']);
            //dd($koleksi);
            $gambarKoleksi = !empty($koleksi->gambar) && is_array($koleksi->gambar) ? array_filter($koleksi->gambar) : [];
            $image = !empty($gambarKoleksi) ? reset($gambarKoleksi) : 'default.jpg'; // Gambar default jika tidak ada
            if ($koleksi) {
                $cart_items[] = [
                    'koleksi_id' => $koleksi_id,
                    'nama_koleksi' => $koleksi->nama_koleksi,
                    'gambar' => $image,
                    'jumlah' => $qty
                    //'unit_amount' => $koleksi->price,
                    //'total_amount' => $koleksi->price
                ];
            }
        }
        //dd($cart_items);
        self::addCartItemsToCookie($cart_items);
        return count($cart_items);
    }

    //remove item from cart
    static public function removeCartItem($koleksi_id)
    {
        $cart_items = self::getCartItemsFromCookie();

        foreach ($cart_items as $key => $item) {
            if ($item['koleksi_id'] == $koleksi_id) {
                unset($cart_items[$key]);
            }
        }

        self::addCartItemsToCookie($cart_items);
        return $cart_items;
    }

    //add cart item to cookie
    static public function addCartItemsToCookie($cart_items)
    {
        session(['cart_items' => $cart_items]);
        Cookie::queue('cart_items', json_encode($cart_items), 60 * 24 * 30);
    }

    //clear cart item from cookie
    static public function clearCartItems()
    {
        session()->forget('cart_items');
        Cookie::queue(Cookie::forget('cart_items'));
    }

    //get all cart items from cookie
    static public function getCartItemsFromCookie()
    {
        $cart_items = session('cart_items');
        if (!is_array($cart_items) || empty($cart_items)) {
            $raw = Cookie::queued('cart_items') ? Cookie::queued('cart_items')->getValue() : Cookie::get('cart_items');
            $cart_items = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);
        }
        if (!is_array($cart_items)) {
            $cart_items = [];
        }

        return $cart_items;
    }

    //increment item quantitiy
    static public function incrementQuantityToCartItem($koleksi_id)
    {
        $cart_items = self::getCartItemsFromCookie();

        foreach ($cart_items as $key => $item) {
            if ($item['koleksi_id'] == $koleksi_id) {
                $cart_items[$key]['jumlah']++;
                //$cart_items[$key]['total_amount'] = $cart_items[$key]['quantity'] * $cart_items[$key]['unit_amount'];
            }
        }
        self::addCartItemsToCookie($cart_items);
        return $cart_items;
    }

    //decrement item quantity
    static public function decrementQuantityToCartItem($koleksi_id)
    {
        $cart_items = self::getCartItemsFromCookie();

        foreach ($cart_items as $key => $item) {
            if ($item['koleksi_id'] == $koleksi_id) {
                if ($cart_items[$key]['jumlah'] > 1) {
                    $cart_items[$key]['jumlah']--;
                    //$cart_items[$key]['total_amount'] = $cart_items[$key]['quantity'] * $cart_items[$key]['unit_amount'];
                }
            }
        }
        self::addCartItemsToCookie($cart_items);
        return $cart_items;
    }

    //calculate grand total
    static public function calculateGrandTotal($items)
    {
        //return array_sum(array_column($items, 'total_amount'));
        return array_sum(array_column($items, 'jumlah'));
    }
}
