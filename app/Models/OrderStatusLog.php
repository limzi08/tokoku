<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderStatusLog extends Model
{
    const UPDATED_AT = null; // tabel ini hanya punya created_at

    protected $fillable = ['order_id', 'status', 'changed_by'];
}
