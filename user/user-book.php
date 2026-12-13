<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/appointments.php';
$user_id = signed_in_id();
$patientId = owned_patient_id($conn);
$defaultName = $_SESSION['username'] ?? '';
$defaultEmail = $_SESSION['email'] ?? '';
$defaultPhone = '';
$pendingAppt = null;
foreach ($patientId ? appointment_records($conn, $patientId) : [] as $row) {
    if (in_array($row['state'], ['pending', 'approved'], true)) {
        $pendingAppt = $row;
        $pendingAppt['status'] = $row['state'];
        $pendingAppt['service_name'] = appointment_service_names($row);
    }
}
$hasPending = $pendingAppt !== null;
$servicesByCategory = [];
foreach ($conn->query('SELECT service_name, category FROM services WHERE archived = 0 ORDER BY category, service_name') as $row) {
    $servicesByCategory[$row['category'] ?: 'Other Services'][] = $row['service_name'];
}
$servicesJS = json_for_html($servicesByCategory);
$dentists = scheduled_dentists($conn);
$dentistsJS = json_for_html($dentists);
$appointments_json = json_for_html(busy_clinic_slots($conn));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - E-LisTa Dental</title>
    <link rel="icon" type="image/png" href="../assets/images/elista-logo.png">
<link rel="stylesheet" href="../assets/css/user-style.css">
<link rel="stylesheet" href="../assets/css/users.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
body {
    background: linear-gradient(rgba(43, 74, 111, 0.6), rgba(43, 74, 111, 0.6)), url('../assets/images/elista-bg-1.jpg') no-repeat center center fixed;
    background-size: cover;
    display: flex;
    flex-direction: column;
}

.form-message.warning {
  background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
  border: 1px solid #f59e0b;
  color: #92400e;
  padding: 15px;
  border-radius: 8px;
  margin-bottom: 20px;
}
.form-message.success {
  background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
  border: 1px solid #10b981;
  color: #065f46;
  padding: 15px;
  border-radius: 8px;
  margin-bottom: 20px;
}
.booking-card {
    max-width: 1000px;
}
/* Category Grid Layout - 2 Rows x 4 Columns */
#serviceButtons {
    display: grid;
    gap: 15px;
}
@media (min-width: 992px) {
    #serviceButtons {
        grid-template-columns: repeat(4, 1fr);
    }
}
@media (max-width: 991px) and (min-width: 600px) {
    #serviceButtons {
        grid-template-columns: repeat(2, 1fr);
    }
}

