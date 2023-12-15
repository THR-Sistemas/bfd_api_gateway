<?php

use App\Helpers\Helpers;
use App\Model\ZMDENTRADAML;
use Carbon\Carbon;
use Dsc\MercadoLivre\Meli;
use Dsc\MercadoLivre\Resources\Authorization\AuthorizationService;
/** @var \Laravel\Lumen\Routing\Router $router */

/*
|--------------------------------------------------------------------------
| Application Routes
|--------------------------------------------------------------------------
|
| Here is where you can register all of the routes for an application.
| It is a breeze. Simply tell Lumen the URIs it should respond to
| and give it the Closure to call when that URI is requested.
|
*/

$router->get('/', 'OrderController@home');


$router->get('/teste', function () use ($router) {

    //\App\Model\OrdersMigrateds::truncate();



    $offset = 0;
    $limit = 50;
    $orders = \App\Helpers\Helpers::searchOrders($limit, $offset);
    $paging = $orders['paging'];




    $last = last($orders['results']);
    $shippingTeste = Helpers::getShipping($last['shipping']['id']);
    $orderbilling = Helpers::getBillingInfo($last['id']);

    $buyer = Helpers::getUserById($last['buyer']['id']);

    dd($orders, $shippingTeste, $orderbilling, $buyer);


    while ($offset < $paging['total']) {

        $orders = \App\Helpers\Helpers::searchOrders($limit, $offset);

        $orders['results'] = array_reverse($orders['results']);

        $arr[] = $orders;

        foreach ($orders['results'] as $order) {

            if ($order['status'] == 'paid' /*&& !\App\Model\OrdersMigrateds::where(['ml_order_id' => $order['id']])->first()*/) {
                $docNumber = "";
                $dataTeste = "2022-03-26T14:58:26";
                $codCFO = "";
                $idMov = -1;

                $buyer = Helpers::getUserById($order['buyer']['id']);
                $orderbilling = Helpers::getBillingInfo($order['id']);
                $shipping = Helpers::getShipping($order['shipping']['id']);
                $tipoPessoa = "";
                if ($orderbilling && isset($orderbilling['billing_info'])) {
                    if (strlen($orderbilling['billing_info']['doc_number']) > 11) {
                        $docNumber = Helpers::mask($orderbilling['billing_info']['doc_number'], '##.###.###/####-##');

                        $tipoPessoa = "J";
                    } else {
                        $docNumber = Helpers::mask($orderbilling['billing_info']['doc_number'], '###.###.###-##');
                        $tipoPessoa = "F";
                    }
                }

                $fcfo = \App\Model\FCFO::where(['CGCCFO' => $docNumber])->first();

                $arrayItens = [];

                $valorFrete = 0;
                foreach ($order['payments'] as $payment) {
                    $valorFrete = $valorFrete + $payment['shipping_cost'];
                }

                foreach ($order['order_items'] as $k => $order_item) {
                    $itemTotvs = \App\Model\TPRODUTO::where(['CODIGOPRD' => $order_item['item']['seller_sku']])->first();
                    $precoUnitario = (float) $order_item['unit_price'];


                    $preco1 = ($order_item['unit_price'] * $order_item['quantity']) * 6 / 100;


                    $precoFrete = $valorFrete - $preco1;

                    $ipiFrete = $precoFrete * 6 / 100;

                    $valorIpi = (($order_item['unit_price'] * $order_item['quantity']) + $precoFrete - $ipiFrete) * 6 / 100;

                    $valorFinal = \App\Helpers\Helpers::ceil_dec(($order_item['unit_price'] * $order_item['quantity']) - $valorIpi, 2);

                    $arrayItens[] = array (
                        'id' => '1$_$1$_$1',
                        'parent_id' => '1$_$1',
                        'CODCOLIGADA' => 1,
                        'IDMOV' => $idMov,
                        'CODFILIAL' => 1,
                        'NSEQITMMOV' => $k + 1,
                        'NUMEROSEQUENCIAL' => $k + 1,
                        'IDPRD' => $itemTotvs->IDPRD,
                        'QUANTIDADE' => $order_item['quantity'],
                        'QUANTIDADEORIGINAL' => $order_item['quantity'],
                        'QUANTIDADETOTAL' => $order_item['quantity'],
                        'PRECOUNITARIO' => $valorFinal,
                        'VALORBRUTOITEM' => $precoUnitario,
                        'VALORTOTALITEM' => (float) $order_item['quantity'] * $order_item['unit_price'],
                        'DATAEMISSAO' => $order['date_created'],
                        'INTEGRAAPLICACAO' => 'T',
                        'VALORDESP' =>  (float) $order_item['sale_fee'],
                        'DATAENTREGA' => $order['expiration_date'],
                        'VALOROPFRM1' => null
                    );
                }


                if (!$fcfo) {

                    $estado = explode('-', $shipping['receiver_address']['state']['id'])[1];

                    $municipio = \App\Model\GMUNICIPIO::where(['CODETDMUNICIPIO' => $estado, 'NOMEMUNICIPIO' => $shipping['receiver_address']['city']['name']])->first();

                    if (!$municipio) {
                        dd('ERRO DE MUNICIPIO');
                    }

                    $last = \App\Model\FCFO::where('CODCFO', 'like', 'C%')->limit('1')->orderBy('CODCFO', 'desc')->get()[0];

                    $cod = (int) preg_replace('/[^0-9]/', '', $last->CODCFO);
                    $newCODEFCFO = 'C' . str_pad($cod + 1, 5, "0", STR_PAD_LEFT);

                    $newFCFO = [
                        'CODCOLIGADA' => 0,
                        'CODCFO' => $newCODEFCFO,
                        'NOMEFANTASIA' => $shipping['receiver_address']['receiver_name'],
                        'NOME' => $shipping['receiver_address']['receiver_name'],
                        'CGCCFO' => $docNumber,
                        'INSCREESTADUAL' => '',
                        'PAGREC' => 3,
                        'RUA' => $shipping['receiver_address']['street_name'],
                        'NUMERO' => $shipping['receiver_address']['street_number'],
                        'COMPLEMENTO' => $shipping['receiver_address']['comment'],
                        'BAIRRO' => $shipping['receiver_address']['neighborhood']['name'],
                        'CIDADE' => $shipping['receiver_address']['city']['name'],
                        'CODETD' => explode('-', $shipping['receiver_address']['state']['id'])[1],
                        'CODMUNICIPIO' => $municipio->CODMUNICIPIO,
                        'CEP' => Helpers::mask($shipping['receiver_address']['zip_code'], '#####-###'),
                        'CONTRIBUINTE' => 0,
                        'PESSOAFISOUJUR' => $tipoPessoa
                    ];


                    dd($newFCFO);

                    $headers = [
                        'headers' => [
                            'Content-Type' => 'application/json',
                            'codcoligada' => 1,
                            'codsistema' => 'T',
                            'codusuario' => 'mestre',
                            'Authorization' => 'Basic ' . base64_encode(env('WS_TOTVS_USERNAME').":".env('WS_TOTVS_PASSWORD'))
                        ]
                    ];

                    $client = new \GuzzleHttp\Client($headers);

                    try {
                        $return = $client->request('POST', 'http://192.168.0.212:8051/rmsrestdataserver/rest/FinCFODataBR', [
                            'body' => json_encode($newFCFO)
                        ]);

                        $response = json_decode($return->getBody());

                        $codCFO = $response->data->CODCFO;
                    } catch (\GuzzleHttp\Exception\RequestException $e) {
                        $newID = ZMDENTRADAML::count() + 1;
                        $log = new ZMDENTRADAML([
                            'ID' => $newID,
                            'INTEGRADO' => 0,
                            'DATAINTEGRACAO' => Carbon::now()->format('Y-m-d H:i:s'),
                            'LOG' => 'Erro ao enviar pedido para o RM. Error: ' . $e->getMessage(),
                            'PEDIDO' => '0',
                            'IDMOV' => '0',
                            'CODCOLIGADA' => '0',
                            'DATAGERACAO' => Carbon::now()->format('Y-m-d H:i:s')
                        ]);
                        $log->save();
                    }


                } else {
                    $codCFO = $fcfo->CODCFO;
                }



                try {
                    $headers = [
                        'headers' => [
                            'Content-Type' => 'application/json',
                            'codcoligada' => 1,
                            'codsistema' => 'T',
                            'codusuario' => 'mestre',
                            'Authorization' => 'Basic ' . base64_encode(env('WS_TOTVS_USERNAME').":".env('WS_TOTVS_PASSWORD'))
                        ]
                    ];
                    $client = new \GuzzleHttp\Client($headers);
                    $dataMov = array (
                        'id' => '1$_$1',
                        'CODCOLIGADA' => 1,
                        'IDMOV' => $idMov,
                        'CODFILIAL' => 1,
                        'CODLOC' => '01.01',
                        'CODCFO' => $codCFO,
                        'SERIE' => 'MP',
                        'CODTMV' => '2.1.38',
                        'TIPO' => 'A',
                        'STATUS' => 'A',
                        'DATAEMISSAO' => $order['date_created'],
                        'DATASAIDA' => $order['date_created'],
                        'QUANTIDADE' => count($order['order_items']),
                        'ESPECIE' => '',
                        'CODCCUSTO' => '1.02.009',
                        'CODCOLCFO' => 0,
                        'CODUSUARIO' => 'mestre',
                        'INTEGRAAPLICACAO' => 'T',
                        'TITMMOV' => $arrayItens,
                        'NORDEM' => $order['id'],
                        'VALORFRETE' => $valorFrete
                    );

                    $return = $client->request('POST', 'http://192.168.0.212:8051/rmsrestdataserver/rest/MovMovimentoTBCData', [
                        'body' => json_encode($dataMov)
                    ]);
                    $response = json_decode($return->getBody());

                    $data = $response->data;

                    $ordersMigrated = new \App\Model\OrdersMigrateds([
                        'ml_order_id' => $order['id'],
                        'idmov' => $data->IDMOV
                    ]);

                    $ordersMigrated->save();

                    dd('FOI', $order);

                } catch (\GuzzleHttp\Exception\RequestException $e) {
                    $newID = ZMDENTRADAML::count() + 1;
                    $log = new ZMDENTRADAML([
                        'ID' => $newID,
                        'INTEGRADO' => 0,
                        'DATAINTEGRACAO' => Carbon::now()->format('Y-m-d H:i:s'),
                        'LOG' => 'Erro ao enviar pedido para o RM. Error: ' . $e->getMessage(),
                        'PEDIDO' => '0',
                        'IDMOV' => '0',
                        'CODCOLIGADA' => '0',
                        'DATAGERACAO' => Carbon::now()->format('Y-m-d H:i:s')
                    ]);
                    $log->save();
                }
            }

        }

        $offset = $offset + $paging['limit'];
    }


});

