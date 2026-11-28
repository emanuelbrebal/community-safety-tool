<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Community extends Model
{
    protected $table = 'communities';

    public $timestamps = false;

    protected $fillable = [
        'community',
        'active',
        'invite_code'
    ];

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class, 'community_id', 'id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'community_user', 'community_id', 'user_id')
            ->withPivot('role')
            ->withTimestamps();
    }
}
