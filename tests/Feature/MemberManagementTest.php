<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_visiting_members_create_shows_the_responsable_declaration_first(): void
    {
        $organization = Organization::factory()->provincial()->create();

        $response = $this->actingAs($organization)->get('/membres/ajouter');

        $response->assertOk();
        $response->assertSee('Déclaration du responsable');
        $response->assertDontSee('Validation du courriel');
    }

    public function test_confirming_the_declaration_on_members_create_shows_the_form(): void
    {
        $organization = Organization::factory()->provincial()->create();

        $response = $this->actingAs($organization)->post('/membres/ajouter', ['responsable_confirmed' => '1']);

        $response->assertOk();
        $response->assertSee('Ajouter un membre');
    }

    public function test_an_organization_can_add_a_role_to_itself(): void
    {
        $organization = Organization::factory()->provincial()->create();

        $response = $this->actingAs($organization)->post('/membres', [
            'role' => 'Trésorier',
            'name' => 'Jeanne Tremblay',
            'email' => 'jeanne@example.com',
            'email_confirmation' => 'jeanne@example.com',
            'cell_phone' => '514-555-1234',
        ]);

        $response->assertRedirect(route('dashboard.properties'));
        $this->assertDatabaseHas('members', ['email' => 'jeanne@example.com', 'name' => 'Jeanne Tremblay']);
        $this->assertDatabaseHas('member_roles', [
            'organization_id' => $organization->id,
            'role' => 'Trésorier',
        ]);
    }

    public function test_a_phone_extension_is_saved_and_shown_on_the_properties_page(): void
    {
        $organization = Organization::factory()->provincial()->create();

        $this->actingAs($organization)->post('/membres', [
            'role' => 'Trésorier',
            'name' => 'Jeanne Tremblay',
            'email' => 'jeanne@example.com',
            'email_confirmation' => 'jeanne@example.com',
            'cell_phone' => '819-562-0044',
            'extension' => '221',
        ]);

        $this->assertDatabaseHas('members', ['email' => 'jeanne@example.com', 'cell_phone' => '8195620044', 'extension' => '221']);
        $this->actingAs($organization)->get('/proprietes')
            ->assertSee('(819) 562-0044 poste 221')
            ->assertSee('tel:8195620044,221', false);
    }

    public function test_a_new_role_is_always_attached_to_the_acting_organization(): void
    {
        $provincial = Organization::factory()->provincial()->create();
        $regional = Organization::factory()->regional($provincial)->create();

        $response = $this->actingAs($regional)->post('/membres', [
            'role' => 'Trésorier',
            'name' => 'Jeanne Tremblay',
            'email' => 'jeanne@example.com',
            'email_confirmation' => 'jeanne@example.com',
        ]);

        $response->assertRedirect(route('dashboard.properties'));
        $this->assertDatabaseHas('member_roles', ['organization_id' => $regional->id, 'role' => 'Trésorier']);
    }

    public function test_adding_a_second_role_for_an_existing_email_keeps_name_and_cell_phone_constant(): void
    {
        $provincial = Organization::factory()->provincial()->create();
        $regional = Organization::factory()->regional($provincial)->create();

        $member = Member::create(['name' => 'Jeanne Tremblay', 'email' => 'jeanne@example.com', 'cell_phone' => '514-555-1234']);
        $provincial->memberRoles()->create(['member_id' => $member->id, 'role' => 'Trésorière']);

        $response = $this->actingAs($regional)->post('/membres', [
            'role' => 'Bénévole',
            'name' => 'Nom différent',
            'email' => 'jeanne@example.com',
            'email_confirmation' => 'jeanne@example.com',
            'cell_phone' => '999-999-9999',
        ]);

        $response->assertRedirect(route('dashboard.properties'));
        $this->assertDatabaseCount('members', 1);
        $this->assertDatabaseHas('members', [
            'email' => 'jeanne@example.com',
            'name' => 'Jeanne Tremblay',
            'cell_phone' => '5145551234',
        ]);
        $this->assertDatabaseHas('member_roles', ['member_id' => $member->id, 'organization_id' => $regional->id, 'role' => 'Bénévole']);
        $this->assertDatabaseHas('member_roles', ['member_id' => $member->id, 'organization_id' => $provincial->id, 'role' => 'Trésorière']);
    }

    public function test_a_role_cannot_be_updated_once_saved(): void
    {
        $organization = Organization::factory()->provincial()->create();
        $member = Member::create(['name' => 'Nom fixe', 'email' => 'membre@example.com']);
        $memberRole = $organization->memberRoles()->create(['member_id' => $member->id, 'role' => 'Bénévole']);

        $response = $this->actingAs($organization)->put("/membres/{$memberRole->id}", [
            'role' => 'Trésorier',
        ]);

        $response->assertStatus(405);
        $this->assertDatabaseHas('member_roles', ['id' => $memberRole->id, 'role' => 'Bénévole']);
    }

    public function test_an_organization_can_delete_a_role_of_its_own_member(): void
    {
        $organization = Organization::factory()->provincial()->create();
        $member = Member::create(['name' => 'À retirer', 'email' => 'retirer@example.com']);
        $memberRole = $organization->memberRoles()->create(['member_id' => $member->id, 'role' => 'Bénévole']);

        $response = $this->actingAs($organization)->delete("/membres/{$memberRole->id}");

        $response->assertRedirect(route('dashboard.properties'));
        $this->assertDatabaseMissing('member_roles', ['id' => $memberRole->id]);
    }

    public function test_deleting_a_members_last_role_removes_the_person(): void
    {
        $organization = Organization::factory()->provincial()->create();
        $member = Member::create(['name' => 'Seul rôle', 'email' => 'seul@example.com']);
        $memberRole = $organization->memberRoles()->create(['member_id' => $member->id, 'role' => 'Bénévole']);

        $this->actingAs($organization)->delete("/membres/{$memberRole->id}");

        $this->assertDatabaseMissing('members', ['id' => $member->id]);
    }

    public function test_deleting_one_of_two_roles_keeps_the_person_and_the_other_role(): void
    {
        $provincial = Organization::factory()->provincial()->create();
        $regional = Organization::factory()->regional($provincial)->create();
        $member = Member::create(['name' => 'Double rôle', 'email' => 'double@example.com']);
        $roleAtProvincial = $provincial->memberRoles()->create(['member_id' => $member->id, 'role' => 'Direction']);
        $roleAtRegional = $regional->memberRoles()->create(['member_id' => $member->id, 'role' => 'Bénévole']);

        $this->actingAs($provincial)->delete("/membres/{$roleAtProvincial->id}");

        $this->assertDatabaseHas('members', ['id' => $member->id]);
        $this->assertDatabaseHas('member_roles', ['id' => $roleAtRegional->id]);
        $this->assertDatabaseMissing('member_roles', ['id' => $roleAtProvincial->id]);
    }

    public function test_properties_page_shows_directly_without_the_responsable_declaration(): void
    {
        $organization = Organization::factory()->provincial()->create();

        $response = $this->actingAs($organization)->get('/proprietes');

        $response->assertOk();
        $response->assertSee('Membres');
        $response->assertDontSee('Déclaration du responsable');
    }

    public function test_properties_page_notifies_missing_roles_required_by_the_group(): void
    {
        $provincial = Organization::factory()->provincial()->create();
        $regional = Organization::factory()->regional($provincial)->create();
        $this->inRoleGroup($regional, required: ['Président', 'Trésorier']);
        $member = Member::create(['name' => 'Filled', 'email' => 'filled@example.com']);
        $regional->memberRoles()->create(['member_id' => $member->id, 'role' => 'Président']);

        $response = $this->actingAs($regional)->get('/proprietes');

        $response->assertOk();
        $response->assertSee('Trésorier');
    }

    public function test_properties_page_does_not_notify_when_every_role_is_filled(): void
    {
        $provincial = Organization::factory()->provincial()->create();
        $regional = Organization::factory()->regional($provincial)->create();
        $this->inRoleGroup($regional, required: ['Président']);
        $member = Member::create(['name' => 'Filled', 'email' => 'filled@example.com']);
        $regional->memberRoles()->create(['member_id' => $member->id, 'role' => 'Président']);

        $response = $this->actingAs($regional)->get('/proprietes');

        $response->assertOk();
        $response->assertDontSee('Rôle(s) exigé(s) manquant(s)');
    }

    public function test_properties_page_does_not_notify_a_top_level_organization_without_a_parent(): void
    {
        $provincial = Organization::factory()->provincial()->create();

        $response = $this->actingAs($provincial)->get('/proprietes');

        $response->assertOk();
        $response->assertDontSee('Rôle(s) exigé(s) manquant(s)');
    }

    public function test_an_organization_can_only_use_the_roles_of_its_group(): void
    {
        $provincial = Organization::factory()->provincial()->create();
        $regional = Organization::factory()->regional($provincial)->create();
        $this->inRoleGroup($regional, required: ['Président'], allowed: ['Bénévole']);

        $rejected = $this->actingAs($regional)->post('/membres', [
            'role' => 'Rôle non autorisé',
            'name' => 'Jeanne Tremblay',
            'email' => 'jeanne@example.com',
            'email_confirmation' => 'jeanne@example.com',
        ]);
        $rejected->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('members', ['email' => 'jeanne@example.com']);

        $accepted = $this->actingAs($regional)->post('/membres', [
            'role' => 'Bénévole',
            'name' => 'Jeanne Tremblay',
            'email' => 'jeanne@example.com',
            'email_confirmation' => 'jeanne@example.com',
        ]);
        $accepted->assertRedirect(route('dashboard.properties'));
        $this->assertDatabaseHas('member_roles', ['organization_id' => $regional->id, 'role' => 'Bénévole']);
    }

    public function test_an_organization_without_a_group_is_unrestricted(): void
    {
        $provincial = Organization::factory()->provincial()->create();
        $regional = Organization::factory()->regional($provincial)->create();

        $response = $this->actingAs($regional)->post('/membres', [
            'role' => 'N\'importe quel rôle',
            'name' => 'Jeanne Tremblay',
            'email' => 'jeanne@example.com',
            'email_confirmation' => 'jeanne@example.com',
        ]);

        $response->assertRedirect(route('dashboard.properties'));
        $this->assertDatabaseHas('member_roles', ['organization_id' => $regional->id, 'role' => 'N\'importe quel rôle']);
    }

    public function test_the_members_create_form_shows_a_dropdown_when_roles_are_restricted(): void
    {
        $provincial = Organization::factory()->provincial()->create();
        $regional = Organization::factory()->regional($provincial)->create();
        $this->inRoleGroup($regional, allowed: ['Bénévole']);

        $response = $this->actingAs($regional)->post('/membres/ajouter', ['responsable_confirmed' => '1']);

        $response->assertOk();
        $response->assertSee('<select', false);
        $response->assertSee('Bénévole');
    }

    public function test_adding_a_role_updates_the_organizations_last_updated_timestamp(): void
    {
        $organization = Organization::factory()->provincial()->create(['updated_at' => now()->subDay()]);
        $before = $organization->updated_at;

        $this->travelTo(now()->addMinute());

        $this->actingAs($organization)->post('/membres', [
            'role' => 'Trésorier',
            'name' => 'Jeanne Tremblay',
            'email' => 'jeanne@example.com',
            'email_confirmation' => 'jeanne@example.com',
        ]);

        $this->assertTrue($organization->fresh()->updated_at->gt($before));
    }

    public function test_removing_a_role_updates_the_organizations_last_updated_timestamp(): void
    {
        $organization = Organization::factory()->provincial()->create(['updated_at' => now()->subDay()]);
        $member = Member::create(['name' => 'À retirer', 'email' => 'retirer@example.com']);
        $memberRole = $organization->memberRoles()->create(['member_id' => $member->id, 'role' => 'Bénévole']);
        $organization->update(['updated_at' => now()->subDay()]);
        $before = $organization->fresh()->updated_at;

        $this->travelTo(now()->addMinute());

        $this->actingAs($organization)->delete("/membres/{$memberRole->id}");

        $this->assertTrue($organization->fresh()->updated_at->gt($before));
    }

    public function test_properties_page_shows_the_last_updated_timestamp(): void
    {
        $organization = Organization::factory()->provincial()->create(['updated_at' => now()]);

        $response = $this->actingAs($organization)->get('/proprietes');

        $response->assertOk();
        $response->assertSee('Mise à jour : '.$organization->updated_at->format('Y-m-d à H:i'));
    }

    public function test_the_members_create_form_lists_the_groups_roles_and_flags_missing_required_ones(): void
    {
        $provincial = Organization::factory()->provincial()->create();
        $regional = Organization::factory()->regional($provincial)->create();
        $this->inRoleGroup($regional, required: ['Président', 'Trésorier'], allowed: ['Bénévole']);
        $member = Member::create(['name' => 'Filled', 'email' => 'filled@example.com']);
        $regional->memberRoles()->create(['member_id' => $member->id, 'role' => 'Président']);

        $response = $this->actingAs($regional)->post('/membres/ajouter', ['responsable_confirmed' => '1']);

        $response->assertOk();
        $response->assertSeeInOrder(['Rôles de votre groupe', 'Rôles exigés', 'Président', 'Trésorier', '(manquant)', 'Rôles permis', 'Bénévole']);
        $response->assertSee('1 rôle(s) exigé(s) à combler.');
    }

    public function test_adding_another_member_stays_on_the_form_without_the_declaration(): void
    {
        $organization = Organization::factory()->provincial()->create();
        $this->actingAs($organization)->post('/membres/ajouter', ['responsable_confirmed' => '1'])->assertOk();

        $response = $this->post('/membres', [
            'role' => 'Bénévole',
            'name' => 'Jeanne Tremblay',
            'email' => 'jeanne@example.com',
            'email_confirmation' => 'jeanne@example.com',
            'next' => 'another',
        ]);

        $response->assertRedirect(route('members.create'));
        $this->assertDatabaseHas('member_roles', ['organization_id' => $organization->id, 'role' => 'Bénévole']);
        $this->get('/membres/ajouter')
            ->assertOk()
            ->assertSee('Membre ajouté : Jeanne Tremblay (Bénévole).')
            ->assertSee('id="member-form"', false);
    }

    public function test_finishing_returns_to_the_properties_and_asks_the_declaration_again_next_time(): void
    {
        $organization = Organization::factory()->provincial()->create();
        $this->actingAs($organization)->post('/membres/ajouter', ['responsable_confirmed' => '1']);

        $this->post('/membres', [
            'role' => 'Bénévole',
            'name' => 'Jeanne Tremblay',
            'email' => 'jeanne@example.com',
            'email_confirmation' => 'jeanne@example.com',
            'next' => 'finish',
        ])->assertRedirect(route('dashboard.properties'));

        $this->get('/membres/ajouter')->assertOk()->assertDontSee('id="member-form"', false);
    }

    public function test_a_rejected_member_keeps_the_form_instead_of_the_declaration(): void
    {
        $organization = Organization::factory()->provincial()->create();
        $this->actingAs($organization)->post('/membres/ajouter', ['responsable_confirmed' => '1']);

        $this->from('/membres/ajouter')->post('/membres', ['role' => 'Bénévole', 'next' => 'another'])
            ->assertRedirect('/membres/ajouter');

        $this->get('/membres/ajouter')->assertSee('id="member-form"', false);
    }

    public function test_the_declaration_is_asked_again_after_it_expires(): void
    {
        $organization = Organization::factory()->provincial()->create();
        $this->actingAs($organization)->post('/membres/ajouter', ['responsable_confirmed' => '1']);

        $this->travel(31)->minutes();

        $this->get('/membres/ajouter')->assertDontSee('id="member-form"', false);
    }
}
