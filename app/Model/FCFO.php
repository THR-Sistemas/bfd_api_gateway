<?php

namespace App\Model;


use Illuminate\Database\Eloquent\Model;

class FCFO extends Model
{

    protected $connection= 'sqlsrv';

    protected $table = 'FCFO';

}
