{{-- The selection assistant's menus (same level, lower level, role, group), from App\Support\FilterChoices. --}}
<div class="mb-6">
    <h3 class="text-lg font-semibold text-gray-900">{{ $title }}</h3>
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
