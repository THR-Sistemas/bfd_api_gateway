<?php

namespace App\Helpers;

use Carbon\Carbon;
use Dsc\MercadoLivre\Meli;
use Dsc\MercadoLivre\Resources\Authorization\AuthorizationService;

// PRODUCAO
// ID: 2479162503564937
// SECRET: 2Sxinz9sdTsyVFdF6YqKeL7YKzQlDMOP


// DEV
// ID: 856146239318649
// SECRET: 5HaiHIYyg592mGpQXakW0r4PB33HSo8S

abstract class Helpers {

    public static function getToken () {
        $meli = new Meli('2479162503564937', '2Sxinz9sdTsyVFdF6YqKeL7YKzQlDMOP');
        $service = new AuthorizationService($meli);
        $token = $service->getAccessToken();
        return $token;
    }

    static public function getProducts () {
        $token = self::getToken();

        $client = new \GuzzleHttp\Client();

        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'Accept'        => 'application/json',
        ];

        $response = $client->request('GET', 'https://api.mercadolibre.com/users/593180503/items/search', [
            'headers' => $headers
        ]);

        $resp = json_decode($response->getBody(), true);

        $products = [];

        foreach ($resp['results'] as $k => $r) {
            $p = $client->request('GET', 'https://api.mercadolibre.com/items/' . $r, [
                'headers' => $headers
            ]);

            $products[] = json_decode($p->getBody(), true);

            if ($k == 10) break;
        }

        return $products;
    }

    static public function getOrder ($order) {
        $token = self::getToken();

        $client = new \GuzzleHttp\Client();

        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'Accept'        => 'application/json',
        ];

        $response = $client->request('GET', 'https://api.mercadolibre.com' . $order['resource'], [
            'headers' => $headers
        ]);

        return json_decode($response->getBody(), true);

    }


    static public function sendXmlML ($xml, $order_id, $shipment_id) {
        $token = self::getToken();
        $options = [
            'headers' => [
                'Content-Type' => 'text/xml; charset=UTF8',
                'Authorization' => 'Bearer ' . $token,
            ],
            'body' => $xml,
        ];

        $client = new \GuzzleHttp\Client();

        $response = $client->request('POST', "https://api.mercadolibre.com/shipments/{$shipment_id}/invoice_data/?siteId=MLB", $options);

        return $response->getBody();
    }


    static public function getUserById ($id) {
        $token = self::getToken();

        $client = new \GuzzleHttp\Client();

        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'Accept'        => 'application/json',
        ];

        $response = $client->request('GET', 'https://api.mercadolibre.com/users/' . $id, [
            'headers' => $headers
        ]);

        return json_decode($response->getBody(), true);

    }

    static public function searchOrders ($limit = 0, $offset = 0) {
        $token = self::getToken();
        $now = Carbon::now()->subDays(10)->format('Y-m-d');
        $client = new \GuzzleHttp\Client();

        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'Accept'        => 'application/json',
        ];

        $params = [
            'seller' => '593180503',
            'order.date_created.from' => $now . 'T00:00:00.000-00:00',
            'order.status' => 'paid',
            //'order.status' => 'approved',
            'limit' => $limit,
            'offset' => $offset
        ];

        $response = $client->request('GET', 'https://api.mercadolibre.com/orders/search', [
            'headers' => $headers,
            'query' => $params
        ]);

        return json_decode($response->getBody(), true);

    }



    static public function getOrderById ($id) {
        $token = self::getToken();

        $client = new \GuzzleHttp\Client();

        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'Accept'        => 'application/json',
        ];

        $response = $client->request('GET', 'https://api.mercadolibre.com/orders/' . trim($id), [
            'headers' => $headers
        ]);

        return json_decode($response->getBody(), true);

    }


    static public function getShipping($id) {
        $token = self::getToken();
        $client = new \GuzzleHttp\Client();
        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'Accept'        => 'application/json',
        ];
        $response = $client->request('GET', 'https://api.mercadolibre.com/shipments/' . $id, [
            'headers' => $headers
        ]);
        return json_decode($response->getBody(), true);
    }

    static public function getShippingItens($id) {
        $token = self::getToken();
        $client = new \GuzzleHttp\Client();
        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'Accept'        => 'application/json',
        ];
        $response = $client->request('GET', 'https://api.mercadolibre.com/shipments/' . $id . '/items', [
            'headers' => $headers
        ]);
        return json_decode($response->getBody(), true);
    }


    static public function getBillingInfo ($id) {
        $token = self::getToken();

        $client = new \GuzzleHttp\Client();

        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'Accept'        => 'application/json',
        ];

        $response = $client->request('GET', 'https://api.mercadolibre.com/orders/' . $id . '/billing_info', [
            'headers' => $headers
        ]);

        return json_decode($response->getBody(), true);

    }

    static public function mask($val, $mask) {
        $maskared = '';
        $k = 0;
        for($i = 0; $i<=strlen($mask)-1; $i++) {
            if($mask[$i] == '#') {
                if(isset($val[$k])) $maskared .= $val[$k++];
            } else {
                if(isset($mask[$i])) $maskared .= $mask[$i];
            }
        }
        return $maskared;
    }


    static public function ceil_dec($val, $dec) {
        $pow = pow(10, $dec);
        return ceil($pow * $val) / $pow;
    }


}
