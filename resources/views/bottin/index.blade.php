@extends('layouts.app')

@section('title', 'Bottin des organisations')

@if ($isGuest)
    @section('help')
        <p>Il faut se connecter pour avoir accès au bottin.</p>
        <p>Seules les personnes dont les coordonnées sont dans le bottin peuvent se connecter.</p>
        <p>Au besoin, communiquez avec le responsable de votre organisation pour vérifier si vous devriez y être ajouté.</p>
        <p><a href="{{ route('login') }}" class="font-medium text-gray-900 underline">Connexion</a></p>
    @endsection
@endif

@section('content')
    @include('partials.hero-banner', [
        'eyebrow' => 'Provincial, Régional et Local',
        'title' => 'Bottin des organisations',
        'description' => 'Adresse des organisations affiliées et coordonnées des dirigeants/responsables',
        'backgroundImage' => asset('images/logo-hockey-quebec.avif'),
    ])

    @if ($groups)
        <section id="search-assistant" class="mb-8 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <h3 class="text-lg font-semibold text-gray-900">Assistant de recherche</h3>
            <p class="mb-3 text-sm text-gray-700">Affiche seulement les organisations faisant partie du groupe sélectionné</p>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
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
            <p data-assistant-empty hidden class="mt-3 text-sm text-gray-500">Aucune organisation ne respecte tous les critères de recherche.</p>
        </section>
    @endif

    @if ($isGuest)
        <div class="mx-auto mt-4 max-w-2xl rounded-xl border-2 border-indigo-200 bg-indigo-50 p-8 text-center shadow-sm">
            <p class="mb-3 text-xl font-bold text-indigo-900">Sur cette page...</p>
            <p class="text-lg font-semibold text-indigo-900">
                Appuyez sur l'icône
                <span class="mx-1 inline-flex h-7 w-7 items-center justify-center rounded-full border-2 border-indigo-700 align-middle text-base font-bold text-indigo-700">?</span>
                pour appeler votre guide contextuel sur chaque page visitée.
            </p>
        </div>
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

                            @php($lower = $groups ? $lowerOrganizations[$regional->id] : $regional->children->map(fn ($local) => ['organization' => $local, 'depth' => 0, 'parent_id' => $regional->id])->all())
                            @php([$singular, $plural] = $groups ? ['organisation de niveau inférieur', 'organisations de niveau inférieur'] : ['organisation locale', 'organisations locales'])
                            @if ($lower)
                                <details class="group">
                                    <summary class="flex cursor-pointer list-none items-center justify-between text-sm font-medium text-gray-500">
                                        <span data-local-count data-singular="{{ $singular }}" data-plural="{{ $plural }}">
                                            {{ count($lower) }}
                                            {{ count($lower) > 1 ? $plural : $singular }}
                                        </span>
                                        <svg class="h-4 w-4 shrink-0 text-gray-400 transition group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </summary>
                                    <ul class="mt-2 max-h-48 space-y-0.5 overflow-y-auto border-t border-gray-100 pt-2 text-sm text-gray-700">
                                        @foreach ($lower as $entry)
                                            <li class="rounded px-1.5 py-1 odd:bg-gray-50" style="padding-left: {{ 0.375 + $entry['depth'] * 1.25 }}rem"
                                                data-org-id="{{ $entry['organization']->id }}" data-parent-id="{{ $entry['parent_id'] }}" data-group-id="{{ $entry['organization']->role_group_id }}">
                                                @include('partials.organization-name', ['organization' => $entry['organization']])
                                                @if ($entry['depth'] > 0)
                                                    <span class="text-xs text-gray-400">({{ $entry['organization']->level->label() }})</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            @else
                                <p class="text-sm text-gray-400">{{ $groups ? 'Aucune organisation de niveau inférieur.' : 'Aucune organisation locale.' }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @empty
        @unless ($isGuest)
            <p class="text-gray-500">Aucune organisation n'a encore été inscrite.</p>
        @endunless
    @endforelse

    @if ($groups)
        <script>
            (() => {
                const assistant = document.getElementById('search-assistant');
                const groupSelect = assistant.querySelector('[data-assistant="group"]');

                groupSelect.addEventListener('change', () => {
                    const group = groupSelect.value;
                    let anyShown = false;

                    const inGroup = (node) => group === '' || node.dataset.groupId === group;

                    // The organizations of the chosen group, at any level; a regional card
                    // or a provincial section also stays while it holds one of them.
                    document.querySelectorAll('[data-local-count]').forEach((count) => {
                        const details = count.closest('details');
                        details.querySelectorAll('li[data-org-id]').forEach((item) => item.hidden = ! inGroup(item));
                        const visible = details.querySelectorAll('li[data-org-id]:not([hidden])').length;
                        count.textContent = `${visible} ${visible > 1 ? count.dataset.plural : count.dataset.singular}`;
                        details.hidden = group !== '' && visible === 0;
                        details.open = group !== '' && visible > 0;
                    });
                    document.querySelectorAll('div[data-org-id]').forEach((card) => {
                        card.hidden = ! inGroup(card) && ! card.querySelector('li[data-org-id]:not([hidden])');
                        anyShown ||= ! card.hidden;
                    });
                    document.querySelectorAll('section[data-org-id]').forEach((section) => {
                        section.hidden = ! inGroup(section) && ! section.querySelector('div[data-org-id]:not([hidden])');
                        anyShown ||= ! section.hidden;
                    });
                    assistant.querySelector('[data-assistant-empty]').hidden = group === '' || anyShown;
                });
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
