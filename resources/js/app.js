import Alpine from 'alpinejs';
import { registerAlpineComponents } from './components/index.js';

window.Alpine = Alpine;

registerAlpineComponents(Alpine);

Alpine.start();
