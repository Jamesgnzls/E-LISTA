<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/appointments.php';
require_admin($conn);
$displayName = $_SESSION['username'] ?? 'Admin';
$visits = $conn->query(
    "SELECT a.*, LOWER(a.status) AS state, d.name AS dentist_name,
        (SELECT GROUP_CONCAT(s.service_name ORDER BY s.service_id SEPARATOR ', ') FROM services s
         WHERE FIND_IN_SET(s.service_id, REPLACE(a.service_id, ' ', ''))) AS current_services
     FROM appointments a JOIN dentists d ON d.dentist_id = a.dentist_id
     ORDER BY a.appointment_date, a.appointment_time"
);
$next = $history = [];
foreach ($visits as $visit) {
    $id = $visit['patient_id'];
    $date = $visit['appointment_date'] . ' ' . $visit['appointment_time'];
    if (in_array($visit['state'], ['pending', 'approved'], true) && strtotime($date) >= time()) {
        $next[$id] ??= date('M j, Y g:i A', strtotime($date)) . ' (' . ucfirst($visit['state']) . ')';
    } elseif ($visit['state'] === 'done') {
        $history[$id][] = [
            'date' => $date,
            'service' => appointment_service_names($visit),
            'dentist' => $visit['dentist_name'],
            'notes' => $visit['visit_details'] ?? $visit['notes'],
        ];
    }
}
$patients = [];
foreach ($conn->query('SELECT id, first_name, middle_name, last_name, age, type, gender, contact, address, archived FROM patients') as $row) {
    $row['next_visit'] = $next[$row['id']] ?? null;
    $row['history'] = array_reverse($history[$row['id']] ?? []);
    $patients[] = $row;
}
$patients_json = json_for_html($patients);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Patients | Dr. Joy F. Bernabe Dental Clinic</title>
<link rel="stylesheet" href="../assets/css/dashboard-style.css">
<link rel="stylesheet" href="../assets/css/patients-style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
/* Status Tag Styling - Consistency Fix */
.status-tag { 
    display: inline-block !important;
    padding: 6px 12px; 
    border-radius: 8px; 
    color: #fff !important; 
    font-weight: 700; 
    font-size: 11px; 
    text-transform: uppercase; 
    min-width: 90px;
    text-align: center;
}
.status-tag.new { background: #3f9ddb !important; }
.status-tag.existing { background: #48c279 !important; }
.status-tag.active { background: #ecc529 !important; color: #333 !important; }
.status-tag.archived { background: #bdbdbd !important; color: #333 !important; }

/* Layout Fix for Actions */
.card-actions-row { 
    display: flex; 
    flex-direction: row;
    justify-content: flex-end;
    align-items: center; 
    gap: 15px; 
}
.action-btn {
    background: #f1f3f5; border: none; color: #495057;
    width: 36px; height: 36px; border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer; transition: 0.2s;
}
.action-btn:hover { background: #e9ecef; }
.action-btn.edit-btn:hover { color: #3f9ddb; }
.action-btn.archive-btn:hover { color: #e74c3c; }
.action-btn.history-btn:hover { color: #48c279; }

/* Enhanced Card Layout to fill Whitespace */
.patient-card {
    display: grid !important;
    grid-template-columns: 1.2fr 1.5fr 1fr 1fr;
    align-items: center;
    gap: 30px;
    padding: 20px 32px; background: #fff; border-radius: 15px;
    margin-bottom: 12px; box-shadow: 0 2px 5px rgba(0,0,0,0.05);
    border-left: 5px solid #3f9ddb;
}

.patient-card > div:not(:last-child) {
    border-right: 1px solid #f1f5f9;
    padding-right: 15px;
}

.patient-identity { display: flex; align-items: center; gap: 15px; }
.patient-avatar {
    width: 48px; height: 48px; background: #e0f2fe; color: #3f9ddb;
    border-radius: 50%; display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: 15px; flex-shrink: 0; border: 2px solid #fff;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}
.patient-main-info h3 { margin: 0; font-size: 16px; color: #2b4a6f; font-weight: 600; }
.patient-main-info p { margin: 0; font-size: 12px; color: #64748b; }

.info-col p { margin: 2px 0; font-size: 13px; color: #495057; display: flex; align-items: center; gap: 8px; }
.info-col i { color: #94a3b8; width: 14px; font-size: 12px; }

.next-visit-col label { display: block; font-size: 10px; font-weight: 700; color: #adb5bd; text-transform: uppercase; letter-spacing: 0.5px; }
.next-visit-col p { margin: 0; font-size: 13px; font-weight: 600; color: #2b4a6f; }

.time-buttons { display: flex; flex-wrap: wrap; gap:6px; margin-top:6px; }
.time-buttons button { flex: 1 0 30%; padding:6px 0; font-size:13px; border:1px solid #c8d9e8; border-radius:6px; cursor:pointer; background:#f7fbff; }
.time-buttons button.active { background:#48c279; color:#fff; border-color:#48c279; }

@media (max-width: 992px) {
    .patient-card {
        grid-template-columns: 1fr 1fr;
    }
}
</style>
</head>
<body>

<div class="sidebar">
    <img src="../assets/images/user-icon.png" alt="Icon" class="icon">
    <p>Welcome, <?php echo htmlspecialchars($displayName); ?>!</p>
    <ul>
        <li><a href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
        <li class="active"><a href="patients.php"><i class="fas fa-user-injured"></i> Patients</a></li>
        <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
        <li><a href="dentists.php"><i class="fas fa-user-md"></i> Dentists</a></li>
        <li><a href="services.php"><i class="fas fa-tooth"></i> Services</a></li>
    </ul>
    <div class="bottom-icons">
        <form action="../user/logout.php" method="post"><?= csrf_field() ?><button class="logout-btn"><i class="fas fa-sign-out-alt"></i></button></form>
    </div>
</div>

<div class="main-content">
    <div class="header">
        <h1>Patients</h1>
        <p><i class="fas fa-user"></i> Manage all clinic patients & treatment status</p>
    </div>

    <div class="stats-container">
        <div class="top-controls">
            <div class="left-controls">
                <button id="addPatientBtn" class="filter-btn"><i class="fas fa-plus"></i> Add Patient</button>
                <div class="view-toggle">
                    <button id="cardsViewBtn" class="filter-btn active"><i class="fas fa-th-large"></i></button>
                    <button id="tableViewBtn" class="filter-btn"><i class="fas fa-table"></i></button>
                </div>
            </div>
            <div class="right-controls">
                <input id="searchInput" type="text" class="search-bar" placeholder="Search full name...">
                <select id="typeFilter" class="filter-select">
                    <option value="">Filter by Type</option>
                    <option value="new">New Patient</option>
                    <option value="existing">Existing</option>
                    <option value="active">Active Treatment</option>
                    <option value="archived">Archived</option> </select>
            </div>
        </div>
        
        <div id="cardsView" class="patient-list"></div>

        <div id="tableView" class="table-container" style="display:none;">
            <table id="patientsTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Status</th>
                        <th>Info</th>
                        <th>Next Visit</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div id="patientModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">Add Patient</h3>
            <button id="closeModal" class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form id="patientForm">
            <input type="hidden" id="patientId" value="">
            <label>First Name</label>
            <input id="pFirstName" type="text" required>
            <label>Middle Name</label>
            <input id="pMiddleName" type="text">
            <label>Last Name</label>
            <input id="pLastName" type="text" required>
            <label>Age</label>
            <input id="pAge" type="number" min="1" max="120">
            <label for="pGender">Gender</label><select id="pGender"><option value="other">Other</option><option value="male">Male</option><option value="female">Female</option></select>
            <label>Contact Number</label>
            <input id="pContact" type="text">
            <label>Address</label>
            <input id="pAddress" type="text">
            <label>Patient type</label>
            <select id="pType" required>
                <option value="new">New Patient</option>
                <option value="existing">Existing</option>
                <option value="active">Active</option>
            </select>
            <label>Next visit</label><p id="nextVisitDisplay"></p>
            <div class="modal-actions">
                <button type="button" id="cancelBtn" class="filter-btn">Cancel</button>
                <button type="submit" class="filter-btn active"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>

<!-- History Modal -->
<div id="historyModal" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h3>Treatment History - <span id="histPatientName"></span></h3>
            <button onclick="document.getElementById('historyModal').style.display='none'" class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body" id="historyContent" style="padding: 20px; max-height: 400px; overflow-y: auto;">
            <!-- Populated via JS -->
        </div>
    </div>
</div>

<script>
let patients = <?php echo $patients_json; ?>;

function escapeHtml(u){ return u ? String(u).replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#39;"}[s])) : ''; }

function getFullName(p) { return (p.first_name + ' ' + (p.middle_name ? p.middle_name + ' ' : '') + p.last_name).trim(); }

function renderViews(){
    const q = document.getElementById('searchInput').value.toLowerCase();
    const t = document.getElementById('typeFilter').value;
    const cardsContainer = document.getElementById('cardsView');
    const tableBody = document.querySelector('#patientsTable tbody');
    
    cardsContainer.innerHTML = '';
    tableBody.innerHTML = '';

    const list = patients.filter(p => {
        const matchesSearch = getFullName(p).toLowerCase().includes(q);
        const isArchived = p.archived == 1;
        
        if (t === 'archived') return matchesSearch && isArchived;
        if (t === '') return matchesSearch && !isArchived;
        return matchesSearch && !isArchived && p.type === t;
    });

    list.forEach(p => {
        const isArchived = p.archived == 1;
        const archiveIcon = isArchived ? 'fa-box-open' : 'fa-archive';
        
        const initials = (p.first_name ? p.first_name[0] : '') + (p.last_name ? p.last_name[0] : '');
        
        let displayType = p.type;
        if(displayType === 'active_treatment') displayType = 'active';
        // No 'follow' type anymore, so we don't need to check for it.
        const statusClass = isArchived ? 'archived' : displayType;
        const statusLabel = statusClass.toUpperCase();

        // CARD VIEW
        cardsContainer.innerHTML += `
            <div class="patient-card" style="border-left-color: ${isArchived ? '#bdbdbd' : '#3f9ddb'}">
                <div class="patient-identity">
                    <div class="patient-avatar">${escapeHtml(initials)}</div>
                    <div class="patient-main-info">
                        <h3>${escapeHtml(getFullName(p))}</h3>
                        <p>ID: #${p.id} • Age: ${p.age || 'N/A'}</p>
                    </div>
                </div>
                <div class="info-col">
                    <p><i class="fas fa-phone"></i> ${escapeHtml(p.contact || 'No contact')}</p>
                    <p><i class="fas fa-map-marker-alt"></i> ${escapeHtml(p.address || 'No address set')}</p>
                </div>
                <div class="next-visit-col">
                    <label>Next Schedule</label>
                    <p><i class="far fa-calendar-check" style="color:#48c279; font-size:12px;"></i> ${p.formatted_next_visit || p.next_visit || 'No schedule'}</p>
                </div>
                <div class="card-actions-row">
                    <span class="status-tag ${escapeHtml(statusClass)}">${escapeHtml(statusLabel)}</span>
                    <div style="display:flex; gap:8px;">
                        <button class="action-btn history-btn" onclick="viewHistory(${p.id})" title="View History"><i class="fas fa-eye"></i></button>
                        <button class="action-btn edit-btn" onclick="openEdit(${p.id})"><i class="fas fa-edit"></i></button>
                        <button class="action-btn archive-btn" onclick="toggleArchive(${p.id}, ${p.archived})">
                            <i class="fas ${archiveIcon}"></i>
                        </button>
                    </div>
                </div>
            </div>`;

        // TABLE VIEW
        tableBody.innerHTML += `
            <tr>
                <td>${p.id}</td>
                <td>${escapeHtml(getFullName(p))}</td>
                <td><span class="status-tag ${escapeHtml(statusClass)}">${escapeHtml(statusLabel)}</span></td>
                <td>Contact: ${escapeHtml(p.contact || '')}${p.address ? '<br>Address: ' + escapeHtml(p.address) : ''}</td>
                <td>${p.formatted_next_visit || p.next_visit || '-'}</td>
                <td>
                    <div style="display:flex; gap:5px;">
                        <button class="action-btn history-btn" onclick="viewHistory(${p.id})" title="View History"><i class="fas fa-eye"></i></button>
                        <button class="action-btn edit-btn" onclick="openEdit(${p.id})"><i class="fas fa-edit"></i></button>
                        <button class="action-btn archive-btn" onclick="toggleArchive(${p.id}, ${p.archived})"><i class="fas ${archiveIcon}"></i></button>
                    </div>
                </td>
            </tr>`;
    });
}

async function toggleArchive(id, currentStatus) {
    const actionMsg = currentStatus == 1 ? "Restore" : "Archive";
    if(!confirm(`${actionMsg} this patient?`)) return;
    
    const fd = new FormData();
    fd.append('id', id);
    fd.append('archived', currentStatus == 1 ? 0 : 1);

    const res = await fetch('patients_actions.php?action=archive', { method: 'POST', headers: {'X-CSRF-Token': '<?= csrf_token() ?>'}, body: fd });
    const json = await res.json();
    if(json.success) location.reload();
    else alert(json.message);
}

function openEdit(id){
    const p = patients.find(x => x.id == id);
    if(!p) return;
    document.getElementById('modalTitle').textContent = 'Edit Patient';
    document.getElementById('patientId').value = p.id;
    document.getElementById('pFirstName').value = p.first_name || '';
    document.getElementById('pMiddleName').value = p.middle_name || '';
    document.getElementById('pLastName').value = p.last_name || '';
    document.getElementById('pAge').value = p.age || '';
    document.getElementById('pType').value = p.type === 'active_treatment' ? 'active' : p.type;
    document.getElementById('pContact').value = p.contact || '';
    document.getElementById('pAddress').value = p.address || '';
    document.getElementById('nextVisitDisplay').textContent = p.next_visit || 'No upcoming appointment';
    document.getElementById('pGender').value = p.gender || 'other';
    document.getElementById('patientModal').style.display = 'flex';

}

function viewHistory(id) {
    const p = patients.find(x => x.id == id);
    if(!p) return;
    
    document.getElementById('histPatientName').textContent = getFullName(p);
    const content = document.getElementById('historyContent');
    content.innerHTML = '';
    
    if(!p.history || p.history.length === 0) {
        content.innerHTML = '<p style="text-align:center; color:#64748b; padding:20px;">No treatment history records found for this patient.</p>';
    } else {
        p.history.forEach(item => {
            const div = document.createElement('div');
            div.style.cssText = 'padding:15px; border-bottom:1px solid #f1f5f9; margin-bottom:10px;';
            div.innerHTML = `
                <div style="display:flex; justify-content:space-between; margin-bottom:5px;">
                    <strong style="color:#2b4a6f;">${escapeHtml(item.date || 'No Date')}</strong>
                    <span class="status-tag done" style="min-width:auto; padding:2px 8px; background:#d1ecf1; color:#0c5460;">DONE</span>
                </div>
                <p style="margin:5px 0; font-size:14px;"><strong>Service:</strong> ${escapeHtml(item.service || 'N/A')}<br><strong>Dentist:</strong> ${escapeHtml(item.dentist)}</p>
                ${item.notes ? `<p style="margin:5px 0; font-size:13px; color:#64748b;"><em>Notes: ${escapeHtml(item.notes)}</em></p>` : ''}
            `;
            content.appendChild(div);
        });
    }
    document.getElementById('historyModal').style.display = 'flex';
}

document.getElementById('addPatientBtn').onclick = () => {
    document.getElementById('modalTitle').textContent = 'Add Patient';
    document.getElementById('patientForm').reset();
    document.getElementById('patientId').value = '';
    document.getElementById('nextVisitDisplay').textContent = 'No upcoming appointment';
    document.getElementById('patientModal').style.display = 'flex';

};

patientForm.onsubmit = async (e) => {
    e.preventDefault();
    const fd = new FormData();
    fd.append('id', document.getElementById('patientId').value);
    fd.append('first_name', document.getElementById('pFirstName').value);
    fd.append('middle_name', document.getElementById('pMiddleName').value);
    fd.append('last_name', document.getElementById('pLastName').value);
    fd.append('age', document.getElementById('pAge').value);
    fd.append('type', document.getElementById('pType').value);
    fd.append('contact', document.getElementById('pContact').value);
    fd.append('address', document.getElementById('pAddress').value);
    fd.append('gender', document.getElementById('pGender').value);

    const res = await fetch('patients_actions.php?action=add', { method: 'POST', headers: {'X-CSRF-Token': '<?= csrf_token() ?>'}, body: fd });
    const json = await res.json();
    if(json.success) location.reload();
    else alert(json.message);
};


document.getElementById('closeModal').onclick = () => document.getElementById('patientModal').style.display='none';
document.getElementById('cancelBtn').onclick = () => document.getElementById('patientModal').style.display='none';
document.getElementById('searchInput').oninput = renderViews;
document.getElementById('typeFilter').onchange = renderViews;
document.getElementById('cardsViewBtn').onclick = () => {
    document.getElementById('cardsView').style.display = 'grid';
    document.getElementById('tableView').style.display = 'none';
    document.getElementById('cardsViewBtn').classList.add('active');
    document.getElementById('tableViewBtn').classList.remove('active');
};
document.getElementById('tableViewBtn').onclick = () => {
    document.getElementById('cardsView').style.display = 'none';
    document.getElementById('tableView').style.display = 'block';
    document.getElementById('tableViewBtn').classList.add('active');
    document.getElementById('cardsViewBtn').classList.remove('active');
};
renderViews();
</script>
</body>
</html>