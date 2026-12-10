<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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

    /**
     * The groups this group's organizations may give their child organizations.
     *
     * @return BelongsToMany<RoleGroup, $this>
     */
    public function childGroups(): BelongsToMany
    {
        return $this->belongsToMany(RoleGroup::class, 'role_group_children', 'role_group_id', 'child_role_group_id')->orderBy('name');
    }

    /**
     * @return HasMany<Organization, $this>
     */
    public function organizations(): HasMany
    {
        return $this->hasMany(Organization::class);
    }

    /**
     * A role of this group was renamed: rename it on the members of every
     * organization in the group. Returns how many member roles were renamed.
     */
    public function renameMemberRoles(string $oldName, string $newName): int
    {
        $organizationIds = MemberRole::whereIn('organization_id', $this->organizations()->pluck('id'))
            ->where('role', $oldName)
            ->pluck('organization_id')
            ->unique();

        $count = MemberRole::whereIn('organization_id', $organizationIds)
            ->where('role', $oldName)
            ->update(['role' => $newName]);

        Organization::whereIn('id', $organizationIds)->get()->each->touch();

        return $count;
    }

    /**
     * A role of this group was removed: remove it from the members of every
     * organization in the group, deleting a member outright if they're left
     * without any role. Returns how many member roles were removed.
     */
    public function removeMemberRolesNamed(string $roleName): int
    {
        $memberRoles = MemberRole::whereIn('organization_id', $this->organizations()->pluck('id'))
            ->where('role', $roleName)
            ->with('member')
            ->get();

        foreach ($memberRoles as $memberRole) {
            $member = $memberRole->member;
            $memberRole->delete();

            if ($member->roles()->doesntExist()) {
                $member->delete();
            }
        }

        Organization::whereIn('id', $memberRoles->pluck('organization_id')->unique())->get()->each->touch();

        return $memberRoles->count();
    }
}
