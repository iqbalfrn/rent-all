import disclosure from './disclosure.js';
import dropdown from './dropdown.js';
import modal from './modal.js';

export function registerAlpineComponents(Alpine) {
    Alpine.data('disclosure', disclosure);
    Alpine.data('dropdown', dropdown);
    Alpine.data('modal', modal);
}