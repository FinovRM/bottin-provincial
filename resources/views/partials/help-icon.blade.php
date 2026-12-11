{{--
    The "?" help icon shown to visitors not logged in. It will play an audio/video
    file (to come); until then, it opens an information box.
--}}
<button type="button" data-open-help aria-label="Aide" title="Aide"
    class="inline-flex h-7 w-7 items-center justify-center rounded-full border-2 border-indigo-700 text-sm font-bold text-indigo-700 hover:bg-indigo-50">?</button>

<dialog id="help-dialog" class="w-full max-w-md rounded-lg p-0 text-left shadow-xl backdrop:bg-black/50">
    <div class="p-6">
        <h2 class="mb-3 text-lg font-semibold text-gray-900">Accès au bottin</h2>
        <p class="mb-3 text-sm text-gray-700">Il faut se connecter pour avoir accès au bottin.</p>
        <p class="mb-5 text-sm text-gray-700">Seules les personnes dont les coordonnées font partie du bottin y ont accès.</p>
        <div class="flex justify-end gap-3">
            <button type="button" data-close-help
                class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Fermer</button>
            <a href="{{ route('login') }}" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-black">Connexion</a>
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
