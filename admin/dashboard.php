<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../db.php';
require_admin($conn, false);
$displayName = $_SESSION['username'] ?? 'Admin';


// =============================================================
// 1. BACKEND LOGIC: FETCH DATA
// =============================================================

$totalPatients = $conn->query("SELECT COUNT(*) FROM patients")->fetch_row()[0] ?? 0;
$pendingAppointments = $conn->query("SELECT COUNT(*) FROM appointments WHERE status = 'pending' AND archived = 0")->fetch_row()[0] ?? 0;
$totalDentists = $conn->query("SELECT COUNT(*) FROM dentists")->fetch_row()[0] ?? 0;
$totalServices = $conn->query("SELECT COUNT(*) FROM services WHERE archived=0")->fetch_row()[0] ?? 0;

$todayDate = date('Y-m-d');

$totalAppointments = $conn->query("SELECT COUNT(*) FROM appointments")->fetch_row()[0];

// --- Today's Appointments ---
$todayAppts = [];
$sqlToday = "SELECT a.appointment_time, 
             CONCAT_WS(' ', p.first_name, p.middle_name, p.last_name) AS name, 
             (SELECT GROUP_CONCAT(service_name SEPARATOR ', ') 
              FROM services WHERE FIND_IN_SET(service_id, REPLACE(a.service_id, ' ', ''))) AS service_name, 
             a.status 
             FROM appointments a
             LEFT JOIN patients p ON a.patient_id = p.id
             WHERE a.appointment_date = '$todayDate' AND a.status IN ('pending', 'approved', 'done') AND a.archived = 0
             ORDER BY a.appointment_time ASC";
$resToday = $conn->query($sqlToday);
if($resToday) {
    while($row = $resToday->fetch_assoc()) $todayAppts[] = $row;
}

// --- Upcoming Appointments ---
$nextAppts = [];
$sqlNext = "SELECT a.appointment_date, a.appointment_time, 
            CONCAT_WS(' ', p.first_name, p.middle_name, p.last_name) AS name,
            (SELECT GROUP_CONCAT(service_name SEPARATOR ', ') 
             FROM services WHERE FIND_IN_SET(service_id, REPLACE(a.service_id, ' ', ''))) AS service_name
            FROM appointments a
            LEFT JOIN patients p ON a.patient_id = p.id
            WHERE a.appointment_date > '$todayDate' 
            AND a.appointment_date <= DATE_ADD('$todayDate', INTERVAL 3 DAY)
            AND a.status IN ('pending', 'approved') AND a.archived = 0
            ORDER BY a.appointment_date ASC, a.appointment_time ASC LIMIT 5";
$resNext = $conn->query($sqlNext);
if($resNext) {
    while($row = $resNext->fetch_assoc()) $nextAppts[] = $row;
}

// --- Top Services Stats ---
$topServices = [];
$resTop = $conn->query("SELECT s.service_name, COUNT(a.appointment_id) as total 
                        FROM services s
                        JOIN appointments a ON FIND_IN_SET(s.service_id, a.service_id) > 0
                        WHERE s.archived = 0 AND a.status IN ('pending', 'approved', 'done') AND a.archived = 0
                        GROUP BY s.service_id ORDER BY total DESC LIMIT 5");
if($resTop) {
    while($row = $resTop->fetch_assoc()) $topServices[] = $row;
}

// --- Charts Data ---
$chartLabels = [];
$chartDataPatients = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chartLabels[] = date('M d', strtotime($date)); 
    $res = $conn->query("SELECT COUNT(*) FROM patients WHERE DATE(created_at) = '$date'");
    $chartDataPatients[] = $res ? $res->fetch_row()[0] : 0;
}

$chartMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$chartDataAppts = array_fill(0, 12, 0); 
$year = date('Y');
$sqlMonth = "SELECT MONTH(appointment_date) as m, COUNT(*) as c 
             FROM appointments 
             WHERE YEAR(appointment_date) = '$year' 
             GROUP BY MONTH(appointment_date)";
