@extends('layouts.app')

@section('title', 'Ajouter un membre')

@section('content')
    <p class="mb-2">
        <a href="{{ route('dashboard.properties') }}" class="text-sm text-gray-500 hover:underline">← Mes propriétés</a>
    </p>
    <h1 class="mb-6 text-2xl font-semibold">Ajouter un membre</h1>

    <div class="flex flex-col-reverse items-start gap-8 md:flex-row">
        <form id="member-form" method="POST" action="{{ route('members.store') }}" class="w-full max-w-sm space-y-4">
            @csrf

            <div>
                <label for="member_role" class="block text-sm font-medium">Rôle</label>
                @if ($roleOptions)
                    <select id="member_role" name="role" required
                        class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                        <option value="">Sélectionner…</option>
                        @foreach ($roleOptions as $roleOption)
                            <option value="{{ $roleOption }}" @selected(old('role') === $roleOption)>{{ $roleOption }}</option>
                        @endforeach
                    </select>
                @else
                    <input id="member_role" type="text" name="role" value="{{ old('role') }}" required
                        class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                @endif
                @error('role')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="member_name" class="block text-sm font-medium">Nom</label>
                <input id="member_name" type="text" name="name" value="{{ old('name') }}" required
                    class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="member_email" class="block text-sm font-medium">Courriel</label>
                <input id="member_email" type="email" name="email" value="{{ old('email') }}" required
                    class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="member_email_confirmation" class="block text-sm font-medium">Validation du courriel</label>
                <input id="member_email_confirmation" type="email" name="email_confirmation"
                    value="{{ old('email_confirmation') }}" required
                    class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div class="flex gap-3">
                <div class="flex-1">
                    <label for="member_cell_phone" class="block text-sm font-medium">Cellulaire / Téléphone</label>
                    <input id="member_cell_phone" type="tel" inputmode="numeric" maxlength="14" name="cell_phone" value="{{ old('cell_phone') }}"
                        class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div class="w-28">
                    <label for="member_extension" class="block text-sm font-medium">Poste</label>
                    <input id="member_extension" type="text" inputmode="numeric" maxlength="10" name="extension" value="{{ old('extension') }}"
                        class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="flex gap-3">
                <a href="{{ route('dashboard.properties') }}"
                    class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Annuler
                </a>
                <button type="submit" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-black">
                    Ajouter
                </button>
            </div>
        </form>

        {{-- Reference: the roles of the organization's group, missing required ones flagged. --}}
        @if ($groupRoles->isNotEmpty())
            <aside class="w-full rounded-lg border border-gray-200 bg-white p-5 shadow-sm md:w-auto md:flex-1">
                <h2 class="text-xs font-semibold uppercase tracking-wide text-gray-500">Rôles de votre groupe</h2>
                @if ($missingRoles->isNotEmpty())
                    <p class="mt-2 text-sm text-amber-800">{{ $missingRoles->count() }} rôle(s) exigé(s) à combler.</p>
                @endif

                <div class="mt-4 grid gap-6 sm:grid-cols-[max-content_1fr]">
                    @foreach ([true => 'Rôles exigés', false => 'Rôles permis'] as $required => $heading)
                        <div>
                            <h3 class="text-sm font-medium">{{ $heading }}</h3>
                            <ul class="mt-2 space-y-1 text-sm">
                                @forelse ($groupRoles->where('required', (bool) $required) as $role)
                                    @php $missing = $missingRoles->contains($role->name); @endphp
                                    <li class="flex items-start gap-1.5 {{ $missing ? 'whitespace-nowrap font-medium text-amber-800' : 'text-gray-700' }}">
                                        @if ($missing)
                                            <span aria-hidden="true">⚠</span>
                                            <span>{{ $role->name }} <span class="text-xs font-normal">(manquant)</span></span>
                                        @else
                                            <span class="text-gray-400" aria-hidden="true">•</span>
                                            <span>{{ $role->name }}</span>
                                        @endif
                                    </li>
                                @empty
                                    <li class="text-gray-400">Aucun.</li>
                                @endforelse
                            </ul>
                        </div>
                    @endforeach
                </div>
            </aside>
        @endif
    </div>

    {{-- After "Ajouter": finish, or save and stay here for another member. --}}
    <dialog id="member-next-dialog" class="w-full max-w-md rounded-lg p-0 shadow-xl backdrop:bg-black/50">
        <div class="space-y-4 p-6">
            <h2 class="text-lg font-semibold">Ajouter ce membre</h2>
            <p class="text-sm text-gray-600">Voulez-vous terminer ou ajouter un autre membre ensuite ?</p>
            <div class="flex flex-wrap justify-end gap-3 pt-2">
                <button type="button" data-close-dialog
                    class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Retour
                </button>
                <button type="submit" form="member-form" name="next" value="finish"
                    class="rounded-md border border-gray-900 px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">
                    Terminer
                </button>
                <button type="submit" form="member-form" name="next" value="another"
                    class="rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-black">
                    Ajouter un autre membre
                </button>
            </div>
        </div>
    </dialog>

    <script>
        (() => {
            const form = document.getElementById('member-form');
            const dialog = document.getElementById('member-next-dialog');

            // "Ajouter" (or Enter) only opens the choice; the dialog's buttons submit.
            form.addEventListener('submit', (event) => {
                if (event.submitter?.name !== 'next') {
                    event.preventDefault();
                    dialog.showModal();
                }
            });
            dialog.querySelector('[data-close-dialog]').addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) {
                    dialog.close();
                }
            });
        })();
    </script>
@endsection
