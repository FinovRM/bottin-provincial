<?php

namespace Tests;

use App\Models\Member;
use App\Models\Organization;
use App\Models\RoleGroup;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** @var array<int, Member> */
    private array $viewers = [];

    /**
     * A member holding a single role in this organization — who sees the bottin
     * with this organization's scope (responsables no longer use the bottin).
     */
    protected function viewerOf(Organization $organization): Member
    {
        return $this->viewers[$organization->id] ??= tap(
            Member::create(['name' => 'Visiteur Test', 'email' => "visiteur-{$organization->id}@example.com"]),
            fn (Member $member) => $organization->memberRoles()->create(['member_id' => $member->id, 'role' => 'Rôle de test'])
        );
    }

    /**
     * Put the organization in the admin's role group of that name (created if
     * needed), adding these required and allowed roles to the group.
     *
     * @param  array<int, string>  $required
     * @param  array<int, string>  $allowed
     */
    protected function inRoleGroup(Organization $organization, array $required = [], array $allowed = [], string $name = 'Groupe test'): RoleGroup
    {
        $group = RoleGroup::firstOrCreate(['name' => $name]);

        foreach ([...array_fill_keys($required, true), ...array_fill_keys($allowed, false)] as $role => $isRequired) {
            $group->roles()->updateOrCreate(['name' => $role], ['required' => $isRequired]);
        }

        $organization->roleGroup()->associate($group)->save();
        $organization->unsetRelation('roleGroup');

        return $group;
    }
}
