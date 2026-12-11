@extends('layouts.app')

@section('title', "Modifier l'organisation-enfant")

@section('content')
    <div class="mx-auto max-w-lg rounded-lg border border-gray-200 bg-white p-6">
        <h1 class="mb-6 text-xl font-semibold">Modifier l'organisation-enfant</h1>

        <form method="POST" action="{{ route('organizations.update-child', $organization) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-sm font-medium">Nom de l'organisation</label>
                <input id="name" type="text" name="name" value="{{ old('name', $organization->name) }}" required
                    class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <span class="block text-sm font-medium">Groupe</span>
                <div class="mt-1 flex flex-wrap gap-x-4 gap-y-2">
                    @foreach ($groups as $group)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="radio" name="role_group_id" value="{{ $group->id }}"
                                @checked((int) old('role_group_id', $organization->role_group_id) === $group->id) required>
                            {{ $group->name }}
                        </label>
                    @endforeach
                </div>
                <p class="mt-1 text-xs text-gray-500">Les rôles exigés et permis de ses membres sont ceux du groupe choisi.</p>
                @error('role_group_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="flex gap-3">
                <a href="{{ route('dashboard.properties') }}"
                    class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Annuler
                </a>
                <button type="submit" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-black">
                    Modifier
                </button>
            </div>
        </form>
    </div>
@endsection
