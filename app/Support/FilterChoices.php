<?php

namespace App\Support;

use App\Enums\OrganizationLevel;
use App\Models\MemberRole;
use App\Models\Organization;
use App\Models\RoleGroup;

/**
 * What the selection assistant offers a visitor: personal filters on the profile
 * page and the search assistant on the bottin's home page.
 */
class FilterChoices
{
    /**
     * The choices a personal filter may hold: only what the visitor's role may see.
     * "Même niveau": the organizations at the visitor's own level. "Niveau inférieur":
     * every organization below that level, at any depth — each tagged with its
     * same-level ancestor (parent_id_at_level) and all its ancestors up to it
     * (ancestor_ids) for the selection assistant.
     *
     * @return array{regions: Collection, assistantRegions: Collection, locals: Collection, roles: Collection, roleOrganizationIds: Collection}
     */
    public static function forViewer(): array
    {
        [$scopedOrganizations] = ViewerScope::resolve();

        // Several roles and none chosen: a local member's access.
        $sameLevel = ViewerScope::ownOrganization()?->level ?? OrganizationLevel::Local;

        $regions = $scopedOrganizations->where('level', $sameLevel)->sortBy('name');

        $byId = $scopedOrganizations->keyBy('id');
        $locals = $scopedOrganizations
            ->filter(fn (Organization $organization) => $organization->level->rank() > $sameLevel->rank())
            ->each(function (Organization $organization) use ($byId, $sameLevel) {
                // Its ancestors up to (and including) the same-level one.
                $ancestorIds = [];
                $ancestor = $byId->get($organization->parent_id);
                while ($ancestor && $ancestor->level->rank() >= $sameLevel->rank()) {
                    $ancestorIds[] = $ancestor->id;
                    if ($ancestor->level === $sameLevel) {
                        break;
                    }
                    $ancestor = $byId->get($ancestor->parent_id);
                }
                $organization->ancestor_ids = $ancestorIds;
                $organization->parent_id_at_level = $ancestor?->level === $sameLevel ? $ancestor->id : null;
            })
            ->sortBy('name');

        $assistantRegions = $regions;

        $memberRoles = MemberRole::whereIn('organization_id', $scopedOrganizations->pluck('id'))
            ->get(['role', 'organization_id']);

        return [
            // The groups of the visible organizations, for the selection assistant.
            'groups' => RoleGroup::whereIn('id', $scopedOrganizations->pluck('role_group_id')->filter()->unique())->orderBy('name')->get(),
            'regions' => $regions,
            'assistantRegions' => $assistantRegions,
            'locals' => $locals,
            'roles' => $memberRoles->pluck('role')->unique()->sort()->values(),
            // Organizations where each role is held, for the selection assistant.
            'roleOrganizationIds' => $memberRoles->groupBy('role')
                ->map(fn ($roles) => $roles->pluck('organization_id')->unique()->values()),
        ];
    }
}
