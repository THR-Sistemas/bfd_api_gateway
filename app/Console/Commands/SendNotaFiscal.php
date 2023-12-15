<?php

namespace App\Console\Commands;

use App\Helpers\Helpers;
use App\Model\TMOV;
use App\Model\TNFEESTADUAL;
use App\Model\ZMDENTRADAML;
use App\Model\ZMDSAIDAML;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendNotaFiscal extends Command
{

    protected $signature = 'send_nota_fiscal:cron';


    protected $description = 'Enviar nota fiscal para o mercado livre';


    public function __construct()
    {
        parent::__construct();
    }


    public function handle()
    {
        $notas = ZMDSAIDAML::whereNull('DATAINTEGRACAO')->orderBy('id', 'desc')->get();
try {
    //code...

        foreach ($notas as $nota) {
            try {
                $notaFiscal = TNFEESTADUAL::where(['CODCOLIGADA' => $nota->CODCOLIGADA, 'IDMOV' => $nota->IDMOV])->first();
                if ($notaFiscal) {
                    $tmov =  TMOV::where(['CODCOLIGADA' => $nota->CODCOLIGADA, 'IDMOV' => $nota->IDMOV])->first(); // NORDEM
                    $orderId = trim($tmov->NORDEM);
                    $orderId = $orderId == '2000003601546583' ? '2000003690501434' : $orderId;
                    $orderId = $orderId == '2000003601546585' ? '2000003690497578' : $orderId;
                    $orderId = $orderId == '2000003620905217' ? '2000003737760388' : $orderId;

                    $order = Helpers::getOrderById($orderId);
                    $shipping = Helpers::getShipping($order['shipping']['id']);
                    Helpers::sendXmlML($notaFiscal->XMLNFE, $order['id'], $shipping['id']);

                    $nota->INTEGRADO = true;
                    $nota->DATAINTEGRACAO = Carbon::now()->format('Y-m-d H:i:s');
                    $nota->LOG = 'Nota fiscal enviada ao Mercado livre';
                    $nota->save();

                    $newID = ZMDENTRADAML::count() + 1;
                    $log = new ZMDENTRADAML([
                        //'ID' => $newID,
                        'INTEGRADO' => 1,
                        'DATAINTEGRACAO' => Carbon::now()->format('Y-m-d H:i:s'),
                        'LOG' => 'Nota fiscal enviada ao Mercado livre 2' . json_encode($nota->toArray()),
                        'PEDIDO' => $tmov->NORDEM."_$orderId",
                        'IDMOV' => $tmov->IDMOV,
                        'CODCOLIGADA' => $tmov->CODCOLIGADA,
                        'DATAGERACAO' => Carbon::now()->format('Y-m-d H:i:s')
                    ]);
                    $log->save();
                } else {
                    $newID = ZMDENTRADAML::count() + 1;
                    $log = new ZMDENTRADAML([
                        //'ID' => $newID,
                        'INTEGRADO' => 0,
                        'DATAINTEGRACAO' => Carbon::now()->format('Y-m-d H:i:s'),
                        'LOG' => 'TNFEESTADUAL não encontrada',
                        'PEDIDO' => '0',
                        'IDMOV' => '0',
                        'CODCOLIGADA' => '0',
                        'DATAGERACAO' => Carbon::now()->format('Y-m-d H:i:s')
                    ]);
                    $log->save();
                }
            } catch (\Exception $e) {
                $newID = ZMDENTRADAML::count() + 1;
                $log = new ZMDENTRADAML([
                    //'ID' => $newID,
                    'INTEGRADO' => 0,
                    'DATAINTEGRACAO' => Carbon::now()->format('Y-m-d H:i:s'),
                    'LOG' => "Erro ao enviar a nota fiscal. Error: " . $e->getMessage(),
                    'PEDIDO' => '0',
                    'IDMOV' => '0',
                    'CODCOLIGADA' => '0',
                    'DATAGERACAO' => Carbon::now()->format('Y-m-d H:i:s')
                ]);
                $log->save();
            }
        }
} catch (\Exception $ee) {
    $log = new ZMDENTRADAML([
        //'ID' => $newID,
        'INTEGRADO' => 0,
        'DATAINTEGRACAO' => Carbon::now()->format('Y-m-d H:i:s'),
        'LOG' => $ee->getMessage(),
        'PEDIDO' => '0',
        'IDMOV' => '0',
        'CODCOLIGADA' => '0',
        'DATAGERACAO' => Carbon::now()->format('Y-m-d H:i:s')
    ]);
    $log->save();
}
    }
}
