export function guardDocumentCancel() {
    const form = document.querySelector('[data-document-form]');
    const dialog = document.querySelector('[data-discard-dialog]');
    if (!form || !dialog) return;

    const snapshot = () => JSON.stringify([...new FormData(form)]);
    const initial = snapshot();
    let cancelLink;

    for (const link of document.querySelectorAll('[data-document-cancel], .workspace-nav a[href]')) {
        link.addEventListener('click', (event) => {
            if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey ||
                event.shiftKey || event.altKey || (link.target && link.target !== '_self') || link.hasAttribute('download')) return;
            if (snapshot() === initial) return;

            event.preventDefault();
            if (link.closest('.workspace-nav')) event.stopImmediatePropagation();
            cancelLink = link;
            dialog.showModal();
        }, { capture: true });
    }

    dialog.querySelector('[data-keep-editing]').addEventListener('click', () => dialog.close());
    dialog.querySelector('[data-discard-changes]').addEventListener('click', () => {
        const navigationForm = cancelLink.closest('.workspace-nav') && cancelLink.closest('form');
        if (navigationForm) {
            navigationForm.requestSubmit();
        } else {
            window.location.assign(cancelLink.href);
        }
    });
    dialog.addEventListener('close', () => cancelLink?.focus());
}
