<?php


namespace App\Helpers;


use App\Helpers\BaseTotvs;


class InsereMovimento extends BaseTotvs {

    //var $wsdl = 'http://portalteste.slmandic.edu.br:8051/wsFormulaVisual/MEX?wsdl';

    // crio o arquivo na pasta e retorno o documentId do arquivo
    public function Execute($xml_string) {
        parent::loadData();

        return parent::CarregarSOAP('SaveRecord', ['body' => $xml_string]);
    }
}
