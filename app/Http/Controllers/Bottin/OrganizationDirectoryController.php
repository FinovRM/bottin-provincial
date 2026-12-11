<?php

namespace App\Http\Controllers\Bottin;

use App\Enums\OrganizationLevel;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\RoleGroup;
use App\Support\ViewerScope;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrganizationDirectoryController extends Controller
{
    public function index(Request $request): View
    {
        return view('bottin.organizations', [
            ...$this->filtered($request),
            'identity' => ViewerScope::identity(),
        ]);
    }

    /**
     * The organizations currently shown (same search and filters), as a CSV file.
     */
    public function export(Request $request): StreamedResponse
    {
        $organizations = $this->filtered($request)['organizations'];

        return response()->streamDownload(function () use ($organizations) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['Organisation', 'Niveau', 'Groupe', 'Nom légal', 'Adresse', "N° d'entreprise", 'Site web', 'Responsable(s)', 'Courriel(s)']);

            foreach ($organizations as $organization) {
                fputcsv($handle, [
                    $organization->name,
                    $organization->level->label(),
                    $organization->roleGroup?->name ?? '',
                    $organization->legal_name ?: '',
                    $organization->fullPostalAddress() ?? '',
                    $organization->business_number ?: '',
                    $organization->website ?: '',
                    $organization->responsables->pluck('name')->implode(' ; '),
                    $organization->responsables->pluck('email')->implode(' ; '),
                ]);
            }

            fclose($handle);
        }, 'organisations.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * The visible organizations matching the search and the same-level / lower-level
     * filters, along with those filters' state.
     *
     * @return array<string, mixed>
     */
    private function filtered(Request $request): array
    {
        $query = $request->string('q')->trim()->toString();
        $sameLevelId = $request->string('same_level_id')->trim()->toString();
        // Several lower-level organizations can be picked; a single lower_level_id is still understood.
        $lowerLevelIds = collect(Arr::wrap($request->input('lower_level_ids')))
            ->push($request->input('lower_level_id'))
            ->map(fn ($id) => trim((string) $id))
            ->filter(fn ($id) => $id !== '')
            ->unique();
        $groupId = $request->string('group_id')->trim()->toString();
        $myDirection = $request->boolean('my_direction');
        $myOrganization = $request->boolean('my_organization');
        $myLevel = $request->boolean('my_level');

        [$scopedOrganizations, $directionOrganizations] = ViewerScope::resolve();
        $ownOrganization = ViewerScope::ownOrganization();

        $allOrganizations = Organization::all()->keyBy('id');

        // Each visible organization's provincial / regional / local ancestor (itself included).
        $lineages = $scopedOrganizations->mapWithKeys(function ($organization) use ($allOrganizations) {
            $lineage = [];

            for ($current = $organization; $current; $current = $allOrganizations->get($current->parent_id)) {
                $lineage[$current->level->value] = $current->id;
            }

            return [$organization->id => $lineage];
        });

        $matches = fn (array $lineage, OrganizationLevel $level, string $id) => $id === '' || ($lineage[$level->value] ?? null) === (int) $id;

        $optionsFor = function (OrganizationLevel $level, array $filters) use ($lineages, $allOrganizations, $matches) {
            return $lineages
                ->filter(fn ($lineage) => collect($filters)->every(fn ($id, $filterLevel) => $matches($lineage, OrganizationLevel::from($filterLevel), $id)))
                ->pluck($level->value)
                ->filter()
                ->unique()
                ->map(fn ($id) => $allOrganizations->get($id))
                ->sortBy('name');
        };

        // The two level filters follow the viewer: their own level, then the one right below.
        // Several roles and none chosen: a local member's access.
        $sameLevel = $ownOrganization?->level ?? OrganizationLevel::Local;
        $lowerLevel = $sameLevel->childLevel();

        $sameLevelOptions = $optionsFor($sameLevel, []);
        $sameLevelId = $sameLevelOptions->contains('id', (int) $sameLevelId) ? $sameLevelId : '';

        $lowerLevelOptions = $lowerLevel ? $optionsFor($lowerLevel, [$sameLevel->value => $sameLevelId]) : Collection::make();
        $lowerLevelIds = $lowerLevelIds->filter(fn ($id) => $lowerLevelOptions->contains('id', (int) $id))->values();
        $lowerLevelIdInts = $lowerLevelIds->map(fn ($id) => (int) $id)->all();

        // Every organization at the viewer's own level (their own included).
        $myLevelOrganizations = $ownOrganization ? $scopedOrganizations->where('level', $ownOrganization->level) : Collection::make();

        // "Mon parent", "Mon niveau" and "Mon organisation" replace the usual scope and its level filters.
        $organizations = ($myDirection || $myLevel || $myOrganization)
            ? Collection::make()
                ->when($myDirection, fn ($organizations) => $organizations->merge($directionOrganizations))
                ->when($myLevel, fn ($organizations) => $organizations->merge($myLevelOrganizations))
                ->when($myOrganization && $ownOrganization, fn ($organizations) => $organizations->push($ownOrganization))
                ->unique('id')
            : $scopedOrganizations->filter(fn ($organization) => $matches($lineages[$organization->id], $sameLevel, $sameLevelId)
                && ($lowerLevelIdInts === [] || in_array($lineages[$organization->id][$lowerLevel?->value] ?? null, $lowerLevelIdInts, true)));

        $organizations = $organizations
            ->when($query !== '', fn ($organizations) => $organizations->filter(
                fn ($organization) => str_contains(mb_strtolower($organization->name), mb_strtolower($query))
            ))
            ->when($groupId !== '', fn ($organizations) => $organizations->where('role_group_id', (int) $groupId))
            ->sortBy('name')
            ->load('responsables', 'roleGroup');

        return [
            'organizations' => $organizations,
            'query' => $query,
            'groupId' => $groupId,
            // The groups of the visible organizations.
            'groups' => RoleGroup::whereIn('id', $scopedOrganizations->pluck('role_group_id')->filter()->unique())->orderBy('name')->get(),
            'myDirection' => $myDirection,
            'myOrganization' => $myOrganization,
            'myLevel' => $myLevel,
            'showMyDirectionFilter' => $directionOrganizations->isNotEmpty(),
            'showMyLevelFilter' => $ownOrganization !== null,
            'showMyOrganizationFilter' => $ownOrganization !== null,
            'levelFilters' => [
                ['name' => 'same_level_id', 'label' => 'Même niveau', 'options' => $sameLevelOptions, 'value' => $sameLevelId],
                ['name' => 'lower_level_ids', 'label' => 'Niveau inférieur', 'options' => $lowerLevelOptions, 'value' => $lowerLevelIds->all(), 'multiple' => true],
            ],
        ];
    }
}
