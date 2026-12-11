<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\RoleGroup;
use App\Support\BottinValidation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PropertiesController extends Controller
{
    public function show(): View
    {
        /** @var Organization $organization */
        $organization = Auth::user()->load('children.responsables', 'memberRoles.member', 'roleGroup.roles', 'responsables');

        return view('dashboard.properties', [
            'organization' => $organization,
            'currentResponsable' => $organization->currentResponsable(),
            'missingRoles' => $organization->missingRequiredRoles(),
            'groups' => RoleGroup::orderBy('name')->get(),
            'childGroupOptions' => $organization->childGroupOptions()->load('roles'),
            'isValid' => BottinValidation::isValid($organization),
        ]);
    }

    /**
     * The responsable confirms the data of their bottin is accurate. Changing
     * the data never does this by itself.
     */
    public function validateBottin(Request $request): RedirectResponse
    {
        $request->validate(['confirmed' => ['accepted']], [
            'confirmed.accepted' => 'Cochez la case pour confirmer que les données sont exactes.',
        ]);

        /** @var Organization $organization */
        $organization = Auth::user();

        // Not a change of data: "Mise à jour" keeps its date.
        $organization->timestamps = false;
        $organization->forceFill([
            'validated_at' => now(),
            'validated_by' => $organization->currentResponsable()?->name,
        ])->saveQuietly();

        return redirect()->route('dashboard.properties')->with('status', 'Merci! Les données de votre bottin sont validées.');
    }
}
