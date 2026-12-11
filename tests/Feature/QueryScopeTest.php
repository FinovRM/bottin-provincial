<?php

namespace Tests\Feature;

use App\Enums\OrganizationLevel;
use App\Models\Member;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class QueryScopeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Build the reference tree used by every scope test:
     *
     * provincial
     *   ├─ region1
     *   │    ├─ local1
     *   │    └─ local2
     *   └─ region2
     *        └─ local3
     *
     * @return array<string, Organization>
     */
    private function tree(): array
    {
        $provincial = Organization::factory()->provincial()->create(['name' => 'Provincial']);
        $region1 = Organization::factory()->regional($provincial)->create(['name' => 'Région 1']);
        $region2 = Organization::factory()->regional($provincial)->create(['name' => 'Région 2']);
        $local1 = Organization::factory()->local($region1)->create(['name' => 'Local 1']);
        $local2 = Organization::factory()->local($region1)->create(['name' => 'Local 2']);
        $local3 = Organization::factory()->local($region2)->create(['name' => 'Local 3']);

        return compact('provincial', 'region1', 'region2', 'local1', 'local2', 'local3');
    }

    private function addRole(Organization $organization, string $name, string $email): Member
    {
        $member = Member::create(['name' => $name, 'email' => $email]);
        $organization->memberRoles()->create(['member_id' => $member->id, 'role' => 'Bénévole']);

        return $member;
    }

    private function loginAsMember(string $email): void
    {
        $url = URL::temporarySignedRoute('bottin-login.verify', now()->addMinutes(15), ['email' => $email]);
        $this->post($url, ['confirmed' => '1']);
    }

    public function test_a_regional_responsable_sees_members_of_every_region_and_local_organization_but_not_provincial(): void
    {
        $tree = $this->tree();
        $this->addRole($tree['local1'], 'Membre Local 1', 'l1@example.com');
        $this->addRole($tree['local3'], 'Membre Local 3', 'l3@example.com');
        $this->addRole($tree['region2'], 'Membre Région 2', 'r2@example.com');
        $this->addRole($tree['provincial'], 'Membre Provincial', 'p1@example.com');

        $response = $this->actingAs($this->viewerOf($tree['region1']), 'member')->get('/bottin/membres');

        $response->assertOk();
        // every local organization, anywhere in the tree, is visible
        $response->assertSee('Membre Local 1');
        $response->assertSee('Membre Local 3');
        // every other region is visible too
        $response->assertSee('Membre Région 2');
        // provincial, one level above regional, is not shown by default —
        // only "ma direction" surfaces it (see the my_direction tests below)
        $response->assertDontSee('Membre Provincial');
    }

    public function test_the_region_filter_isolates_one_regions_local_organizations_for_a_responsable(): void
    {
        $tree = $this->tree();
        $this->addRole($tree['local1'], 'Membre Local 1', 'l1@example.com');
        $this->addRole($tree['local3'], 'Membre Local 3', 'l3@example.com');

        $response = $this->actingAs($this->viewerOf($tree['region1']), 'member')->get('/bottin/membres?region_id='.$tree['region1']->id);

        $response->assertOk();
        $response->assertSee('Membre Local 1');
        $response->assertDontSee('Membre Local 3');
    }

    public function test_a_local_member_sees_every_local_organization_but_not_regional_or_provincial_by_default(): void
    {
        $tree = $this->tree();
        $memberOfLocal2 = $this->addRole($tree['local2'], 'Membre Local 2', 'l2@example.com');
        $this->addRole($tree['local1'], 'Membre Local 1', 'l1@example.com');
        $this->addRole($tree['local3'], 'Membre Local 3', 'l3@example.com');
        $this->addRole($tree['region1'], 'Membre Région 1', 'r1@example.com');
        $this->addRole($tree['region2'], 'Membre Région 2', 'r2@example.com');
        $this->addRole($tree['provincial'], 'Membre Provincial', 'p1@example.com');

        $this->loginAsMember($memberOfLocal2->email);

        $response = $this->get('/bottin/membres');

        $response->assertOk();
        // every local organization, anywhere in the tree, is visible
        $response->assertSee('Membre Local 1');
        $response->assertSee('Membre Local 2');
        $response->assertSee('Membre Local 3');
        // nothing above local is shown by default, including its own regional
        // direction — that only appears via "ma direction" (see below)
        $response->assertDontSee('Membre Région 1');
        $response->assertDontSee('Membre Région 2');
        $response->assertDontSee('Membre Provincial');
    }

    public function test_a_local_member_filters_on_their_own_level_then_the_level_below(): void
    {
        $tree = $this->tree();
        $viewer = $this->addRole($tree['local2'], 'Viewer Local 2', 'l2@example.com');
        $this->addRole($tree['local1'], 'Membre Local 1', 'l1@example.com');
        $this->addRole($tree['local3'], 'Membre Local 3', 'l3@example.com');
        $tournoi = Organization::factory()->create(['name' => 'Tournoi de Local 3', 'parent_id' => $tree['local3']->id, 'level' => OrganizationLevel::Sublocal]);
        $this->addRole($tournoi, 'Membre Tournoi', 'tournoi@example.com');

        $this->loginAsMember($viewer->email);

        // "Même niveau" lists local organizations (not regions); "Niveau inférieur" their sous-locals.
        $this->get('/bottin/membres')->assertOk()
            ->assertSeeInOrder(['Mon niveau', 'Même niveau', 'Local 3', 'Niveau inférieur', 'Tournoi de Local 3'])
            ->assertDontSee('<option value="'.$tree['region2']->id.'"', false);

        $filtered = $this->get('/bottin/membres?region_id='.$tree['local3']->id);
        $filtered->assertSee('Membre Local 3');
        $filtered->assertSee('Membre Tournoi');
        $filtered->assertDontSee('Membre Local 1');

        $lower = $this->get('/bottin/membres?local_id='.$tournoi->id);
        $lower->assertSee('Membre Tournoi');
        $lower->assertDontSee('Membre Local 3');
    }

    public function test_mon_niveau_shows_the_members_of_every_organization_at_the_viewers_level(): void
    {
        $tree = $this->tree();
        $viewer = $this->addRole($tree['region1'], 'Viewer Région 1', 'vr1@example.com');
        $this->addRole($tree['region2'], 'Membre Région 2', 'r2@example.com');
        $this->addRole($tree['local1'], 'Membre Local 1', 'l1@example.com');
        $this->addRole($tree['provincial'], 'Membre Provincial', 'p@example.com');

        $this->loginAsMember($viewer->email);

        $response = $this->get('/bottin/membres?my_level=1');
        $response->assertOk();
        $response->assertSee('Viewer Région 1');
        $response->assertSee('Membre Région 2');
        $response->assertDontSee('Membre Local 1');
        $response->assertDontSee('Membre Provincial');

        $csv = $this->get('/bottin/membres/exporter?my_level=1')->streamedContent();
        $this->assertStringContainsString('Membre Région 2', $csv);
        $this->assertStringNotContainsString('Membre Local 1', $csv);
    }

    public function test_a_regional_member_sees_every_region_and_every_local_organization_but_not_provincial_by_default(): void
    {
        $tree = $this->tree();
        $memberOfRegion1 = $this->addRole($tree['region1'], 'Membre Région 1', 'r1@example.com');
        $this->addRole($tree['region2'], 'Membre Région 2', 'r2@example.com');
        $this->addRole($tree['local1'], 'Membre Local 1', 'l1@example.com');
        $this->addRole($tree['local3'], 'Membre Local 3', 'l3@example.com');
        $this->addRole($tree['provincial'], 'Membre Provincial', 'p1@example.com');

        $this->loginAsMember($memberOfRegion1->email);

        $response = $this->get('/bottin/membres');

        $response->assertOk();
        // its own region and every other region are visible
        $response->assertSee('Membre Région 1');
        $response->assertSee('Membre Région 2');
        // every local organization, anywhere in the tree, is visible
        $response->assertSee('Membre Local 1');
        $response->assertSee('Membre Local 3');
        // provincial, one level above regional, is not shown by default
        $response->assertDontSee('Membre Provincial');
    }

    public function test_the_region_filter_isolates_one_regions_local_organizations_for_a_member(): void
    {
        $tree = $this->tree();
        $memberOfRegion1 = $this->addRole($tree['region1'], 'Membre Région 1', 'r1@example.com');
        $this->addRole($tree['local1'], 'Membre Local 1', 'l1@example.com');
        $this->addRole($tree['local3'], 'Membre Local 3', 'l3@example.com');

        $this->loginAsMember($memberOfRegion1->email);

        $response = $this->get('/bottin/membres?region_id='.$tree['region1']->id);

        $response->assertOk();
        $response->assertSee('Membre Local 1');
        $response->assertDontSee('Membre Local 3');
    }

    public function test_the_my_direction_filter_isolates_a_members_own_parent_organization(): void
    {
        $tree = $this->tree();
        $viewer = $this->addRole($tree['local2'], 'Viewer Local 2', 'l2@example.com');
        $this->addRole($tree['local1'], 'Membre Local 1', 'l1@example.com');
        $this->addRole($tree['region1'], 'Membre Région 1', 'r1@example.com');
        $this->addRole($tree['region2'], 'Membre Région 2', 'r2@example.com');

        $this->loginAsMember($viewer->email);

        $response = $this->get('/bottin/membres?my_direction=1');

        $response->assertOk();
        $response->assertSee('Membre Région 1');
        $response->assertDontSee('Membre Local 1');
        $response->assertDontSee('Membre Région 2');
    }

    public function test_the_my_organization_filter_isolates_a_members_own_organization(): void
    {
        $tree = $this->tree();
        $viewer = $this->addRole($tree['local2'], 'Viewer Local 2', 'l2@example.com');
        $this->addRole($tree['local2'], 'Collègue Local 2', 'c2@example.com');
        $this->addRole($tree['local1'], 'Membre Local 1', 'l1@example.com');
        $this->addRole($tree['region1'], 'Membre Région 1', 'r1@example.com');

        $this->loginAsMember($viewer->email);

        $this->get('/bottin/membres')->assertSee('Mon organisation');

        $response = $this->get('/bottin/membres?my_organization=1');

        $response->assertOk();
        $response->assertSee('Collègue Local 2');
        $response->assertDontSee('Membre Local 1');
        $response->assertDontSee('Membre Région 1');

        $both = $this->get('/bottin/membres?my_organization=1&my_direction=1');

        $both->assertSee('Collègue Local 2');
        $both->assertSee('Membre Région 1');
        $both->assertDontSee('Membre Local 1');
    }

    public function test_the_my_direction_filter_is_hidden_for_a_provincial_member(): void
    {
        $tree = $this->tree();
        $memberOfProvincial = $this->addRole($tree['provincial'], 'Membre Provincial', 'p1@example.com');

        $this->loginAsMember($memberOfProvincial->email);

        $response = $this->get('/bottin/membres');

        $response->assertOk();
        $response->assertDontSee('Mon parent');
    }

    public function test_the_my_direction_filter_isolates_a_responsables_own_parent_organization(): void
    {
        $tree = $this->tree();
        $this->addRole($tree['local1'], 'Membre Local 1', 'l1@example.com');
        $this->addRole($tree['region1'], 'Membre Région 1', 'r1@example.com');
        $this->addRole($tree['region2'], 'Membre Région 2', 'r2@example.com');

        $response = $this->actingAs($this->viewerOf($tree['local1']), 'member')->get('/bottin/membres?my_direction=1');

        $response->assertOk();
        $response->assertSee('Membre Région 1');
        $response->assertDontSee('Membre Local 1');
        $response->assertDontSee('Membre Région 2');
    }

    public function test_a_responsable_using_the_bottin_sees_the_same_scope_as_their_own_level(): void
    {
        $tree = $this->tree();
        $this->addRole($tree['local1'], 'Membre Local 1', 'l1@example.com');
        $this->addRole($tree['local3'], 'Membre Local 3', 'l3@example.com');
        $this->addRole($tree['region2'], 'Membre Région 2', 'r2@example.com');

        $response = $this->actingAs($this->viewerOf($tree['region1']), 'member')->get('/bottin/membres');

        $response->assertOk();
        $response->assertSee('Membre Local 1');
        $response->assertSee('Membre Local 3');
        $response->assertSee('Membre Région 2');
    }

    public function test_the_bottin_only_shows_currently_permitted_roles(): void
    {
        $tree = $this->tree();
        $this->inRoleGroup($tree['local1'], required: ['Président']);

        $president = Member::create(['name' => 'Membre Permis', 'email' => 'permis@example.com']);
        $tree['local1']->memberRoles()->create(['member_id' => $president->id, 'role' => 'Président']);

        $other = Member::create(['name' => 'Membre Non Permis', 'email' => 'nonpermis@example.com']);
        $tree['local1']->memberRoles()->create(['member_id' => $other->id, 'role' => 'Rôle non permis']);

        // Local 3 has no group, so it stays unrestricted.
        $unrestricted = Member::create(['name' => 'Membre Non Restreint', 'email' => 'nonrestreint@example.com']);
        $tree['local3']->memberRoles()->create(['member_id' => $unrestricted->id, 'role' => 'Rôle quelconque']);

        $response = $this->actingAs($this->viewerOf($tree['provincial']), 'member')->get('/bottin/membres');

        $response->assertOk();
        $response->assertSee('Membre Permis');
        $response->assertDontSee('Membre Non Permis');
        $response->assertSee('Membre Non Restreint');
    }

    public function test_the_bottin_permitted_roles_filter_uses_each_organizations_own_group(): void
    {
        $tree = $this->tree();
        // Région 1's group permits "Président"; Local 1's own group permits "Bénévole" only.
        $this->inRoleGroup($tree['region1'], required: ['Président'], name: 'Région');
        $this->inRoleGroup($tree['local1'], allowed: ['Bénévole'], name: 'AHM');

        $local1President = Member::create(['name' => 'Local1 Président', 'email' => 'l1p@example.com']);
        $tree['local1']->memberRoles()->create(['member_id' => $local1President->id, 'role' => 'Président']);

        $local1Benevole = Member::create(['name' => 'Local1 Bénévole', 'email' => 'l1b@example.com']);
        $tree['local1']->memberRoles()->create(['member_id' => $local1Benevole->id, 'role' => 'Bénévole']);

        $region1President = Member::create(['name' => 'Région1 Président', 'email' => 'r1p@example.com']);
        $tree['region1']->memberRoles()->create(['member_id' => $region1President->id, 'role' => 'Président']);

        $response = $this->actingAs($this->viewerOf($tree['provincial']), 'member')->get('/bottin/membres');

        $response->assertOk();
        $response->assertDontSee('Local1 Président');
        $response->assertSee('Local1 Bénévole');
        $response->assertSee('Région1 Président');
    }

    public function test_the_bottin_csv_export_respects_the_current_filters(): void
    {
        $tree = $this->tree();
        $this->addRole($tree['local1'], 'Membre Local 1', 'l1@example.com');
        $this->addRole($tree['local3'], 'Membre Local 3', 'l3@example.com');

        $response = $this->actingAs($this->viewerOf($tree['provincial']), 'member')->get('/bottin/membres/exporter?local_id='.$tree['local1']->id);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $content = $response->streamedContent();
        $this->assertStringContainsString('Membre Local 1', $content);
        $this->assertStringNotContainsString('Membre Local 3', $content);
    }

    public function test_the_members_can_be_filtered_by_group(): void
    {
        $tree = $this->tree();
        $viewer = $this->addRole($tree['region1'], 'Viewer Région 1', 'vr1@example.com');
        $this->addRole($tree['local1'], 'Membre Local 1', 'l1@example.com');
        $this->addRole($tree['local3'], 'Membre Local 3', 'l3@example.com');
        $this->addRole($tree['region2'], 'Membre Région 2', 'r2@example.com');
        $ahm = $this->inRoleGroup($tree['local1'], name: 'AHM');
        $this->inRoleGroup($tree['local3'], name: 'Ligue');

        $this->loginAsMember($viewer->email);

        $this->get('/bottin/membres')->assertOk()->assertSeeInOrder(['Groupe', 'AHM', 'Ligue', 'Fonction']);

        $filtered = $this->get('/bottin/membres?group_id='.$ahm->id);
        $filtered->assertSee('Membre Local 1');
        $filtered->assertDontSee('Membre Local 3');
        $filtered->assertDontSee('Membre Région 2');

        $csv = $this->get('/bottin/membres/exporter?group_id='.$ahm->id)->streamedContent();
        $this->assertStringContainsString('Membre Local 1', $csv);
        $this->assertStringNotContainsString('Membre Local 3', $csv);
    }
}
