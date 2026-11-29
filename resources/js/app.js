import { startOffice } from './office/main.js';

const root = document.getElementById('office');
if (root && window.__OFFICE__) {
    startOffice(root, window.__OFFICE__);
}
