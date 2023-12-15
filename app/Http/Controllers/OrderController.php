<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Model\ZMDENTRADAML;
use App\Helpers\Helpers;
use App\Model\TPRODUTO;

class OrderController extends Controller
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
        $orders = Helpers::searchOrders(5, 0);

        return $orders;
    }

    public function show ($id) {
        $order = Helpers::getOrderById($id);

        //$orderbilling = Helpers::getBillingInfo($id);
        //$buyer = Helpers::getUserById($order['buyer']['id']);
        $shipping = Helpers::getShipping($order['shipping']['id']);

        echo '<pre>'.json_encode($shipping, JSON_PRETTY_PRINT).'</pre>';
        echo '<br><br><pre>'.json_encode($order, JSON_PRETTY_PRINT).'</pre>';
        return;

        /*$valorFrete = 0;
        $total_amount = (float) $order['total_amount'];
        if($total_amount < 80) {
            $valorFrete = $shipping['shipping_option']['cost'];
        }
        else {
            $custoFrete = $shipping['shipping_option']['list_cost'];
            $valorFrete = $custoFrete * -1;
        }

        $aliquota = (float) 5;
        $quantidade = (int) 1;
        $precoUnitario = (float) 100;
        $preco1 = ($precoUnitario * $quantidade) * $aliquota / 100;
        $precoFrete = $valorFrete - $preco1;
        $ipiFrete = $precoFrete * $aliquota / 100;
        $valorIpi = (($precoUnitario * $quantidade) + $precoFrete - $ipiFrete) * $aliquota / 100;
        $valorFinal = \App\Helpers\Helpers::ceil_dec(($precoUnitario * $quantidade) - $valorIpi, 2);*/

        
        return $order;

        

        echo 'ok';
    }
}
