<x-notice-dialog heading="Discard changes?" data-discard-dialog>
    <p class="mt-2 text-sm text-gray-600">Your unsaved changes to this document will be lost.</p>
    <div class="mt-6 flex flex-wrap justify-end gap-2">
        <x-secondary-button type="button" data-keep-editing autofocus>Keep editing</x-secondary-button>
        <x-primary-button type="button" data-discard-changes>Discard changes</x-primary-button>
    </div>
</x-notice-dialog>
