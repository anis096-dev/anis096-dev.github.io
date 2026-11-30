import './bootstrap';
import './demo-admin';
import Alpine from 'alpinejs';

// Livewire ships its own Alpine instance on CMS-backed pages. Static exports
// have no Livewire scripts, so start Alpine there without double-booting it
// when Livewire already provided it.
if (! window.Alpine) {
    window.Alpine = Alpine;
    Alpine.start();
}
