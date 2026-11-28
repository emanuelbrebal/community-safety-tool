<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommunityUser extends Model
{
    protected $table = 'community_user';

    protected $fillable = ['user_id', 'community_id', 'role'];
}
