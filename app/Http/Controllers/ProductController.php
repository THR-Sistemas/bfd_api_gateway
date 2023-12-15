<?php

namespace App\Http\Controllers;

use App\Helpers\Helpers;

class ProductController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    public function home () {
        return view('orders');
    }


    public function index () {
        $products = Helpers::getProducts();

        return $products;
    }
}
