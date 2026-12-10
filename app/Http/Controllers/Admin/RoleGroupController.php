<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RoleGroup;
use App\Models\RoleGroupRole;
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
        $roleGroup->delete();

        return $this->back('Groupe supprimé.');
    }

    public function storeRole(Request $request, RoleGroup $roleGroup): RedirectResponse
    {
        $validated = $request->validateWithBag('group'.$roleGroup->id, [
            'role_name' => ['required', 'string', 'max:255', Rule::unique('role_group_roles', 'name')->where('role_group_id', $roleGroup->id)],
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
            'role_name' => ['required', 'string', 'max:255', Rule::unique('role_group_roles', 'name')->where('role_group_id', $roleGroup->id)->ignore($role)],
            'required' => ['required', 'boolean'],
        ], ['role_name.unique' => 'Ce rôle fait déjà partie du groupe.']);

        $role->update([
            'name' => trim($validated['role_name']),
            'required' => (bool) $validated['required'],
        ]);

        return $this->back('Rôle modifié.');
    }

    public function destroyRole(RoleGroup $roleGroup, RoleGroupRole $role): RedirectResponse
    {
        $role->delete();

        return $this->back('Rôle retiré.');
    }

    private function back(string $status): RedirectResponse
    {
        return redirect()->to(route('admin.properties').'#groupes-roles')->with('status', $status);
    }
}
