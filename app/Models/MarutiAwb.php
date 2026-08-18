<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarutiAwb extends Model
{
    protected $table = 'maruti_awbs';

    protected $fillable = [
        'awb_number',
        'status',
        'order_id',
        'assigned_at',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
