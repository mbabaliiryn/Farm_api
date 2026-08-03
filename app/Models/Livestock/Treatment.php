<?php

namespace App\Models\Livestock;

use Illuminate\Database\Eloquent\Model;

class Treatment extends Model
{
    protected $fillable = [
        'business_id', 'branch_id', 'animal_id', 'date', 'diagnosis', 'treatment', 'medication',
        'medication_id', 'dosage', 'cost', 'veterinarian', 'follow_up_date',
        'administered_by', 'notes','status','condition', 'withdrawal_end_date'
    ];
    protected $casts = ['date' => 'date', 'follow_up_date' => 'date', 'withdrawal_end_date' => 'date'];

    public function business() { return $this->belongsTo(Business::class); }
    public function branch() { return $this->belongsTo(Branch::class); }

    public function animal() { return $this->belongsTo(Livestock::class, 'animal_id'); }
    public function administrator() { return $this->belongsTo(User::class, 'administered_by'); }
    public function medicationRel() { return $this->belongsTo(Medication::class, 'medication_id'); }

}
