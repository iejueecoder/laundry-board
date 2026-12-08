// Fungsi global untuk paparkan Toast Notification
function showToast(message, type = 'success') {
    // Cari container, kalau takde, cipta baru
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        document.body.appendChild(container);
    }

    // Cipta elemen toast
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.textContent = message;

    // Masukkan ke dalam container
    container.appendChild(toast);

    // Trigger animasi masuk
    setTimeout(() => toast.classList.add('show'), 10);

    // Auto-hilang selepas 3 saat
    setTimeout(() => {
        toast.classList.remove('show');
        // Buang dari DOM selepas animasi tamat
        setTimeout(() => toast.remove(), 300); 
    }, 3000);
}