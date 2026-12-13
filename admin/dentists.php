<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../db.php';
require_admin($conn, false);
$displayName = $_SESSION['username'] ?? 'Admin';


$dentists = [];
$sql = "SELECT * FROM dentists ORDER BY created_at DESC";
$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        // Get name safely - handle NULL values
        $fullName = $row['name'] ?? '';
        
        // Only split if name is not empty
        if (!empty($fullName)) {
            $nameParts = explode(' ', $fullName);
            $firstName = $nameParts[0] ?? '';
            $lastName = count($nameParts) > 1 ? implode(' ', array_slice($nameParts, 1)) : '';
        } else {
            $firstName = '';
            $lastName = '';
        }
        
        // Fetch schedule for each dentist to avoid "Undefined variable" error
        $scheds = [];
        $hours = [];
        $sRes = $conn->execute_query("SELECT day_of_week, start_time, end_time FROM dentist_schedules WHERE dentist_id = ?", [(int) $row['dentist_id']]);
        if ($sRes) {
            while ($sRow = $sRes->fetch_assoc()) {
                $scheds[] = $sRow['day_of_week'];
                $hours[$sRow['day_of_week']] = [substr($sRow['start_time'], 0, 5), substr($sRow['end_time'], 0, 5)];
            }
        }

        $dentists[] = [
            "id" => $row['dentist_id'],
            "name" => $fullName,
            "first_name" => $firstName,
            "last_name" => $lastName,
            "specialization" => $row['specialization'] ?? '',
            "contact" => $row['phone'] ?? '', 
            "email" => $row['email'] ?? '',
            "status" => strtolower($row['status'] ?? 'active'),
            "photo" => $row['photo'] ?? '',
            "hours" => $hours,
            "schedule" => array_values(array_unique($scheds))
        ];
    }
}
$dentists_json = json_for_html($dentists);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dentists | Dental Clinic</title>
    <link rel="stylesheet" href="../assets/css/patients-style.css">
    <link rel="stylesheet" href="../assets/css/dentists-style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<div class="sidebar">
    <img src="../assets/images/user-icon.png" alt="Icon" class="icon">
    <p>Welcome, <?= htmlspecialchars($displayName); ?>!</p>
    <ul>
        <li><a href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
        <li><a href="patients.php"><i class="fas fa-user-injured"></i> Patients</a></li>
        <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
        <li class="active"><a href="dentists.php"><i class="fas fa-user-md"></i> Dentists</a></li>
        <li><a href="services.php"><i class="fas fa-tooth"></i> Services</a></li>
    </ul>
</div>

<div class="main-content">
    <div class="header">
        <h1>Dentists</h1>
        <p><i class="fas fa-user-md"></i> Manage clinic professionals</p>
    </div>

    <div class="stats-container">
        <div class="top-controls">
            <div class="left-controls">
                <button id="addDentistBtn" class="filter-btn"><i class="fas fa-plus"></i> Add Dentist</button>
                <div class="view-toggle">
                    <button id="cardsViewBtn" class="filter-btn active"><i class="fas fa-th-large"></i></button>
                    <button id="tableViewBtn" class="filter-btn"><i class="fas fa-table"></i></button>
                </div>
            </div>
            <div class="right-controls">
                <input id="searchInput" type="text" class="search-bar" placeholder="Search name...">
                <select id="statusFilter" class="filter-select">
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="archived">Archived</option>
                </select>
            </div>
        </div>

        <div id="cardsView" class="patient-list"></div>

        <div id="tableView" class="table-container" style="display:none;">
            <table id="patientsTable">
                <thead>
                    <tr>
                        <th>ID</th><th>Name</th><th>Specialization</th><th>Status</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div id="dentistModal" class="modal" style="display:none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">Add Dentist</h3>
            <button id="closeModal" class="modal-close"><i class="fas fa-times"></i></button>
        </div>
        <form id="dentistForm" enctype="multipart/form-data">
            <input type="hidden" id="dentistId">
            
            <label>Photo</label>
            <input type="file" id="dPhoto" accept="image/*">
            <div id="photoPreview" style="margin:10px 0;"></div>
            
            <label>Name</label>
            <input id="dName" type="text" placeholder="Dr. Juan dela Cruz" required>
            
            <label>Specialization</label>
            <input id="dSpec" type="text" required>
            
            <label>Contact Number</label>
            <input id="dContact" type="text">
            
            <label>Email</label>
            <input id="dEmail" type="email">
            
            <label>Working days and available hours</label>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 5px; margin-bottom: 15px; background: #f0f7ff; padding: 10px; border-radius: 8px;">
                <?php 
                $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                foreach($days as $day): ?>
                    <div>
                        <label style="font-size: 13px; font-weight: normal; cursor: pointer;">
                            <input type="checkbox" name="duty_days[]" value="<?= $day ?>" class="sched-checkbox"> <?= $day ?>
                        </label>
                        <input type="time" data-start="<?= $day ?>" aria-label="<?= $day ?> start" min="08:00" max="17:00" step="3600" value="08:00">
                        <input type="time" data-end="<?= $day ?>" aria-label="<?= $day ?> end" min="09:00" max="18:00" step="3600" value="18:00">
                    </div>
                <?php endforeach; ?>
            </div>

            <label>Status</label>
            <select id="dStatus" required>
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
            </select>
            
            <div class="modal-actions">
                <button type="button" id="cancelBtn" class="filter-btn">Cancel</button>
                <button type="submit" class="filter-btn active">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
