<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class User extends Authenticatable
{
    protected $table = 'users';

    protected $attributes = [
        'active' => true,
    ];
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'first_name',
        'surname',
        'cpf',
        'gender_id',
        'email',
        'mobile_number',
        'born_date',
        'address_id',
        'password',
        'active',
        'profile_picture'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'cpf',
        'born_date',
        'mobile_number',
        'email',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }

    public function gender(): HasOne
    {
        return $this->hasOne(Gender::class, 'id', 'gender_id');
    }

    public function address(): HasOne
    {
        return $this->hasOne(Address::class, 'user_id');
    }

    public function publication_id(): HasMany
    {
        return $this->hasMany(Publication::class, 'user_id', 'id');
    }

    public function comment_id(): HasMany
    {
        return $this->hasMany(Comment::class, 'user_id', 'id');
    }

    public function communities(): BelongsToMany
    {
        return $this->belongsToMany(Community::class, 'community_user', 'user_id', 'community_id')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function isAdminOf(Community|int $community): bool
    {
        $communityId = $community instanceof Community ? $community->id : $community;

        return $this->communities()
            ->where('communities.id', $communityId)
            ->wherePivot('role', 'admin')
            ->exists();
    }

    public function isMemberOf(Community|int $community): bool
    {
        $communityId = $community instanceof Community ? $community->id : $community;

        return $this->communities()->where('communities.id', $communityId)->exists();
    }
}
