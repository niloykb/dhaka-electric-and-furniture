<?php

namespace App\Http\Controllers;

use App\Models\Sale;

class SaleSlipController extends Controller
{
    // Route model binding applies the "own shop" scope, so other shops' sales return 404.
    public function __invoke(Sale $sale)
    {
        abort_unless(auth()->user()->can('view', $sale), 403);

        return view('sales.slip', ['sale' => $sale->load('items.product', 'shop', 'seller', 'customer', 'emiPlan', 'installments', 'coupon')]);
    }
}
