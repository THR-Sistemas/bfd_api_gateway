<?php

namespace App\Model;


use Illuminate\Database\Eloquent\Model;

class OrdersMigrateds extends Model
{

    protected $table = 'orders_migreteds';


    protected $fillable = ['ml_order_id', 'idmov'];
}
