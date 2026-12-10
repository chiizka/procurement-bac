<x-modal name="pr-documents-modal" max-width="5xl" native aria-labelledby="pr-documents-title"
    class="pr-documents-dialog w-[calc(100%-1rem)] max-w-none sm:w-[calc(100%-3rem)]">
    <div class="flex max-h-[calc(100dvh-1rem)] flex-col sm:max-h-[calc(100dvh-3rem)]">
        <header class="flex shrink-0 items-center justify-between gap-3 border-b border-gray-200 px-4 py-3 sm:px-8 sm:py-4">
            <h2 id="pr-documents-title" class="min-w-0 break-words text-xl font-bold text-gray-900 sm:text-2xl">Purchase request</h2>
            <form method="dialog">
                <button type="submit" autofocus data-pr-modal-close class="min-h-11 rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 hover:bg-gray-50 focus-visible:ring-2 focus-visible:ring-indigo-500">Close</button>
            </form>
        </header>
        <div data-pr-modal-body class="min-h-0 overflow-y-auto overscroll-contain bg-gray-50 p-4 sm:p-8">
            <p data-pr-modal-loading role="status" class="text-sm text-gray-600" hidden>Loading purchase request…</p>
            <div data-pr-modal-error hidden>
                <p role="alert" class="text-sm text-red-800">Couldn’t load this purchase request.</p>
                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <button type="button" data-pr-modal-retry class="min-h-11 rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 hover:bg-gray-50">Retry</button>
                    <a data-pr-modal-full-page class="py-2 text-sm font-medium text-indigo-600 hover:underline">Open full page</a>
                </div>
            </div>
            <div data-pr-modal-content></div>
        </div>
    </div>
</x-modal>
