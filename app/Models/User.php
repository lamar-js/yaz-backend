<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Profile-screen preferences and their values for accounts that never changed them. */
    public const DEFAULT_PREFERENCES = [
        'autoplay_next' => true,
        'new_episode_alerts' => true,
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
            'password_changed_at' => 'datetime',
            'preferences' => 'array',
        ];
    }

    /**
     * Every preference, with defaults for the ones never set.
     *
     * @return array{autoplay_next: bool, new_episode_alerts: bool}
     */
    public function preferenceValues(): array
    {
        $saved = $this->preferences ?? [];

        return array_map(
            fn (string $key) => (bool) ($saved[$key] ?? self::DEFAULT_PREFERENCES[$key]),
            array_combine(array_keys(self::DEFAULT_PREFERENCES), array_keys(self::DEFAULT_PREFERENCES)),
        );
    }

    /**
     * @return HasMany<ListItem, $this>
     */
    public function listItems(): HasMany
    {
        return $this->hasMany(ListItem::class);
    }

    /**
     * @return HasMany<WatchProgress, $this>
     */
    public function watchProgress(): HasMany
    {
        return $this->hasMany(WatchProgress::class);
    }
}
