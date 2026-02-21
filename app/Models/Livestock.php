<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Livestock extends Model
{
    protected $table = 'livestocks';
    protected $fillable = [
        'business_id', 'branch_id', 'tag_id', 'name', 'species', 'breed', 'gender', 'birth_date',
        'weight', 'status', 'location_id', 'mother_id', 'father_id',
        'purchase_date', 'purchase_price', 'source',    'animal_code',     'qr_code_path','batch_id','photo_path',
    ];
    protected $casts = ['birth_date' => 'date', 'purchase_date' => 'date'];

    public function business() { return $this->belongsTo(Business::class); }
    public function branch() { return $this->belongsTo(Branch::class); }

    public function location() { return $this->belongsTo(Location::class); }
    public function records() { return $this->hasMany(AnimalRecord::class, 'animal_id'); }
    public function treatments() { return $this->hasMany(Treatment::class, 'animal_id'); }
}
