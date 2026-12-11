@extends('layouts.app')

@section('title', 'Mes propriétés')

@section('content')
    @include('partials.hero-banner', [
        'title' => $organization->name,
        'description' => 'Gérez les responsables, les coordonnées et les membres de votre organisation.',
        'meta' => 'Mise à jour : '.$organization->updated_at->format('Y-m-d à H:i'),
    ])

    {{-- The responsable confirms the bottin's data; editing it never does. --}}
    <section class="mb-8 rounded-lg border {{ $isValid ? 'border-gray-200' : 'border-red-300' }} bg-white p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold">Validation du bottin</h2>
                <p class="text-sm {{ $isValid ? 'text-gray-600' : 'text-red-700' }}">
                    @if ($organization->validated_at)
                        Dernière validation : {{ $organization->validated_at->timezone(\App\Support\BottinValidation::TIMEZONE)->translatedFormat('j F Y') }}@if ($organization->validated_by), par {{ $organization->validated_by }}@endif.
                    @else
                        Ce bottin n'a jamais été validé.
                    @endif
                    @unless ($isValid)
                        Une validation est requise.
                    @endunless
                </p>
            </div>
            <form method="POST" action="{{ route('dashboard.validate') }}" class="flex flex-wrap items-center gap-3">
                @csrf
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="confirmed" value="1" required class="h-4 w-4">
                    <span>Je confirme que les données de mon bottin sont exactes.</span>
                </label>
                <button type="submit" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-black">Valider mon bottin</button>
            </form>
        </div>
        @error('confirmed')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
    </section>

    <section class="mb-8 rounded-lg border border-gray-200 bg-white p-5">
        <div class="mb-4 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-600">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                    </svg>
                </span>
                <h2 class="text-lg font-semibold">
                    Responsable(s) du bottin
                    <span class="ml-1 inline-block rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">
                        {{ $organization->responsables->count() }}
                    </span>
                </h2>
            </div>
            <a href="{{ route('responsables.create') }}"
                class="inline-flex shrink-0 items-center gap-1 rounded-md bg-gray-900 px-3 py-1.5 text-sm font-medium text-white hover:bg-black">
                + Ajouter
            </a>
        </div>

        <div class="overflow-x-auto rounded-lg border border-gray-200">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-2">Nom</th>
                        <th class="px-4 py-2">Courriel</th>
                        <th class="px-4 py-2">Cellulaire / Téléphone</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($organization->responsables as $responsable)
                        @php
                            $isMe = $responsable->is($currentResponsable);
                        @endphp
                        <tr class="border-b border-gray-100 last:border-0">
                            <td class="px-4 py-2 font-medium">
                                {{ $responsable->name }}
                                @if ($isMe)
                                    <span class="ml-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-normal text-gray-500">vous</span>
                                @endif
                            </td>
                            <td class="px-4 py-2"><a href="mailto:{{ $responsable->email }}" class="hover:underline">{{ $responsable->email }}</a></td>
                            <td class="px-4 py-2">
                                <x-member-phone :member="$responsable" fallback="—" />
                            </td>
                            <td class="px-4 py-2 text-right">
                                @if ($isMe)
                                    <a href="{{ route('responsable.edit') }}" class="text-sm text-gray-700 hover:underline">Modifier</a>
                                @else
                                    <form method="POST" action="{{ route('responsables.destroy', $responsable) }}"
                                        onsubmit="return confirm('Retirer ce responsable ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm text-red-600 hover:underline">Retirer</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="mb-8 rounded-lg border border-gray-200 bg-white p-5">
        <div class="mb-4 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-100 text-blue-700">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                    </svg>
                </span>
                <h2 class="text-lg font-semibold">Coordonnées ({{ $organization->level->label() }})</h2>
            </div>
            <a href="{{ route('organizations.edit') }}" class="shrink-0 text-sm text-gray-700 hover:underline">Modifier</a>
        </div>

        <dl class="grid grid-cols-[auto_1fr] gap-x-2 gap-y-1 text-sm text-gray-700">
            <dt class="text-right font-medium">Organisation :</dt>
            <dd>{{ $organization->name }}</dd>

            <dt class="text-right font-medium">Nom légal :</dt>
            <dd>{{ $organization->legal_name ?: '—' }}</dd>

            <dt class="text-right font-medium">Adresse :</dt>
            <dd>{{ $organization->address ?: '—' }}</dd>

            <dt class="text-right font-medium">Ville :</dt>
            <dd>{{ $organization->city ?: '—' }}</dd>

            <dt class="text-right font-medium">Province :</dt>
            <dd>{{ $organization->province ?: '—' }}</dd>

            <dt class="text-right font-medium">CP :</dt>
            <dd>{{ $organization->postal_code ?: '—' }}</dd>

            <dt class="text-right font-medium">No d'entreprise :</dt>
            <dd>{{ $organization->business_number ?: '—' }}</dd>

            <dt class="text-right font-medium">Site web :</dt>
            <dd>
                @if ($organization->website)
                    <a href="{{ $organization->website }}" target="_blank" rel="noopener" class="hover:underline">{{ $organization->website }} ↗</a>
                @else
                    —
                @endif
            </dd>
        </dl>
    </section>

    <section class="mb-8 rounded-lg border border-gray-200 bg-white p-5">
        <div class="mb-1 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M15 19.128L15 19.128m0-11.628a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                    </svg>
                </span>
                <h2 class="text-lg font-semibold">
                    Membres
                    <span class="ml-1 inline-block rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">
                        {{ $organization->memberRoles->count() }}
                    </span>
                </h2>
            </div>
            <a href="{{ route('members.create') }}"
                class="inline-flex shrink-0 items-center gap-1 rounded-md bg-gray-900 px-3 py-1.5 text-sm font-medium text-white hover:bg-black">
                + Ajouter
            </a>
        </div>
        <p class="mb-4 text-xs text-gray-500">
            Une personne (un courriel) peut occuper plusieurs rôles ; son nom et son cellulaire ne se saisissent
            qu'une fois et restent ensuite fixes. Une fiche ne se modifie pas une fois enregistrée — au besoin,
            retirez-la et ajoutez-en une nouvelle.
        </p>

        @if ($missingRoles->isNotEmpty())
            <div class="mb-4 flex items-start gap-2 rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-800">
                <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                </svg>
                <span>Rôle(s) exigé(s) manquant(s) : {{ $missingRoles->implode(', ') }}.</span>
            </div>
        @endif

        <div class="overflow-x-auto rounded-lg border border-gray-200">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-2">Fonction</th>
                        <th class="px-4 py-2">Nom</th>
                        <th class="px-4 py-2">Courriel</th>
                        <th class="px-4 py-2">Cellulaire / Téléphone</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($organization->memberRoles as $memberRole)
                        <tr class="border-b border-gray-100 last:border-0">
                            <td class="px-4 py-2">{{ $memberRole->role }}</td>
                            <td class="px-4 py-2 font-medium">{{ $memberRole->member->name }}</td>
                            <td class="px-4 py-2"><a href="mailto:{{ $memberRole->member->email }}" class="hover:underline">{{ $memberRole->member->email }}</a></td>
                            <td class="px-4 py-2">
                                <x-member-phone :member="$memberRole->member" fallback="—" />
                            </td>
                            <td class="px-4 py-2 text-right">
                                <form method="POST" action="{{ route('members.destroy', $memberRole) }}"
                                    onsubmit="return confirm('Retirer ce rôle ?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm text-red-600 hover:underline">Retirer</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-gray-500">Aucun membre pour l'instant.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @php $canCreateChildren = $organization->canCreateChildren(); @endphp
    @if ($canCreateChildren || $organization->children->isNotEmpty())
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="text-lg font-semibold">
                Organisations enfant
                <span class="text-sm font-normal text-gray-500">(<button type="button" data-open-groups-dialog class="underline decoration-gray-300 underline-offset-2 hover:text-gray-900 hover:decoration-gray-900">Afficher les groupes et les rôles disponibles pour votre organisation</button>)</span>
            </h2>
            @if ($canCreateChildren)
                <a href="{{ route('organizations.create') }}"
                    class="inline-flex shrink-0 items-center gap-1 rounded-md bg-gray-900 px-3 py-1.5 text-sm font-medium text-white hover:bg-black">
                    + Ajouter
                </a>
            @endif
        </div>
        @if ($organization->children->isEmpty())
            <p class="mb-8 rounded-lg border border-dashed border-gray-200 p-4 text-center text-sm text-gray-500">
                Aucune organisation de niveau {{ $organization->level->childLevel()->label() }} pour l'instant.
            </p>
        @endif
        @foreach ([...$groups, null] as $group)
            @php
                $children = $organization->children->where('role_group_id', $group?->id);
            @endphp
            @continue($children->isEmpty())

            <section class="mb-8 rounded-lg border border-blue-200 bg-white p-5">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h3 class="font-semibold">
                        {{ $group?->name ?? 'Sans groupe' }}
                        <span class="ml-1 inline-block rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">
                            {{ $children->count() }}
                        </span>
                    </h3>
                    @if ($group && $canCreateChildren && $childGroupOptions->contains($group))
                        <a href="{{ route('organizations.create', ['group' => $group->id]) }}" class="text-sm text-gray-600 hover:underline">+ Ajouter</a>
                    @endif
                </div>

                @if ($children->isNotEmpty())
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($children as $child)
                            <div class="min-w-0 flex items-start justify-between gap-3 rounded-lg border border-gray-200 p-3">
                                <div class="flex min-w-0 items-start gap-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-100 text-blue-700 text-sm font-semibold">
                                        {{ mb_substr($child->name, 0, 1) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-gray-900">{{ $child->name }}</p>
                                        @foreach ($child->responsables as $childResponsable)
                                            <p class="truncate text-sm text-gray-500">
                                                {{ $childResponsable->name }} ·
                                                <a href="mailto:{{ $childResponsable->email }}" class="hover:underline">{{ $childResponsable->email }}</a>
                                            </p>
                                        @endforeach
                                        <a href="{{ route('organizations.responsables.create', $child) }}" class="text-sm text-gray-600 hover:underline">+ Ajouter un responsable</a>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-3">
                                    <a href="{{ route('organizations.edit-child', $child) }}" class="text-sm text-gray-700 hover:underline">Modifier</a>
                                    <form method="POST" action="{{ route('organizations.destroy', $child) }}"
                                        onsubmit="return confirm('Retirer cette organisation ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm text-red-600 hover:underline">Retirer</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endforeach
    @endif

    @if ($canCreateChildren || $organization->children->isNotEmpty())
        {{-- The groups and roles available: the organization's own group, then those its children may join. --}}
        <dialog id="groups-dialog" class="w-full max-w-3xl rounded-lg p-0 shadow-xl backdrop:bg-black/50">
            <div class="flex items-start justify-between gap-4 px-6 pt-5">
                <h2 class="text-lg font-semibold">Groupes et rôles disponibles pour votre organisation</h2>
                <button type="button" data-close-groups-dialog aria-label="Fermer" class="rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="max-h-[70vh] space-y-5 overflow-y-auto px-6 pb-6 pt-3 text-sm">
                @php
                    $availableGroups = collect([['title' => 'Votre groupe', 'group' => $organization->roleGroup]])
                        ->filter(fn ($entry) => $entry['group'])
                        ->concat($childGroupOptions->map(fn ($group) => ['title' => 'Groupe permis pour vos organisations-enfants', 'group' => $group]));
                @endphp
                @forelse ($availableGroups as $entry)
                    <section>
                        <p class="text-xs uppercase tracking-wide text-gray-500">{{ $entry['title'] }}</p>
                        <h3 class="mb-2 font-semibold text-gray-900">{{ $entry['group']->name }}</h3>
                        <div class="grid gap-4 sm:grid-cols-2">
                            @foreach ([true => 'Rôles exigés', false => 'Rôles permis'] as $required => $label)
                                @php($roles = $entry['group']->roles->where('required', (bool) $required)->sortBy('name'))
                                <div>
                                    <p class="mb-1 font-medium text-gray-700">{{ $label }} ({{ $roles->count() }})</p>
                                    @if ($roles->isEmpty())
                                        <p class="text-gray-400">Aucun</p>
                                    @else
                                        <ul class="list-inside list-disc text-gray-700">
                                            @foreach ($roles as $role)
                                                <li>{{ $role->name }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </section>
                @empty
                    <p class="text-gray-500">Aucun groupe n'est défini pour votre organisation.</p>
                @endforelse
            </div>
        </dialog>
        <script>
            (() => {
                const dialog = document.getElementById('groups-dialog');
                document.querySelector('[data-open-groups-dialog]').addEventListener('click', () => dialog.showModal());
                dialog.querySelector('[data-close-groups-dialog]').addEventListener('click', () => dialog.close());
                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog) dialog.close();
                });
            })();
        </script>
    @endif
@endsection
