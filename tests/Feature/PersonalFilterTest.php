<?php

namespace Tests\Feature;

use App\Enums\OrganizationLevel;
use App\Models\Member;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonalFilterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, Organization>
     */
    private function tree(): array
    {
        $provincial = Organization::factory()->provincial()->create(['name' => 'Provincial']);
        $region1 = Organization::factory()->regional($provincial)->create(['name' => 'Région 1']);
        $region2 = Organization::factory()->regional($provincial)->create(['name' => 'Région 2']);
        $local1 = Organization::factory()->local($region1)->create(['name' => 'Local 1']);
        $local3 = Organization::factory()->local($region2)->create(['name' => 'Local 3']);

        return compact('provincial', 'region1', 'region2', 'local1', 'local3');
    }

    private function addRole(Organization $organization, string $name, string $email, string $role = 'Bénévole'): Member
    {
        $member = Member::create(['name' => $name, 'email' => $email]);
        $organization->memberRoles()->create(['member_id' => $member->id, 'role' => $role]);

        return $member;
    }

    public function test_a_responsable_can_create_a_personal_filter_from_the_profile_page(): void
    {
        $tree = $this->tree();
        $this->addRole($tree['local1'], 'Bénévole Un', 'benevole1@example.com');

        $response = $this->actingAs($this->viewerOf($tree['region1']), 'member')->post('/profil/filtres', [
            'name' => 'Mon filtre',
            'description' => 'Une description',
            'region_ids' => [$tree['region1']->id],
            'roles' => ['Bénévole'],
        ]);

        $response->assertRedirect(route('profile'));
        $this->assertDatabaseHas('personal_filters', [
            'filterable_type' => Member::class,
            'filterable_id' => $this->viewerOf($tree['region1'])->id,
            'name' => 'Mon filtre',
            'description' => 'Une description',
        ]);
    }

    public function test_a_responsable_can_delete_their_own_personal_filter(): void
    {
        $tree = $this->tree();
        $filter = $this->viewerOf($tree['provincial'])->personalFilters()->create(['name' => 'À retirer']);

        $response = $this->actingAs($this->viewerOf($tree['provincial']), 'member')->delete("/profil/filtres/{$filter->id}");

        $response->assertRedirect(route('profile'));
        $this->assertDatabaseMissing('personal_filters', ['id' => $filter->id]);
    }

    public function test_the_personal_filters_dropdown_shows_on_the_bottin_page_even_with_no_saved_filters(): void
    {
        $tree = $this->tree();

        $response = $this->actingAs($this->viewerOf($tree['provincial']), 'member')->get('/bottin/membres');

        $response->assertOk();
        $response->assertSee('Filtres personnels');
    }

    public function test_a_responsable_can_update_their_own_personal_filters_selections(): void
    {
        $tree = $this->tree();
        $filter = $this->viewerOf($tree['region1'])->personalFilters()->create([
            'name' => 'Mon filtre',
            'region_ids' => [$tree['region1']->id],
        ]);

        $this->addRole($tree['local3'], 'Trésorière', 'tresoriere@example.com', 'Trésorier');

        $response = $this->actingAs($this->viewerOf($tree['region1']), 'member')->put("/profil/filtres/{$filter->id}", [
            'region_ids' => [$tree['region2']->id],
            'local_ids' => [$tree['local3']->id],
            'roles' => ['Trésorier'],
        ]);

        $response->assertRedirect(route('profile'));
        $filter->refresh();
        $this->assertSame('Mon filtre', $filter->name);
        $this->assertEquals([$tree['region2']->id], array_map('intval', $filter->region_ids));
        $this->assertEquals([$tree['local3']->id], array_map('intval', $filter->local_ids));
        $this->assertSame(['Trésorier'], $filter->roles);
    }

    public function test_updating_a_personal_filter_with_no_selections_clears_previous_ones(): void
    {
        $tree = $this->tree();
        $filter = $this->viewerOf($tree['provincial'])->personalFilters()->create([
            'name' => 'Mon filtre',
            'region_ids' => [$tree['region1']->id],
            'roles' => ['Bénévole'],
        ]);

        $response = $this->actingAs($this->viewerOf($tree['provincial']), 'member')->put("/profil/filtres/{$filter->id}", []);

        $response->assertRedirect(route('profile'));
        $filter->refresh();
        $this->assertSame([], $filter->region_ids);
        $this->assertSame([], $filter->roles);
    }

    public function test_a_responsable_cannot_update_someone_elses_personal_filter(): void
    {
        $tree = $this->tree();
        $otherOrganization = Organization::factory()->provincial()->create();
        $filter = $this->viewerOf($otherOrganization)->personalFilters()->create([
            'name' => 'Pas le mien',
            'region_ids' => [$tree['region1']->id],
        ]);

        $response = $this->actingAs($this->viewerOf($tree['provincial']), 'member')->put("/profil/filtres/{$filter->id}", [
            'region_ids' => [$tree['region2']->id],
        ]);

        $response->assertForbidden();
        $this->assertEquals([$tree['region1']->id], array_map('intval', $filter->fresh()->region_ids));
    }

    public function test_a_responsable_cannot_delete_someone_elses_personal_filter(): void
    {
        $tree = $this->tree();
        $otherOrganization = Organization::factory()->provincial()->create();
        $filter = $this->viewerOf($otherOrganization)->personalFilters()->create(['name' => 'Pas le mien']);

        $response = $this->actingAs($this->viewerOf($tree['provincial']), 'member')->delete("/profil/filtres/{$filter->id}");

        $response->assertForbidden();
        $this->assertDatabaseHas('personal_filters', ['id' => $filter->id]);
    }

    public function test_applying_a_personal_filter_narrows_the_bottin_listing(): void
    {
        $tree = $this->tree();
        $this->addRole($tree['local1'], 'Membre Local 1', 'l1@example.com');
        $this->addRole($tree['local3'], 'Membre Local 3', 'l3@example.com');

        $filter = $this->viewerOf($tree['provincial'])->personalFilters()->create([
            'name' => 'Région 1 seulement',
            'region_ids' => [$tree['region1']->id],
        ]);

        $response = $this->actingAs($this->viewerOf($tree['provincial']), 'member')->get("/bottin/membres?personal_filter_id={$filter->id}");

        $response->assertOk();
        $response->assertSee('Membre Local 1');
        $response->assertDontSee('Membre Local 3');
    }

    public function test_applying_a_personal_filter_with_roles_narrows_by_role_too(): void
    {
        $tree = $this->tree();
        $this->addRole($tree['local1'], 'Trésorier Local 1', 't1@example.com', 'Trésorier');
        $this->addRole($tree['local1'], 'Bénévole Local 1', 'b1@example.com', 'Bénévole');

        $filter = $this->viewerOf($tree['provincial'])->personalFilters()->create([
            'name' => 'Trésoriers',
            'roles' => ['Trésorier'],
        ]);

        $response = $this->actingAs($this->viewerOf($tree['provincial']), 'member')->get("/bottin/membres?personal_filter_id={$filter->id}");

        $response->assertOk();
        $response->assertSee('Trésorier Local 1');
        $response->assertDontSee('Bénévole Local 1');
    }

    public function test_a_personal_filter_cannot_be_applied_by_another_organization(): void
    {
        $tree = $this->tree();
        $this->addRole($tree['local1'], 'Membre Local 1', 'l1@example.com');
        $this->addRole($tree['local3'], 'Membre Local 3', 'l3@example.com');
        $filter = $this->viewerOf($tree['provincial'])->personalFilters()->create([
            'name' => 'Privé',
            'region_ids' => [$tree['region1']->id],
        ]);

        // A regional responsable sees every local across the whole tree by default —
        // if someone else's filter were silently applied, Local 3 would disappear.
        $response = $this->actingAs($this->viewerOf($tree['region2']), 'member')->get("/bottin/membres?personal_filter_id={$filter->id}");

        $response->assertOk();
        $response->assertSee('Membre Local 1');
        $response->assertSee('Membre Local 3');
    }

    public function test_a_local_visitor_cannot_choose_a_region_or_a_role_outside_their_scope(): void
    {
        $tree = $this->tree();
        $this->addRole($tree['region1'], 'Directeur', 'directeur@example.com', 'Directeur régional');
        $viewer = $this->viewerOf($tree['local1']);

        $response = $this->actingAs($viewer, 'member')->post('/profil/filtres', [
            'name' => 'Mon filtre',
            'region_ids' => [$tree['region1']->id],
            'roles' => ['Directeur régional'],
        ]);

        $response->assertSessionHasErrors(['region_ids.0', 'roles.0']);
        $this->assertSame(0, $viewer->personalFilters()->count());
    }

    public function test_the_filter_offers_the_visitors_own_level_then_every_level_below(): void
    {
        $tree = $this->tree();
        $tournoi = Organization::factory()->create(['name' => 'Tournoi 1', 'parent_id' => $tree['local1']->id, 'level' => OrganizationLevel::Sublocal]);

        // Provincial visitor: the provincial itself, then regions, locals and sous-locals alike.
        $this->actingAs($this->viewerOf($tree['provincial']), 'member')->get('/profil')
            ->assertOk()
            ->assertSeeInOrder(['Même niveau', 'Niveau inférieur', 'Contenu du filtre personnalisé', 'Même niveau', 'Provincial', 'Niveau inférieur'])
            ->assertSee('data-region-option="'.$tree['provincial']->id.'"', false)
            ->assertDontSee('data-region-option="'.$tree['region1']->id.'"', false)
            ->assertSee('value="'.$tree['region1']->id.'"', false)
            ->assertSee('<input type="checkbox" name="local_ids[]" value="'.$tournoi->id.'"', false)
            // Every lower-level organization is tagged with its same-level ancestor.
            ->assertSee('<option value="'.$tournoi->id.'" data-parent-id="'.$tree['provincial']->id.'">Tournoi 1 (Sous-local)</option>', false);

        // A provincial visitor can save a filter on a sous-local organization.
        $this->actingAs($this->viewerOf($tree['provincial']), 'member')->post('/profil/filtres', [
            'name' => 'Tournois',
            'local_ids' => [$tournoi->id],
        ])->assertSessionHasNoErrors();
    }

    public function test_a_local_visitor_sees_locals_as_their_level_and_sous_locals_below(): void
    {
        $tree = $this->tree();
        $tournoi = Organization::factory()->create(['name' => 'Tournoi 1', 'parent_id' => $tree['local1']->id, 'level' => OrganizationLevel::Sublocal]);

        $this->actingAs($this->viewerOf($tree['local1']), 'member')->get('/profil')
            ->assertOk()
            ->assertSee('data-region-option="'.$tree['local3']->id.'"', false)
            ->assertDontSee('data-region-option="'.$tree['region1']->id.'"', false)
            ->assertSee('<label data-region-id="'.$tree['local1']->id.'"', false)
            ->assertSee('Tournoi 1');
    }

    public function test_the_selection_assistant_offers_the_visible_groups(): void
    {
        $tree = $this->tree();
        $this->inRoleGroup($tree['local1'], name: 'AHM');
        $this->inRoleGroup($tree['local3'], name: 'Ligue');

        $this->actingAs($this->viewerOf($tree['region1']), 'member')->get('/profil')
            ->assertOk()
            ->assertSeeInOrder(['Assistant de sélection', 'Groupe', 'AHM', 'Ligue', 'Contenu du filtre personnalisé'])
            ->assertSee('data-group-id="'.$tree['local1']->role_group_id.'"', false);
    }

    public function test_the_home_page_shows_every_lower_organization_and_a_group_assistant_once_logged_in(): void
    {
        $tree = $this->tree();
        $tournoi = Organization::factory()->create(['name' => 'Tournoi 1', 'parent_id' => $tree['local1']->id, 'level' => OrganizationLevel::Sublocal]);
        $this->inRoleGroup($tree['region1'], name: 'Région');
        $this->inRoleGroup($tree['local1'], name: 'AHM');
        $this->inRoleGroup($tournoi, name: 'Tournoi');

        $this->get('/')->assertOk()->assertDontSee('Assistant de recherche')->assertDontSee('Tournoi 1');

        $response = $this->actingAs($this->viewerOf($tree['region1']), 'member')->get('/');
        $this->assertMatchesRegularExpression('/2\s+organisations de niveau inférieur/u', $response->getContent());
        $response
            ->assertOk()
            ->assertSeeInOrder(['Assistant de recherche', 'Groupe', 'AHM', 'Tournoi', 'Provincial', 'Région 1', 'Local 1', 'Tournoi 1', '(Sous-local)'])
            ->assertSee('<option value="'.$tree['region1']->role_group_id.'">Région</option>', false)
            ->assertDontSee('data-assistant="role"', false)
            ->assertSee('data-org-id="'.$tournoi->id.'" data-parent-id="'.$tree['local1']->id.'" data-group-id="'.$tournoi->role_group_id.'"', false);
    }

    public function test_the_home_search_assistant_also_offers_the_groups_at_the_visitors_level(): void
    {
        $tree = $this->tree();
        $this->inRoleGroup($tree['region1'], name: 'Région');
        $this->inRoleGroup($tree['local1'], name: 'AHM');

        $this->actingAs($this->viewerOf($tree['region1']), 'member')->get('/')
            ->assertSee('<option value="'.$tree['region1']->role_group_id.'">Région</option>', false)
            ->assertSee('<option value="'.$tree['local1']->role_group_id.'">AHM</option>', false);

        $this->actingAs($this->viewerOf($tree['local1']), 'member')->get('/')
            ->assertDontSee('<option value="'.$tree['region1']->role_group_id.'">Région</option>', false)
            ->assertSee('<option value="'.$tree['local1']->role_group_id.'">AHM</option>', false);
    }
}
