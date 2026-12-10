<?php

namespace Tests\Feature;

use App\Enums\OrganizationLevel;
use App\Models\Admin;
use App\Models\Member;
use App\Models\Organization;
use App\Models\RoleGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SublocalOrganizationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * provincial → regional → AHM (local) → Tournoi (sous-local)
     *
     * @return array<string, Organization>
     */
    private function tree(): array
    {
        $provincial = Organization::factory()->provincial()->create(['name' => 'Provincial']);
        $regional = Organization::factory()->regional($provincial)->inGroup('Région')->create(['name' => 'Régional']);
        $ahm = Organization::factory()->local($regional)->inGroup('AHM')->create(['name' => 'AHM Locale']);
        $tournoi = RoleGroup::create(['name' => 'Tournoi']);
        $ahm->roleGroup->childGroups()->attach($tournoi);

        return compact('provincial', 'regional', 'ahm', 'tournoi');
    }

    private function addMember(Organization $organization, string $name): Member
    {
        $member = Member::create(['name' => $name, 'email' => str($name)->slug().'@example.com']);
        $organization->memberRoles()->create(['member_id' => $member->id, 'role' => 'Bénévole']);

        return $member;
    }

    public function test_an_ahm_responsable_can_add_a_tournoi_child_at_the_sous_local_level(): void
    {
        $tree = $this->tree();

        $this->actingAs($tree['ahm'])->get('/organisations/ajouter')->assertOk()->assertSee('Tournoi')->assertDontSee('Région');

        $this->actingAs($tree['ahm'])->post('/organisations', [
            'name' => 'Tournoi Pee-Wee',
            'role_group_id' => $tree['tournoi']->id,
            'responsable_name' => 'Resp Tournoi',
            'responsable_email' => 'tournoi@example.com',
            'responsable_email_confirmation' => 'tournoi@example.com',
        ])->assertRedirect(route('dashboard.properties'));

        $this->assertDatabaseHas('organizations', [
            'name' => 'Tournoi Pee-Wee',
            'parent_id' => $tree['ahm']->id,
            'level' => OrganizationLevel::Sublocal->value,
            'role_group_id' => $tree['tournoi']->id,
        ]);
        $this->actingAs($tree['ahm'])->get('/proprietes')->assertSeeInOrder(['Organisations enfant', 'Tournoi', 'Tournoi Pee-Wee']);
    }

    public function test_a_group_not_permitted_by_the_parents_group_is_refused(): void
    {
        $tree = $this->tree();

        $this->actingAs($tree['ahm'])->post('/organisations', [
            'name' => 'Autre',
            'role_group_id' => $tree['regional']->role_group_id,
            'responsable_name' => 'Resp',
            'responsable_email' => 'resp@example.com',
            'responsable_email_confirmation' => 'resp@example.com',
        ])->assertSessionHasErrors('role_group_id');
    }

    public function test_a_group_without_child_groups_cannot_add_children(): void
    {
        $tree = $this->tree();
        $tree['ahm']->roleGroup->childGroups()->detach();

        $this->actingAs($tree['ahm'])->get('/organisations/ajouter')->assertForbidden();
        $this->actingAs($tree['ahm'])->get('/proprietes')->assertOk()->assertDontSee('Organisations enfant');
    }

    public function test_a_sous_local_organization_cannot_add_children(): void
    {
        $tree = $this->tree();
        $child = Organization::factory()->create(['parent_id' => $tree['ahm']->id, 'level' => OrganizationLevel::Sublocal, 'role_group_id' => $tree['tournoi']->id]);
        $tree['tournoi']->childGroups()->attach($tree['regional']->role_group_id);

        $this->actingAs($child)->get('/organisations/ajouter')->assertForbidden();
    }

    public function test_sous_local_members_are_visible_and_included_in_the_local_and_region_filters(): void
    {
        $tree = $this->tree();
        $child = Organization::factory()->create(['name' => 'Tournoi Pee-Wee', 'parent_id' => $tree['ahm']->id, 'level' => OrganizationLevel::Sublocal]);
        $this->addMember($child, 'Membre Tournoi');
        $this->addMember($tree['ahm'], 'Membre AHM');

        $viewer = $this->viewerOf($tree['regional']);
        $this->actingAs($viewer, 'member')->get('/bottin/membres')->assertSee('Membre Tournoi');
        $this->actingAs($viewer, 'member')->get('/bottin/membres?local_id='.$tree['ahm']->id)->assertSee('Membre Tournoi')->assertSee('Membre AHM');
        $this->actingAs($viewer, 'member')->get('/bottin/membres?region_id='.$tree['regional']->id)->assertSee('Membre Tournoi');

        // A member of the AHM sees its sous-local children too.
        $this->actingAs($this->viewerOf($tree['ahm']), 'member')->get('/bottin/membres')->assertSee('Membre Tournoi');
    }

    public function test_the_admin_sets_the_child_groups_of_a_group(): void
    {
        $tree = $this->tree();
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret-password']);
        $franchise = RoleGroup::create(['name' => 'Franchise']);
        $ahmGroup = $tree['ahm']->roleGroup;

        $this->actingAs($admin, 'admin')->put("/admin/proprietes/groupes/{$ahmGroup->id}/enfants", [
            'child_group_ids' => [$tree['tournoi']->id, $franchise->id],
        ])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing(['Franchise', 'Tournoi'], $ahmGroup->childGroups()->pluck('name')->all());

        $this->actingAs($admin, 'admin')->put("/admin/proprietes/groupes/{$ahmGroup->id}/enfants", [
            'child_group_ids' => [$ahmGroup->id],
        ])->assertSessionHasErrors('child_group_ids.0');

        $this->actingAs($admin, 'admin')->get('/admin/proprietes')->assertSee("Groupes d'organisations-enfants permis", false);
    }

    public function test_the_federation_and_a_region_can_add_a_tournoi_directly(): void
    {
        $tree = $this->tree();
        $tree['provincial']->update(['role_group_id' => RoleGroup::create(['name' => 'Fédération'])->id]);
        $tree['provincial']->roleGroup->childGroups()->attach($tree['tournoi']);
        $tree['regional']->roleGroup->childGroups()->attach($tree['tournoi']);

        foreach (['provincial' => OrganizationLevel::Regional, 'regional' => OrganizationLevel::Local] as $key => $childLevel) {
            $this->actingAs($tree[$key])->post('/organisations', [
                'name' => "Tournoi {$key}",
                'role_group_id' => $tree['tournoi']->id,
                'responsable_name' => 'Resp',
                'responsable_email' => "{$key}@example.com",
                'responsable_email_confirmation' => "{$key}@example.com",
            ])->assertRedirect(route('dashboard.properties'));

            $this->assertDatabaseHas('organizations', [
                'name' => "Tournoi {$key}",
                'parent_id' => $tree[$key]->id,
                'level' => $childLevel->value,
                'role_group_id' => $tree['tournoi']->id,
            ]);
        }
    }
}
