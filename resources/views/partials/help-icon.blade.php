{{--
    The "?" help icon, on every page. Each page will play its own short audio/video
    capsule (to come), found by the page's route name; until then, the box shows the
    page's @section('help') or "Aide contextuelle à venir...".
--}}
<button type="button" data-open-help data-help-page="{{ request()->route()?->getName() }}" aria-label="Aide" title="Aide"
    class="inline-flex h-7 w-7 items-center justify-center rounded-full border-2 border-indigo-700 text-sm font-bold text-indigo-700 hover:bg-indigo-50">?</button>

<dialog id="help-dialog" class="w-full max-w-md rounded-lg p-0 text-left shadow-xl backdrop:bg-black/50">
    <div class="p-6">
        <h2 class="mb-3 text-lg font-semibold text-gray-900">Sur cette page...</h2>
        <div class="mb-5 space-y-3 text-sm text-gray-700">
            @hasSection('help')
                @yield('help')
            @else
                <p>Aide contextuelle à venir...</p>
            @endif
        </div>
        <div class="flex justify-end">
            <button type="button" data-close-help
                class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Fermer</button>
        </div>
    </div>
</dialog>

<script>
    (() => {
        const dialog = document.getElementById('help-dialog');
        document.querySelector('[data-open-help]').addEventListener('click', () => dialog.showModal());
        dialog.querySelector('[data-close-help]').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });
    })();
</script>
