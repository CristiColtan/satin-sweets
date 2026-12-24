<?php

namespace App\Http\Controllers;

use App\Services\CartPricing;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function quote(Request $request, CartPricing $pricing)
    {
        $data = $request->validate(CartPricing::itemRules());

        return $pricing->present($pricing->quote($data['items'], $data['coupon_code'] ?? null));
    }
}
