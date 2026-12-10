export function initPurchaseRequestDocuments() {
    const dialog = document.querySelector('#pr-documents-modal');
    if (!dialog || typeof dialog.showModal !== 'function') return;

    const title = dialog.querySelector('#pr-documents-title');
    const body = dialog.querySelector('[data-pr-modal-body]');
    const content = dialog.querySelector('[data-pr-modal-content]');
    const loading = dialog.querySelector('[data-pr-modal-loading]');
    const error = dialog.querySelector('[data-pr-modal-error]');
    const retry = dialog.querySelector('[data-pr-modal-retry]');
    const closeButton = dialog.querySelector('[data-pr-modal-close]');
    const fullPage = dialog.querySelector('[data-pr-modal-full-page]');
    let trigger;
    let pending;

    async function load() {
        pending?.abort();
        const request = new AbortController();
        pending = request;
        content.replaceChildren();
        error.hidden = true;
        loading.hidden = false;
        body.scrollTop = 0;

        try {
            const response = await fetch(trigger.href, {
                headers: { 'X-Purchase-Request-Overview': 'fragment' },
                redirect: 'error',
                cache: 'no-store',
                signal: request.signal,
            });
            if (!response.ok) throw new Error('Purchase request overview unavailable');

            const fragment = document.createElement('template');
            fragment.innerHTML = await response.text();
            const overview = fragment.content.firstElementChild;
            if (!overview?.matches('[data-pr-overview]')) throw new Error('Unexpected overview response');
            if (request.signal.aborted || !dialog.open) return;

            title.textContent = overview.dataset.title;
            content.replaceChildren(overview);
        } catch {
            if (!request.signal.aborted && dialog.open) error.hidden = false;
        } finally {
            if (pending === request && dialog.open) loading.hidden = true;
        }
    }

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-pr-documents]');
        if (!link || event.defaultPrevented || event.button !== 0 ||
            event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

        event.preventDefault();
        trigger = link;
        fullPage.href = link.href;
        title.textContent = 'Purchase request';
        load();
        dialog.showModal();
    });

    retry.addEventListener('click', () => {
        closeButton.focus({ preventScroll: true });
        load();
    });

    let pointerOnBackdrop = false;
    dialog.addEventListener('pointerdown', (event) => {
        pointerOnBackdrop = event.target === dialog;
    });
    dialog.addEventListener('click', (event) => {
        if (pointerOnBackdrop && event.target === dialog) dialog.close();
        pointerOnBackdrop = false;
    });
    dialog.addEventListener('close', () => {
        if (dialog.open) return;
        pending?.abort();
        content.replaceChildren();
        trigger?.focus({ preventScroll: true });
    });
}
