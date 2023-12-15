<?php

namespace App\Console\Commands;

use App\Helpers\Helpers;
use App\Helpers\CentrosCusto;
use App\Model\ZMDENTRADAML;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GetOrders extends Command
{

    protected $signature = 'get_orders:cron';


    protected $description = 'Pegar pedidos do mercado livre';


    public function __construct()
    {
        parent::__construct();
    }


    public function handle()
    {
        

        $offset = 0;
        $limit = 5;
        $orders = \App\Helpers\Helpers::searchOrders($limit, $offset);
        $paging = $orders['paging'];
        $erroItem = false;

        while ($offset < $paging['total']) {

            $orders = \App\Helpers\Helpers::searchOrders($limit, $offset);

            $arr[] = $orders;

            $peso = 0;

            foreach ($orders['results'] as $order) {
                // !\App\Model\OrdersMigrateds::where(['ml_order_id' => $order['id']])->first()
                $verificar = [2000006029286002,2000004609203495,2000005994874710];
                // in_array($order['id'],$verificar ) 
                if ($order['status'] == 'paid' && !\App\Model\OrdersMigrateds::where(['ml_order_id' => $order['id']])->first() ) {
                  // if(in_array($order['id'],$verificar )){
                    $erroItem = false;
                    $docNumber = "";
                    $dataTeste = "2022-03-26T14:58:26";
                    $codCFO = "";
                    $idMov = -1;
                    $orderId = $order['id'];

                    $orderbilling = Helpers::getBillingInfo($orderId);
                
                    $buyer = Helpers::getUserById($order['buyer']['id']);
                    $shipping = Helpers::getShipping($order['shipping']['id']);
                    $getShippingItens = Helpers::getShippingItens($order['shipping']['id']);

                    // var_dump($order['id']);
                    // $tes = json_encode($shipping);
                    // dd($tes);

                    $infoDaCobranca = [
                        'docNumber' => '',
                        'nome' => '',
                        'nomeEmpreca' => '',
                        'sobrenome' => '',
                        'endereco' => [
                            'numero' => '',
                            'complemento' => '',
                            'rua' => '',
                            'cep' => '',
                            'bairro' => '',
                            'estado' => '',
                            'cidade' => '',

                        ]
                    ];
                    
                    $additionalInfo = $orderbilling['billing_info']['additional_info'];
                    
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
                    if (!$fcfo) {
                        foreach ($additionalInfo as $additionalInfo){
                            if ($tipoPessoa == "F") {
                                if ($additionalInfo['type'] == 'FIRST_NAME') {
                                    $infoDaCobranca['nome'] = $additionalInfo['value'];
                                }
                                if ($additionalInfo['type'] == 'LAST_NAME') {
                                    $infoDaCobranca['sobrenome'] = $additionalInfo['value'];
                                }
                            }
                            if (($tipoPessoa == "J") && $additionalInfo['type'] == 'BUSINESS_NAME') {
                                $infoDaCobranca['nomeEmpreca'] = $additionalInfo['value'];
                            }
                            if ($additionalInfo['type'] == 'STREET_NUMBER') {
                                $infoDaCobranca['endereco']['numero'] = $additionalInfo['value'];
                            }
                            if ($additionalInfo['type'] == 'COMMENT') {
                                $infoDaCobranca['endereco']['complemento'] = $additionalInfo['value'];
                            }
                            if ($additionalInfo['type'] == 'STATE_NAME') {
                                $infoDaCobranca['endereco']['estado'] = $additionalInfo['value'];
                            }
                            if ($additionalInfo['type'] == 'STREET_NAME') {
                                $infoDaCobranca['endereco']['rua'] = $additionalInfo['value'];
                            }
                            if ($additionalInfo['type'] == 'CITY_NAME') {
                                $infoDaCobranca['endereco']['cidade'] = $additionalInfo['value'];
                            }
                            if ($additionalInfo['type'] == 'ZIP_CODE') {
                                $infoDaCobranca['endereco']['cep'] = $additionalInfo['value'];
                            }
                            if ($additionalInfo['type'] == 'NEIGHBORHOOD') {
                                $infoDaCobranca['endereco']['bairro'] = $additionalInfo['value'];
                            }
                        }
                    }

                    $valorFrete = 0;
                    $arrayItens = [];
                    $descontoAdicional = 0;

                    // compras acima de 80 reais tem frete gratis
                    $pagoPeloVendedor = (float) $shipping['shipping_option']['list_cost']; //135.82
                    $pagoPeloCliente = (float) $shipping['shipping_option']['cost']; //135.82
                    $descontoAdicional = abs($pagoPeloVendedor - $pagoPeloCliente);
                
                    $valorExtra2 = $descontoAdicional;// * -1; // valor negativo para representar o custo embutido

                
                          
                    $comissao = 0;

                    $order_items = [];
                    foreach($getShippingItens as $k => $getShippingIten) {
                        $orderShippingItens = Helpers::getOrderById($getShippingIten['order_id']);
                        if (!$orderShippingItens) {
                            continue;
                        }
                        foreach($orderShippingItens['order_items'] as $orderItems) {
                            $order_items[] =  $orderItems;
                            //var_dump($getShippingIten['order_id']);
                        }
                        
                    }
                    $orderItemsQuantidade = count($order_items);
                    foreach ($order_items as $k => $order_item) {
                       
                        $codigoPrd = $order_item['item']['seller_sku'];
                        $itemTotvs = \App\Model\TPRODUTO::where(['CODIGOPRD' => $codigoPrd])->first();
                        
                        if(!$itemTotvs) {
                            $logInvalidProd = new ZMDENTRADAML([
                                //'ID' => $newID,
                                'INTEGRADO' => '0',
                                'DATAINTEGRACAO' => '0',
                                'LOG' => "Produto não encontrado pelo codigo $codigoPrd - ordem $orderId",
                                'PEDIDO' => '0',
                                'IDMOV' => '0',
                                'CODCOLIGADA' => '0',
                                'DATAGERACAO' => Carbon::now()->format('Y-m-d H:i:s')
                            ]);

                            $logInvalidProd->save();
                            $erroItem = true;
                            break;
                        }

                        $tributo = \App\Model\TTRBPRD::where(['IDPRD' => $itemTotvs['IDPRD'], 'CODTRB' => 'IPI'])->first();
                        
                        if(!$tributo) {
                            $logInvalidTribProd = new ZMDENTRADAML([
                                //'ID' => $newID,
                                'INTEGRADO' => '0',
                                'DATAINTEGRACAO' => '0',
                                'LOG' => "Produto sem tabela de tributos - $codigoPrd - ordem $orderId",
                                'PEDIDO' => '0',
                                'IDMOV' => '0',
                                'CODCOLIGADA' => '0',
                                'DATAGERACAO' => Carbon::now()->format('Y-m-d H:i:s')
                            ]);

                            $logInvalidTribProd->save();
                            $erroItem = true;
                            break;
                        }

                        // $aliquota = (float) $tributo['ALIQUOTA']; //5.2 ???
                        // $quantidade = (int) $order_item['quantity']; //10
                        // $precoUnitario = (float) $order_item['unit_price']; //47.6

                        // $preco1 = ($precoUnitario * $quantidade) * $aliquota / 100;
                        // $precoFrete = - $preco1;
                        // $ipiFrete = $precoFrete * $aliquota / 100;
                        // $valorIpi = (($precoUnitario * $quantidade) + $precoFrete - $ipiFrete) * $aliquota / 100;
                        // $valorFinal = round(($precoUnitario * $quantidade) - $valorIpi, 2);

                        $aliquota = (float) $tributo['ALIQUOTA'];
                        // $quantidade = (int) $order_item['quantity'];
                        // $precoUnitario = (float) $order_item['unit_price'];
 
                        // $precoTotalItem = $order_item['unit_price'] * $order_item['quantity'];
                        // $valorIpi = $precoTotalItem - $precoTotalItem / (1+ $aliquota / 100);
                        // $valorFinal = round(($precoUnitario * $quantidade) - $valorIpi, 2);

                        $quantidade = (int) $order_item['quantity'];
                        $precoUnitario = (float) $order_item['unit_price'];
                        $valorTotalOrder = (float) $order['total_amount'];

                        $valorIpiFreteTotal = $pagoPeloCliente - $pagoPeloCliente / ( 1+ $aliquota / 100 );
                        $valorIpiFreteItem = $valorIpiFreteTotal * ( $precoUnitario * $quantidade / $valorTotalOrder );
                        $precoTotalItem = $order_item['unit_price'] * $order_item['quantity'];
                        $valorIpiProduto = $precoTotalItem - $precoTotalItem / (1+ $aliquota / 100);
                        $valorFinal = round(($precoUnitario * $quantidade) - $valorIpiProduto - $valorIpiFreteItem, 3);

                    //     if($k == 0){

                    //         $tes = json_encode([
                    //             'aliquota', $aliquota,
                    //            'quantity', $quantidade,
                    //            'precoUnitario', $precoUnitario,
                    //            '$valorIpiFreteTotal', $valorIpiFreteTotal,
                    //            '$valorIpiFreteItem', $valorIpiFreteItem,
                    //            '$valorIpiProduto', $valorIpiProduto,

                    //            'valorFinal', $valorFinal,
                    //            'PRECOUNITARIO', $valorFinal / $order_item['quantity'],
                    //            'VALORBRUTOITEM', $precoUnitario,
                    //            'VALORTOTALITEM', ((float) $order_item['quantity']) * $precoUnitario
                    //         ]);

                    // dd($tes);
                    //   }

                        try {
                            $saleFee = (float) $order_item['sale_fee'];
                            $comissao += $saleFee * $quantidade;
                        } catch (\Exception $e) {

                        }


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
                            'PRECOUNITARIO' => $valorFinal / $order_item['quantity'],
                            'VALORBRUTOITEM' => $precoUnitario,
                            'VALORTOTALITEM' => ((float) $order_item['quantity']) * $precoUnitario,
                            'DATAEMISSAO' => $order['date_created'],
                            'INTEGRAAPLICACAO' => 'T',
                            'VALORDESP' =>  (float) $order_item['sale_fee'],
                            'DATAENTREGA' => $order['expiration_date'],
                            'VALOROPFRM1' => null
                        );
                    }

                   
                    if($erroItem){
                        continue;
                    }
                    
                    if (!$fcfo) {
                        if(
                            (
                                $infoDaCobranca['nome'] !== '' ||
                                $infoDaCobranca['nomeEmpreca'] !== ''
                            ) &&
                            $infoDaCobranca['endereco']['estado']
                        ) {
                            $estadoETD = \App\Model\GETD::where('nome', '=', $infoDaCobranca['endereco']['estado'])->first();
                            $municipio = \App\Model\GMUNICIPIO::where(['CODETDMUNICIPIO' => $estadoETD->CODETD, 'NOMEMUNICIPIO' => $infoDaCobranca['endereco']['cidade']])->first();
                           
                            if (!$municipio) {
                                $logInvalidProd = new ZMDENTRADAML([
                                    //'ID' => $newID,
                                    'INTEGRADO' => '0',
                                    'DATAINTEGRACAO' => '0',
                                    'LOG' => "Municipio não encontrado ". $infoDaCobranca['endereco']['cidade'] ." - ordem $orderId",
                                    'PEDIDO' => '0',
                                    'IDMOV' => '0',
                                    'CODCOLIGADA' => '0',
                                    'DATAGERACAO' => Carbon::now()->format('Y-m-d H:i:s')
                                ]);
    
                                $logInvalidProd->save();
                                continue;
                            }

                            $last = \App\Model\FCFO::where('CODCFO', 'like', 'C%')->limit('1')->orderBy('CODCFO', 'desc')->get()[0];

                            $cod = (int)preg_replace('/[^0-9]/', '', $last->CODCFO);
                            $newCODEFCFO = 'C' . str_pad($cod + 1, 5, "0", STR_PAD_LEFT);
                            $nome = $infoDaCobranca['nomeEmpreca'] != '' ? $infoDaCobranca['nomeEmpreca'] : $infoDaCobranca['nome'] . ' ' . $infoDaCobranca['sobrenome'];
                            $newFCFO = [
                                'CODCOLIGADA' => 0,
                                'CODCFO' => $newCODEFCFO,
                                'NOMEFANTASIA' => $nome,
                                'NOME' => $nome,
                                'CGCCFO' => $docNumber,
                                'INSCREESTADUAL' => '',
                                'IDPAIS' => 1, // brasil por padrao
                                'PAGREC' => 3,
                                'RUA' => $infoDaCobranca['endereco']['rua'],
                                'NUMERO' => $infoDaCobranca['endereco']['numero'],
                                //'COMPLEMENTO' => $shipping['receiver_address']['comment'],
                                'BAIRRO' => $infoDaCobranca['endereco']['bairro'],
                                'CIDADE' => $infoDaCobranca['endereco']['cidade'],
                                'CODETD' => $estadoETD->CODETD,
                                'CODMUNICIPIO' => $municipio->CODMUNICIPIO,
                                'CEP' => Helpers::mask($infoDaCobranca['endereco']['cep'], '#####-###'),
                                'CONTRIBUINTE' => '0',
                                'PESSOAFISOUJUR' => $tipoPessoa
                            ];
                        }else{
                            $estado = explode('-', $shipping['receiver_address']['state']['id'])[1];

                            $municipio = \App\Model\GMUNICIPIO::where(['CODETDMUNICIPIO' => $estado, 'NOMEMUNICIPIO' => $shipping['receiver_address']['city']['name']])->first();

                            if (!$municipio) {
                                $logInvalidProd = new ZMDENTRADAML([
                                    //'ID' => $newID,
                                    'INTEGRADO' => '0',
                                    'DATAINTEGRACAO' => '0',
                                    'LOG' => "Municipio não encontrado ".$shipping['receiver_address']['city']['name'] ."- ordem $orderId",
                                    'PEDIDO' => '0',
                                    'IDMOV' => '0',
                                    'CODCOLIGADA' => '0',
                                    'DATAGERACAO' => Carbon::now()->format('Y-m-d H:i:s')
                                ]);
    
                                $logInvalidProd->save();
                                continue;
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
                                'IDPAIS' => 1, // brasil por padrao
                                'PAGREC' => 3,
                                'RUA' => $shipping['receiver_address']['street_name'],
                                'NUMERO' => $shipping['receiver_address']['street_number'],
                                //'COMPLEMENTO' => $shipping['receiver_address']['comment'],
                                'BAIRRO' => $shipping['receiver_address']['neighborhood']['name'],
                                'CIDADE' => $shipping['receiver_address']['city']['name'],
                                'CODETD' => explode('-', $shipping['receiver_address']['state']['id'])[1],
                                'CODMUNICIPIO' => $municipio->CODMUNICIPIO,
                                'CEP' => Helpers::mask($shipping['receiver_address']['zip_code'], '#####-###'),
                                'CONTRIBUINTE' => '0',
                                'PESSOAFISOUJUR' => $tipoPessoa
                            ];
                        }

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
                                //'ID' => $newID,
                                'INTEGRADO' => 0,
                                'DATAINTEGRACAO' => Carbon::now()->format('Y-m-d H:i:s'),
                                'LOG' => 'Erro ao enviar pedido para o RM. Error: ' . $e->getResponse()->getBody()->getContents() . " [Dados]: " . json_encode($newFCFO),
                                'PEDIDO' => $orderId,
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
                            'QUANTIDADE' => $orderItemsQuantidade,
                            'ESPECIE' => '',
                            'CODCCUSTO' => \App\Helpers\CentrosCusto::TRATAMENTO_AGUAS,
                            'CODCOLCFO' => 0,
                            'CODUSUARIO' => 'mestre',
                            'INTEGRAAPLICACAO' => 'T',
                            'TITMMOV' => $arrayItens,
                            'NORDEM' => $order['pack_id'] ?: $order['id'],
                            'VALORFRETE' => $pagoPeloCliente,
                            'VALOREXTRA1' => $comissao,
                            'VALOREXTRA2' => isset($valorExtra2) ? $valorExtra2 : 0
                        );

                        // $tes = json_encode($dataMov);
                        // dd($tes);


                        $return = $client->request('POST', 'http://192.168.0.212:8051/rmsrestdataserver/rest/MovMovimentoTBCData', [
                            'body' => json_encode($dataMov)
                        ]);
                        $response = json_decode($return->getBody());

                        $data = $response->data;

                        foreach($getShippingItens as $k => $getShippingIten) {
                            $ordersMigrated = new \App\Model\OrdersMigrateds([
                                'ml_order_id' => $getShippingIten['order_id'],
                                'idmov' => $data->IDMOV
                            ]);
                            $ordersMigrated->save();
                        }



                        $newID = ZMDENTRADAML::count() + 1;
                        $log = new ZMDENTRADAML([
                            //'ID' => $newID,
                            'INTEGRADO' => 1,
                            'DATAINTEGRACAO' => Carbon::now()->format('Y-m-d H:i:s'),
                            'LOG' => 'Pedido enviado ao RM',
                            'PEDIDO' => $data->NORDEM,
                            'IDMOV' => $data->IDMOV,
                            'CODCOLIGADA' => $data->CODCOLIGADA,
                            'DATAGERACAO' => Carbon::now()->format('Y-m-d H:i:s')
                        ]);
                        $log->save();

                    } catch (\GuzzleHttp\Exception\RequestException $e) {
                        $newID = ZMDENTRADAML::count() + 1;
                        $log = new ZMDENTRADAML([
                            //'ID' => $newID,
                            'INTEGRADO' => 0,
                            'DATAINTEGRACAO' => Carbon::now()->format('Y-m-d H:i:s'),
                            'LOG' => 'Erro ao enviar pedido para o RM. Error: ' . $e->getResponse()->getBody()->getContents(),
                            'PEDIDO' => $orderId,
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
    }
}
