<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/appointments.php';
require_admin($conn);
$displayName = $_SESSION['username'] ?? 'Admin';
$appointments = [];
foreach (appointment_records($conn) as $row) {
    $appointments[] = [
        'id' => (int) $row['appointment_id'],
        'patient_id' => (int) $row['patient_id'],
        'patient' => $row['patient_name'],
        'type' => $row['patient_type'],
        'service' => appointment_service_names($row),
        'notes' => $row['visit_details'] ?? '',
        'datetime' => $row['appointment_date'] . ' ' . $row['appointment_time'],
        'status' => $row['state'],
        'dentist_id' => (int) $row['dentist_id'],
        'dentist' => $row['dentist_name'],
    ];
}
$patients = $conn->query("SELECT id, CONCAT_WS(' ', first_name, NULLIF(middle_name, ''), last_name) AS name
                         FROM patients WHERE archived = 0 ORDER BY last_name, first_name")->fetch_all(MYSQLI_ASSOC);
$services = array_column($conn->query('SELECT DISTINCT service_name FROM services WHERE archived = 0 ORDER BY service_name')->fetch_all(MYSQLI_ASSOC), 'service_name');
$dentists = scheduled_dentists($conn);
$appointments_json = json_for_html($appointments);
$patients_json = json_for_html($patients);
$services_json = json_for_html($services);
$dentists_json = json_for_html($dentists);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Appointments | Dr. Joy F. Bernabe Dental Clinic</title>
<link rel="icon" type="image/png" href="../assets/images/elista-logo.png">
<link rel="stylesheet" href="../assets/css/appointments-style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
/* Status Tags CSS */
.status-tag { display: inline-block; padding: 6px 12px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase; color: #fff; min-width: 90px; text-align: center; }
/* Patient Type Colors */
.status-tag.new { background-color: #3f9ddb; }
.status-tag.existing { background-color: #48c279; }
.status-tag.active { background-color: #ecc529; color: #333; }
.status-tag.follow { background-color: #8e44ad; }
/* Appointment Status Colors */
.status-tag.pending { background-color: #ffc107; color: #333; }
.status-tag.approved { background-color: #28a745; }
.status-tag.cancelled { background-color: #dc3545; }
.status-tag.done { background-color: #17a2b8; }

/* Table Overflow Fix */
.table-container { overflow-x: auto; }
#appointmentsTable { width: 100%; border-collapse: collapse; }
#appointmentsTable th, #appointmentsTable td { 
    white-space: normal; 
    word-break: break-word; 
    padding: 12px;
}
</style>
</head>
<body>

<div class="sidebar">
    <img src="../assets/images/user-icon.png" alt="Icon" class="icon">
    <p>Welcome, <?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?>!</p>
    <ul>
        <li><a href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
        <li><a href="patients.php"><i class="fas fa-user-injured"></i> Patients</a></li>
        <li class="active"><a href="appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
        <li><a href="dentists.php"><i class="fas fa-user-md"></i> Dentists</a></li>
        <li><a href="services.php"><i class="fas fa-tooth"></i> Services</a></li>
    </ul>
    <div class="bottom-icons">
        <form action="../user/logout.php" method="post"><?= csrf_field() ?>
            <button class="logout-btn" title="Logout"><i class="fas fa-sign-out-alt"></i></button>
        </form>
    </div>
</div>

<div class="main-content">
    <div class="header">
        <h1>Appointments</h1>
        <p><i class="fas fa-calendar-check"></i> View and manage clinic appointments</p>
    </div>

    <div class="stats-container">
        <div class="top-controls">
            <div class="left-controls">
                <button class="filter-btn" onclick="openAddModal()"><i class="fas fa-plus"></i> Add Appointment</button>
            </div>
            <div class="right-controls">
                <input id="searchInput" type="text" class="search-bar" placeholder="Search patient name...">
                <select id="statusFilter" class="filter-select">
                    <option value="">Filter by Status</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="rejected">Rejected</option>
                    <option value="done">Completed</option>
               </select> <input type="date" id="appointmentDateFilter" aria-label="Filter by date">
            </div>
        </div>

        <div class="table-container">
            <table id="appointmentsTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Patient</th>
                        <th>Type</th>
                        <th>Services</th>
                        <th>Date & Time</th>
                        <th>Status</th>
                        <th>Actions</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Appointment Modal -->
<div id="addModal" class="modal">
    <div class="modal-container">
        <div class="modal-header">
            <h3 id="appointmentModalTitle">Add Appointment</h3>
            <span class="close" onclick="closeAddModal()">&times;</span>
        </div>
        <form id="addAppointmentForm" class="modal-body">
            <label>Patient Name</label>
            <input type="text" id="patientInput" placeholder="Start typing patient name..." autocomplete="off">
            <div id="patientSuggestions" class="suggestions"></div>
            
            <label>Dentist</label>
            <select id="dentistInput" style="width:100%; padding:10px; margin-bottom:10px; border:1px solid #d6e9f8; border-radius:8px;" required></select>
            
            <label>Services (max 3)</label>
            <div id="serviceButtons"></div>
            <input type="hidden" id="servicesInput" name="services">
            
            <label>Date</label>
            <input type="date" id="dateInput" required>
            
            <label>Available Time Slots (PH Time)</label>
            <div id="timeOptions" class="time-buttons"></div>
            
            <div class="modal-actions">
                <button type="button" class="filter-btn" onclick="closeAddModal()">Cancel</button>
                <button type="submit" class="filter-btn active"><i class="fas fa-save"></i> Add</button>
            </div>
        </form>
    </div>
</div>

<script src="../assets/booking-slots.js"></script>
<script>
let selectedTime = null;
let selectedServices = [];
let appointments = <?php echo $appointments_json; ?>;
let patients = <?php echo $patients_json; ?>;
let services = <?php echo $services_json; ?>;
let dentists = <?php echo $dentists_json; ?>;

const addModalEl = document.getElementById('addModal');
const dateInputEl = document.getElementById('dateInput');
const timeOptionsEl = document.getElementById('timeOptions');
const patientInputEl = document.getElementById('patientInput');
const patientSuggestionsEl = document.getElementById('patientSuggestions');
const serviceButtonsEl = document.getElementById('serviceButtons');
const servicesInputEl = document.getElementById('servicesInput');
const addAppointmentFormEl = document.getElementById('addAppointmentForm');
const searchInputEl = document.getElementById('searchInput');
const statusFilterEl = document.getElementById('statusFilter');
const appointmentsTableTbody = document.querySelector('#appointmentsTable tbody');

function openAddModal() {
    editingId = 0;
    const title = document.getElementById('appointmentModalTitle');
    if (title) title.textContent = 'Add Appointment';
    patientInputEl.readOnly = false;
    delete patientInputEl.dataset.patientId;
    addAppointmentFormEl.querySelector('button[type=submit]').textContent = 'Add';
    addModalEl.style.display = 'block';
    patientInputEl.value = '';
    patientSuggestionsEl.innerHTML = '';
    selectedServices = [];
    
    // Populate Dentist Dropdown with schedule hints
    const dSelect = document.getElementById('dentistInput');
    dSelect.innerHTML = '<option value="0">Any Dentist (Auto-assign)</option>';
    dentists.forEach(d => {
        const opt = document.createElement('option');
        opt.value = d.dentist_id;
        opt.textContent = d.name;
        if (d.schedule && d.schedule.length > 0) {
            // Display first 3 letters of each day, e.g., (Mon-Wed)
            opt.textContent += ' (' + d.schedule.map(day => day.substring(0, 3)).join('-') + ')';
        }
        dSelect.appendChild(opt);
    });
    
    servicesInputEl.value = '';
    renderServiceCheckboxes();
    dateInputEl.value = '';
    timeOptionsEl.innerHTML = '';
    selectedTime = null;
}

function closeAddModal() {
    addModalEl.style.display = 'none';
}

function renderServiceCheckboxes() {
    serviceButtonsEl.innerHTML = '';
    serviceButtonsEl.style.display = 'grid';
    serviceButtonsEl.style.gridTemplateColumns = 'repeat(auto-fit, minmax(120px, 1fr))';
    serviceButtonsEl.style.gap = '8px';
    serviceButtonsEl.style.marginTop = '8px';
    serviceButtonsEl.style.background = '#f8f9fa';
    serviceButtonsEl.style.padding = '12px';
    serviceButtonsEl.style.border = '1px solid #dee2e6';
    serviceButtonsEl.style.borderRadius = '8px';
    serviceButtonsEl.style.maxHeight = '180px';
    serviceButtonsEl.style.overflowY = 'auto';
    
    services.forEach(s => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'service-chip';
        btn.style.cssText = 'padding: 10px 12px; border: 1px solid #ccc; border-radius: 6px; background: white; cursor: pointer; font-size: 14px; transition: all 0.2s ease; width: 100%;';
        btn.textContent = s;
        btn.dataset.service = s;
        btn.onclick = function() {
            if (selectedServices.includes(s)) {
                selectedServices = selectedServices.filter(x => x !== s);
                this.style.background = 'white';
                this.style.color = 'black';
                this.style.borderColor = '#ccc';
            } else if (selectedServices.length < 3) {
                selectedServices.push(s);
                this.style.background = '#2563eb';
                this.style.color = 'white';
                this.style.borderColor = '#2563eb';
                this.style.boxShadow = '0 2px 8px rgba(37,99,235,0.3)';
            } else {
                alert('Maximum 3 services. Deselect one first.');
            }
            servicesInputEl.value = selectedServices.join(', ');
        };
        serviceButtonsEl.appendChild(btn);
    });
}

function escapeHtml(text) {
    if (!text) return '';
    return text.toString()
        .replace(/&/g, '&amp;')
        .replace(/</g, '<')
        .replace(/>/g, '>')
        .replace(/"/g, '"')
        .replace(/'/g, '&#039;');
}

function formatDateTime(dtString) {
    if (!dtString) return '';
    const dt = new Date(dtString.replace(' ', 'T'));
    const dateOpts = {year: 'numeric', month: 'long', day: 'numeric'};
    const timeOpts = {hour: 'numeric', minute: '2-digit', hour12: true};
    return '<span class="appt-date">' + dt.toLocaleDateString(undefined, dateOpts) + '</span><br><span class="appt-time">' + dt.toLocaleTimeString(undefined, timeOpts).toLowerCase() + '</span>';
}

function typeLabel(type) {
    switch(type) {
        case 'new': return 'NEW';
        case 'existing': return 'EXISTING';
        case 'active': return 'ACTIVE';
        case 'active_treatment': return 'ACTIVE';
        default: return escapeHtml(String(type || 'Unknown').toUpperCase());
    }
}

function filteredAppointments() {
    const q = searchInputEl.value.trim().toLowerCase() || '';
    const status = statusFilterEl.value || '';
    return appointments.filter(a => (a.patient.toLowerCase().includes(q) || a.id.toString().includes(q)) && (!status || a.status === status) && (!document.getElementById('appointmentDateFilter').value || a.datetime.startsWith(document.getElementById('appointmentDateFilter').value)));
}

async function sendAction(data) {
    try {
        const res = await fetch('appointments_action.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-Token': '<?= csrf_token() ?>'},
            body: JSON.stringify(data)
        });
        const result = await res.json();
        if (result.success) location.reload();
        else alert(result.message || 'The appointment could not be saved.');
    } catch (error) {
        alert('The appointment could not be saved. Please try again.');
    }
}

function setAppointmentStatus(id, status, question) {
    if (confirm(question)) sendAction({action: 'status', id, status});
}
function archiveAppointment(id) {
    if (confirm('Archive this appointment?')) sendAction({action: 'archive', id});
}
function markDone(id) {
    const appointment = appointments.find(row => row.id === id);
    const performed = prompt('Which procedures were performed?', appointment.service);
    if (performed === null) return;
    const details = prompt('Add any details for the patient?s visit history.', '');
    if (details !== null) sendAction({action: 'status', id, status: 'done', performed, details});
}
let editingId = 0;
function rescheduleAppointment(id) {
    const appointment = appointments.find(row => row.id === id);
    openAddModal();
    editingId = id;
    const title = document.getElementById('appointmentModalTitle');
    if (title) title.textContent = 'Reschedule Appointment';
    patientInputEl.value = appointment.patient;
    patientInputEl.dataset.patientId = appointment.patient_id;
    patientInputEl.readOnly = true;
    document.getElementById('dentistInput').value = String(appointment.dentist_id);
    if (!document.getElementById('dentistInput').value) document.getElementById('dentistInput').value = '0';
    dateInputEl.value = appointment.datetime.split(' ')[0];
    addAppointmentFormEl.querySelector('button[type=submit]').textContent = 'Reschedule';
    generateTimeButtons();
}

function renderTable() {
    const list = filteredAppointments();
    appointmentsTableTbody.innerHTML = '';
    if (!list.length) {
        appointmentsTableTbody.innerHTML = '<tr><td colspan="8" style="text-align:center;color:#666;padding:12px">No appointments found.</td></tr>';
        return;
    }
    const actionButton = (action, label, icon, enabled = true) =>
        '<button class="icon-btn" onclick="' + action + '" ' + (enabled ? '' : 'disabled') +
        ' title="' + label + '"><i class="fas ' + icon + '"></i></button> ';
    list.forEach(a => {
        const pending = a.status === 'pending';
        const approved = a.status === 'approved';
        const label = a.status === 'done' ? 'Completed' : a.status;
        const started = new Date(a.datetime.replace(' ', 'T') + '+08:00') <= new Date();
        appointmentsTableTbody.innerHTML += '<tr class="' + (a.status === 'done' ? 'done' : '') + '">' +
            '<td>' + a.id + '</td><td>' + escapeHtml(a.patient) + '</td>' +
            '<td><span class="status-tag ' + escapeHtml(a.type) + '">' + typeLabel(a.type) + '</span></td>' +
            '<td>' + escapeHtml(a.service) + '<br><small>' + escapeHtml(a.dentist) + '</small>' + (a.notes ? '<br><small>' + escapeHtml(a.notes) + '</small>' : '') + '</td>' +
            '<td>' + formatDateTime(a.datetime) + '</td><td><span class="status-tag ' + escapeHtml(a.status) + '">' + escapeHtml(label.toUpperCase()) + '</span></td><td>' +
            actionButton("setAppointmentStatus(" + a.id + ", 'approved', 'Approve this appointment?')", 'Approve', 'fa-check', pending) +
            actionButton("setAppointmentStatus(" + a.id + ", 'rejected', 'Reject this appointment?')", 'Reject', 'fa-ban', pending) +
            actionButton("setAppointmentStatus(" + a.id + ", 'cancelled', 'Cancel this appointment?')", 'Cancel', 'fa-times', pending || approved) +
            actionButton('rescheduleAppointment(' + a.id + ')', 'Reschedule', 'fa-calendar', pending || approved) +
            actionButton('archiveAppointment(' + a.id + ')', 'Archive', 'fa-archive', !pending && !approved) +
            '</td><td><button class="done-btn" onclick="markDone(' + a.id + ')" ' + (approved && started ? '' : 'disabled') +
            '>Done</button></td></tr>';
    });
}

searchInputEl.addEventListener('input', renderTable);
statusFilterEl.addEventListener('change', renderTable);
document.getElementById('appointmentDateFilter').addEventListener('change', renderTable);

dateInputEl.addEventListener('change', function() { selectedTime = null; generateTimeButtons(); });
document.getElementById('dentistInput').addEventListener('change', function() { 
    selectedTime = null; 
    generateTimeButtons(); 
});

addAppointmentFormEl.addEventListener('submit', function(e) {
    e.preventDefault();
    const patient_id = patientInputEl.dataset.patientId;
    if (!patient_id || !dateInputEl.value || !selectedTime || (!editingId && !selectedServices.length)) {
        alert('Select a patient from the suggestions, a service, and an available time.');
        return;
    }
    sendAction({
        action: editingId ? 'reschedule' : 'add', id: editingId, patient_id,
        services: selectedServices, date: dateInputEl.value, time: selectedTime,
        dentist_id: document.getElementById('dentistInput').value
    });
});

patientInputEl.addEventListener('input', function() {
    const val = this.value.toLowerCase();
    patientSuggestionsEl.replaceChildren();
    delete this.dataset.patientId;
    if (!val) return;
    patients.filter(p => p.name.toLowerCase().includes(val) || String(p.id) === val).slice(0, 8).forEach(p => {
        const item = document.createElement('div');
        item.className = 'suggestion-item';
        item.textContent = p.name + ' (#' + p.id + ')';
        item.onclick = () => {
            patientInputEl.value = p.name;
            patientInputEl.dataset.patientId = p.id;
            patientSuggestionsEl.replaceChildren();
        };
        patientSuggestionsEl.appendChild(item);
    });
});

const phNow = new Date(new Date().toLocaleString("en-US", {timeZone: "Asia/Manila"}));
const yyyy = phNow.getFullYear();
const mm = String(phNow.getMonth() + 1).padStart(2, '0');
const dd = String(phNow.getDate()).padStart(2, '0');
dateInputEl.min = yyyy + '-' + mm + '-' + dd;


function generateTimeButtons() {
    const ignored = editingId ? appointments.find(a => a.id === editingId) : null;
    const occupied = <?= json_for_html(busy_clinic_slots($conn)) ?>.filter(slot => !ignored ||
        slot.datetime !== ignored.datetime || Number(slot.dentist_id) !== ignored.dentist_id);
    renderClinicSlots(timeOptionsEl, dentists, occupied, dateInputEl.value,
        Number(document.getElementById('dentistInput').value), time => { selectedTime = time; });
}

window.onclick = (event) => {
    if (event.target === addModalEl) closeAddModal();
};

renderTable();
</script>

</body>
</html>
