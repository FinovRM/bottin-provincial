<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A role within a RoleGroup: required (exigé) or merely allowed (permis).
 */
#[Fillable(['name', 'required'])]
class RoleGroupRole extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'required' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<RoleGroup, $this>
     */
    public function roleGroup(): BelongsTo
    {
        return $this->belongsTo(RoleGroup::class);
    }
}
