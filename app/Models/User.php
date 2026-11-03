<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\ProductInteractionType;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use MongoDB\Laravel\Auth\User as Authenticatable;
use MongoDB\Laravel\Relations\BelongsToMany;

#[Connection('mongodb')]
#[Table('users')]
#[Hidden(['password', 'remember_token'])]
#[UseFactory(UserFactory::class)]
final class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function getRememberToken(): ?string
    {
        $rememberToken = $this->getAttributes()['remember_token'] ?? null;

        return $rememberToken === null ? null : (string) $rememberToken;
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function meals(): HasMany
    {
        return $this->hasMany(Meal::class);
    }

    public function weekMenus(): HasMany
    {
        return $this->hasMany(WeekMenu::class);
    }

    public function productInteractions(): HasMany
    {
        return $this->hasMany(ProductInteraction::class);
    }

    /**
     * Records implicit feedback on a product for the recommender.
     */
    public function recordInteraction(ProductInteractionType $type, string $barcode, ?string $sourceBarcode = null): void
    {
        if (! $this->exists) {
            return;
        }

        $this->productInteractions()->create([
            'type' => $type,
            'barcode' => $barcode,
            'source_barcode' => $sourceBarcode,
        ]);
    }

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
        ];
    }
}
