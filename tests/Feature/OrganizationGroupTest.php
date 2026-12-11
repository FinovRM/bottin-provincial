<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Member;
use App\Models\Organization;
use App\Models\RoleGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class OrganizationGroupTest extends TestCase
{
    use RefreshDatabase;

    /**
     * provincial
     *   └─ regional (group Région)
     *        ├─ localOrg (group AHM)
     *        └─ localLeague (group Ligue)
     *
     * @return array<string, Organization>
     */
    private function tree(): array
    {
        $provincial = Organization::factory()->provincial()->create(['name' => 'Provincial']);
        $regional = Organization::factory()->regional($provincial)->inGroup('Région')->create(['name' => 'Régional']);
        $localOrg = Organization::factory()->local($regional)->inGroup('AHM')->create(['name' => 'AHM Local']);
        $localLeague = Organization::factory()->local($regional)->ligue()->create(['name' => 'Ligue Locale']);
        $regional->roleGroup->childGroups()->attach([$localOrg->role_group_id, $localLeague->role_group_id]);

        return compact('provincial', 'regional', 'localOrg', 'localLeague');
    }

    private function addRole(Organization $organization, string $name, string $email, string $role = 'Bénévole'): Member
    {
        $member = Member::create(['name' => $name, 'email' => $email]);
        $organization->memberRoles()->create(['member_id' => $member->id, 'role' => $role]);

        return $member;
    }

    public function test_a_parent_organization_can_create_a_league_child(): void
    {
        $tree = $this->tree();

        $response = $this->actingAs($tree['regional'])->post('/organisations', [
            'name' => 'Ligue Yamaska',
            'role_group_id' => $tree['localLeague']->role_group_id,
            'responsable_name' => 'Resp Ligue',
            'responsable_email' => 'ligue-yamaska@example.com',
            'responsable_email_confirmation' => 'ligue-yamaska@example.com',
        ]);

        $response->assertRedirect(route('dashboard.properties'));
        $this->assertDatabaseHas('organizations', [
            'name' => 'Ligue Yamaska',
            'parent_id' => $tree['regional']->id,
            'role_group_id' => $tree['localLeague']->role_group_id,
        ]);
    }

    public function test_the_create_form_offers_the_admins_groups(): void
    {
        $tree = $this->tree();
        RoleGroup::create(['name' => 'Tournoi']);
        $tree['regional']->roleGroup->childGroups()->attach(RoleGroup::where('name', 'Région')->value('id'));

        $this->actingAs($tree['regional'])->get('/organisations/ajouter?group='.$tree['localLeague']->role_group_id)
            ->assertOk()
            ->assertSeeInOrder(['AHM', 'Ligue', 'Région'])
            ->assertDontSee('Tournoi')
            ->assertSee('value="'.$tree['localLeague']->role_group_id.'"'."\n".'                                checked', false);
    }

    public function test_a_child_cannot_be_created_without_a_group(): void
    {
        $tree = $this->tree();

        $this->actingAs($tree['regional'])->post('/organisations', [
            'name' => 'Sans groupe',
            'responsable_name' => 'Resp',
            'responsable_email' => 'resp@example.com',
            'responsable_email_confirmation' => 'resp@example.com',
        ])->assertSessionHasErrors('role_group_id');

        $this->assertDatabaseMissing('organizations', ['name' => 'Sans groupe']);
    }

    public function test_the_properties_page_splits_children_into_group_sections(): void
    {
        $tree = $this->tree();

        $response = $this->actingAs($tree['regional'])->get('/proprietes');

        $response->assertOk();
        $response->assertSeeInOrder(['Organisations enfant', 'AHM', 'AHM Local', 'Ligue', 'Ligue Locale']);
    }

    public function test_the_bottin_shows_members_of_both_groups_at_the_same_level(): void
    {
        $tree = $this->tree();
        $this->addRole($tree['localOrg'], 'Membre Organisation', 'org@example.com');
        $this->addRole($tree['localLeague'], 'Membre Ligue', 'ligue@example.com');

        $asOrg = $this->actingAs($this->viewerOf($tree['localOrg']), 'member')->get('/bottin/membres');
        $asOrg->assertOk();
        $asOrg->assertSee('Membre Organisation');
        $asOrg->assertSee('Membre Ligue');

        $asLeague = $this->actingAs($this->viewerOf($tree['localLeague']), 'member')->get('/bottin/membres');
        $asLeague->assertOk();
        $asLeague->assertSee('Membre Ligue');
        $asLeague->assertSee('Membre Organisation');
    }

    public function test_bottin_des_membres_stays_cumulative_across_groups(): void
    {
        $tree = $this->tree();
        $this->addRole($tree['localOrg'], 'Membre Organisation', 'org@example.com');
        $this->addRole($tree['localLeague'], 'Membre Ligue', 'ligue@example.com');

        $response = $this->actingAs($this->viewerOf($tree['regional']), 'member')->get('/bottin/membres');

        $response->assertOk();
        $response->assertSee('Membre Organisation');
        $response->assertSee('Membre Ligue');
    }

    public function test_bottin_des_organisations_stays_cumulative_across_groups(): void
    {
        $tree = $this->tree();

        $response = $this->actingAs($this->viewerOf($tree['regional']), 'member')->get('/bottin/organisations');

        $response->assertOk();
        $response->assertSee('AHM Local');
        $response->assertSee('Ligue Locale');
    }

    public function test_personal_filters_picker_includes_both_groups(): void
    {
        $tree = $this->tree();

        $response = $this->actingAs($this->viewerOf($tree['regional']), 'member')->get('/profil');

        $response->assertOk();
        $response->assertSee('AHM Local');
        $response->assertSee('Ligue Locale');
    }

    public function test_the_roles_of_one_group_do_not_restrict_another_group(): void
    {
        $tree = $this->tree();
        $this->inRoleGroup($tree['localLeague'], allowed: ['Arbitre'], name: 'Ligue');
        $this->inRoleGroup($tree['localOrg'], allowed: ['Bénévole'], name: 'AHM');

        // The league child can only use its own group's role.
        $rejected = $this->actingAs($tree['localLeague'])->post('/membres', [
            'role' => 'Bénévole',
            'name' => 'Jeanne',
            'email' => 'jeanne@example.com',
            'email_confirmation' => 'jeanne@example.com',
        ]);
        $rejected->assertSessionHasErrors('role');

        $accepted = $this->actingAs($tree['localLeague'])->post('/membres', [
            'role' => 'Arbitre',
            'name' => 'Jeanne',
            'email' => 'jeanne@example.com',
            'email_confirmation' => 'jeanne@example.com',
        ]);
        $accepted->assertRedirect(route('dashboard.properties'));
        $this->assertDatabaseHas('member_roles', ['organization_id' => $tree['localLeague']->id, 'role' => 'Arbitre']);
    }

    public function test_removing_a_role_from_one_group_does_not_affect_another_group(): void
    {
        $tree = $this->tree();
        $ligue = $this->inRoleGroup($tree['localLeague'], required: ['Président'], name: 'Ligue');
        $this->inRoleGroup($tree['localOrg'], required: ['Président'], name: 'AHM');
        $role = $ligue->roles()->where('name', 'Président')->first();

        $orgMember = $this->addRole($tree['localOrg'], 'Membre Organisation', 'org@example.com', 'Président');
        $leagueMember = $this->addRole($tree['localLeague'], 'Membre Ligue', 'ligue@example.com', 'Président');

        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret-password']);
        $this->actingAs($admin, 'admin')->delete("/admin/proprietes/groupes/{$ligue->id}/roles/{$role->id}");

        // Ligue group: removed (and the member, left without any role).
        $this->assertModelMissing($leagueMember);
        $this->assertDatabaseMissing('member_roles', ['organization_id' => $tree['localLeague']->id, 'role' => 'Président']);
        // AHM group: untouched.
        $this->assertDatabaseHas('member_roles', ['organization_id' => $tree['localOrg']->id, 'role' => 'Président']);
    }

    public function test_the_organizations_directory_shows_both_groups_at_the_same_level(): void
    {
        $tree = $this->tree();

        $response = $this->actingAs($this->viewerOf($tree['localOrg']), 'member')->get('/bottin/organisations');

        $response->assertOk();
        $response->assertSee('AHM Local');
        $response->assertSee('Ligue Locale');
    }

    public function test_the_organizations_directory_is_accessible_to_a_member(): void
    {
        $tree = $this->tree();
        $viewer = $this->addRole($tree['localOrg'], 'Membre Organisation', 'org@example.com');
        $this->loginAsMember($viewer->email);

        $response = $this->get('/bottin/organisations');

        $response->assertOk();
        $response->assertSee('AHM Local');
        $response->assertSee('Ligue Locale');
    }

    public function test_the_organizations_directory_can_be_filtered_by_level(): void
    {
        $tree = $this->tree();
        $otherRegional = Organization::factory()->regional($tree['provincial'])->create(['name' => 'Autre Régional']);
        Organization::factory()->local($otherRegional)->create(['name' => 'Autre Local']);

        $card = fn (string $name) => 'text-gray-900">'.$name.'</p>';

        $this->actingAs($this->viewerOf($tree['provincial']), 'member')->get("/bottin/organisations?lower_level_ids[]={$tree['regional']->id}")
            ->assertSee($card('Régional'), false)
            ->assertSee($card('AHM Local'), false)
            ->assertSee($card('Ligue Locale'), false)
            ->assertDontSee($card('Autre Local'), false)
            ->assertDontSee($card('Provincial'), false);

        $this->actingAs($this->viewerOf($tree['regional']), 'member')->get("/bottin/organisations?lower_level_id={$tree['localLeague']->id}")
            ->assertSee($card('Ligue Locale'), false)
            ->assertDontSee($card('AHM Local'), false)
            ->assertSee('Réinitialiser');
    }

    public function test_the_identity_banner_is_shown_on_every_bottin_page_for_a_member(): void
    {
        $tree = $this->tree();
        $viewer = $this->addRole($tree['localOrg'], 'Membre Organisation', 'org@example.com');

        $this->loginAsMember($viewer->email);

        foreach (['/bottin/membres', '/bottin/organisations', '/profil'] as $url) {
            $this->get($url)->assertOk()->assertSee('Visiteur :')->assertSee('Membre Organisation');
        }

    }

    public function test_the_identity_banner_is_shown_to_a_responsable_on_the_properties_page(): void
    {
        $tree = $this->tree();

        $this->actingAs($tree['localOrg'])->get('/proprietes')
            ->assertOk()
            ->assertSee('Visiteur :')
            ->assertSee('Responsable de bottin de AHM Local')
            // A responsable only works on their properties: no Organisations link.
            ->assertDontSee('href="'.route('bottin.organizations').'"', false);
    }

    public function test_the_organizations_nav_link_is_visible_to_a_member(): void
    {
        $tree = $this->tree();
        $viewer = $this->addRole($tree['localOrg'], 'Membre Organisation', 'org@example.com');

        $this->loginAsMember($viewer->email);
        $asMember = $this->get('/bottin/membres');
        $asMember->assertSee(route('bottin.organizations'), false);
    }

    public function test_the_organizations_directory_can_be_filtered_by_group(): void
    {
        $tree = $this->tree();
        $card = fn (string $name) => 'text-gray-900">'.$name.'</p>';
        $viewer = $this->viewerOf($tree['regional']);

        $this->actingAs($viewer, 'member')->get('/bottin/organisations')
            ->assertSeeInOrder(['Groupe', 'AHM', 'Ligue', 'Région']);

        $this->actingAs($viewer, 'member')->get('/bottin/organisations?group_id='.$tree['localLeague']->role_group_id)
            ->assertSee($card('Ligue Locale'), false)
            ->assertDontSee($card('AHM Local'), false)
            ->assertDontSee($card('Régional'), false)
            ->assertSee('Réinitialiser');

        $csv = $this->actingAs($viewer, 'member')->get('/bottin/organisations/exporter?group_id='.$tree['localOrg']->role_group_id)->streamedContent();
        $this->assertStringContainsString('AHM Local', $csv);
        $this->assertStringNotContainsString('Ligue Locale', $csv);
    }

    public function test_a_parent_can_edit_the_name_and_group_of_a_child(): void
    {
        $tree = $this->tree();

        $this->actingAs($tree['regional'])->get('/proprietes')
            ->assertSee(route('organizations.edit-child', $tree['localOrg']), false);

        $this->actingAs($tree['regional'])->get(route('organizations.edit-child', $tree['localOrg']))
            ->assertOk()
            ->assertSee('value="AHM Local"', false)
            ->assertSee('Ligue');

        $this->actingAs($tree['regional'])->put(route('organizations.update-child', $tree['localOrg']), [
            'name' => 'AHM Renommée',
            'role_group_id' => $tree['localLeague']->role_group_id,
        ])->assertRedirect(route('dashboard.properties'));

        $this->assertDatabaseHas('organizations', [
            'id' => $tree['localOrg']->id,
            'name' => 'AHM Renommée',
            'role_group_id' => $tree['localLeague']->role_group_id,
        ]);
    }

    public function test_a_child_cannot_be_moved_to_a_group_its_parent_does_not_permit(): void
    {
        $tree = $this->tree();
        $other = RoleGroup::create(['name' => 'Autre']);

        $this->actingAs($tree['regional'])->put(route('organizations.update-child', $tree['localOrg']), [
            'name' => 'AHM Local',
            'role_group_id' => $other->id,
        ])->assertSessionHasErrors('role_group_id');
    }

    public function test_only_the_parent_can_edit_a_child(): void
    {
        $tree = $this->tree();

        $this->actingAs($tree['localLeague'])->get(route('organizations.edit-child', $tree['localOrg']))->assertForbidden();
        $this->actingAs($tree['localOrg'])->put(route('organizations.update-child', $tree['localOrg']), [
            'name' => 'Pirate', 'role_group_id' => $tree['localOrg']->role_group_id,
        ])->assertForbidden();
        $this->assertDatabaseHas('organizations', ['id' => $tree['localOrg']->id, 'name' => 'AHM Local']);
    }

    public function test_a_parent_can_add_a_responsable_to_a_child(): void
    {
        $tree = $this->tree();
        $create = route('organizations.responsables.create', $tree['localOrg']);

        $this->actingAs($tree['regional'])->get('/proprietes')->assertSee($create, false);
        $this->actingAs($tree['regional'])->get($create)->assertOk()->assertSee('Déclaration du responsable');
        $this->actingAs($tree['regional'])->post($create, ['responsable_confirmed' => '1'])
            ->assertOk()
            ->assertSee('AHM Local')
            ->assertSee(route('organizations.responsables.store', $tree['localOrg']), false);

        $this->actingAs($tree['regional'])->post(route('organizations.responsables.store', $tree['localOrg']), [
            'name' => 'Nouveau Resp',
            'email' => 'nouveau@example.com',
            'email_confirmation' => 'nouveau@example.com',
        ])->assertRedirect(route('dashboard.properties'));

        $this->assertDatabaseHas('responsables', ['organization_id' => $tree['localOrg']->id, 'email' => 'nouveau@example.com']);
    }

    public function test_only_the_parent_can_add_a_responsable_to_a_child(): void
    {
        $tree = $this->tree();

        $this->actingAs($tree['localLeague'])->post(route('organizations.responsables.store', $tree['localOrg']), [
            'name' => 'Pirate', 'email' => 'pirate@example.com', 'email_confirmation' => 'pirate@example.com',
        ])->assertForbidden();
        $this->assertDatabaseMissing('responsables', ['email' => 'pirate@example.com']);
    }

    public function test_the_properties_page_shows_the_available_groups_and_roles(): void
    {
        $tree = $this->tree();
        $tree['localLeague']->roleGroup->roles()->create(['name' => 'Commissaire', 'required' => true]);
        $tree['localOrg']->roleGroup->roles()->create(['name' => 'Céduleur', 'required' => false]);

        $this->actingAs($tree['regional'])->get('/proprietes')
            ->assertOk()
            ->assertSeeInOrder(['Organisations enfant', '(', 'Afficher les groupes et les rôles disponibles pour votre organisation', ')'])
            ->assertSeeInOrder(['Groupes et rôles disponibles', 'Votre groupe', 'Région', 'Groupe permis pour vos organisations-enfants', 'AHM', 'Rôles permis (1)', 'Céduleur', 'Ligue', 'Rôles exigés (1)', 'Commissaire']);
    }

    private function loginAsMember(string $email): void
    {
        $url = URL::temporarySignedRoute('bottin-login.verify', now()->addMinutes(15), ['email' => $email]);
        $this->post($url, ['confirmed' => '1']);
    }
}
