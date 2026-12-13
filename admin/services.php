<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../db.php';
require_admin($conn, $_SERVER['REQUEST_METHOD'] === 'POST');
if ($_SERVER['REQUEST_METHOD'] === 'POST') require_write();
$displayName = $_SESSION['username'] ?? 'Admin';


// =============================================================
// 2. BACKEND API (HANDLE ADD, EDIT, ARCHIVE)
// =============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
    $desc = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';
    $category = is_string($_POST['category'] ?? null) ? trim($_POST['category']) : '';
    $price = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_FLOAT);
    if (in_array($action, ['add', 'edit'], true) && ($name === '' || mb_strlen($name) > 150
        || mb_strlen($desc) > 2000 || $price === false || $price < 0 || $price > 99999999.99)) {
        reject_request(422, 'Enter a service name, description, and valid price.', true);
    }
    try {
        if ($action === 'add' && $category !== '' && mb_strlen($category) <= 100) {
            $conn->execute_query('INSERT INTO services (service_name, name, description, price, category) VALUES (?, ?, ?, ?, ?)',
                [$name, $name, $desc, $price, $category]);
        } elseif ($action === 'edit' && $id) {
            $conn->execute_query('UPDATE services SET service_name=?, name=?, description=?, price=? WHERE service_id=? AND archived=0',
                [$name, $name, $desc, $price, $id]);
        } elseif ($action === 'archive' && $id) {
            $conn->execute_query('UPDATE services SET archived=1 WHERE service_id=?', [$id]);
        } else {
            reject_request(422, 'Choose a valid service action.', true);
        }
        echo json_encode(['success' => true]);
        exit;
    } catch (mysqli_sql_exception $error) {
        reject_request(503, 'The service could not be saved.', true);
    }
}

// =============================================================
// 3. FETCH DATA (GET SERVICES FROM DATABASE)
// =============================================================
$services_data = [];
// Fetch only non-archived services
$sql = "SELECT * FROM services WHERE archived = 0 ORDER BY service_name ASC";
$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $services_data[] = [
            "id" => $row['service_id'],
            "name" => $row['service_name'],
            "description" => $row['description'],
            "price" => $row['price'],
            "category" => $row['category']
        ];
    }
}

