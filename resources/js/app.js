import './bootstrap';
import * as bootstrap from 'bootstrap';
window.bootstrap = bootstrap;

window.showAppToast = (message, type = 'success') => {
    const container = document.getElementById('app-toast-container');
    if (!container) {
        return;
    }

    const toastTypes = {
        success: 'text-bg-success',
        danger: 'text-bg-danger',
        info: 'text-bg-primary',
    };
    const toast = document.createElement('div');
    const content = document.createElement('div');
    const body = document.createElement('div');
    const closeButton = document.createElement('button');
    const isError = type === 'danger';

    toast.className = `toast align-items-center ${toastTypes[type] || toastTypes.info} border-0`;
    toast.setAttribute('role', isError ? 'alert' : 'status');
    toast.setAttribute('aria-live', isError ? 'assertive' : 'polite');
    toast.setAttribute('aria-atomic', 'true');
    content.className = 'd-flex';
    body.className = 'toast-body';
    body.textContent = message;
    closeButton.type = 'button';
    closeButton.className = 'btn-close btn-close-white me-2 m-auto';
    closeButton.setAttribute('data-bs-dismiss', 'toast');
    closeButton.setAttribute('aria-label', 'Dismiss notification');

    content.append(body, closeButton);
    toast.append(content);
    toast.addEventListener('hidden.bs.toast', () => toast.remove(), { once: true });
    container.append(toast);
    bootstrap.Toast.getOrCreateInstance(toast, { delay: 5000 }).show();
};