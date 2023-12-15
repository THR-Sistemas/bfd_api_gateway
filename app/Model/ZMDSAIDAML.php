<?php

namespace App\Model;


use Illuminate\Database\Eloquent\Model;

class ZMDSAIDAML extends Model
{

    protected $connection= 'sqlsrv';

    protected $table = 'ZMDSAIDAML';

    public $timestamps = false;

    protected $primaryKey = 'ID';

    protected $fillable = ['ID', 'INTEGRADO', 'DATAINTEGRACAO', 'LOG', 'IDMOV', 'CODCOLIGADA', 'DATAGERACAO'];

}
