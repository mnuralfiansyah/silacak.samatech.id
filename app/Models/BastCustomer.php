<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BastCustomer extends Model
{
    protected $table = 'bast_customers';

    protected $fillable = ['bast_id', 'customer_id'];
}
