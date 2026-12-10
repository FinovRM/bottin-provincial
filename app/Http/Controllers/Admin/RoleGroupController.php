<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RoleGroup;
use App\Models\RoleGroupRole;
use App\Rules\NotReservedRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The "Groupes et rôles" section of the admin properties page.
 */
class RoleGroupController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'group_name' => ['required', 'string', 'max:255', 'unique:role_groups,name'],
        ], ['group_name.unique' => 'Un groupe porte déjà ce nom.']);

        RoleGroup::create(['name' => trim($validated['group_name'])]);

        return $this->back('Groupe ajouté.');
    }

    public function update(Request $request, RoleGroup $roleGroup): RedirectResponse
    {
        $validated = $request->validateWithBag('group'.$roleGroup->id, [
            'group_name' => ['required', 'string', 'max:255', Rule::unique('role_groups', 'name')->ignore($roleGroup)],
        ], ['group_name.unique' => 'Un groupe porte déjà ce nom.']);

        $roleGroup->update(['name' => trim($validated['group_name'])]);

        return $this->back('Groupe renommé.');
    }

    public function destroy(RoleGroup $roleGroup): RedirectResponse
    {
        $count = $roleGroup->organizations()->count();
        if ($count > 0) {
            return redirect()->to(route('admin.properties').'#groupes-roles')
                ->withErrors(['group_name' => "Le groupe {$roleGroup->name} compte {$count} organisation(s) : il ne peut pas être supprimé."], 'group'.$roleGroup->id);
        }

        $roleGroup->delete();

        return $this->back('Groupe supprimé.');
    }

    /**
     * The groups this group's organizations may give their child organizations.
     */
    public function updateChildren(Request $request, RoleGroup $roleGroup): RedirectResponse
    {
        $validated = $request->validate([
            'child_group_ids' => ['array'],
            'child_group_ids.*' => ['integer', Rule::exists('role_groups', 'id'), Rule::notIn([$roleGroup->id])],
        ]);

        $roleGroup->childGroups()->sync($validated['child_group_ids'] ?? []);

        return $this->back("Groupes d'enfants de {$roleGroup->name} mis à jour.");
    }

    public function storeRole(Request $request, RoleGroup $roleGroup): RedirectResponse
    {
        $validated = $request->validateWithBag('group'.$roleGroup->id, [
            'role_name' => ['required', 'string', 'max:255', new NotReservedRole, Rule::unique('role_group_roles', 'name')->where('role_group_id', $roleGroup->id)],
            'required' => ['required', 'boolean'],
        ], ['role_name.unique' => 'Ce rôle fait déjà partie du groupe.']);

        $roleGroup->roles()->create([
            'name' => trim($validated['role_name']),
            'required' => (bool) $validated['required'],
        ]);

        return $this->back('Rôle ajouté.');
    }

    public function updateRole(Request $request, RoleGroup $roleGroup, RoleGroupRole $role): RedirectResponse
    {
        $validated = $request->validateWithBag('role'.$role->id, [
            'role_name' => ['required', 'string', 'max:255', new NotReservedRole, Rule::unique('role_group_roles', 'name')->where('role_group_id', $roleGroup->id)->ignore($role)],
            'required' => ['required', 'boolean'],
        ], ['role_name.unique' => 'Ce rôle fait déjà partie du groupe.']);

        $oldName = $role->name;
        $role->update([
            'name' => trim($validated['role_name']),
            'required' => (bool) $validated['required'],
        ]);

        $renamed = $oldName !== $role->name ? $roleGroup->renameMemberRoles($oldName, $role->name) : 0;

        return $this->back('Rôle modifié.'.($renamed ? " {$renamed} membre(s) renommé(s)." : ''));
    }

    public function destroyRole(RoleGroup $roleGroup, RoleGroupRole $role): RedirectResponse
    {
        $role->delete();
        $removed = $roleGroup->removeMemberRolesNamed($role->name);

        return $this->back('Rôle retiré.'.($removed ? " Retiré de {$removed} membre(s)." : ''));
    }

    private function back(string $status): RedirectResponse
    {
        return redirect()->to(route('admin.properties').'#groupes-roles')->with('status', $status);
    }
}
