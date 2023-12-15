<?php

namespace App\Model;


use Illuminate\Database\Eloquent\Model;

class ZMDENTRADAML extends Model
{

    protected $connection= 'sqlsrv';

    protected $table = 'ZMDENTRADAML';

    public $timestamps = false;

    protected $primaryKey = 'ID';

    protected $fillable = ['ID', 'INTEGRADO', 'LOG', 'IDMOV', 'PEDIDO', 'IDMOV', 'CODCOLIGADA', 'DATAGERACAO'];

}