$router->get('/products', 'ProductController@index');


$router->get('/orders/{id}', 'OrderController@show');

$router->get('/orders', 'OrderController@index');


$router->get('/user-teste', function () {
    $meli = new Meli('856146239318649', '5HaiHIYyg592mGpQXakW0r4PB33HSo8S');
    $service = new AuthorizationService($meli);
    $token = $service->getAccessToken();

    $client = new \GuzzleHttp\Client();
    $URI = 'https://api.mercadolibre.com/users/test_user';
    $params['headers'] = ['Content-Type' => 'application/json', 'Authorization' => 'Bearer ' . $token];
    $params['form_params'] = ['site_id' => 'MLA'];

    //return $params;
    $response = $client->post($URI, $params);


    return $response;
});


$router->post('/notifications', 'NotificationController@store');

$router->get('/notifications', function () {
    return [];
});
/*
$router->get('/orders', function () {
    $token = "APP_USR-5003486352619991-031723-a0d679ac8fc8dd796dbd1a8241ed8934-1091102059";

    $client = new \GuzzleHttp\Client();

    $headers = [
        'Authorization' => 'Bearer ' . $token,
        'Accept'        => 'application/json',
    ];

    $response = $client->request('GET', 'https://api.mercadolibre.com/orders/2000003508431338', [
        'headers' => $headers
    ]);



    return $response->getBody();


    return [];
});
*/

/*
 * COMPRADOR
 {
    "id": 1090504017,
    "nickname": "TETE538272",
    "password": "qatest3449",
    "site_status": "active",
    "email": "test_user_87586285@testuser.com"
}
 */



/*
 * VENDEDOR
 {
    "id": 1091102059,
    "nickname": "TT5350.84338",
    "password": "qatest4588",
    "site_status": "active",
    "email": "test_user_68212606@testuser.com"
}


2
{
    "id": 10911350.84834,
    "nickname": "TETE9260238",
    "password": "qatest9525",
    "site_status": "active",
    "email": "test_user_69945258@testuser.com"
}


 */

