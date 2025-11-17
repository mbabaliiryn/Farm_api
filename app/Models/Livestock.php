<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Livestock extends Model
{
    protected $table = 'livestocks';
    protected $fillable = [
        'tag_id', 'name', 'species', 'breed', 'gender', 'birth_date',
        'weight', 'status', 'location_id', 'mother_id', 'father_id',
        'purchase_date', 'purchase_price', 'source'
    ];
    protected $casts = ['birth_date' => 'date', 'purchase_date' => 'date'];

    public function location() { return $this->belongsTo(Location::class); }
    public function records() { return $this->hasMany(AnimalRecord::class, 'animal_id'); }
    public function treatments() { return $this->hasMany(Treatment::class, 'animal_id'); }
}
