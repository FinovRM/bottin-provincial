<?php

use App\Http\Controllers\Admin\AuthenticatedSessionController as AdminAuthenticatedSessionController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\MemberController as AdminMemberController;
use App\Http\Controllers\Admin\MemberImportController as AdminMemberImportController;
use App\Http\Controllers\Admin\OrganizationController as AdminOrganizationController;
use App\Http\Controllers\Admin\OrganizationImportController;
use App\Http\Controllers\Admin\PropertiesController as AdminPropertiesController;
use App\Http\Controllers\Admin\RoleGroupController as AdminRoleGroupController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\BottinLoginController;
use App\Http\Controllers\Auth\BottinRequestController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LoginLinkController;
use App\Http\Controllers\Bottin\DashboardController as BottinDashboardController;
use App\Http\Controllers\Bottin\OrganizationDirectoryController as BottinOrganizationDirectoryController;
use App\Http\Controllers\Bottin\OrganizationMembersController as BottinOrganizationMembersController;
use App\Http\Controllers\BottinController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PropertiesController;
use App\Http\Controllers\ResponsableController;
use App\Http\Controllers\RoleSwitchController;
use App\Http\Middleware\EnsureRoleChosen;
use App\Http\Middleware\KeepResponsablesOnProperties;
use Illuminate\Support\Facades\Route;

Route::get('/', BottinController::class)->name('bottin');

Route::middleware('guest:web,member')->group(function () {
    Route::get('/connexion', LoginController::class)->name('login');

    Route::post('/connexion/bottin', [LoginLinkController::class, 'storeBottin'])->name('login.bottin.store');

    Route::view('/connexion/envoye', 'auth.link-sent')->name('login.sent');

    // From the declaration page: change one's coordinates or leave the bottin.
    Route::post('/connexion/demandes/modification', [BottinRequestController::class, 'modify'])->name('bottin-requests.modify');
    Route::post('/connexion/demandes/retrait', [BottinRequestController::class, 'remove'])->name('bottin-requests.remove');
});

Route::get('/demandes/{bottinRequest}/confirmer', [BottinRequestController::class, 'confirm'])
    ->middleware('signed')
    ->name('bottin-requests.confirm');

Route::get('/connexion/verifier', [BottinLoginController::class, 'show'])
    ->middleware(['signed', 'guest:web,member'])
    ->name('bottin-login.verify');

Route::post('/connexion/verifier', [BottinLoginController::class, 'store'])
    ->middleware(['signed', 'guest:web,member']);

// Bottin — consultation, shared by members and by responsables using the Bottin door.
Route::middleware('auth:member,web')->group(function () {
    Route::post('/role', [RoleSwitchController::class, 'store'])->name('role.switch');

    // Members only: a responsable stays on their organization's properties.
    Route::middleware(KeepResponsablesOnProperties::class)->group(function () {
        Route::get('/bottin/membres', BottinDashboardController::class)->name('bottin.members');
        Route::permanentRedirect('/bottin', '/bottin/membres');
        Route::get('/bottin/membres/exporter', [BottinDashboardController::class, 'export'])->name('bottin.members.export');
        Route::get('/bottin/organisations/{organization}/membres', BottinOrganizationMembersController::class)->name('bottin.organization-members');

        Route::middleware(EnsureRoleChosen::class)->group(function () {
            Route::get('/bottin/organisations', [BottinOrganizationDirectoryController::class, 'index'])->name('bottin.organizations');
            Route::get('/bottin/organisations/exporter', [BottinOrganizationDirectoryController::class, 'export'])->name('bottin.organizations.export');
            Route::get('/profil', [ProfileController::class, 'index'])->name('profile');
            Route::post('/profil/filtres', [ProfileController::class, 'storeFilter'])->name('profile.filters.store');
            Route::put('/profil/filtres/{personalFilter}', [ProfileController::class, 'updateFilter'])->name('profile.filters.update');
            Route::delete('/profil/filtres/{personalFilter}', [ProfileController::class, 'destroyFilter'])->name('profile.filters.destroy');
        });
    });
});

Route::post('/membre/deconnexion', [AuthenticatedSessionController::class, 'destroyMember'])
    ->middleware('auth:member')
    ->name('member.logout');

