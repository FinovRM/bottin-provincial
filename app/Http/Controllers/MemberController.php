<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\MemberRole;
use App\Models\Organization;
use App\Rules\NotReservedRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MemberController extends Controller
{
    /**
     * How long, in minutes, an accepted declaration lets the responsable keep
     * adding members without seeing it again.
     */
    private const DECLARATION_MINUTES = 30;

    private const DECLARATION_KEY = 'members_declaration_confirmed_at';

    public function create(Request $request): View
    {
        /** @var Organization $organization */
        $organization = Auth::user();

        Gate::authorize('create', [MemberRole::class, $organization]);

        $confirmedAt = $request->session()->get(self::DECLARATION_KEY);

        if ($confirmedAt && now()->timestamp - $confirmedAt < self::DECLARATION_MINUTES * 60) {
            return $this->form($organization);
        }

        return view('auth.responsable-declaration');
    }

    public function createConfirmed(Request $request): View
    {
        /** @var Organization $organization */
        $organization = Auth::user();

        Gate::authorize('create', [MemberRole::class, $organization]);

        $request->validate(['responsable_confirmed' => ['accepted']]);

        $request->session()->put(self::DECLARATION_KEY, now()->timestamp);

        return $this->form($organization);
    }

    private function form(Organization $organization): View
    {
        $organization->load('roleGroup.roles', 'memberRoles');

        return view('dashboard.members-create', [
            'roleOptions' => $organization->usableRoleNames(),
            'groupRoles' => $organization->roleGroup?->roles ?? collect(),
            'missingRoles' => $organization->missingRequiredRoles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var Organization $organization */
        $organization = Auth::user();

        Gate::authorize('create', [MemberRole::class, $organization]);

        $roleOptions = $organization->usableRoleNames();

        $validated = $request->validate([
            'role' => ['required', 'string', 'max:255', new NotReservedRole, ...($roleOptions ? [Rule::in($roleOptions)] : [])],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'confirmed'],
            'cell_phone' => ['nullable', 'string', 'max:255'],
            'extension' => ['nullable', 'string', 'max:10'],
        ]);

        $member = Member::findOrCreateByEmail($validated['email'], $validated['name'], $validated['cell_phone'] ?? null, $validated['extension'] ?? null);

        $organization->memberRoles()->create([
            'member_id' => $member->id,
            'role' => $validated['role'],
        ]);

        $organization->touch();

        if ($request->input('next') === 'another') {
            $request->session()->put(self::DECLARATION_KEY, now()->timestamp);

            return redirect()->route('members.create')
                ->with('status', "Membre ajouté : {$member->name} ({$validated['role']}). Vous pouvez en ajouter un autre.");
        }

        $request->session()->forget(self::DECLARATION_KEY);

        return redirect()->route('dashboard.properties')->with('status', "Membre ajouté : {$member->name} ({$validated['role']}).");
    }

    public function destroy(MemberRole $memberRole): RedirectResponse
    {
        Gate::authorize('delete', $memberRole);

        $organization = $memberRole->organization;
        $member = $memberRole->member;
        $memberRole->delete();

        if ($member->roles()->doesntExist()) {
            $member->delete();
        }

        $organization->touch();

        return redirect()->route('dashboard.properties');
    }
}
