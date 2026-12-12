<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    protected $table = 'patients';

    protected $guarded = [];

    public $timestamps = false;

    protected $casts = [
        'birthday' => 'date',
        'created_at' => 'datetime',
        'archived' => 'boolean',
        'archived_at' => 'datetime'
    ];

    public function medicalHistories()
    {
        return $this->hasMany(MedicalHistory::class, 'patient_id');
    }

    public function examinations()
    {
        return $this->hasMany(Examination::class, 'patient_id');
    }

    public function treatments()
    {
        return $this->hasMany(Treatment::class, 'patient_id');
    }
}
