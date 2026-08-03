<?php

namespace App\Models\Livestock;

use Illuminate\Database\Eloquent\Model;

class AnimalSale extends Model
{
    protected $table = 'animal_sales';

    protected $fillable = [
        'user_id',
        'business_id',
        'branch_id',
        'animal_id',
        'sale_date',
        'buyer_name',
        'sale_price',
        'notes',
    ];

    protected $casts = [
        'sale_date' => 'date',
    ];

    public function animal() {
        return $this->belongsTo(Livestock::class, 'animal_id');
    }
}