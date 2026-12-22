<?php

namespace App\Models;

use App\Enums\RoleName;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'phone', 'avatar_url', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(Media::class);
    }

    public function attachedMedia(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }

    public function hasRole(RoleName|string $role): bool
    {
        $roleValue = $role instanceof RoleName ? $role->value : $role;

        if ($this->relationLoaded('roles')) {
            return $this->roles->contains('name', $roleValue);
        }

        return $this->roles()->where('name', $roleValue)->exists();
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(RoleName::Admin);
    }

    public function assignRole(RoleName|string $role): void
    {
        $roleEnum = $role instanceof RoleName ? $role : RoleName::tryFrom($role);
        $roleName = $roleEnum?->value ?? (string) $role;

        $roleModel = Role::firstOrCreate(
            ['name' => $roleName],
            ['display_name' => $roleEnum?->displayName() ?? ucfirst($roleName)],
        );

        $this->roles()->syncWithoutDetaching([$roleModel->id]);
        $this->unsetRelation('roles');
    }

    /**
     * @param  array<int, RoleName|string>  $roles
     */
    public function syncRoles(array $roles): void
    {
        $roleIds = collect($roles)
            ->map(function (RoleName|string $role): int {
                $roleEnum = $role instanceof RoleName ? $role : RoleName::tryFrom($role);
                $roleName = $roleEnum?->value ?? (string) $role;

                return Role::firstOrCreate(
                    ['name' => $roleName],
                    ['display_name' => $roleEnum?->displayName() ?? ucfirst($roleName)],
                )->id;
            })
            ->all();

        $this->roles()->sync($roleIds);
        $this->unsetRelation('roles');
    }
}
