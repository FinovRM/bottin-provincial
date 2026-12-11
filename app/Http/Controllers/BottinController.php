<?php

namespace App\Http\Controllers;

use App\Enums\OrganizationLevel;
use App\Models\Organization;
use App\Models\RoleGroup;
use App\Support\ViewerScope;
use App\Support\VisitorIdentities;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BottinController extends Controller
{
    public function __invoke(): View|RedirectResponse
    {
        $isResponsable = Auth::guard('web')->check();
        $isMember = Auth::guard('member')->check();

        // A responsable of a chosen organization only works on its properties.
        if ($isResponsable && ! VisitorIdentities::hasNoChosenRole()) {
            return redirect()->route('dashboard.properties');
        }

        // Not logged in: no organizations, only a message pointing to the help icon.
        $isGuest = ! $isMember && ! $isResponsable && ! Auth::guard('admin')->check();

        $provincialOrganizations = $isGuest ? collect() : Organization::where('level', OrganizationLevel::Provincial)
            ->with('children.children')
            ->orderBy('name')
            ->get();

        // Once logged in: every organization below each regional one, at any depth,
        // and a search assistant filtering them by group.
        $lowerOrganizations = [];
        $groups = null;
        if ($isMember || $isResponsable) {
            $byParent = Organization::orderBy('name')->get()->groupBy('parent_id');
            $descend = function (Organization $organization, int $depth) use (&$descend, $byParent): array {
                return collect($byParent->get($organization->id, []))
                    ->flatMap(fn (Organization $child) => [
                        ['organization' => $child, 'depth' => $depth, 'parent_id' => $organization->id],
                        ...$descend($child, $depth + 1),
                    ])->all();
            };
            foreach ($provincialOrganizations as $provincial) {
                foreach ($provincial->children as $regional) {
                    $lowerOrganizations[$regional->id] = $descend($regional, 0);
                }
            }

            // The groups of the organizations below the regional level, and those of
            // the organizations at the visitor's own level (several roles and none
            // chosen: a local member's access).
            $sameLevel = ViewerScope::ownOrganization()?->level ?? OrganizationLevel::Local;
            $groups = RoleGroup::whereIn('id', collect($lowerOrganizations)->flatten(1)
                ->pluck('organization.role_group_id')
                ->merge(Organization::where('level', $sameLevel)->pluck('role_group_id'))
                ->filter()->unique())
                ->orderBy('name')
                ->get();
        }

        return view('bottin.index', [
            'isGuest' => $isGuest,
            'groups' => $groups,
            'lowerOrganizations' => $lowerOrganizations,
            'provincialOrganizations' => $provincialOrganizations,
            // Members open the organizations they may look at; a responsable still
            // picking an organization gets no links.
            'viewableOrganizationIds' => $isMember ? ViewerScope::viewableOrganizationIds() : [],
            'identity' => $isMember || $isResponsable ? ViewerScope::identity() : null,
        ]);
    }
}
