<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    protected $table = 'admin';
    
    protected $fillable = [
        'cpf',
        'first_name',
        'surname',
        'email',
        'mobile_number',
        'password',
        'community_id',
        'profile_picture',
        'active'
    ];

    protected $hidden = [
        'password',
        'cpf',
        'mobile_number',
        'email',
    ];

    public function community () {
        return $this->hasOne(Community::class, 'id', 'community_id'); 
    }
}
