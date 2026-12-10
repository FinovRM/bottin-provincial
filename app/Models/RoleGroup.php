<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A named group of roles, defined by the admins: some required, others allowed.
 */
#[Fillable(['name'])]
class RoleGroup extends Model
{
    /**
     * @return HasMany<RoleGroupRole, $this>
     */
    public function roles(): HasMany
    {
        return $this->hasMany(RoleGroupRole::class)->orderBy('name');
    }
}
