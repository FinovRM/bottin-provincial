<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function create(Request $request): View
    {
        /** @var Organization $parent */
        $parent = Auth::user();

        Gate::authorize('create', [Organization::class, $parent]);

        return view('dashboard.organization-create', [
            'groups' => $parent->childGroupOptions(),
            'defaultGroupId' => $request->integer('group') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var Organization $parent */
        $parent = Auth::user();

        Gate::authorize('create', [Organization::class, $parent]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'role_group_id' => ['required', 'integer', Rule::in($parent->childGroupOptions()->pluck('id')->all())],
            'responsable_name' => ['required', 'string', 'max:255'],
            'responsable_email' => ['required', 'email', 'max:255', 'confirmed'],
        ], [
            'role_group_id.required' => 'Choisissez un groupe.',
            'role_group_id.in' => 'Ce groupe n\'est pas permis pour vos organisations-enfants.',
        ]);

        $child = $parent->children()->create([
            'name' => $validated['name'],
            'role_group_id' => $validated['role_group_id'],
            'level' => $parent->level->childLevel(),
        ]);

        $child->responsables()->create([
            'name' => $validated['responsable_name'],
            'email' => $validated['responsable_email'],
        ]);

        return redirect()->route('dashboard.properties');
    }

    public function edit(): View
    {
        /** @var Organization $organization */
        $organization = Auth::user();

        Gate::authorize('update', $organization);

        return view('dashboard.organization-edit', ['organization' => $organization]);
    }

    public function update(Request $request, Organization $organization): RedirectResponse
    {
        Gate::authorize('update', $organization);

        $rules = [
            'legal_name' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'province' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:255'],
            'business_number' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
        ];

        // A child organization's name is set by its parent at creation; only a
        // top-level (parentless) organization can rename itself.
        if ($organization->parent_id === null) {
            $rules['name'] = ['required', 'string', 'max:255'];
        }

        $validated = $request->validate($rules);

        $organization->update($validated);

        return redirect()->route('dashboard.properties');
    }

    public function editChild(Organization $organization): View
    {
        Gate::authorize('updateChild', $organization);

        return view('dashboard.organization-child-edit', [
            'organization' => $organization,
            'groups' => $this->childGroupChoices($organization),
        ]);
    }

    public function updateChild(Request $request, Organization $organization): RedirectResponse
    {
        Gate::authorize('updateChild', $organization);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'role_group_id' => ['required', 'integer', Rule::in($this->childGroupChoices($organization)->pluck('id')->all())],
        ], [
            'role_group_id.required' => 'Choisissez un groupe.',
            'role_group_id.in' => 'Ce groupe n\'est pas permis pour vos organisations-enfants.',
        ]);

        $organization->update($validated);

        return redirect()->route('dashboard.properties');
    }

    /**
     * The groups a child organization may be placed in: those its parent permits,
     * plus the one it already has.
     */
    private function childGroupChoices(Organization $child): Collection
    {
        /** @var Organization $parent */
        $parent = Auth::user();

        return $parent->childGroupOptions()
            ->when($child->roleGroup, fn ($groups) => $groups->push($child->roleGroup))
            ->unique('id')
            ->sortBy('name')
            ->values();
    }

    public function destroy(Organization $organization): RedirectResponse
    {
        Gate::authorize('delete', $organization);

        $organization->delete();

        return redirect()->route('dashboard.properties');
    }
}
