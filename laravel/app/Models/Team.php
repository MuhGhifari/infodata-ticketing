<?php

namespace App\Models;

use App\Enums\StatusCategory;
use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'code', 'color', 'is_active'])]
class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('is_lead');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function leads(): BelongsToMany
    {
        return $this->members()->wherePivot('is_lead', true);
    }

    /**
     * Active statuses in board order.
     *
     * @return HasMany<Status, $this>
     */
    public function statuses(): HasMany
    {
        return $this->hasMany(Status::class)->whereNull('archived_at')->orderBy('position');
    }

    /**
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function firstStatusIn(StatusCategory $category): ?Status
    {
        return $this->statuses()->where('category', $category)->first();
    }

    /**
     * The status new tickets start in: the first Open-category status.
     */
    public function defaultStatus(): ?Status
    {
        return $this->firstStatusIn(StatusCategory::Open);
    }
}
