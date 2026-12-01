import './bootstrap';

import Alpine from 'alpinejs';
import { guardDocumentCancel } from './document-cancel';

window.Alpine = Alpine;

Alpine.start();
Alpine.nextTick(guardDocumentCancel);
