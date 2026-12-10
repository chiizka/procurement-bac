import './bootstrap';

import Alpine from 'alpinejs';
import { guardDocumentCancel } from './document-cancel';
import { initPurchaseRequestDocuments } from './purchase-request-documents';

window.Alpine = Alpine;

Alpine.start();
Alpine.nextTick(guardDocumentCancel);
initPurchaseRequestDocuments();

// Ask before a document number (PR / RFQ / TWG / Abstract) is changed.
// Capture mode runs this before the form's own "saving" handler, so cancelling
// the popup leaves the form usable instead of stuck on "Saving…".
document.addEventListener('submit', (e) => {
    const n = e.target.querySelector('[data-original]');
    if (n && n.dataset.original && n.value.trim() !== n.dataset.original &&
        !confirm('Change this number? Linked documents will show the new number, but copies already printed or sent out will not be updated.')) {
        e.preventDefault();
        e.stopPropagation();
    }
}, true);
