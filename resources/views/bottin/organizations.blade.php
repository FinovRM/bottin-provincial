@extends('layouts.app')

@section('title', 'Organisations')

@section('content')
    @include('partials.hero-banner', [
        'title' => 'Organisations',
        'description' => 'Recherchez les organisations de votre niveau, tous groupes confondus.',
    ])

    <div class="flex flex-col gap-6 lg:flex-row">
        <aside class="w-full lg:w-56 lg:shrink-0 lg:sticky lg:top-[calc(var(--sticky-top,0px)+1.5rem)] lg:self-start lg:max-h-[calc(100vh-var(--sticky-top,0px)-3rem)] lg:overflow-y-auto">
            <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-500">Filtres</p>

            <form method="GET" action="{{ route('bottin.organizations') }}">
                @if ($query !== '')
                    <input type="hidden" name="q" value="{{ $query }}">
                @endif

                @include('partials.my-scope-filters', ['myDirectionLabel' => 'Mon parent'])

                @foreach ($levelFilters as $filter)
                    @continue($filter['options']->isEmpty())
                    @if ($filter['multiple'] ?? false)
                        {{-- Many organizations to choose from: checkboxes, applied together. --}}
                        <fieldset class="mb-4">
                            <legend class="block text-sm font-medium">{{ $filter['label'] }}</legend>
                            <input type="search" placeholder="Filtrer la liste…" data-filter-list="filter_{{ $filter['name'] }}"
                                class="mt-1 w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm">
                            <div id="filter_{{ $filter['name'] }}" class="mt-1 max-h-64 overflow-y-auto rounded-md border border-gray-300 bg-white px-2 py-1">
                                {{-- Checked organizations first, so they stay in view. --}}
                                @foreach ($filter['options']->sortByDesc(fn ($option) => in_array((string) $option->id, $filter['value'], true)) as $option)
                                    <label class="flex items-start gap-2 py-0.5 text-sm" data-filter-item="{{ mb_strtolower($option->name) }}">
                                        <input type="checkbox" name="{{ $filter['name'] }}[]" value="{{ $option->id }}" class="mt-0.5"
                                            @checked(in_array((string) $option->id, $filter['value'], true))>
                                        <span>{{ $option->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <button type="submit" class="mt-2 w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                                Appliquer
                            </button>
                        </fieldset>
                        @continue
                    @endif
                    <div class="mb-4">
                        <label for="filter_{{ $filter['name'] }}" class="block text-sm font-medium">{{ $filter['label'] }}</label>
                        <select id="filter_{{ $filter['name'] }}" name="{{ $filter['name'] }}" onchange="this.form.submit()"
                            class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                            <option value="">Tous</option>
                            @foreach ($filter['options'] as $option)
                                <option value="{{ $option->id }}" @selected($filter['value'] === (string) $option->id)>
                                    {{ $option->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endforeach

                @if ($groups->isNotEmpty())
                    <div class="mb-4">
                        <label for="filter_group_id" class="block text-sm font-medium">Groupe</label>
                        <select id="filter_group_id" name="group_id" onchange="this.form.submit()"
                            class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                            <option value="">Tous</option>
                            @foreach ($groups as $group)
                                <option value="{{ $group->id }}" @selected($groupId === (string) $group->id)>{{ $group->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <noscript>
                    <button type="submit" class="mt-4 w-full rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Filtrer
                    </button>
                </noscript>
            </form>

            @if ($query !== '' || $groupId !== '' || $myDirection || $myLevel || $myOrganization || collect($levelFilters)->contains(fn ($filter) => filled($filter['value'])))
                <a href="{{ route('bottin.organizations') }}"
                    class="mt-4 block rounded-md bg-gray-800 px-3 py-2 text-center text-sm font-medium text-white hover:bg-gray-900">
                    ✕ Réinitialiser
                </a>
            @endif
        </aside>

        <div class="flex-1">
            <form method="GET" action="{{ route('bottin.organizations') }}" class="mb-6 max-w-sm">
                @if ($myDirection)
                    <input type="hidden" name="my_direction" value="1">
                @endif
                @if ($myLevel)
                    <input type="hidden" name="my_level" value="1">
                @endif
                @if ($myOrganization)
                    <input type="hidden" name="my_organization" value="1">
                @endif
                @if ($groupId !== '')
                    <input type="hidden" name="group_id" value="{{ $groupId }}">
                @endif
                @foreach ($levelFilters as $filter)
                    @continue($filter['options']->isEmpty())
                    @if ($filter['multiple'] ?? false)
                        @foreach ($filter['value'] as $value)
                            <input type="hidden" name="{{ $filter['name'] }}[]" value="{{ $value }}">
                        @endforeach
                    @elseif ($filter['value'] !== '')
                        <input type="hidden" name="{{ $filter['name'] }}" value="{{ $filter['value'] }}">
                    @endif
                @endforeach
                <label for="q" class="block text-sm font-medium text-gray-500">Recherche par nom</label>
                <div class="relative mt-1">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                    </svg>
                    <input id="q" type="text" name="q" value="{{ $query }}" placeholder="Nom de l'organisation…"
                        class="w-full rounded-md border border-gray-300 py-2 pl-9 pr-3 text-sm">
                </div>
            </form>

            @if ($organizations->isNotEmpty())
                <div class="mb-4 flex flex-wrap gap-3">
                    <button type="button" id="copy-emails"
                        data-emails="{{ $organizations->pluck('responsables')->flatten()->pluck('email')->unique()->implode(', ') }}"
                        class="rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Copier les courriels dans le presse-papier
                    </button>

                    <a href="{{ route('bottin.organizations.export', request()->query()) }}"
                        class="rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Exporter la sélection en csv
                    </a>
                </div>
            @endif

            <div class="space-y-3">
                @forelse ($organizations as $organization)
                    @php
                        $levelBadge = match ($organization->level->value) {
                            'provincial' => 'bg-indigo-100 text-indigo-700',
                            'regional' => 'bg-blue-100 text-blue-700',
                            default => 'bg-teal-100 text-teal-700',
                        };
                    @endphp
                    <div class="rounded-lg bg-white p-4 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $levelBadge }} font-semibold">
                                    {{ mb_substr($organization->name, 0, 1) }}
                                </div>
                                <div>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="inline-block rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium uppercase tracking-wide text-gray-600">
                                            {{ $organization->level->label() }}
                                        </span>
                                        @if ($organization->roleGroup)
                                            <span class="inline-block rounded-full bg-purple-100 px-2 py-0.5 text-xs font-medium text-purple-700">
                                                {{ $organization->roleGroup->name }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-1 font-semibold text-gray-900">{{ $organization->name }}</p>
                                    @if ($organization->legal_name && $organization->legal_name !== $organization->name)
                                        <p class="text-xs text-gray-400">{{ $organization->legal_name }}</p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <dl class="mt-3 grid gap-x-6 gap-y-2 border-t border-gray-100 pt-3 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-xs uppercase tracking-wide text-gray-400">Adresse</dt>
                                <dd class="text-gray-700">
                                    @forelse ($organization->postalAddressLines() as $line)
                                        <span class="block">{{ $line }}</span>
                                    @empty
                                        —
                                    @endforelse
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs uppercase tracking-wide text-gray-400">Responsable(s)</dt>
                                @foreach ($organization->responsables as $responsable)
                                    <dd class="text-gray-700">
                                        {{ $responsable->name }}
                                        <span class="text-gray-300">·</span>
                                        <a href="mailto:{{ $responsable->email }}" class="hover:underline">{{ $responsable->email }}</a>
                                    </dd>
                                @endforeach
                            </div>
                        </dl>
                    </div>
                @empty
                    <div class="rounded-lg bg-white p-6 text-center text-sm text-gray-500 shadow-sm">
                        Aucune organisation trouvée.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-filter-list]').forEach((input) => {
            input.addEventListener('input', () => {
                const needle = input.value.trim().toLowerCase();
                document.getElementById(input.dataset.filterList).querySelectorAll('[data-filter-item]').forEach((item) => {
                    item.hidden = needle !== '' && !item.dataset.filterItem.includes(needle);
                });
            });
        });

        document.getElementById('copy-emails')?.addEventListener('click', function () {
            navigator.clipboard.writeText(this.dataset.emails).then(() => {
                const original = this.textContent;
                this.textContent = 'Courriels copiés !';
                setTimeout(() => { this.textContent = original; }, 2000);
            });
        });
    </script>
@endsection