/* Style for the wrapper around each category */
.category-wrapper {
    background: #fff;
    border: 1px solid #e1e4e8;
    border-radius: 12px;
    padding: 15px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.03);
    display: flex;
    flex-direction: column;
}
.category-wrapper .service-category-header {
    font-size: 0.95rem;
    font-weight: 700;
    color: #2b4a6f;
    text-align: center;
    border-bottom: 2px solid #f0f7ff;
    padding-bottom: 10px;
    margin-bottom: 10px;
}
.category-wrapper .selection-grid {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 0;
    border: none;
    background: transparent;
}
.category-wrapper .select-chip {
    width: 100%;
    text-align: left;
    font-size: 0.85rem;
    padding: 8px 12px;
}
/* Modal Styles */
.modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    z-index: 1001;
    justify-content: center;
    align-items: center;
}
.modal-content-legal {
    background: white;
    padding: 30px;
    border-radius: 15px;
    max-width: 600px;
    width: 90%;
    max-height: 80vh;
    overflow-y: auto;
    position: relative;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
}
.modal-header-legal {
    border-bottom: 1px solid #eee;
    padding-bottom: 10px;
    margin-bottom: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.modal-header-legal h3 { margin: 0; color: #2b4a6f; }
.close-modal-legal {
    background: none;
    border: none;
    font-size: 28px;
    cursor: pointer;
    color: #888;
}
.modal-body-legal { line-height: 1.6; color: #444; font-size: 14px; text-align: left; }
.modal-body-legal h4 { color: #3f9ddb; margin-top: 15px; }
    </style>
</head>
<body>
    <header class="user-header">
        <img src="../assets/images/elista-logo.png" alt="E-LisTa Logo" class="logo">
        <h1>E-LisTa Dental</h1>
        <nav class="user-nav">
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="user-book.php" class="active">Book Appointment</a></li>
                <li><a href="user-services.php">Services</a></li>
                <li><a href="my-profile.php">Profile</a></li>
                <li><form action="logout.php" method="post" style="display:inline"><?= csrf_field() ?><button type="submit" style="border:0;background:none;color:inherit;font:inherit;cursor:pointer">Logout</button></form></li>
            </ul>
        </nav>
    </header>

    <main class="user-content">
        <div class="booking-card">
            <h2><i class="fas fa-calendar-check"></i> Schedule Your Appointment</h2>

            <?php if ($hasPending): ?>
                <?php $msgClass = ($pendingAppt['status'] === 'approved') ? 'success' : 'warning'; ?>
                <div class="form-message <?php echo $msgClass; ?>">
                    <strong>You have an existing appointment (<?php echo ucfirst($pendingAppt['status']); ?>):</strong><br>
                    <i class="fas fa-calendar-alt"></i> <?php echo date('M j, Y', strtotime($pendingAppt['appointment_date'])); ?> at <?php echo date('g:i A', strtotime($pendingAppt['appointment_time'])); ?><br>
                    <i class="fas fa-tooth"></i> Service: <?php echo htmlspecialchars($pendingAppt['service_name']); ?><br>
                    <i class="fas fa-user-md"></i> Dentist: <?php echo htmlspecialchars($pendingAppt['dentist_name']); ?><br>
                    <i class="fas fa-phone"></i> Contact: <?php echo htmlspecialchars($pendingAppt['dentist_phone'] ?? ''); ?><br>
                    <small>Manage your current appointment before booking another.</small><br>
                    <button type="button" class="btn" onclick="cancelPatientAppointment(<?= (int) $pendingAppt['appointment_id'] ?>)">Cancel appointment</button>
                </div>
            <?php endif; ?>

            <form method="post">
                <?php if (!$patientId): ?><p><a href="../login.php">Sign in to book an appointment</a></p><?php endif; ?>

                <div class="input-group">
                    <label><i class="fas fa-tooth"></i> Select Service (Max 3)</label>
                    <div id="serviceButtons" class="service-categories"></div>
                    <input type="hidden" name="service" id="serviceInput">
                    <small id="serviceCount" style="color:#666;">0/3 selected</small>
                </div>

                <div class="input-group">
                    <label for="dentist"><i class="fas fa-user-md"></i> Dentist</label>
                    <select id="dentist" name="dentist" required>
                        <option value="0">Any Available Dentist (Mon-Sat)</option>
                        <?php foreach ($dentists as $d): ?>
                            <option value="<?php echo $d['dentist_id']; ?>">
                                <?php echo htmlspecialchars($d['name']); ?> 
                                <?php if (!empty($d['schedule'])): ?>
                                    (<?php echo implode('-', array_map(function($day){ return substr($day, 0, 3); }, $d['schedule'])); ?>)
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="input-group">
                    <label for="date"><i class="fas fa-calendar"></i> Date</label>
                    <input type="date" id="date" name="date" min="<?php echo date('Y-m-d'); ?>" onchange="validateDentistDay()" required>
                    <small id="dateWarn" style="color: #e74c3c; display: none; font-weight: 600;"></small>
                </div>

                <div class="input-group">
                    <label><i class="fas fa-clock"></i> Available Time Slots</label>
                    <div id="timeSlots" class="time-buttons"></div>
                    <input type="hidden" name="time" id="timeInput">
                </div>

                <p style="font-size: 0.85rem; color: #666; margin-bottom: 15px; text-align: center;">
                    By booking, you agree to our <a href="javascript:void(0)" onclick="openPoliciesModal()" style="color: #3f9ddb;">Appointment Policies</a>.
                </p>

                <button type="button" class="btn" onclick="bookAppointment()" <?php echo ($hasPending || !$patientId) ? 'disabled style="opacity: 0.7; cursor: not-allowed; filter: grayscale(1);"' : ''; ?>>
                    <i class="fas fa-paper-plane"></i> Book Appointment
                </button>
                <script>
async function cancelPatientAppointment(id) {
    if (!confirm('Cancel your appointment?')) return;
    try {
        const response = await fetch('user-book-action.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-Token': '<?= csrf_token() ?>'},
            body: JSON.stringify({action: 'cancel', id})
        });
        const result = await response.json();
        if (result.success) location.reload();
        else alert(result.message);
    } catch (error) {
        alert('The cancellation could not be saved. Please try again.');
    }
}

async function bookAppointment() {
    const service = document.getElementById('serviceInput').value;
    const dentist = document.getElementById('dentist').value;
    const date = document.getElementById('date').value;
    const time = document.getElementById('timeInput').value;

    if (!service || !dentist || !date || !time || selectedServices.length === 0) {
        alert('Please select at least one service, dentist, date, and time');
        return;
    }

    try {
        const res = await fetch('user-book-action.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-Token': '<?= csrf_token() ?>'},
            body: JSON.stringify({services: selectedServices, dentist, date, time})
        });
        const data = await res.json();
        
        if (data.success) {
            alert(data.message);
            // Reset form
            selectedServices = [];
            document.getElementById('serviceInput').value = '';
            document.getElementById('serviceCount').textContent = '0/3 selected';
            document.getElementById('date').value = '';
            document.getElementById('timeInput').value = '';
            document.getElementById('dentist').value = '';
            document.querySelectorAll('.select-chip').forEach(c => c.classList.remove('active', 'time-active'));
            renderServices();
            generateTimeSlots();
            location.reload(); // Refresh pending check
        } else {
            alert("Booking Notice: " + (data.message || 'We encountered an issue processing your request. Please try again.'));
        }
    } catch (e) {
        console.error('Fetch error:', e);
        alert('System Notice: We were unable to reach the server. If you have an existing appointment, please complete it first. Otherwise, please check your connection.');
    }
}


                </script>
            </form>
        </div>
    </main>

    <!-- Terms/Policies Modal -->
    <div id="policiesModal" class="modal-overlay">
        <div class="modal-content-legal">
            <div class="modal-header-legal">
                <h3>Appointment Policies</h3>
                <button class="close-modal-legal" onclick="closePoliciesModal()">&times;</button>
            </div>
            <div class="modal-body-legal">
                <p>Last Updated: March 2026</p>
                <h4>1. Acceptance of Terms</h4>
                <p>By booking an appointment with Dr. Joy F. Bernabe Dental Clinic through E-LisTa, you agree to be bound by these policies.</p>
                <h4>2. Appointment Policy</h4>
                <p>Patients are encouraged to arrive 15 minutes before their scheduled time. If you are more than 15 minutes late, the clinic reserves the right to reschedule your appointment.</p>
                <h4>3. Cancellation & Rescheduling</h4>
                <p>Please notify the clinic at least 24 hours in advance if you need to cancel or reschedule. Frequent "No-Shows" may result in temporary suspension of online booking privileges.</p>
                <h4>4. Medical Records</h4>
                <p>You agree to provide accurate and complete medical history. All information provided is protected under the Data Privacy Act of 2012.</p>
                <h4>5. Treatment Consent</h4>
                <p>Formal written consent will be required for specific dental procedures during your physical visit.</p>
                <p style="margin-top: 20px; text-align: center; color: #888;">Questions? Contact us at 📞 (02) 123-4567</p>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="site-footer">
        <p>&copy; <?php echo date('Y'); ?> Dr. Joy F. Bernabe Dental Clinic. All rights reserved.</p>
        <p>📍 123 Smile Street, Barangay Happy | 📞 (02) 123-4567 | ✉️ info@elisadental.com</p>
        <p>🕒 Mon–Sat: 8AM–6PM | Closed Sundays</p>
    </footer>
