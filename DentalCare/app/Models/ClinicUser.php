<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class ClinicUser extends Authenticatable
{
    protected $table = 'users';

    public $timestamps = false;

    protected $fillable = [
        'username',
        'full_name',
        'role',
        'password',
        'status'
    ];

    protected $hidden = [
        'password'
    ];
}
