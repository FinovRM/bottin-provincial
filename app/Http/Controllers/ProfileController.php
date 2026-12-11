<?php

namespace App\Http\Controllers;

use App\Enums\OrganizationLevel;
use App\Models\Member;
use App\Models\MemberRole;
use App\Models\Organization;
use App\Models\PersonalFilter;
use App\Models\RoleGroup;
use App\Support\ViewerScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function index(): View
    {
        // Only members reach this page: responsables stay on their organization's properties.
        /** @var Member $member */
        $member = Auth::guard('member')->user();
        $primaryRole = $member->primaryRole();

        $coordinates = [
            'name' => $member->name,
            'role' => $primaryRole?->role ?? '—',
            'organization' => $primaryRole?->organization->name ?? '—',
            'email' => $member->email,
            'cell_phone' => $member->cell_phone,
            'extension' => $member->extension,
        ];

        $choices = $this->filterChoices();

        return view('profile.index', [
            'coordinates' => $coordinates,
            'regions' => $choices['regions'],
            'assistantRegions' => $choices['assistantRegions'],
            'locals' => $choices['locals'],
            'roles' => $choices['roles'],
            'roleOrganizationIds' => $choices['roleOrganizationIds'],
            'groups' => $choices['groups'],
            'personalFilters' => ViewerScope::principal()->personalFilters()->orderBy('name')->get(),
            'identity' => ViewerScope::identity(),
        ]);
    }

    public function storeFilter(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            ...$this->choiceRules(),
        ]);

        ViewerScope::principal()->personalFilters()->create($validated);

        return redirect()->route('profile')->with('status', 'Filtre ajouté.');
    }

    public function updateFilter(Request $request, PersonalFilter $personalFilter): RedirectResponse
    {
        $principal = ViewerScope::principal();

        abort_unless(
            $personalFilter->filterable_type === $principal::class && $personalFilter->filterable_id === $principal->id,
            403
        );

        $validated = $request->validate($this->choiceRules());

        $personalFilter->update([
            'region_ids' => $validated['region_ids'] ?? [],
            'local_ids' => $validated['local_ids'] ?? [],
            'roles' => $validated['roles'] ?? [],
        ]);

        return redirect()->route('profile')->with('status', 'Filtre mis à jour.');
    }

    public function destroyFilter(PersonalFilter $personalFilter): RedirectResponse
    {
        $principal = ViewerScope::principal();

        abort_unless(
            $personalFilter->filterable_type === $principal::class && $personalFilter->filterable_id === $principal->id,
            403
        );

        $personalFilter->delete();

        return redirect()->route('profile')->with('status', 'Filtre supprimé.');
    }

    /**
     * The choices a personal filter may hold: only what the visitor's role may see.
     * "Même niveau": the organizations at the visitor's own level. "Niveau inférieur":
     * every organization below that level, at any depth — each tagged with its
     * same-level ancestor (parent_id_at_level) and all its ancestors up to it
     * (ancestor_ids) for the selection assistant.
     *
     * @return array{regions: Collection, assistantRegions: Collection, locals: Collection, roles: Collection, roleOrganizationIds: Collection}
     */
    private function filterChoices(): array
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

    /**
     * @return array<string, array<int, mixed>>
     */
    private function choiceRules(): array
    {
        $choices = $this->filterChoices();

        return [
            'region_ids' => ['array'],
            'region_ids.*' => ['integer', Rule::in($choices['regions']->pluck('id')->all())],
            'local_ids' => ['array'],
            'local_ids.*' => ['integer', Rule::in($choices['locals']->pluck('id')->all())],
            'roles' => ['array'],
            'roles.*' => ['string', Rule::in($choices['roles']->all())],
        ];
    }
}
