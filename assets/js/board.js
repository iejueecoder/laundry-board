
<<<<<<< HEAD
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
=======
// Data masuk: JSON dari api/board.php
// DOM terlibat: #board-container, #board-message
// Proses: Update status mesin dan butang Claim / End Session.

document.addEventListener("DOMContentLoaded", function () {

    const container = document.getElementById("board-container");

    if (!container) return;

    fetchBoardData();

    setInterval(fetchBoardData, 15000);
});

let boardLoading = false;
>>>>>>> 3990a865df7c3196213d8c4f5b7f301e898ec32e

async function fetchBoardData() {

    const container = document.getElementById("board-container");
    const message = document.getElementById("board-message");

    if (!container || boardLoading) return;

    boardLoading = true;

<<<<<<< HEAD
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
=======
    try {

        const response = await fetch("api/board.php", {
            cache: "no-store",
            credentials: "same-origin"
>>>>>>> 3990a865df7c3196213d8c4f5b7f301e898ec32e
        });

        if (response.status === 401) {
            window.location.href = "login.php?error=unauthorized";
            return;
        }

        if (!response.ok) {
            throw new Error("Unable to load machine data.");
        }

        const data = await response.json();

        if (!Array.isArray(data)) {
            throw new Error("Invalid server response.");
        }

        const fragment = document.createDocumentFragment();

        data.forEach(machine => {

            fragment.appendChild(
                createMachineCard(machine, container)
            );

        });

        if (data.length === 0) {

            const empty = document.createElement("p");
            empty.textContent = "No machines available.";
            fragment.appendChild(empty);
        }

        container.replaceChildren(fragment);

        if (message) {
            message.textContent = "";
        }

    } catch (error) {

        console.error("Board error:", error);

        // Retain previous machine cards when fetch fails.
        if (message) {
            message.textContent =
                "Unable to refresh machine data. Retrying...";
            message.style.color = "red";
        }

    } finally {

        boardLoading = false;
    }
}

function createMachineCard(machine, container) {

    const role = container.dataset.role;
    const csrfToken = container.dataset.csrfToken;

    const isStudent = role === "student";

    const hasSession =
        machine.session_status === "active" ||
        machine.session_status === "expired";

    const isOwner =
        isStudent && machine.is_owner === true;

    let statusClass = "status-available";
    let statusText = "Available";

    // 1. Determine machine status.
    if (machine.machine_status === "out_of_order") {

        statusClass = "status-out-of-order";
        statusText = "Out of Order";

    } else if (machine.machine_status === "maintenance") {

        statusClass = "status-maintenance";
        statusText = "Maintenance";

    } else if (machine.session_status === "active") {

        statusClass = "status-in-use";

        statusText = isOwner
            ? "In Use by You"
            : "In Use by " + (machine.student_name || "Student");

    } else if (machine.session_status === "expired") {

        statusClass = "status-out-of-order";

        statusText = isOwner
            ? "Overdue (Your Session)"
            : "Overdue (" + (machine.student_name || "Student") + ")";
    }

    // 2. Create machine card safely.
    const card = document.createElement("div");

    card.className = "machine-card " + statusClass;
    card.id = "machine-" + machine.machine_id;

    const heading = document.createElement("h3");
    heading.textContent = machine.machine_label;

    const status = document.createElement("div");
    status.className = "status";
    status.textContent = statusText;

    card.appendChild(heading);
    card.appendChild(status);

    // 3. Owner can end active or expired sessions.
    if (isOwner && hasSession) {

        const form = createActionForm(
            "end_session.php",
            "laundry_id",
            machine.laundry_id,
            "End Session",
            "btn btn-end",
            "Are you sure you want to end this session?",
            csrfToken
        );

        card.appendChild(form);

    // 4. Student can claim an available machine.
    } else if (
        isStudent &&
        machine.machine_status === "available" &&
        !hasSession
    ) {

        const form = createActionForm(
            "claim.php",
            "machine_id",
            machine.machine_id,
            "Claim Now",
            "btn btn-claim",
            "Are you sure you want to claim " +
                machine.machine_label + "?",
            csrfToken
        );

        card.appendChild(form);

    // 5. Other users cannot end this session.
    } else if (hasSession) {

        const button = document.createElement("button");

        button.className = "btn btn-end";
        button.type = "button";
        button.disabled = true;

        button.textContent =
            machine.session_status === "expired"
                ? "Overdue"
                : "In Use";

        button.style.opacity = "0.6";
        button.style.cursor = "not-allowed";
        button.style.marginTop = "15px";

        card.appendChild(button);
    }

    return card;
}

function createActionForm(
    action,
    inputName,
    inputValue,
    buttonText,
    buttonClass,
    confirmation,
    csrfToken
) {

    const form = document.createElement("form");

    form.method = "POST";
    form.action = action;
    form.style.marginTop = "15px";
    form.style.marginBottom = "0";

    const input = document.createElement("input");

    input.type = "hidden";
    input.name = inputName;
    input.value = inputValue;

    form.appendChild(input);

    const token = document.createElement("input");

    token.type = "hidden";
    token.name = "csrf_token";
    token.value = csrfToken;

    form.appendChild(token);

    const button = document.createElement("button");

    button.type = "submit";
    button.className = buttonClass;
    button.textContent = buttonText;

    form.appendChild(button);

    form.addEventListener("submit", function (event) {

        if (!window.confirm(confirmation)) {

            event.preventDefault();

        } else {

            button.disabled = true;
        }
    });

    return form;
}
