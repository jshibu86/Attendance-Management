import './bootstrap';
import Alpine from 'alpinejs';
window.Alpine = Alpine;
Alpine.start();

document.addEventListener('click', event => {
    const link = event.target.closest('.export-link');
    if (link && window.Swal) {
        Swal.fire({toast: true, position: 'top-end', timer: 1600, showConfirmButton: false, icon: 'info', title: 'Generating export...'});
    }
});