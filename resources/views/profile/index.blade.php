@extends('layouts.app')

@section('title', 'Mes propriétés')

@section('content')
    <h1 class="mb-6 text-2xl font-semibold">Mes propriétés</h1>

    <section class="mb-8 rounded-lg border border-gray-200 bg-white p-5">
        <div class="mb-4 flex items-center gap-3">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-600">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                </svg>
            </span>
            <h2 class="text-lg font-semibold">Mes coordonnées</h2>
        </div>

        <dl class="grid grid-cols-[auto_1fr] gap-x-2 gap-y-1 text-sm text-gray-700">
            <dt class="text-right font-medium">Nom :</dt>
            <dd>{{ $coordinates['name'] }}</dd>

            <dt class="text-right font-medium">Rôle :</dt>
            <dd>{{ $coordinates['role'] }}</dd>

            <dt class="text-right font-medium">Organisation :</dt>
            <dd>{{ $coordinates['organization'] }}</dd>

            <dt class="text-right font-medium">Courriel :</dt>
            <dd>{{ $coordinates['email'] }}</dd>

            <dt class="text-right font-medium">Cellulaire / Téléphone :</dt>
            <dd>{{ $coordinates['cell_phone'] ?: '—' }}@if ($coordinates['cell_phone'] && $coordinates['extension']) poste {{ $coordinates['extension'] }}@endif</dd>
        </dl>
    </section>

    <section class="rounded-lg border border-gray-200 bg-white p-5">
        <div class="mb-1 flex items-center gap-3">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-600">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 01-.659 1.591l-5.432 5.432a2.25 2.25 0 00-.659 1.591v2.927a2.25 2.25 0 01-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 00-.659-1.591L3.659 7.409A2.25 2.25 0 013 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0112 3z" />
                </svg>
            </span>
            <h2 class="text-lg font-semibold">Mes filtres personnels</h2>
        </div>
        <p class="mb-4 text-sm text-gray-500">
            Combinaisons de région, local et rôle enregistrées pour filtrer rapidement le bottin des membres.
        </p>

        <div class="mb-6 overflow-x-auto rounded-lg border border-gray-200">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-2">Nom du filtre</th>
                        <th class="px-4 py-2">Description</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($personalFilters as $personalFilter)
                        <tr class="border-b border-gray-100 last:border-0">
                            <td class="px-4 py-2 font-medium">{{ $personalFilter->name }}</td>
                            <td class="px-4 py-2 text-gray-500">{{ $personalFilter->description ?: '—' }}</td>
                            <td class="px-4 py-2 text-right whitespace-nowrap">
                                <button type="button" data-edit-filter
                                    data-name="{{ $personalFilter->name }}"
                                    data-update-url="{{ route('profile.filters.update', $personalFilter) }}"
                                    data-region-ids="{{ json_encode($personalFilter->region_ids ?? []) }}"
                                    data-local-ids="{{ json_encode($personalFilter->local_ids ?? []) }}"
                                    data-roles="{{ json_encode($personalFilter->roles ?? []) }}"
                                    class="text-sm text-gray-700 hover:underline">
                                    Montrer / Modifier
                                </button>
                                <form method="POST" action="{{ route('profile.filters.destroy', $personalFilter) }}"
                                    onsubmit="return confirm('Supprimer ce filtre ?');" class="ml-3 inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm text-red-600 hover:underline">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-6 text-center text-gray-500">Aucun filtre enregistré.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <button type="button" data-add-filter class="text-sm font-medium text-gray-900 hover:underline">
            + Ajouter un filtre
        </button>

        {{-- Choice area: hidden until a filter is added or shown/modified. --}}
        <div id="filter-editor" hidden class="mt-4 rounded-lg border border-gray-200 bg-gray-50 p-4">
            <form id="personal-filter-form" method="POST" action="{{ route('profile.filters.store') }}">
                @csrf
                <input type="hidden" name="_method" value="PUT" disabled data-method-put>

                <p data-editor-title class="mb-3 text-sm font-semibold text-gray-900"></p>

                <div class="mb-6 flex flex-wrap gap-3">
                    <button type="button" data-accept-filter
                        class="rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-black">
                        Accepter le filtre
                    </button>
                    <button type="button" data-reset-filters
                        class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Réinitialiser
                    </button>
                    <button type="button" data-quit-filter
                        class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Quitter
                    </button>
                </div>

                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-900">Assistant de sélection</h3>
                    <p class="mb-3 text-sm text-gray-700">Affiche seulement les choix qui respectent tous les critères de recherche</p>
                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="assistant-region" class="mb-2 block text-sm font-medium">Même niveau</label>
                            <select id="assistant-region" data-assistant="region" class="w-full rounded-md border border-gray-300 bg-white px-3 py-1 text-sm">
                                <option value="">Tous</option>
                                @foreach ($assistantRegions as $region)
                                    <option value="{{ $region->id }}">{{ $region->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="assistant-local" class="mb-2 block text-sm font-medium">Niveau inférieur</label>
                            <select id="assistant-local" data-assistant="local" class="w-full rounded-md border border-gray-300 bg-white px-3 py-1 text-sm">
                                <option value="">Tous</option>
                                @foreach ($locals as $local)
                                    <option value="{{ $local->id }}" data-parent-id="{{ $local->parent_id_at_level }}">{{ $local->name }} ({{ $local->level->label() }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="assistant-role" class="mb-2 block text-sm font-medium">Rôle</label>
                            <select id="assistant-role" data-assistant="role" class="w-full rounded-md border border-gray-300 bg-white px-3 py-1 text-sm">
                                <option value="">Tous</option>
                                @foreach ($roles as $roleOption)
                                    <option value="{{ $roleOption }}">{{ $roleOption }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="assistant-group" class="mb-2 block text-sm font-medium">Groupe</label>
                            <select id="assistant-group" data-assistant="group" class="w-full rounded-md border border-gray-300 bg-white px-3 py-1 text-sm">
                                <option value="">Tous</option>
                                @foreach ($groups as $group)
                                    <option value="{{ $group->id }}">{{ $group->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <h3 class="mb-3 text-lg font-semibold text-gray-900">Contenu du filtre personnalisé</h3>
                <div class="grid gap-6 sm:grid-cols-3">
                    <div>
                        <p class="mb-2 text-sm font-medium">Même niveau</p>
                        <div class="flex flex-col gap-1" data-column="region">
                            @if ($regions->isNotEmpty())
                                <button type="button" data-select-all
                                    class="cursor-pointer select-none rounded-md border border-gray-300 px-3 py-1 text-left text-sm hover:bg-gray-50">
                                    Tous
                                </button>
                            @endif
                            @forelse ($regions as $region)
                                <label data-region-option="{{ $region->id }}" data-group-id="{{ $region->role_group_id }}"
                                    class="cursor-pointer select-none rounded-md border border-gray-300 px-3 py-1 text-sm has-[:checked]:border-gray-900 has-[:checked]:bg-gray-900 has-[:checked]:text-white">
                                    <input type="checkbox" name="region_ids[]" value="{{ $region->id }}" class="hidden">
                                    {{ $region->name }}
                                </label>
                            @empty
                                <p class="text-sm text-gray-500">Aucune organisation de même niveau.</p>
                            @endforelse
                        </div>
                    </div>

                    <div>
                        <p class="mb-2 text-sm font-medium">Niveau inférieur</p>
                        <div class="flex flex-col gap-1" data-column="local">
                            @if ($locals->isNotEmpty())
                                <button type="button" data-select-all
                                    class="cursor-pointer select-none rounded-md border border-gray-300 px-3 py-1 text-left text-sm hover:bg-gray-50">
                                    Tous
                                </button>
                            @endif
                            @forelse ($locals as $local)
                                <label data-region-id="{{ $local->parent_id_at_level }}" data-group-id="{{ $local->role_group_id }}" data-ancestor-ids="{{ json_encode($local->ancestor_ids) }}"
                                    class="cursor-pointer select-none rounded-md border border-gray-300 px-3 py-1 text-sm has-[:checked]:border-gray-900 has-[:checked]:bg-gray-900 has-[:checked]:text-white">
                                    <input type="checkbox" name="local_ids[]" value="{{ $local->id }}" class="hidden">
                                    {{ $local->name }} <span class="text-xs opacity-60">({{ $local->level->label() }})</span>
                                </label>
                            @empty
                                <p class="text-sm text-gray-500">Aucune organisation de niveau inférieur.</p>
                            @endforelse
                        </div>
                    </div>

                    <div>
                        <p class="mb-2 text-sm font-medium">Rôle</p>
                        <div class="flex flex-col gap-1" data-column="role">
                            @if ($roles->isNotEmpty())
                                <button type="button" data-select-all
                                    class="cursor-pointer select-none rounded-md border border-gray-300 px-3 py-1 text-left text-sm hover:bg-gray-50">
                                    Tous
                                </button>
                            @endif
                            @forelse ($roles as $roleOption)
                                <label data-role-org-ids="{{ json_encode($roleOrganizationIds[$roleOption] ?? []) }}"
                                    class="cursor-pointer select-none rounded-md border border-gray-300 px-3 py-1 text-sm has-[:checked]:border-gray-900 has-[:checked]:bg-gray-900 has-[:checked]:text-white">
                                    <input type="checkbox" name="roles[]" value="{{ $roleOption }}" class="hidden">
                                    {{ $roleOption }}
                                </label>
                            @empty
                                <p class="text-sm text-gray-500">Aucun rôle.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <dialog id="add-filter-dialog" class="w-full max-w-sm rounded-lg border border-gray-200 p-6 backdrop:bg-black/30">
            <h3 class="mb-4 text-lg font-semibold">Ajouter un filtre</h3>

            <div class="mb-4">
                <label for="filter_name" class="block text-sm font-medium">Nom du filtre</label>
                <input id="filter_name" type="text" name="name" form="personal-filter-form" required
                    class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
            </div>

            <div class="mb-6">
                <label for="filter_description" class="block text-sm font-medium">Description</label>
                <textarea id="filter_description" name="description" form="personal-filter-form" rows="3"
                    class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm"></textarea>
            </div>

            <div class="flex gap-3">
                <button type="button" onclick="document.getElementById('add-filter-dialog').close()"
                    class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Annuler
                </button>
                <button type="submit" form="personal-filter-form"
                    class="rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-black">
                    Ajouter
                </button>
            </div>
        </dialog>

        <script>
            (function () {
                const form = document.getElementById('personal-filter-form');
                const regionCheckboxes = form.querySelectorAll('input[name="region_ids[]"]');
                const localLabels = form.querySelectorAll('[data-region-id]');

                const regionLabels = form.querySelectorAll('[data-region-option]');
                const roleLabels = form.querySelectorAll('[data-role-org-ids]');
                const assistantRegion = form.querySelector('[data-assistant="region"]');
                const assistantLocal = form.querySelector('[data-assistant="local"]');
                const assistantRole = form.querySelector('[data-assistant="role"]');
                const assistantGroup = form.querySelector('[data-assistant="group"]');

                // Organization id => its group id, for every organization offered.
                const groupOf = new Map([...regionLabels, ...localLabels].map((label) =>
                    [label.querySelector('input').value, label.dataset.groupId]));

                // Lower-level id => its same-level ancestor id; a same-level organization is its own.
                const regionOfLocal = new Map(Array.from(localLabels).map((label) =>
                    [label.querySelector('input').value, label.dataset.regionId]));
                const regionOf = (orgId) => regionOfLocal.get(orgId) ?? orgId;

                // Lower-level id => its ancestors' ids; "under" includes the organization itself.
                const ancestorsOf = new Map(Array.from(localLabels).map((label) =>
                    [label.querySelector('input').value, JSON.parse(label.dataset.ancestorIds || '[]').map(String)]));
                const isUnder = (orgId, rootId) => orgId === rootId || (ancestorsOf.get(orgId) ?? []).includes(rootId);

                const roleOrgIds = new Map(Array.from(roleLabels).map((label) =>
                    [label.querySelector('input').value, JSON.parse(label.dataset.roleOrgIds || '[]').map(String)]));

                function applyRegionFilter() {
                    const region = assistantRegion.value;
                    const local = assistantLocal.value;
                    const role = assistantRole.value;
                    const group = assistantGroup.value;
                    const roleOrgs = role ? (roleOrgIds.get(role) ?? []) : null;

                    regionLabels.forEach((label) => {
                        const id = label.dataset.regionOption;
                        label.hidden = (region && id !== region)
                            || (local && regionOf(local) !== id)
                            || (roleOrgs && ! roleOrgs.some((orgId) => regionOf(orgId) === id))
                            || (group && label.dataset.groupId !== group);
                    });

                    localLabels.forEach((label) => {
                        const id = label.querySelector('input').value;
                        // The chosen lower-level organization and everything below it.
                        label.hidden = (region && label.dataset.regionId !== region)
                            || (local && ! isUnder(id, local))
                            || (roleOrgs && ! roleOrgs.some((orgId) => isUnder(orgId, id)))
                            || (group && label.dataset.groupId !== group);
                    });

                    roleLabels.forEach((label) => {
                        const value = label.querySelector('input').value;
                        const orgs = roleOrgIds.get(value) ?? [];
                        label.hidden = (region && ! orgs.some((orgId) => regionOf(orgId) === region))
                            || (local && ! orgs.some((orgId) => isUnder(orgId, local)))
                            || (role && value !== role)
                            // A role held in at least one organization of the chosen group.
                            || (group && ! orgs.some((orgId) => groupOf.get(orgId) === group));
                    });
                }

                // The local dropdown only offers locals of the chosen region.
                assistantRegion.addEventListener('change', () => {
                    Array.from(assistantLocal.options).forEach((option) => {
                        option.hidden = option.value !== '' && assistantRegion.value !== ''
                            && option.dataset.parentId !== assistantRegion.value;
                    });
                    if (assistantLocal.selectedOptions[0]?.hidden) {
                        assistantLocal.value = '';
                    }
                    applyRegionFilter();
                });
                [assistantLocal, assistantRole, assistantGroup].forEach((select) => select.addEventListener('change', applyRegionFilter));


                form.querySelectorAll('[data-select-all]').forEach((button) => {
                    button.addEventListener('click', () => {
                        const column = button.closest('[data-column]');
                        column.querySelectorAll('input[type="checkbox"]').forEach((checkbox) => {
                            if (! checkbox.closest('label').hidden) {
                                checkbox.checked = true;
                            }
                        });
                        applyRegionFilter();
                    });
                });

                const editor = document.getElementById('filter-editor');
                const title = form.querySelector('[data-editor-title]');
                const acceptButton = form.querySelector('[data-accept-filter]');
                const methodPut = form.querySelector('[data-method-put]');
                const storeUrl = form.action;
                let editing = false;

                function clearChoices() {
                    form.querySelectorAll('input[type="checkbox"]').forEach((checkbox) => checkbox.checked = false);
                    form.querySelectorAll('[data-assistant]').forEach((select) => select.value = '');
                    Array.from(assistantLocal.options).forEach((option) => option.hidden = false);
                    applyRegionFilter();
                }

                function openEditor() {
                    editor.hidden = false;
                    editor.scrollIntoView({behavior: 'smooth', block: 'start'});
                }

                form.querySelector('[data-reset-filters]').addEventListener('click', clearChoices);

                form.querySelector('[data-quit-filter]').addEventListener('click', () => {
                    clearChoices();
                    editor.hidden = true;
                });

                // New filter: empty choices; accepting asks for its name.
                document.querySelector('[data-add-filter]').addEventListener('click', () => {
                    editing = false;
                    clearChoices();
                    form.action = storeUrl;
                    methodPut.disabled = true;
                    title.textContent = 'Nouveau filtre';
                    acceptButton.textContent = 'Accepter le filtre';
                    openEditor();
                });

                // Existing filter: its choices are shown and can be changed.
                document.querySelectorAll('[data-edit-filter]').forEach((button) => {
                    button.addEventListener('click', () => {
                        const regionIds = JSON.parse(button.dataset.regionIds || '[]').map(String);
                        const localIds = JSON.parse(button.dataset.localIds || '[]').map(String);
                        const roles = JSON.parse(button.dataset.roles || '[]');

                        editing = true;
                        clearChoices();
                        form.action = button.dataset.updateUrl;
                        methodPut.disabled = false;
                        title.textContent = `Filtre « ${button.dataset.name} »`;
                        acceptButton.textContent = 'Accepter la modification';

                        // An organization saved in either column (e.g. a region from before the columns
                        // followed the visitor's level) is checked wherever it now appears.
                        const savedIds = [...regionIds, ...localIds];
                        regionCheckboxes.forEach((checkbox) => {
                            checkbox.checked = savedIds.includes(checkbox.value);
                        });
                        applyRegionFilter();

                        form.querySelectorAll('input[name="local_ids[]"]').forEach((checkbox) => {
                            checkbox.checked = savedIds.includes(checkbox.value);
                        });

                        form.querySelectorAll('input[name="roles[]"]').forEach((checkbox) => {
                            checkbox.checked = roles.includes(checkbox.value);
                        });

                        openEditor();
                    });
                });

                acceptButton.addEventListener('click', () => {
                    if (editing) {
                        // The name and description (in the add dialog) aren't needed to modify.
                        form.noValidate = true;
                        form.submit();
                    } else {
                        form.noValidate = false;
                        document.getElementById('add-filter-dialog').showModal();
                    }
                });
            })();
        </script>
    </section>
@endsection
