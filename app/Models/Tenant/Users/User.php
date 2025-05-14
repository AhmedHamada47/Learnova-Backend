<?php

namespace App\Models\Tenant\Users;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements HasMedia ,FilamentUser
{
    use HasFactory, Notifiable, HasRoles, InteractsWithMedia,HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'type',
        'extra_info',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'extra_info' => 'array',
        ];
    }

    public function getAvatarAttribute(): string
    {
        // Check if the media relationship is already loaded
        if ($this->relationLoaded('media') && $this->media->isNotEmpty()) {
            $avatarMedia = $this->media->where('collection_name', 'avatars')->first();
            return $avatarMedia ? $avatarMedia->getUrl() : global_asset('images/avatar.png');
        }

        // Fallback to the existing method if the media relationship is not loaded
        if ($this->hasMedia('avatars')) {
            return $this->getFirstMediaUrl('avatars');
        }

        // Return default avatar from public folder
        return global_asset('images/avatar.png');
    }

    public function registerMediaCollections(): void
    {
        $disk = app('tenant.filesystem.disk');

        $this->addMediaCollection('default')
            ->useDisk($disk);

        $this->addMediaCollection('avatars')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->singleFile()
            ->useDisk($disk);
    }
    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }
}
