<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\RoleGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleGroupTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Admin
    {
        return Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret-password']);
    }

    public function test_a_guest_cannot_add_a_group(): void
    {
        $this->post('/admin/proprietes/groupes', ['group_name' => 'Ligue'])->assertRedirect(route('admin.login'));
        $this->assertDatabaseCount('role_groups', 0);
    }

    public function test_an_admin_manages_groups(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->post('/admin/proprietes/groupes', ['group_name' => 'Ligue'])->assertSessionHasNoErrors();
        $group = RoleGroup::firstOrFail();

        $this->post('/admin/proprietes/groupes', ['group_name' => 'Ligue'])->assertSessionHasErrors('group_name');

        $this->put("/admin/proprietes/groupes/{$group->id}", ['group_name' => 'Ligue régionale'])->assertSessionHasNoErrors();
        $this->assertSame('Ligue régionale', $group->fresh()->name);

        $this->get('/admin/proprietes')->assertOk()->assertSee('Groupes et rôles')->assertSee('Ligue régionale');

        $group->roles()->create(['name' => 'Président', 'required' => true]);
        $this->delete("/admin/proprietes/groupes/{$group->id}");
        $this->assertDatabaseCount('role_groups', 0);
        $this->assertDatabaseCount('role_group_roles', 0);
    }

    public function test_an_admin_manages_roles_within_a_group(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $group = RoleGroup::create(['name' => 'Organisation']);

        $this->post("/admin/proprietes/groupes/{$group->id}/roles", ['role_name' => 'Président', 'required' => 1])->assertSessionHasNoErrors();
        $this->post("/admin/proprietes/groupes/{$group->id}/roles", ['role_name' => 'Entraîneur', 'required' => 0])->assertSessionHasNoErrors();
        $this->post("/admin/proprietes/groupes/{$group->id}/roles", ['role_name' => 'Président', 'required' => 0])
            ->assertSessionHasErrorsIn("group{$group->id}", 'role_name');

        $role = $group->roles()->where('name', 'Entraîneur')->firstOrFail();
        $this->assertFalse($role->required);

        $this->put("/admin/proprietes/groupes/{$group->id}/roles/{$role->id}", ['role_name' => 'Entraîneur-chef', 'required' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($role->fresh()->required);
        $this->assertSame('Entraîneur-chef', $role->fresh()->name);

        $this->delete("/admin/proprietes/groupes/{$group->id}/roles/{$role->id}");
        $this->assertSame(['Président'], $group->roles()->pluck('name')->all());
    }

    public function test_a_role_cannot_be_reached_through_another_group(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $group = RoleGroup::create(['name' => 'A']);
        $other = RoleGroup::create(['name' => 'B']);
        $role = $other->roles()->create(['name' => 'Président', 'required' => true]);

        $this->delete("/admin/proprietes/groupes/{$group->id}/roles/{$role->id}")->assertNotFound();
    }
}
