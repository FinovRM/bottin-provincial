<?php

namespace App\Http\Controllers\Bottin;

use App\Enums\OrganizationLevel;
use App\Http\Controllers\Controller;
use App\Models\MemberRole;
use App\Models\Organization;
use App\Models\PersonalFilter;
use App\Models\RoleGroup;
use App\Support\ViewerScope;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $query = $request->string('q')->trim()->toString();
        $regionId = $request->string('region_id')->trim()->toString();
        $localId = $request->string('local_id')->trim()->toString();
        $role = $request->string('role')->trim()->toString();
        $groupId = $request->string('group_id')->trim()->toString();
        $myDirection = $request->boolean('my_direction');
        $myLevel = $request->boolean('my_level');
        $myOrganization = $request->boolean('my_organization');
        $personalFilterId = $request->string('personal_filter_id')->trim()->toString();

        [$scopedOrganizations, $directionOrganizations] = $this->scope();

        $personalFilter = $personalFilterId !== '' ? $this->ownPersonalFilter($personalFilterId) : null;

        $memberRoles = $this->filteredMemberRoles(
            $query, $regionId, $localId, $role, $groupId, $myDirection, $myLevel, $myOrganization, $scopedOrganizations, $directionOrganizations, $personalFilter
        );

        // "Même niveau" / "Niveau inférieur" follow the viewer: their own level, then the one right below.
        [$sameLevel, $lowerLevel] = $this->levels();
        $regions = $scopedOrganizations->where('level', $sameLevel)->sortBy('name');
        $locals = $lowerLevel
            ? $scopedOrganizations->where('level', $lowerLevel)
                ->when($regionId !== '', fn ($locals) => $locals->where('parent_id', (int) $regionId))
                ->sortBy('name')
            : collect();

        $roles = MemberRole::whereIn('organization_id', $scopedOrganizations->pluck('id'))
            ->distinct()
            ->orderBy('role')
            ->pluck('role');

        return view('bottin.dashboard', [
            'memberRoles' => $memberRoles,
            'regions' => $regions,
            'locals' => $locals,
            'roles' => $roles,
            // The groups of the visible organizations.
            'groups' => RoleGroup::whereIn('id', $scopedOrganizations->pluck('role_group_id')->filter()->unique())->orderBy('name')->get(),
            'showRegionFilter' => $regions->count() > 1,
            'showLocalFilter' => $locals->isNotEmpty(),
            'regionLabel' => 'Même niveau',
            'localLabel' => 'Niveau inférieur',
            'showMyDirectionFilter' => $directionOrganizations->isNotEmpty(),
            'showMyLevelFilter' => ViewerScope::ownOrganization() !== null,
            'showMyOrganizationFilter' => ViewerScope::ownOrganization() !== null,
            'personalFilters' => $this->ownPersonalFilters(),
            'query' => $query,
            'regionId' => $regionId,
            'localId' => $localId,
            'role' => $role,
            'groupId' => $groupId,
            'myDirection' => $myDirection,
            'myLevel' => $myLevel,
            'myOrganization' => $myOrganization,
            'personalFilterId' => $personalFilterId,
            'identity' => ViewerScope::identity(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $request->string('q')->trim()->toString();
        $regionId = $request->string('region_id')->trim()->toString();
        $localId = $request->string('local_id')->trim()->toString();
        $role = $request->string('role')->trim()->toString();
        $groupId = $request->string('group_id')->trim()->toString();
        $myDirection = $request->boolean('my_direction');
        $myLevel = $request->boolean('my_level');
        $myOrganization = $request->boolean('my_organization');
        $personalFilterId = $request->string('personal_filter_id')->trim()->toString();

        [$scopedOrganizations, $directionOrganizations] = $this->scope();

        $personalFilter = $personalFilterId !== '' ? $this->ownPersonalFilter($personalFilterId) : null;

        $memberRoles = $this->filteredMemberRoles(
            $query, $regionId, $localId, $role, $groupId, $myDirection, $myLevel, $myOrganization, $scopedOrganizations, $directionOrganizations, $personalFilter
        );

        return response()->streamDownload(function () use ($memberRoles) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['Organisation', 'Fonction', 'Nom', 'Courriel', 'Cellulaire / Téléphone', 'Poste']);

            foreach ($memberRoles as $memberRole) {
                fputcsv($handle, [
                    $memberRole->organization->name,
                    $memberRole->role,
                    $memberRole->member->name,
                    $memberRole->member->email,
                    $memberRole->member->cell_phone ?: '',
                    $memberRole->member->extension ?: '',
                ]);
            }

            fclose($handle);
        }, 'bottin.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * @return Collection<int, MemberRole>
     */
    private function filteredMemberRoles(
        string $query,
        string $regionId,
        string $localId,
        string $role,
        string $groupId,
        bool $myDirection,
        bool $myLevel,
        bool $myOrganization,
        Collection $scopedOrganizations,
        Collection $directionOrganizations,
        ?PersonalFilter $personalFilter = null,
    ): Collection {
        $memberRoles = MemberRole::query()
            ->with(['member', 'organization'])
            ->when($query !== '', fn ($memberRoles) => $memberRoles->where(function ($memberRoles) use ($query) {
                $memberRoles->where('role', 'like', "%{$query}%")
                    ->orWhereHas('member', fn ($members) => $members->where('name', 'like', "%{$query}%"));
            }));

        if ($personalFilter) {
            // A personal filter replaces the usual scope entirely, like "ma direction".
            $memberRoles->whereIn('organization_id', $this->personalFilterOrganizationIds($personalFilter, $scopedOrganizations));

            if (! empty($personalFilter->roles)) {
                $memberRoles->whereIn('role', $personalFilter->roles);
            }
        } elseif ($myDirection || $myLevel || $myOrganization) {
            // "Mon parent", "Mon niveau" and "Mon organisation" replace the usual scope entirely:
            // only the organization(s) immediately above, those at the viewer's own level,
            // and/or the viewer's own.
            $memberRoles->whereIn('organization_id', collect()
                ->when($myDirection, fn ($ids) => $ids->merge($directionOrganizations->pluck('id')))
                ->when($myLevel && ViewerScope::ownOrganization(), fn ($ids) => $ids->merge(
                    $scopedOrganizations->where('level', ViewerScope::ownOrganization()->level)->pluck('id')
                ))
                ->when($myOrganization, fn ($ids) => $ids->push(ViewerScope::ownOrganization()?->id))
                ->filter());
        } else {
            $memberRoles->whereIn('organization_id', $scopedOrganizations->pluck('id'));

            // A region or a local includes everything below it (e.g. sous-local organizations).
            $filterId = $localId !== '' ? $localId : $regionId;
            if ($filterId !== '') {
                $memberRoles->whereIn('organization_id', Organization::subtreeIds(Organization::all(['id', 'parent_id']), [(int) $filterId]));
            }
        }

        $results = $memberRoles
            ->when(! $personalFilter && $role !== '', fn ($memberRoles) => $memberRoles->where('role', $role))
            ->when($groupId !== '', fn ($memberRoles) => $memberRoles->whereHas('organization', fn ($organizations) => $organizations->where('role_group_id', $groupId)))
            ->get();

        $permittedRoleNamesByOrganization = $this->permittedRoleNamesByOrganization(
            Organization::whereIn('id', $results->pluck('organization_id')->unique())->get()
        );

        return $results
            ->filter(function (MemberRole $memberRole) use ($permittedRoleNamesByOrganization) {
                $permitted = $permittedRoleNamesByOrganization->get($memberRole->organization_id);

                return $permitted === null || in_array($memberRole->role, $permitted, true);
            })
            ->sortBy([
                ['organization.name', 'asc'],
                ['role', 'asc'],
                ['member.name', 'asc'],
            ]);
    }

    /**
     * For each given organization, its permitted role names (see
     * Organization::usableRoleNames()), with role groups loaded in one query.
     *
     * @param  Collection<int, Organization>  $organizations
     * @return SupportCollection<int, ?array<int, string>>
     */
    private function permittedRoleNamesByOrganization(Collection $organizations): SupportCollection
    {
        $organizations->loadMissing('roleGroup.roles');

        return $organizations->mapWithKeys(function (Organization $organization) {
            return [$organization->id => $organization->usableRoleNames()];
        });
    }

    /**
     * @return array<int, int>
     */
    private function personalFilterOrganizationIds(PersonalFilter $personalFilter, Collection $scopedOrganizations): array
    {
        $regionIds = array_map('intval', $personalFilter->region_ids ?? []);
        $localIds = array_map('intval', $personalFilter->local_ids ?? []);

        if (empty($regionIds) && empty($localIds)) {
            return $scopedOrganizations->pluck('id')->all();
        }

        $ids = Organization::subtreeIds(Organization::all(['id', 'parent_id']), [...$regionIds, ...$localIds]);

        return $scopedOrganizations->whereIn('id', $ids)->pluck('id')->all();
    }

    private function ownPersonalFilter(string $id): ?PersonalFilter
    {
        $principal = ViewerScope::principal();

        return PersonalFilter::where('filterable_type', $principal::class)
            ->where('filterable_id', $principal->id)
            ->find($id);
    }

    /**
     * @return Collection<int, PersonalFilter>
     */
    private function ownPersonalFilters(): Collection
    {
        $principal = ViewerScope::principal();

        return PersonalFilter::where('filterable_type', $principal::class)
            ->where('filterable_id', $principal->id)
            ->orderBy('name')
            ->get();
    }

    /**
     * The viewer's own level and the one right below it (null at the lowest
     * level). Several roles and none chosen: a local member's access.
     *
     * @return array{0: OrganizationLevel, 1: ?OrganizationLevel}
     */
    private function levels(): array
    {
        $sameLevel = ViewerScope::ownOrganization()?->level ?? OrganizationLevel::Local;

        return [$sameLevel, $sameLevel->childLevel()];
    }

    /**
     * @return array{0: Collection<int, Organization>, 1: Collection<int, Organization>}
     */
    private function scope(): array
    {
        return ViewerScope::resolve();
    }
}