$resMonth = $conn->query($sqlMonth);
if($resMonth){
    while($row = $resMonth->fetch_assoc()){
        $chartDataAppts[$row['m'] - 1] = $row['c'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard | Dr. Joy F. Bernabe Dental Clinic</title>
<link rel="icon" type="image/png" href="../assets/images/elista-logo.png">
<link rel="stylesheet" href="../assets/css/dashboard-style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
    body, html { font-family: 'Poppins', sans-serif; background-color: #eaf2f8; margin: 0; padding: 0; }
    .main-content { margin-left: 220px; padding: 20px; width: calc(100% - 220px); background-color: #eaf2f8; min-height: 100vh; }
    .dashboard-container { display: flex; flex-direction: column; gap: 15px; margin-top: 15px; }
    .stats-container { margin-top: 15px; background: #ffffff; padding: 15px; border-radius: 15px; box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05); border: 1px solid #fff; }
    .cards { display: flex; gap: 20px; width: 100%; flex-wrap: wrap; }
    .card { flex: 1; min-width: 220px; height: 100px; padding: 0 25px; border-radius: 8px; display: flex; align-items: center; gap: 20px; color: #fff; text-decoration: none; transition: transform 0.2s ease; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
    .card:hover { transform: translateY(-3px); }
    .card i { font-size: 32px; opacity: 0.8; }
    .card-info h3 { font-size: 24px; margin: 0; font-weight: 700; line-height: 1; }
    .card-info p { margin: 5px 0 0 0; font-size: 14px; opacity: 0.9; font-weight: 500; }
    .card.blue { background-color: #3f9ddb; }
    .card.yellow { background-color: #ecc529; }
    .card.green { background-color: #48c279; }
    .card.gray { background-color: #96a0a1; }
    .dashboard-row { display: flex; gap: 15px; width: 100%; flex-wrap: wrap; }
    .dashboard-card { background: #ffffff; border-radius: 12px; padding: 15px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03); flex: 1; min-width: 280px; border: 1px solid #f0f0f0; }
    .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
    .card-header h3 { margin: 0; font-size: 16px; color: #2c3e50; font-weight: 700; }
    .view-all-link { font-size: 13px; color: #3498db; text-decoration: none; font-weight: 500; cursor: pointer; }
    .view-all-link:hover { text-decoration: underline; }
    .styled-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    .styled-table thead th { background-color: #ffffff !important; border-bottom: 2px solid #eff2f7; color: #8898aa; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; padding: 10px 8px; text-align: left; }
    .styled-table tbody td { padding: 10px 8px; border-bottom: 1px solid #f0f0f0; color: #333; font-size: 12px; vertical-align: middle; word-break: break-word; }
    .styled-table tbody tr:last-child td { border-bottom: none; }
    .status-badge { display: inline-block; padding: 4px 8px; border-radius: 20px; font-size: 10px; font-weight: 700; text-transform: uppercase; }
    .status-badge.pending { background-color: #fff3cd; color: #856404; }
    .status-badge.approved { background-color: #d4edda; color: #155724; }
    .status-badge.cancelled { background-color: #f8d7da; color: #721c24; }
    .status-badge.done { background-color: #d1ecf1; color: #0c5460; }
    .chart-wrapper { position: relative; height: 250px; width: 100%; }
    .table-wrapper { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }

    .header h1 { font-size: 24px; color: #2c3e50; margin-bottom: 5px; font-weight: 700; }
    .header p { color: #555; font-size: 14px; }
</style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <img src="../assets/images/user-icon.png" alt="Icon" class="icon">
    <p>Welcome, <?= htmlspecialchars($displayName) ?>!</p>

    <ul>
        <li class="active"><a href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
        <li><a href="patients.php"><i class="fas fa-user-injured"></i> Patients</a></li>
        <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
        <li><a href="dentists.php"><i class="fas fa-user-md"></i> Dentists</a></li>
        <li><a href="services.php"><i class="fas fa-tooth"></i> Services</a></li>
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
        <h1>Dr. Joy F. Bernabe Dental Clinic</h1>
        <p><i>Providing quality dental care with a smile!</i> &nbsp;|&nbsp; <b>Open: Mon-Sat, 9:00 AM – 5:00 PM</b></p>
    </div>

    <!-- 1. STAT CARDS CONTAINER (White Box on Blue Background) -->
    <div class="stats-container">
        <div class="cards">
            <!-- Blue Card -->
            <a href="patients.php" class="card blue">
                <i class="fas fa-user"></i>
                <div class="card-info">
                    <h3><?= $totalPatients ?></h3>
                    <p>Patients</p>
                </div>
            </a>
            <!-- Yellow Card -->
            <a href="appointments.php" class="card yellow">
                <i class="fas fa-calendar-alt"></i>
                <div class="card-info">
                    <h3><?= $totalAppointments ?></h3>
                    <p>Appointments</p>
                    <small><?= $pendingAppointments ?> pending</small>
                </div>
            </a>
            <!-- Green Card -->
            <a href="dentists.php" class="card green">
                <i class="fas fa-user-md"></i>
                <div class="card-info">
                    <h3><?= $totalDentists ?></h3>
                    <p>Dentists</p>
                </div>
            </a>
            <!-- Gray Card -->
            <a href="services.php" class="card gray">
                <i class="fas fa-tooth"></i>
                <div class="card-info">
                    <h3><?= $totalServices ?></h3>
                    <p>Services</p>
                </div>
            </a>
        </div>
    </div>

    <!-- MAIN DASHBOARD LAYOUT -->
    <div class="dashboard-container">

        <!-- 2. MIDDLE SECTION: TABLES (Side-by-Side) -->
        <div class="dashboard-row">
            
            <!-- LEFT: TODAY'S APPOINTMENTS -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h3>Today's Appointments</h3>
                    <a href="appointments.php" class="view-all-link">View All</a>
                </div>
                <div class="table-wrapper">
                <table class="styled-table">
                    <thead>
                        <tr>
                            <th width="20%">Time</th>
                            <th width="30%">Patient</th>
                            <th width="30%">Service</th>
                            <th width="20%">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($todayAppts)): ?>
                            <tr><td colspan="4" style="text-align:center; color:#999; padding: 20px;">No appointments today.</td></tr>
                        <?php else: ?>
                            <?php foreach($todayAppts as $appt): 
                                 $timeDisplay = date('h:i A', strtotime($appt['appointment_time']));
                                 $statusClass = strtolower($appt['status']);
                            ?>
                            <tr>
                                <td style="font-weight:600; color:#2c3e50; font-size:13px;"><?= $timeDisplay ?></td>
                                <td><?= htmlspecialchars($appt['name']) ?></td>
                                <td><?= htmlspecialchars($appt['service_name']) ?></td>
                                <td><span class="status-badge <?= $statusClass ?>"><?= strtoupper($appt['status']) ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>

            <!-- RIGHT: UPCOMING APPOINTMENTS -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h3>Upcoming (Next 3 Days)</h3>
                </div>
                <div class="table-wrapper">
                <table class="styled-table">
                    <thead>
                        <tr>
                            <th width="25%">Date</th>
                            <th width="35%">Patient</th>
                            <th width="40%">Service</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($nextAppts)): ?>
                            <tr><td colspan="3" style="text-align:center; color:#999; padding: 20px;">No upcoming appointments.</td></tr>
                        <?php else: ?>
                            <?php foreach($nextAppts as $appt): 
                                 $dateDisplay = date('M d', strtotime($appt['appointment_date']));
                            ?>
                            <tr>
                                <td style="font-weight:700; color:#333; font-size:13px;"><?= $dateDisplay ?></td>
                                <td><?= htmlspecialchars($appt['name']) ?></td>
                                <td><?= htmlspecialchars($appt['service_name']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>

            <!-- TOP SERVICES STATS -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h3>Top Performing Services</h3>
                    <a href="services.php" class="view-all-link">Manage Services</a>
                </div>
                <div class="table-wrapper">
                <table class="styled-table">
                    <thead>
                        <tr>
                            <th width="15%">Rank</th>
                            <th width="55%">Service Name</th>
                            <th width="30%">Bookings</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($topServices)): ?>
                            <tr><td colspan="3" style="text-align:center; color:#999; padding: 20px;">No data available.</td></tr>
                        <?php else: ?>
                            <?php $rank = 1; foreach($topServices as $ts): ?>
                            <tr>
                                <td style="font-weight:700; color:#555;"><?= $rank ?></td>
                                <td style="font-weight:600; color:#2c3e50; font-size: 13px;"><?= htmlspecialchars($ts['service_name']) ?></td>
                                <td style="font-weight:700; color:#3f9ddb; font-size: 13px;"><?= $ts['total'] ?> Books</td>
                            </tr>
                            <?php $rank++; endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>

        <!-- 3. BOTTOM SECTION: CHARTS (Side-by-Side) -->
        <div class="dashboard-row">
            
            <!-- CHART 1: PATIENTS -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h3>New Patients (Last 7 Days)</h3>
                </div>
                <div class="chart-wrapper">
                    <canvas id="patientChart"></canvas>
                </div>
            </div>

            <!-- CHART 2: APPOINTMENTS -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h3>Appointments (<?= date('Y') ?>)</h3>
                </div>
                <div class="chart-wrapper">
                    <canvas id="apptChart"></canvas>
                </div>
            </div>
        </div>

    </div><!-- End Dashboard Container -->

</div>

<!-- JAVASCRIPT FOR CHARTS -->
<script>
    Chart.defaults.font.family = "'Poppins', sans-serif";
    Chart.defaults.color = '#888';

    const ctxP = document.getElementById('patientChart').getContext('2d');
    new Chart(ctxP, {
        type: 'line',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{
                label: 'New Patients',
                data: <?= json_encode($chartDataPatients) ?>,
                borderColor: '#3498db', 
                backgroundColor: 'rgba(52, 152, 219, 0.1)', 
                borderWidth: 2,
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#fff',
                pointBorderColor: '#3498db',
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, border: { display: false }, grid: { color: '#f0f0f0' }, ticks: { stepSize: 1 } },
                x: { grid: { display: false }, border: { display: false } }
            }
        }
    });

    const ctxA = document.getElementById('apptChart').getContext('2d');
    new Chart(ctxA, {
        type: 'bar',
        data: {
            labels: <?= json_encode($chartMonths) ?>,
            datasets: [{
                label: 'Appointments',
                data: <?= json_encode($chartDataAppts) ?>,
                backgroundColor: '#9b59b6',
                borderRadius: 4,
                barThickness: 12
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, border: { display: false }, grid: { color: '#f0f0f0' }, ticks: { stepSize: 1 } },
                x: { grid: { display: false }, border: { display: false } }
            }
        }
    });
</script>

</body>
</html>
