<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Organization;
use App\Models\PersonalFilter;
use App\Support\FilterChoices;
use App\Support\ViewerScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $choices = FilterChoices::forViewer();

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
     * @return array<string, array<int, mixed>>
     */
    private function choiceRules(): array
    {
        $choices = FilterChoices::forViewer();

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