// Éditeur (organization) space.
Route::middleware('auth:web')->group(function () {
    Route::post('/deconnexion', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

// Responsable of an organization, once one is chosen: its properties and nothing else.
Route::middleware(['auth:web', EnsureRoleChosen::class])->group(function () {
    Route::get('/proprietes', [PropertiesController::class, 'show'])->name('dashboard.properties');
    Route::permanentRedirect('/tableau-de-bord/proprietes', '/proprietes');

    Route::post('/proprietes/validation', [PropertiesController::class, 'validateBottin'])->name('dashboard.validate');

    Route::get('/proprietes/responsable/modifier', [ResponsableController::class, 'edit'])->name('responsable.edit');
    Route::post('/proprietes/responsable/modifier', [ResponsableController::class, 'update'])->name('responsable.update');

    Route::get('/proprietes/responsables/ajouter', [ResponsableController::class, 'create'])->name('responsables.create');
    Route::post('/proprietes/responsables/ajouter', [ResponsableController::class, 'createConfirmed']);
    Route::post('/proprietes/responsables', [ResponsableController::class, 'store'])->name('responsables.store');
    Route::delete('/proprietes/responsables/{responsable}', [ResponsableController::class, 'destroy'])->name('responsables.destroy');

    Route::get('/proprietes/organisation/modifier', [OrganizationController::class, 'edit'])->name('organizations.edit');
    Route::get('/organisations/ajouter', [OrganizationController::class, 'create'])->name('organizations.create');
    Route::post('/organisations', [OrganizationController::class, 'store'])->name('organizations.store');
    Route::put('/organisations/{organization}', [OrganizationController::class, 'update'])->name('organizations.update');
    Route::get('/organisations/{organization}/modifier', [OrganizationController::class, 'editChild'])->name('organizations.edit-child');
    Route::put('/organisations/{organization}/enfant', [OrganizationController::class, 'updateChild'])->name('organizations.update-child');
    Route::get('/organisations/{organization}/responsables/ajouter', [ResponsableController::class, 'createForChild'])->name('organizations.responsables.create');
    Route::post('/organisations/{organization}/responsables/ajouter', [ResponsableController::class, 'createForChildConfirmed']);
    Route::post('/organisations/{organization}/responsables', [ResponsableController::class, 'storeForChild'])->name('organizations.responsables.store');
    Route::delete('/organisations/{organization}', [OrganizationController::class, 'destroy'])->name('organizations.destroy');

    Route::get('/membres/ajouter', [MemberController::class, 'create'])->name('members.create');
    Route::post('/membres/ajouter', [MemberController::class, 'createConfirmed']);
    Route::post('/membres', [MemberController::class, 'store'])->name('members.store');
    Route::delete('/membres/{memberRole}', [MemberController::class, 'destroy'])->name('members.destroy');

});

// Admin space.
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('/connexion', [AdminAuthenticatedSessionController::class, 'create'])->name('login');
        Route::post('/connexion', [AdminAuthenticatedSessionController::class, 'store'])->name('login.store');
    });

    Route::middleware('auth:admin')->group(function () {
        Route::post('/deconnexion', [AdminAuthenticatedSessionController::class, 'destroy'])->name('logout');

        Route::get('/tableau-de-bord', AdminDashboardController::class)->name('dashboard');

        Route::get('/proprietes', [AdminPropertiesController::class, 'show'])->name('properties');
        Route::put('/proprietes/validation', [AdminPropertiesController::class, 'updateValidation'])->name('properties.validation');
        Route::post('/proprietes/validation/dates', [AdminPropertiesController::class, 'storeControlDate'])->name('properties.validation.dates.store');
        Route::delete('/proprietes/validation/dates/{month}/{day}', [AdminPropertiesController::class, 'destroyControlDate'])
            ->whereNumber(['month', 'day'])
            ->name('properties.validation.dates.destroy');
        Route::put('/proprietes/nom', [AdminPropertiesController::class, 'updateName'])->name('properties.name');
        Route::put('/proprietes/mot-de-passe', [AdminPropertiesController::class, 'updatePassword'])->name('properties.password');
        Route::post('/proprietes/administrateurs', [AdminPropertiesController::class, 'storeAdmin'])->name('properties.admins.store');
        Route::delete('/proprietes/administrateurs/{admin}', [AdminPropertiesController::class, 'destroyAdmin'])->name('properties.admins.destroy');

        Route::post('/proprietes/groupes', [AdminRoleGroupController::class, 'store'])->name('properties.groups.store');
        Route::put('/proprietes/groupes/{roleGroup}', [AdminRoleGroupController::class, 'update'])->name('properties.groups.update');
        Route::delete('/proprietes/groupes/{roleGroup}', [AdminRoleGroupController::class, 'destroy'])->name('properties.groups.destroy');
        Route::put('/proprietes/groupes/{roleGroup}/enfants', [AdminRoleGroupController::class, 'updateChildren'])->name('properties.groups.children.update');
        Route::post('/proprietes/groupes/{roleGroup}/roles', [AdminRoleGroupController::class, 'storeRole'])->name('properties.groups.roles.store');
        Route::put('/proprietes/groupes/{roleGroup}/roles/{role}', [AdminRoleGroupController::class, 'updateRole'])->scopeBindings()->name('properties.groups.roles.update');
        Route::delete('/proprietes/groupes/{roleGroup}/roles/{role}', [AdminRoleGroupController::class, 'destroyRole'])->scopeBindings()->name('properties.groups.roles.destroy');

        Route::get('/organisations', [AdminOrganizationController::class, 'index'])->name('organizations.index');
        Route::get('/organisations/creer', [AdminOrganizationController::class, 'create'])->name('organizations.create');
        Route::post('/organisations', [AdminOrganizationController::class, 'store'])->name('organizations.store');
        Route::get('/organisations/{organization}/modifier', [AdminOrganizationController::class, 'edit'])->name('organizations.edit');
        Route::put('/organisations/{organization}', [AdminOrganizationController::class, 'update'])->name('organizations.update');
        Route::delete('/organisations/{organization}', [AdminOrganizationController::class, 'destroy'])->name('organizations.destroy');
        Route::post('/organisations/{organization}/responsables', [AdminOrganizationController::class, 'storeResponsable'])->name('organizations.responsables.store');
        Route::delete('/responsables/{responsable}', [AdminOrganizationController::class, 'destroyResponsable'])->name('responsables.destroy');

        Route::get('/organisations/importer', [OrganizationImportController::class, 'create'])->name('organizations.import.create');
        Route::post('/organisations/importer', [OrganizationImportController::class, 'store'])->name('organizations.import.store');

        Route::get('/membres', [AdminMemberController::class, 'index'])->name('members.index');
        Route::post('/membres', [AdminMemberController::class, 'store'])->name('members.store');
        Route::delete('/membres/{memberRole}', [AdminMemberController::class, 'destroy'])->name('members.destroy');

        Route::get('/membres/importer', [AdminMemberImportController::class, 'create'])->name('members.import.create');
        Route::post('/membres/importer', [AdminMemberImportController::class, 'store'])->name('members.import.store');
    });
});
