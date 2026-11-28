// Data masuk: JSON dari api/board.php
// DOM terlibat: #board-container
// Proses: Update warna kad, teks status, dan butang tindakan tanpa refresh

document.addEventListener("DOMContentLoaded", function() {
    // 1. Papar Toast jika ada mesej dari URL (contoh: selepas claim/end session)
    checkUrlMessages();

    // 2. Panggil API kali pertama
    fetchBoardData();

    // 3. Set interval setiap 15 saat
    setInterval(fetchBoardData, 15000);
});

function checkUrlMessages() {
    const urlParams = new URLSearchParams(window.location.search);
    
    if (urlParams.has('msg')) {
        const msg = urlParams.get('msg');
        if (msg === 'claimed') {
            showToast('Machine claimed successfully!', 'success');
        } else if (msg === 'session_ended') {
            showToast('Session ended successfully!', 'success');
        } else if (msg === 'issue_reported') {
            showToast('Issue reported successfully!', 'success');
        }
    }

    if (urlParams.has('error')) {
        const error = urlParams.get('error');
        if (error === 'unavailable') {
            showToast('Machine is not available or already in use.', 'error');
        } else if (error === 'already_have_session') {
            showToast('You already have an active session.', 'error');
        } else {
            showToast('An error occurred. Please try again.', 'error');
        }
    }
}

function fetchBoardData() {
    // Pastikan path ini betul mengikut folder projek anda
    fetch('/laundry-board/api/board.php')
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            const container = document.getElementById('board-container');
            if (!container) return; // Kalau bukan kat page board, stop.

            let html = '';

            data.forEach(machine => {
                // Tentukan class dan teks status asas
                let statusClass = 'status-available';
                let statusText = 'Available';
                let btnHtml = '';

                if (machine.machine_status === 'out_of_order') {
                    statusClass = 'status-out-of-order';
                    statusText = 'Out of Order';
                } else if (machine.machine_status === 'maintenance') {
                    statusClass = 'status-maintenance';
                    statusText = 'Maintenance';
                } else if (machine.session_status === 'active') {
                    statusClass = 'status-in-use';
                    statusText = 'In Use by ' + machine.student_name;
                } else if (machine.session_status === 'expired') {
                    statusClass = 'status-out-of-order'; 
                    statusText = 'Overdue (' + machine.student_name + ')';
                }
                
                // ==========================================
                // LOGIK BUTANG (CLAIM / IN USE)
                // ==========================================
                if (machine.machine_status === 'available' && !machine.session_status) {
                    // Jika mesin available dan tiada sesi aktif, tunjuk butang Claim
                    btnHtml = `
                        <form action="claim.php" method="POST" style="margin-top: 15px; margin-bottom: 0;">
                            <input type="hidden" name="machine_id" value="${machine.machine_id}">
                            <button type="submit" class="btn btn-claim" onclick="return confirm('Are you sure you want to claim ${machine.machine_label}?');">
                                Claim Now
                            </button>
                        </form>
                    `;
                } else if (machine.session_status === 'active') {
                    // Jika sesi sedang aktif, tunjuk butang disabled
                    btnHtml = `<button class="btn btn-end" disabled style="opacity: 0.6; cursor: not-allowed; margin-top: 15px;">In Use</button>`;
                }

                // Bina HTML kad
                html += `
                    <div class="machine-card ${statusClass}">
                        <h3>${machine.machine_label}</h3>
                        <div class="status">${statusText}</div>
                        ${btnHtml}
                    </div>
                `;
            });

            // Masukkan HTML ke dalam DOM
            container.innerHTML = html;
        })
        .catch(error => {
            console.error('Error fetching board data:', error);
            // Guna Toast untuk error (Langkah 4)
            showToast('Failed to connect to the server. Please refresh.', 'error');
            
            const container = document.getElementById('board-container');
            if (container) {
                container.innerHTML = '<p style="color:red; text-align:center;">Failed to load data.</p>';
            }
        });
}