let dentists = <?= $dentists_json ?>;

function escapeHtml(text) { return text ? text.toString().replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/\x27/g, "&#39;") : ''; }

function renderViews(){
    const q = document.getElementById('searchInput').value.toLowerCase();
    const statusFilter = document.getElementById('statusFilter').value;
    const view = document.getElementById('cardsView');
    const tableBody = document.querySelector('#patientsTable tbody');
    view.innerHTML = '';
    tableBody.innerHTML = '';

    const filtered = dentists.filter(d => {
        const full = d.name.toLowerCase();
        return full.includes(q) && (statusFilter === '' || d.status === statusFilter);
    });

    filtered.forEach(d => {
        // Match photo by name or use uploaded photo
        let photoSrc = '../assets/images/user-icon.png';
        if (d.photo && d.photo.length > 0) {
            photoSrc = '../assets/images/' + encodeURIComponent(d.photo);
        } else {
            const fullName = (`${d.first_name} ${d.last_name}`).toLowerCase();
            if (fullName.includes('cruz')) photoSrc = '../assets/images/Dr. Cruz.png';
            else if (fullName.includes('reyes')) photoSrc = '../assets/images/Dr. Reyes.png';
            else if (fullName.includes('mariel') || fullName.includes('quinez')) photoSrc = '../assets/images/Dr. Mariel Quinez.png';
        }
        
        const card = document.createElement('div');
        card.className = `patient-card ${d.status === 'inactive' ? 'card-archived' : ''}`;
        card.style.cssText = 'display:flex;align-items:center;gap:20px;padding:15px;';
        
        // Show restore button only for archived
        const statusButton = d.status === 'inactive'
            ? `<button class="filter-btn" onclick="restoreDentist(${d.id})" title="Activate"><i class="fas fa-rotate-left"></i></button>`
            : `<button class="filter-btn" onclick="archiveDentist(${d.id})" title="Deactivate"><i class="fas fa-archive"></i></button>`;
        
        card.innerHTML = `
            <div style="flex-shrink:0;">
                <img src="${photoSrc}" alt="${escapeHtml(d.name)}" style="width:100px;height:100px;border-radius:50%;object-fit:cover;border:3px solid #3f9ddb;">
            </div>
            <div style="flex:1;">
                <h3 style="margin:0 0 4px 0;font-size:19px;color:#2b4a6f;font-weight:700;">${escapeHtml(d.name)}</h3>
                <p style="margin:2px 0;color:#64748b;font-size:14px;"><i class="fas fa-briefcase-medical" style="color:#3f9ddb;width:18px;"></i> ${escapeHtml(d.specialization)}</p>
                <div style="margin-top:10px; display:flex; align-items:center; gap:8px;">
                    <span style="font-size:11px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:0.5px;">Schedule:</span>
                    <span style="background:#eff6ff; color:#3b82f6; padding:3px 12px; border-radius:20px; font-size:11px; font-weight:700; border:1px solid #dbeafe; display:inline-flex; align-items:center; gap:5px;">
                        <i class="far fa-clock" style="font-size:10px;"></i> ${d.schedule.length > 0 ? escapeHtml(d.schedule.join(', ').toUpperCase()) : 'NO DUTY SET'}
                    </span>
                </div>
            </div>
            <div style="flex-shrink:0;align-self:center;text-align:center;">
                <span class="status-tag status-${d.status}" style="margin-bottom:10px;display:inline-block;">${d.status}</span>
                <div style="display:flex;gap:5px;justify-content:center;margin-top:5px;">
                    <button class="filter-btn" onclick="openEdit(${d.id})"><i class="fas fa-edit"></i></button>
                    ${statusButton}
                </div>
            </div>`;
        view.appendChild(card);

        // TABLE VIEW ROW
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${d.id}</td>
            <td>${escapeHtml(d.name)}</td>
            <td>${escapeHtml(d.specialization)}</td>
            <td><span class="status-tag status-${d.status}">${d.status.toUpperCase()}</span></td>
            <td>
                <div style="display:flex; gap:5px;">
                    <button class="filter-btn" onclick="openEdit(${d.id})"><i class="fas fa-edit"></i></button>
                    ${statusButton}
                </div>
            </td>`;
        tableBody.appendChild(tr);
    });
}

function openEdit(id) {
    const d = dentists.find(x => x.id == id);
    document.getElementById('modalTitle').textContent = 'Edit Dentist';
    document.getElementById('dentistId').value = d.id;
    document.getElementById('dName').value = d.name;
    document.getElementById('dSpec').value = d.specialization;
    document.getElementById('dContact').value = d.contact;
    document.getElementById('dEmail').value = d.email;
    document.getElementById('dStatus').value = d.status.charAt(0).toUpperCase() + d.status.slice(1);
    
    // Check the checkboxes based on schedule
    document.querySelectorAll('.sched-checkbox').forEach(cb => {
        cb.checked = d.schedule.includes(cb.value);
        const hours = d.hours[cb.value] || ['08:00', '18:00'];
        cb.closest('div').querySelector('[data-start]').value = hours[0];
        cb.closest('div').querySelector('[data-end]').value = hours[1];
    });

    document.getElementById('dentistModal').style.display = 'flex';
}

function openAdd() {
    document.getElementById('dentistForm').reset();
    document.getElementById('dentistId').value = '';
    document.getElementById('modalTitle').textContent = 'Add Dentist';
    document.getElementById('dentistModal').style.display = 'flex';
}

document.getElementById('dentistForm').onsubmit = function(e) {
    e.preventDefault();
    const formData = new FormData();
    formData.append('action', 'save');
    formData.append('id', document.getElementById('dentistId').value);
    formData.append('name', document.getElementById('dName').value);
    formData.append('specialization', document.getElementById('dSpec').value);
    formData.append('contact', document.getElementById('dContact').value);
    formData.append('email', document.getElementById('dEmail').value);
    formData.append('status', document.getElementById('dStatus').value);
    
    const sched = [];
    document.querySelectorAll('.sched-checkbox:checked').forEach(cb => {
        const row = cb.closest('div');
        sched.push({day: cb.value, start: row.querySelector('[data-start]').value, end: row.querySelector('[data-end]').value});
    });
    formData.append('schedule', JSON.stringify(sched));

    const photoInput = document.getElementById('dPhoto');
    if (photoInput.files.length > 0) {
        formData.append('photo', photoInput.files[0]);
    }
    
    fetch('dentist_action.php', { method: 'POST', headers: {'X-CSRF-Token': '<?= csrf_token() ?>'}, body: formData })
    .then(response => response.json()).then(result => {
        if (result.success) location.reload();
        else alert(result.message);
    }).catch(() => alert('The dentist record could not be saved.'));
};

function archiveDentist(id) {
    if(confirm("Archive this dentist?")) {
        fetch('dentist_action.php', { method: 'POST', headers: {'X-CSRF-Token': '<?= csrf_token() ?>'}, body: JSON.stringify({action: 'archive', id: id}) })
        .then(response => response.json()).then(result => {
        if (result.success) location.reload();
        else alert(result.message);
    }).catch(() => alert('The dentist record could not be saved.'));
    }
}

function restoreDentist(id) {
    if(confirm("Restore this dentist?")) {
        fetch('dentist_action.php', { method: 'POST', headers: {'X-CSRF-Token': '<?= csrf_token() ?>'}, body: JSON.stringify({action: 'restore', id: id}) })
        .then(response => response.json()).then(result => {
        if (result.success) location.reload();
        else alert(result.message);
    }).catch(() => alert('The dentist record could not be saved.'));
    }
}

// Photo preview
document.getElementById('dPhoto').addEventListener('change', function(e) {
    const preview = document.getElementById('photoPreview');
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = '<img src="' + e.target.result + '" style="width:80px;height:80px;border-radius:50%;object-fit:cover;">';
        };
        reader.readAsDataURL(this.files[0]);
    }
});

document.getElementById('addDentistBtn').onclick = openAdd;
document.getElementById('closeModal').onclick = () => document.getElementById('dentistModal').style.display='none';
document.getElementById('cancelBtn').onclick = () => document.getElementById('dentistModal').style.display='none';
document.getElementById('searchInput').oninput = renderViews;
document.getElementById('statusFilter').onchange = renderViews;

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