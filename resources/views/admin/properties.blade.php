@extends('layouts.app')

@section('title', 'Propriétés')

@php
    $initials = fn (string $name) => collect(preg_split('/[\s-]+/', trim($name)))
        ->filter()
        ->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');
    $inputClass = 'mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-gray-500 focus:outline-none';
@endphp

@section('content')
    <p class="mb-2">
        <a href="{{ route('admin.dashboard') }}" class="text-sm text-gray-500 hover:underline">← Administration</a>
    </p>
    <h1 class="mb-6 text-2xl font-semibold">Propriétés</h1>

    <div class="grid items-start gap-6 lg:grid-cols-[20rem_1fr]">
        {{-- My account: name and password, each edited in a panel that unfolds. --}}
        <section class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="mb-5 text-xs font-semibold uppercase tracking-wide text-gray-500">Mon compte</h2>

            <div class="flex flex-col items-center text-center">
                <span class="flex h-16 w-16 items-center justify-center rounded-full bg-gray-900 text-xl font-semibold text-white">
                    {{ $initials($admin->name) }}
                </span>
                <p class="mt-3 text-lg font-semibold text-gray-900">{{ $admin->name }}</p>
                <p class="text-sm text-gray-500">{{ $admin->email }}</p>
            </div>

            <div class="mt-6 space-y-3">
                <details class="group rounded-md border border-gray-200" @if ($errors->has('name')) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        <span>✎ Modifier mon nom</span>
                        <span class="text-gray-400 transition group-open:rotate-180">▾</span>
                    </summary>
                    <form method="POST" action="{{ route('admin.properties.name') }}" class="space-y-3 border-t border-gray-200 p-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label for="name" class="block text-sm font-medium">Nom de l'administrateur</label>
                            <input id="name" type="text" name="name" value="{{ old('name', $admin->name) }}" required class="{{ $inputClass }}">
                            @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <button type="submit" class="w-full rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-black">
                            Enregistrer
                        </button>
                    </form>
                </details>

                <details class="group rounded-md border border-gray-200" @if ($errors->hasAny(['current_password', 'password'])) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        <span>🔒 Changer mon mot de passe</span>
                        <span class="text-gray-400 transition group-open:rotate-180">▾</span>
                    </summary>
                    <form method="POST" action="{{ route('admin.properties.password') }}" class="space-y-3 border-t border-gray-200 p-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label for="current_password" class="block text-sm font-medium">Mot de passe actuel</label>
                            <input id="current_password" type="password" name="current_password" required autocomplete="current-password" class="{{ $inputClass }}">
                            @error('current_password')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="password" class="block text-sm font-medium">Nouveau mot de passe</label>
                            <input id="password" type="password" name="password" required autocomplete="new-password" class="{{ $inputClass }}">
                            @error('password')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="password_confirmation" class="block text-sm font-medium">Confirmation</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="{{ $inputClass }}">
                        </div>
                        <button type="submit" class="w-full rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-black">
                            Changer le mot de passe
                        </button>
                    </form>
                </details>
            </div>
        </section>

        {{-- Every admin; adding one happens in a dialog. --}}
        <section class="rounded-lg border border-gray-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                <h2 class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                    Administrateurs <span class="ml-1 rounded-full bg-gray-100 px-2 py-0.5 text-gray-600">{{ $admins->count() }}</span>
                </h2>
                <button type="button" data-open-dialog="add-admin-dialog"
                    class="rounded-md bg-gray-900 px-3 py-2 text-sm font-medium text-white hover:bg-black">
                    + Ajouter
                </button>
            </div>

            <ul class="divide-y divide-gray-100">
                @foreach ($admins as $other)
                    <li class="flex items-center gap-4 px-6 py-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $other->is($admin) ? 'bg-gray-900 text-white' : 'bg-gray-200 text-gray-700' }} text-sm font-semibold">
                            {{ $initials($other->name) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-gray-900">
                                {{ $other->name }}
                                @if ($other->is($admin))
                                    <span class="ml-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-normal text-gray-500">vous</span>
                                @endif
                            </p>
                            <p class="truncate text-sm text-gray-500">{{ $other->email }}</p>
                        </div>
                        @unless ($other->is($admin))
                            <form method="POST" action="{{ route('admin.properties.admins.destroy', $other) }}"
                                onsubmit="return confirm('Retirer {{ addslashes($other->name) }} des administrateurs ?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="Retirer" aria-label="Retirer {{ $other->name }}"
                                    class="rounded p-2 text-gray-400 hover:bg-red-50 hover:text-red-600">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </form>
                        @endunless
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    {{-- Yearly validation of each organization's bottin by its responsables. --}}
    @php
        $months = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    @endphp
    <section class="mt-6 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        <h2 class="text-xs font-semibold uppercase tracking-wide text-gray-500">Validation du bottin</h2>
        <p class="mt-2 text-sm text-gray-600">
            À chaque date de contrôle (une ou plusieurs par année), le bottin de chaque organisation doit avoir été validé par un de ses responsables
            ce jour-là ou pendant le délai acceptable qui précède. Le lendemain, les responsables en retard sont avisés par courriel,
            puis chaque jour à partir du {{ \App\Support\BottinValidation::DAILY_REMINDERS_AFTER_DAYS }}e jour suivant la date de contrôle.
        </p>

        <div class="mt-4 grid gap-6 md:grid-cols-2">
            <div>
                <h3 class="text-sm font-medium">Dates de contrôle</h3>
                <ul class="mt-2 divide-y divide-gray-100 rounded-md border border-gray-200">
                    @forelse ($controlDates as [$month, $day])
                        <li class="flex items-center justify-between px-3 py-2 text-sm">
                            <span>{{ \App\Support\BottinValidation::label($month, $day) }}</span>
                            <form method="POST" action="{{ route('admin.properties.validation.dates.destroy', [$month, $day]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:underline">Retirer</button>
                            </form>
                        </li>
                    @empty
                        <li class="px-3 py-2 text-sm text-gray-400">Aucune date de contrôle : la validation n'est pas exigée.</li>
                    @endforelse
                </ul>

                <form method="POST" action="{{ route('admin.properties.validation.dates.store') }}" class="mt-3 flex flex-wrap items-center gap-2">
                    @csrf
                    <select name="control_day" aria-label="Jour" required class="rounded-md border border-gray-300 px-3 py-2 text-sm">
                        <option value="">Jour</option>
                        @for ($day = 1; $day <= 31; $day++)
                            <option value="{{ $day }}" @selected((int) old('control_day') === $day)>{{ $day === 1 ? '1er' : $day }}</option>
                        @endfor
                    </select>
                    <select name="control_month" aria-label="Mois" required class="rounded-md border border-gray-300 px-3 py-2 text-sm">
                        <option value="">Mois</option>
                        @foreach ($months as $index => $month)
                            <option value="{{ $index + 1 }}" @selected((int) old('control_month') === $index + 1)>{{ $month }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-md bg-gray-900 px-3 py-2 text-sm font-medium text-white hover:bg-black">+ Ajouter</button>
                </form>
                @foreach (['control_day', 'control_month'] as $field)
                    @error($field)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                @endforeach
            </div>

            <form method="POST" action="{{ route('admin.properties.validation') }}">
                @csrf
                @method('PUT')
                <label for="delay_days" class="block text-sm font-medium">Délai acceptable (jours avant chaque date de contrôle)</label>
                <div class="mt-2 flex items-center gap-2">
                    <input id="delay_days" type="number" name="delay_days" min="0" max="365" required value="{{ old('delay_days', $delayDays) }}"
                        class="w-28 rounded-md border border-gray-300 px-3 py-2 text-sm">
                    <button type="submit" class="rounded-md bg-gray-900 px-3 py-2 text-sm font-medium text-white hover:bg-black">Enregistrer</button>
                </div>
                @error('delay_days')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </form>
        </div>
    </section>

    {{-- Groups of roles: each lists its required and its allowed roles. --}}
    <section id="groupes-roles" class="mt-6 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        <h2 class="text-xs font-semibold uppercase tracking-wide text-gray-500">
            Groupes et rôles <span class="ml-1 rounded-full bg-gray-100 px-2 py-0.5 text-gray-600">{{ $roleGroups->count() }}</span>
        </h2>

        <form method="POST" action="{{ route('admin.properties.groups.store') }}" class="mt-4 flex flex-wrap items-center gap-2">
            @csrf
            <input type="text" name="group_name" value="{{ old('group_name') }}" required maxlength="255" placeholder="Nom du groupe" aria-label="Nom du groupe"
                class="w-72 rounded-md border border-gray-300 px-3 py-2 text-sm">
            <button type="submit" class="rounded-md bg-gray-900 px-3 py-2 text-sm font-medium text-white hover:bg-black">+ Ajouter un groupe</button>
        </form>
        @error('group_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror

        <div class="mt-6 space-y-4">
            @forelse ($roleGroups as $group)
                @php $groupErrors = $errors->getBag('group'.$group->id); @endphp
                <div class="rounded-md border border-gray-200">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 bg-gray-50 px-4 py-2">
                        <h3 class="font-semibold text-gray-900">
                            {{ $group->name }}
                            <span class="ml-1 text-xs font-normal text-gray-500">{{ $group->organizations_count }} organisation(s)</span>
                        </h3>
                        <div class="flex items-center gap-3 text-sm">
                            <details class="relative" @if ($groupErrors->has('group_name')) open @endif>
                                <summary class="cursor-pointer list-none text-gray-600 hover:underline">✎ Renommer</summary>
                                <form method="POST" action="{{ route('admin.properties.groups.update', $group) }}"
                                    class="absolute right-0 z-10 mt-1 flex w-72 gap-2 rounded-md border border-gray-200 bg-white p-2 shadow">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="group_name" value="{{ $group->name }}" required maxlength="255" aria-label="Nom du groupe"
                                        class="min-w-0 flex-1 rounded-md border border-gray-300 px-2 py-1 text-sm">
                                    <button type="submit" class="rounded-md bg-gray-900 px-3 py-1 text-sm text-white hover:bg-black">OK</button>
                                </form>
                            </details>
                            <form method="POST" action="{{ route('admin.properties.groups.destroy', $group) }}"
                                onsubmit="return confirm('Supprimer le groupe {{ addslashes($group->name) }} et tous ses rôles ?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:underline">Supprimer</button>
                            </form>
                        </div>
                    </div>
                    @if ($groupErrors->has('group_name'))
                        <p class="px-4 pt-2 text-sm text-red-600">{{ $groupErrors->first('group_name') }}</p>
                    @endif

                    <div class="grid gap-4 p-4 md:grid-cols-2">
                        @foreach ([true => 'Rôles exigés', false => 'Rôles permis'] as $required => $heading)
                            <div>
                                <h4 class="text-sm font-medium">{{ $heading }}</h4>
                                <ul class="mt-2 divide-y divide-gray-100 rounded-md border border-gray-200">
                                    @forelse ($group->roles->where('required', (bool) $required) as $role)
                                        @php $roleErrors = $errors->getBag('role'.$role->id); @endphp
                                        <li class="px-3 py-2 text-sm">
                                            <div class="flex items-center justify-between gap-2">
                                                <span>{{ $role->name }}</span>
                                                <div class="flex items-center gap-3">
                                                    <button type="button" class="text-gray-600 hover:underline"
                                                        onclick="this.closest('li').querySelector('form[data-edit-role]').classList.toggle('hidden')">Modifier</button>
                                                    <form method="POST" action="{{ route('admin.properties.groups.roles.destroy', [$group, $role]) }}"
                                                        onsubmit="return confirm('Retirer le rôle {{ addslashes($role->name) }} ? Il sera aussi retiré des membres des organisations du groupe (un membre sans autre rôle est supprimé).');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-red-600 hover:underline">Retirer</button>
                                                    </form>
                                                </div>
                                            </div>
                                            <form method="POST" action="{{ route('admin.properties.groups.roles.update', [$group, $role]) }}" data-edit-role
                                                class="{{ $roleErrors->any() ? '' : 'hidden' }} mt-2 flex flex-wrap gap-2">
                                                @csrf
                                                @method('PUT')
                                                <input type="text" name="role_name" value="{{ $role->name }}" required maxlength="255" aria-label="Nom du rôle"
                                                    class="min-w-0 flex-1 rounded-md border border-gray-300 px-2 py-1 text-sm">
                                                <select name="required" aria-label="Type" class="rounded-md border border-gray-300 px-2 py-1 text-sm">
                                                    <option value="1" @selected($role->required)>Exigé</option>
                                                    <option value="0" @selected(! $role->required)>Permis</option>
                                                </select>
                                                <button type="submit" class="rounded-md bg-gray-900 px-3 py-1 text-sm text-white hover:bg-black">Enregistrer</button>
                                            </form>
                                            @if ($roleErrors->has('role_name'))
                                                <p class="mt-1 text-sm text-red-600">{{ $roleErrors->first('role_name') }}</p>
                                            @endif
                                        </li>
                                    @empty
                                        <li class="px-3 py-2 text-sm text-gray-400">Aucun rôle.</li>
                                    @endforelse
                                </ul>
                                <form method="POST" action="{{ route('admin.properties.groups.roles.store', $group) }}" class="mt-2 flex gap-2">
                                    @csrf
                                    <input type="hidden" name="required" value="{{ $required ? 1 : 0 }}">
                                    <input type="text" name="role_name" required maxlength="255" placeholder="Nom du rôle" aria-label="{{ $heading }} : nom du rôle"
                                        class="min-w-0 flex-1 rounded-md border border-gray-300 px-2 py-1 text-sm">
                                    <button type="submit" class="rounded-md bg-gray-900 px-3 py-1 text-sm text-white hover:bg-black">+ Ajouter</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                    @if ($groupErrors->has('role_name'))
                        <p class="px-4 pb-3 text-sm text-red-600">{{ $groupErrors->first('role_name') }}</p>
                    @endif

                    {{-- Which groups this group's organizations may give their children. --}}
                    <form method="POST" action="{{ route('admin.properties.groups.children.update', $group) }}"
                        class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-gray-200 px-4 py-3 text-sm">
                        @csrf
                        @method('PUT')
                        <span class="font-medium">Groupes d'organisations-enfants permis :</span>
                        @foreach ($roleGroups->reject(fn ($other) => $other->is($group)) as $other)
                            <label class="flex items-center gap-1.5">
                                <input type="checkbox" name="child_group_ids[]" value="{{ $other->id }}" @checked($group->childGroups->contains($other))>
                                {{ $other->name }}
                            </label>
                        @endforeach
                        <button type="submit" class="rounded-md border border-gray-300 px-3 py-1 text-sm hover:bg-gray-50">Enregistrer</button>
                    </form>
                </div>
            @empty
                <p class="text-sm text-gray-400">Aucun groupe.</p>
            @endforelse
        </div>
    </section>

    <dialog id="add-admin-dialog" class="w-full max-w-md rounded-lg p-0 shadow-xl backdrop:bg-black/50"
        @if ($errors->hasAny(['new_admin_name', 'new_admin_email', 'new_admin_password'])) data-open-on-load @endif>
        <form method="POST" action="{{ route('admin.properties.admins.store') }}" class="space-y-4 p-6">
            @csrf
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Ajouter un administrateur</h2>
                <button type="button" data-close-dialog aria-label="Fermer" class="rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700">✕</button>
            </div>

            <div>
                <label for="new_admin_name" class="block text-sm font-medium">Nom de l'administrateur</label>
                <input id="new_admin_name" type="text" name="new_admin_name" value="{{ old('new_admin_name') }}" required class="{{ $inputClass }}">
                @error('new_admin_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="new_admin_email" class="block text-sm font-medium">Courriel</label>
                <input id="new_admin_email" type="email" name="new_admin_email" value="{{ old('new_admin_email') }}" required class="{{ $inputClass }}">
                @error('new_admin_email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="new_admin_password" class="block text-sm font-medium">Mot de passe</label>
                    <input id="new_admin_password" type="password" name="new_admin_password" required autocomplete="new-password" class="{{ $inputClass }}">
                </div>
                <div>
                    <label for="new_admin_password_confirmation" class="block text-sm font-medium">Confirmation</label>
                    <input id="new_admin_password_confirmation" type="password" name="new_admin_password_confirmation" required autocomplete="new-password" class="{{ $inputClass }}">
                </div>
            </div>
            @error('new_admin_password')<p class="-mt-2 text-sm text-red-600">{{ $message }}</p>@enderror

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" data-close-dialog
                    class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Annuler
                </button>
                <button type="submit" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-black">
                    Ajouter
                </button>
            </div>
        </form>
    </dialog>

    <script>
        const addAdminDialog = document.getElementById('add-admin-dialog');

        document.querySelector('[data-open-dialog]').addEventListener('click', () => addAdminDialog.showModal());
        addAdminDialog.querySelectorAll('[data-close-dialog]').forEach((button) => button.addEventListener('click', () => addAdminDialog.close()));
        addAdminDialog.addEventListener('click', (event) => {
            if (event.target === addAdminDialog) {
                addAdminDialog.close();
            }
        });

        // Reopen the dialog when the last attempt came back with errors.
        if (addAdminDialog.hasAttribute('data-open-on-load')) {
            addAdminDialog.showModal();
        }
    </script>
@endsection