<script src="../assets/booking-slots.js"></script>
<script>
const servicesByCategory = <?php echo $servicesJS; ?>;
const dentists = <?php echo $dentistsJS; ?>;

function validateDentistDay() { generateTimeSlots(); }
let appointments = <?php echo $appointments_json; ?>;

let selectedServices = [];
const maxServices = 3;

function renderServices() {
    const container = document.getElementById('serviceButtons');
    container.innerHTML = '';

    Object.entries(servicesByCategory).forEach(([category, serviceList]) => {
        // Create a wrapper for the category
        const wrapper = document.createElement('div');
        wrapper.className = 'category-wrapper';

        const header = document.createElement('div');
        header.className = 'service-category-header';
        header.textContent = category;
        wrapper.appendChild(header);

        const grid = document.createElement('div');
        grid.className = 'selection-grid category-grid';
        serviceList.forEach(service => {
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'select-chip';
            chip.textContent = service;
            chip.title = service;
            chip.onclick = () => toggleService(service, chip);
            grid.appendChild(chip);
        });
        wrapper.appendChild(grid);
        
        container.appendChild(wrapper);
    });
    updateServiceCount();
}

function toggleService(service, chip) {
    const index = selectedServices.indexOf(service);
    if (index > -1) {
        selectedServices.splice(index, 1);
        chip.classList.remove('active');
    } else if (selectedServices.length < maxServices) {
        selectedServices.push(service);
        chip.classList.add('active');
    } else {
        alert(`Maximum ${maxServices} services. Remove one first.`);
    }
    document.getElementById('serviceInput').value = selectedServices.join(', ');
    updateServiceCount();
}

function updateServiceCount() {
    document.getElementById('serviceCount').textContent = `${selectedServices.length}/${maxServices} selected`;
}

function generateTimeSlots() {
    const input = document.getElementById('timeInput');
    input.value = '';
    renderClinicSlots(document.getElementById('timeSlots'), dentists, appointments,
        document.getElementById('date').value, Number(document.getElementById('dentist').value), time => { input.value = time; }, 'select-chip filter-btn time-slot');
}

function openPoliciesModal() {
    document.getElementById('policiesModal').style.display = 'flex';
}
function closePoliciesModal() {
    document.getElementById('policiesModal').style.display = 'none';
}
window.addEventListener('click', function(event) {
    const modal = document.getElementById('policiesModal');
    if (event.target === modal) {
        modal.style.display = 'none';
    }
});

document.getElementById('date').addEventListener('change', generateTimeSlots);
document.getElementById('dentist').addEventListener('change', generateTimeSlots);

renderServices();
const requestedService = <?= json_for_html(is_string($_GET['service'] ?? null) ? $_GET['service'] : '') ?>;
if (requestedService) {
    const chip = Array.from(document.querySelectorAll('#serviceButtons button')).find(button => button.title === requestedService);
    if (chip) toggleService(requestedService, chip);
}
</script>
</body>
</html>
