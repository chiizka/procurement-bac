export function guardDocumentCancel() {
    const form = document.querySelector('[data-document-form]');
    const dialog = document.querySelector('[data-discard-dialog]');
    if (!form || !dialog) return;

    const snapshot = () => JSON.stringify([...new FormData(form)]);
    const initial = snapshot();
    let cancelLink;

    for (const link of document.querySelectorAll('[data-document-cancel]')) {
        link.addEventListener('click', (event) => {
            if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            if (snapshot() === initial) return;

            event.preventDefault();
            cancelLink = link;
            dialog.showModal();
        });
    }

    dialog.querySelector('[data-keep-editing]').addEventListener('click', () => dialog.close());
    dialog.querySelector('[data-discard-changes]').addEventListener('click', () => window.location.assign(cancelLink.href));
    dialog.addEventListener('close', () => cancelLink?.focus());
}
