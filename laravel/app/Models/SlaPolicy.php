<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\SlaUnit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['priority', 'amount', 'unit'])]
class SlaPolicy extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => Priority::class,
            'unit' => SlaUnit::class,
            'amount' => 'integer',
        ];
    }
}
