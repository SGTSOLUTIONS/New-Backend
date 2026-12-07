<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'address',
        'profile',
        'role',
        'preferences', // <-- ADDED
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Include a public URL whenever the User model is serialized to JSON.
    protected $appends = [
        'profile_picture_url',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'preferences' => 'array', // <-- ADDED
        ];
    }

    /**
     * Public URL for the admin-managed employee profile picture.
     */
    public function getProfilePictureUrlAttribute(): ?string
    {
        if (empty($this->profile)) {
            return null;
        }

        // Keep absolute URLs usable if any older records already contain one.
        if (filter_var($this->profile, FILTER_VALIDATE_URL)) {
            return $this->profile;
        }

        return Storage::disk('public')->url($this->profile);
    }

    /**
     * User has one Employee profile.
     */
    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    /**
     * User has many custom notifications.
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}