// Categories (Static List for folders/cards display)
$categories = [
    ["name" => "General Dentistry", "desc" => "Routine checkups and basic treatments."],
    ["name" => "Preventive Care", "desc" => "Prevent issues before they start."],
    ["name" => "Cosmetic Dentistry", "desc" => "Enhance your smile aesthetically."],
    ["name" => "Restorative Dentistry", "desc" => "Restore damaged or missing teeth."],
    ["name" => "Orthodontics", "desc" => "Straighten teeth and correct bites."],
    ["name" => "Oral Surgery", "desc" => "Surgical procedures for oral health."],
    ["name" => "Endodontics", "desc" => "Treatments for tooth pulp and roots."],
    ["name" => "Pediatric Dentistry", "desc" => "Dental care for children."]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Services - Dr. Joy F. Bernabe Dental Clinic</title>
<link rel="icon" type="image/png" href="../assets/images/elista-logo.png">
<link rel="stylesheet" href="../assets/css/services-style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <img src="../assets/images/user-icon.png" alt="Icon" class="icon">
    <p>Welcome, <?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?>!</p>

    <ul>
        <li><a href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
        <li><a href="patients.php"><i class="fas fa-user-injured"></i> Patients</a></li>
        <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
        <li><a href="dentists.php"><i class="fas fa-user-md"></i> Dentists</a></li>
        <li class="active"><a href="services.php"><i class="fas fa-tooth"></i> Services</a></li>
    </ul>

    <div class="bottom-icons">
        <form action="../user/logout.php" method="post"><?= csrf_field() ?>
            <button type="submit" class="logout-btn"><i class="fas fa-sign-out-alt"></i></button>
        </form>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="main-content">
    <div class="header">
        <h1>Services</h1>
        <p><i class="fas fa-tooth"></i> Manage clinic services and categories.</p>
        <p id="backToCategoriesText" style="display:none; cursor:pointer; color:#3f9ddb; font-weight:600; margin-top:6px;">
            ← Back to Categories
        </p>
    </div>

    <!-- CATEGORY CARDS -->
    <div id="categoryArea" class="stats-container">
        <div class="category-grid">
            <?php foreach ($categories as $c): ?>
            <div class="category-card" data-category="<?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?>">
                <div class="card-icon"><i class="fas fa-tooth"></i></div>
                <div>
                    <div class="card-name"><?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="card-desc"><?= htmlspecialchars($c['desc'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- SERVICES TABLE -->
    <div id="tableArea" class="stats-container" style="display:none;">
        <div class="controls-row" style="display:flex; justify-content:flex-end; align-items:center; gap:12px; margin-bottom:12px;">
            <div style="flex:1;">
                <input id="searchInput" type="text" placeholder="Search service..." style="width:100%; padding:10px 12px; border-radius:8px; border:1px solid #ddd; font-size:14px;">
            </div>
            <div id="addServiceContainer" style="display:none;">
                <button id="addServiceBtn" class="table-btn add">
                    <i class="fas fa-plus"></i> Add Service
                </button>
            </div>
        </div>

        <h3 id="tableTitle"></h3>
        <table>
            <thead>
                <tr>
                    <th>Service Name</th>
                    <th>Description</th>
                    <!-- UPDATED LABEL HERE -->
                    <th>Price Range</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="serviceTableBody">
                <!-- Populated via JS -->
            </tbody>
        </table>
    </div>
</div>

<!-- ADD SERVICE MODAL -->
<div class="modal-bg" id="addModal">
    <div class="modal-box">
        <h2>Add Service</h2>
        <label for="addName">Service Name</label>
        <input type="text" id="addName">
        
        <label for="addDescription">Description</label>
        <textarea id="addDescription" rows="3"></textarea>
        
        <!-- UPDATED LABEL HERE -->
        <label for="addPrice">Price Range</label>
        <input type="number" id="addPrice" step="0.01">
        
        <label for="addCategory">Category</label>
        <input type="text" id="addCategory" readonly style="background-color: #f0f0f0;">
        
        <div class="modal-actions">
            <button class="cancel" onclick="closeAddModal()">Cancel</button>
            <button class="save" onclick="saveService()">Save</button>
        </div>
    </div>
</div>

<!-- EDIT SERVICE MODAL -->
<div class="modal-bg" id="editModal">
    <div class="modal-box">
        <h2>Edit Service</h2>
        <input type="hidden" id="editId">
        
        <label for="editName">Service Name</label>
        <input type="text" id="editName">
        
        <label for="editDescription">Description</label>
        <textarea id="editDescription" rows="3"></textarea>
        
        <!-- UPDATED LABEL HERE -->
        <label for="editPrice">Price Range</label>
        <input type="number" id="editPrice" step="0.01">
        
        <label for="editCategory">Category</label>
        <input type="text" id="editCategory" readonly style="background-color: #f0f0f0;">
        
        <div class="modal-actions">
            <button class="cancel" onclick="closeEditModal()">Cancel</button>
            <button class="save" onclick="saveEditService()">Save</button>
        </div>
    </div>
</div>

<!-- ARCHIVE MODAL -->
<div class="modal-bg" id="archiveModal">
    <div class="modal-box">
        <h2>Archive Service</h2>
        <p id="archiveText">Are you sure you want to archive this service?</p>
        <div class="modal-actions">
            <button class="cancel" onclick="closeArchiveModal()">Cancel</button>
            <button class="save" onclick="confirmArchive()">Yes, Archive</button>
        </div>
    </div>
</div>

<script>
let activeCategory = null;
const categoryCards = document.querySelectorAll('.category-card');
const categoryArea = document.getElementById('categoryArea');
const tableArea = document.getElementById('tableArea');
const tableTitle = document.getElementById('tableTitle');
const backText = document.getElementById('backToCategoriesText');
const addServiceContainer = document.getElementById('addServiceContainer');
const searchInput = document.getElementById('searchInput');
const serviceTableBody = document.getElementById('serviceTableBody');

// DATA: Injected from PHP Database fetch
const services = <?= json_for_html($services_data) ?>;

let editId = null;
let archiveId = null;

// CATEGORY SELECTION
categoryCards.forEach(card => {
    card.addEventListener('click', () => {
        activeCategory = card.dataset.category;
        tableTitle.textContent = activeCategory;
        categoryArea.style.display = 'none';
        tableArea.style.display = 'block';
        backText.style.display = 'block';
        addServiceContainer.style.display = 'block';
        renderTable();
        categoryCards.forEach(c => c.classList.remove('active-cat'));
        card.classList.add('active-cat');
    });
});

// BACK TO CATEGORY VIEW
backText.addEventListener('click', () => {
    activeCategory = null;
    categoryArea.style.display = 'block';
    tableArea.style.display = 'none';
    backText.style.display = 'none';
    addServiceContainer.style.display = 'none';
    categoryCards.forEach(c => c.classList.remove('active-cat'));
});

// RENDER TABLE
function renderTable(){
    serviceTableBody.innerHTML = '';
    const filtered = services.filter(s => s.category === activeCategory && s.name.toLowerCase().includes(searchInput.value.toLowerCase()));
    
    if(filtered.length === 0) {
        serviceTableBody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:15px; color:#777;">No services found in this category.</td></tr>';
        return;
    }

    filtered.forEach((s) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td></td>
            <td></td>
            <td>₱${s.price} - ₱${parseFloat(s.price) + 300}</td>
            <td style="text-align:center;">
                <button class="table-btn edit" onclick="openEditModal(${s.id})"><i class="fas fa-edit"></i></button>
                <button class="table-btn archive" ><i class="fas fa-archive"></i></button>
            </td>
        `;
        tr.cells[0].textContent = s.name;
        tr.cells[1].textContent = s.description;
        tr.querySelector('.archive').addEventListener('click', () => archiveService(s.id, s.name));
        serviceTableBody.appendChild(tr);
    });
}

// SEARCH
searchInput.addEventListener('input', renderTable);

// MODALS - ADD
function openAddModal(){
    document.getElementById('addModal').style.display = 'flex';
    if (activeCategory) document.getElementById('addCategory').value = activeCategory;
}
document.getElementById('addServiceBtn').addEventListener('click', openAddModal);

function closeAddModal(){
    document.getElementById('addModal').style.display = 'none';
    // Clear inputs
    document.getElementById('addName').value = '';
    document.getElementById('addDescription').value = '';
    document.getElementById('addPrice').value = '';
}

function saveService(){
    const name = document.getElementById('addName').value;
    const desc = document.getElementById('addDescription').value;
    const price = document.getElementById('addPrice').value;
    const cat = document.getElementById('addCategory').value;

    if(!name || !desc || !price) { alert("Please fill Name, Description and Price"); return; }

    const fd = new FormData();
    fd.append('action', 'add');
    fd.append('name', name);
    fd.append('description', desc);
    fd.append('price', price);
    fd.append('category', cat);

    fetch('services.php', { method: 'POST', headers: {'X-CSRF-Token': '<?= csrf_token() ?>'}, body: fd })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            location.reload(); 
        } else {
            alert('Error: ' + data.error);
        }
    });
}

// MODALS - EDIT
function openEditModal(id){
    const service = services.find(s => s.id == id);
    if(service){
        editId = id;
        document.getElementById('editId').value = id;
        document.getElementById('editName').value = service.name;
        document.getElementById('editDescription').value = service.description;
        document.getElementById('editPrice').value = service.price;
        document.getElementById('editCategory').value = service.category;
        document.getElementById('editModal').style.display = 'flex';
    }
}

function closeEditModal(){
    document.getElementById('editModal').style.display = 'none';
    editId = null;
}

function saveEditService(){
    const id = document.getElementById('editId').value;
    const name = document.getElementById('editName').value;
    const desc = document.getElementById('editDescription').value;
    const price = document.getElementById('editPrice').value;

    const fd = new FormData();
    fd.append('action', 'edit');
    fd.append('id', id);
    fd.append('name', name);
    fd.append('description', desc);
    fd.append('price', price);

    fetch('services.php', { method: 'POST', headers: {'X-CSRF-Token': '<?= csrf_token() ?>'}, body: fd })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            location.reload();
        } else {
            alert('Error: ' + data.error);
        }
    });
}

// MODALS - ARCHIVE
function archiveService(id, name){
    archiveId = id;
    document.getElementById('archiveText').textContent = `Are you sure you want to archive "${name}"?`;
    document.getElementById('archiveModal').style.display = 'flex';
}

function closeArchiveModal(){
    document.getElementById('archiveModal').style.display = 'none';
    archiveId = null;
}

function confirmArchive(){
    if(archiveId !== null){
        const fd = new FormData();
        fd.append('action', 'archive');
        fd.append('id', archiveId);

        fetch('services.php', { method: 'POST', headers: {'X-CSRF-Token': '<?= csrf_token() ?>'}, body: fd })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.error);
            }
        });
    }
}
</script>
</body>
</html>