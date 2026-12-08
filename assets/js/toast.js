// Display a safe toast from fixed server-generated status messages.
function showToast(message, type = 'success') {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        document.body.appendChild(container);
    }
    const toast = document.createElement('div');
    const safeType = ['success','error','info'].includes(type) ? type : 'info';
    toast.className = `toast ${safeType}`;
    toast.setAttribute('role', safeType === 'error' ? 'alert' : 'status');
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(() => toast.classList.add('show'), 10);
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 6000);
}
document.addEventListener('DOMContentLoaded', () => {
    // Only explicitly marked feedback; no untrusted HTML is injected.
    document.querySelectorAll('[data-toast], .alert-success:not(#action-feedback), .alert-error:not(#action-feedback)').forEach(el => {
        const msg = el.textContent.trim();
        if (msg) showToast(msg, el.dataset.toast || (el.classList.contains('alert-error') ? 'error' : 'success'));
    });
});
