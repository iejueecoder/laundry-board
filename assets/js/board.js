// Data masuk: JSON dari api/board.php
// DOM terlibat: #board-container
// Proses: Update warna kad dan teks status tanpa refresh

document.addEventListener("DOMContentLoaded", function() {
    // Panggil kali pertama
    fetchBoardData();

    // Set interval setiap 15 saat
    setInterval(fetchBoardData, 15000);
});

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
                // Tentukan class dan teks status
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
                
                // (Untuk demo ni, kita cuma display status. Butang Claim/End akan diuruskan oleh Ahli C di board.php)
                // Anda boleh tambah butang kat sini nanti jika perlu

                // Bina HTML kad
                html += `
                    <div class="machine-card ${statusClass}">
                        <h3>${machine.machine_label}</h3>
                        <div class="status">${statusText}</div>
                    </div>
                `;
            });

            // Masukkan HTML ke dalam DOM
            container.innerHTML = html;
        })
        .catch(error => {
            console.error('Error fetching board data:', error);
            document.getElementById('board-container').innerHTML = '<p style="color:red;">Failed to load machines. Please refresh.</p>';
        });
}