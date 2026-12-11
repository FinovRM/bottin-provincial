@extends('layouts.app')

@section('title', 'Bottin des organisations')

@section('content')
    @include('partials.hero-banner', [
        'eyebrow' => 'Provincial, Régional et Local',
        'title' => 'Bottin des organisations',
        'description' => 'Adresse des organisations affiliées et coordonnées des dirigeants/responsables',
        'backgroundImage' => asset('images/logo-hockey-quebec.avif'),
    ])

    @if ($assistant)
        <section id="search-assistant" class="mb-8 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            @include('partials.selection-assistant', ['title' => 'Assistant de recherche', ...$assistant])
            <p data-assistant-empty hidden class="text-sm text-gray-500">Aucune organisation ne respecte tous les critères de recherche.</p>
        </section>
    @endif

    @forelse ($provincialOrganizations as $provincial)
        <section class="mb-10" data-org-id="{{ $provincial->id }}" data-group-id="{{ $provincial->role_group_id }}">
            <div class="mb-4 flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-indigo-100 font-semibold text-indigo-700">
                    {{ mb_substr($provincial->name, 0, 1) }}
                </span>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">@include('partials.organization-name', ['organization' => $provincial])</h2>
                    <span class="inline-block rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-medium uppercase tracking-wide text-indigo-700">
                        Provincial
                    </span>
                </div>
            </div>

            @if ($provincial->children->isNotEmpty())
                <div class="grid gap-4 sm:grid-cols-3">
                    @foreach ($provincial->children as $regional)
                        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm transition hover:shadow-md"
                            data-org-id="{{ $regional->id }}" data-parent-id="{{ $provincial->id }}" data-group-id="{{ $regional->role_group_id }}">
                            <div class="mb-3 flex items-center gap-3">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-100 text-sm font-semibold text-blue-700">
                                    {{ mb_substr($regional->name, 0, 1) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="font-medium text-gray-900">@include('partials.organization-name', ['organization' => $regional])</p>
                                    <span class="inline-block rounded-full bg-blue-100 px-2 py-0.5 text-xs font-medium uppercase tracking-wide text-blue-700">
                                        Régional
                                    </span>
                                </div>
                            </div>

                            @if ($regional->children->isNotEmpty())
                                <details class="group">
                                    <summary class="flex cursor-pointer list-none items-center justify-between text-sm font-medium text-gray-500">
                                        <span data-local-count data-singular="organisation locale" data-plural="organisations locales">
                                            {{ $regional->children->count() }}
                                            {{ $regional->children->count() > 1 ? 'organisations locales' : 'organisation locale' }}
                                        </span>
                                        <svg class="h-4 w-4 shrink-0 text-gray-400 transition group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </summary>
                                    <ul class="mt-2 max-h-48 space-y-0.5 overflow-y-auto border-t border-gray-100 pt-2 text-sm text-gray-700">
                                        @foreach ($regional->children as $local)
                                            <li class="rounded px-1.5 py-1 odd:bg-gray-50" data-org-id="{{ $local->id }}" data-parent-id="{{ $regional->id }}" data-group-id="{{ $local->role_group_id }}">@include('partials.organization-name', ['organization' => $local])</li>
                                        @endforeach
                                    </ul>
                                </details>
                            @else
                                <p class="text-sm text-gray-400">Aucune organisation locale.</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @empty
        <p class="text-gray-500">Aucune organisation n'a encore été inscrite.</p>
    @endforelse

    @if ($assistant)
        <script>
            (() => {
                const assistant = document.getElementById('search-assistant');
                const select = (name) => assistant.querySelector(`[data-assistant="${name}"]`);
                const [sameSelect, lowerSelect, roleSelect, groupSelect] = ['region', 'local', 'role', 'group'].map(select);
                const roleOrgIds = new Map(Object.entries(@json($assistant['roleOrganizationIds'])).map(([role, ids]) => [role, ids.map(String)]));

                const nodes = Array.from(document.querySelectorAll('[data-org-id]'));
                const parentOf = new Map(nodes.map((node) => [node.dataset.orgId, node.dataset.parentId]));
                // An organization is under another when it is that organization or one of its descendants.
                const isUnder = (id, rootId) => {
                    for (let current = id; current; current = parentOf.get(current)) {
                        if (current === rootId) return true;
                    }
                    return false;
                };

                // "Même niveau" narrows the "Niveau inférieur" menu, as in the profile's assistant.
                sameSelect.addEventListener('change', () => {
                    Array.from(lowerSelect.options).forEach((option) => {
                        option.hidden = option.value !== '' && sameSelect.value !== '' && option.dataset.parentId !== sameSelect.value;
                    });
                    if (lowerSelect.selectedOptions[0]?.hidden) lowerSelect.value = '';
                    apply();
                });
                [lowerSelect, roleSelect, groupSelect].forEach((menu) => menu.addEventListener('change', apply));

                function apply() {
                    const same = sameSelect.value, lower = lowerSelect.value, role = roleSelect.value, group = groupSelect.value;
                    const active = Boolean(same || lower || role || group);
                    const roleOrgs = role ? (roleOrgIds.get(role) ?? []) : null;
                    const matches = (node) => {
                        const id = node.dataset.orgId;
                        return (! same || isUnder(id, same))
                            && (! lower || isUnder(id, lower))
                            && (! roleOrgs || roleOrgs.includes(id))
                            && (! group || node.dataset.groupId === group);
                    };

                    // A matching organization shows with the organizations above it.
                    const shown = new Set();
                    nodes.filter((node) => ! active || matches(node)).forEach((node) => {
                        for (let current = node.dataset.orgId; current; current = parentOf.get(current)) shown.add(current);
                    });
                    nodes.forEach((node) => node.hidden = ! shown.has(node.dataset.orgId));

                    document.querySelectorAll('[data-local-count]').forEach((count) => {
                        const details = count.closest('details');
                        const visible = details.querySelectorAll('li[data-org-id]:not([hidden])').length;
                        count.textContent = `${visible} ${visible > 1 ? count.dataset.plural : count.dataset.singular}`;
                        details.hidden = visible === 0;
                        details.open = active && visible > 0;
                    });
                    assistant.querySelector('[data-assistant-empty]').hidden = shown.size > 0;
                }
            })();
        </script>
    @endif

    @if ($viewableOrganizationIds)
        <dialog id="members-dialog" class="w-full max-w-4xl rounded-lg p-0 shadow-xl backdrop:bg-black/50">
            <div class="flex justify-end px-4 pt-3">
                <button type="button" data-close-dialog aria-label="Fermer" class="rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div id="members-dialog-content" class="px-6 pb-6"></div>
        </dialog>

        <script>
            (() => {
                const dialog = document.getElementById('members-dialog');
                const content = document.getElementById('members-dialog-content');

                document.querySelectorAll('[data-members-url]').forEach((link) => {
                    link.addEventListener('click', async () => {
                        content.innerHTML = '<p class="py-6 text-center text-sm text-gray-500">Chargement…</p>';
                        dialog.showModal();

                        const response = await fetch(link.dataset.membersUrl, { headers: { Accept: 'text/html' } });
                        content.innerHTML = response.ok
                            ? await response.text()
                            : '<p class="py-6 text-center text-sm text-red-600">Impossible d\'afficher les membres de cette organisation.</p>';
                    });
                });

                dialog.querySelector('[data-close-dialog]').addEventListener('click', () => dialog.close());
                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog) {
                        dialog.close();
                    }
                });
            })();
        </script>
    @endif
@endsection
