<?php


namespace App\Helpers;

class BaseTotvs {
    //var $user = env('WS_TOTVS_USERNAME');
    //var $password = env('WS_TOTVS_PASSWORD');
    //var $wsdl = env('WSDL_TOTVS_URL');


    protected static $user;
    protected static $password;
    protected static $wsdl;

    public static function loadData()
    {
        static::$wsdl = 'http://192.168.0.212:8051/wsDataServer/MEX?wsdl';
        static::$user = getenv('WS_TOTVS_USERNAME');
        static::$password = getenv('WS_TOTVS_PASSWORD');
    }

    public function CarregarSOAP($funcao, $params) {
        $client_params = array(
            'soap_version' => SOAP_1_1,
            'compression' => SOAP_COMPRESSION_ACCEPT | SOAP_COMPRESSION_GZIP,
            'encoding' => 'UTF-8',
            'trace' => 1,
            'exceptions' => true,
            'cache_wsdl' => WSDL_CACHE_MEMORY,
            'login' => static::$user,
            'password' => static::$password,

        );
        $teste = static::$wsdl;
        //libxml_disable_entity_loader(false);

        $client = new \SoapClient(static::$wsdl, $client_params);


        $functions = $client->__getFunctions();
        //return $functions;
        $types = $client->__getTypes();

        //return $types;
        $header = new \SoapHeader(static::$wsdl, 'Auth', null, false);
        $client->__setSoapHeaders(array($header));

        //return $functions;


        //dd($params);

        try {
            $array = [];
            //dd($params);
            $result = $client->__soapCall($funcao, $params);

            return ['status' => true, 'data' => $client->__getLastResponse(), 'result' => $result];
        } catch (\Exception $e) {
            return ['status' => false, 'data' => $e, 'request' => $client->__getLastRequest()];
        }

        return $result;
    }
}
