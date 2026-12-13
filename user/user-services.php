<?php
// User-facing services listing page
require_once __DIR__ . '/../includes/security.php';
require '../db.php';

// fetch all non-archived services

$services = [];
$res = $conn->query("SELECT service_name, description, price, category FROM services WHERE archived = 0 ORDER BY category, service_name");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $services[] = $row;
    }
}

// Group by category
$definedCategories = [
    'General Dentistry', 'Preventive Care', 'Cosmetic Dentistry', 
    'Restorative Dentistry', 'Orthodontics', 'Oral Surgery', 
    'Endodontics', 'Pediatric Dentistry'
];

$servicesByCategory = array_fill_keys($definedCategories, []);

foreach ($services as $svc) {
    $cat = $svc['category'] ?: 'General Dentistry';
    $servicesByCategory[$cat][] = $svc;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Services - E-LisTa Dental</title>
    <link rel="icon" type="image/png" href="../assets/images/elista-logo.png">
    <link rel="stylesheet" href="../assets/css/user-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Service Page Specific Styling */
        :root {
            --primary: #3f9ddb;
            --secondary: #2b4a6f;
            --text-gray: #666;
        }
        .user-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 20px;
            min-height: 60vh;
        }

        /* Hero Section */
        .page-hero {
            border-radius: 20px;
            text-align: center;
            color: white;
            margin-bottom: 50px;
            box-shadow: 0 10px 30px rgba(63, 157, 219, 0.2);
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            padding: 4rem 2rem;
        }
        .page-title { font-size: 2.8rem; font-weight: 700; margin-bottom: 10px; position: relative; z-index: 2; }
        .page-subtitle { font-size: 1.1rem; opacity: 0.95; font-weight: 300; position: relative; z-index: 2; }

        /* Categories */
        .service-category { margin-bottom: 60px; }
        .category-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #eef2f7;
            color: var(--secondary);
            font-size: 1.8rem;
            font-weight: 700;
        }
        .category-count {
            font-size: 0.9rem;
            background: #eef2f7;
            color: var(--text-gray);
            padding: 4px 12px;
            border-radius: 20px;
            font-weight: 500;
            vertical-align: middle;
        }

        /* Grid & Cards */
        .services-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }
        @media (max-width: 992px) {
            .services-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 600px) {
            .services-grid { grid-template-columns: 1fr; }
        }

        .service-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: flex;
            flex-direction: column;
            border: 1px solid rgba(0,0,0,0.05);
            height: 100%;
        }
        .service-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .service-image {
            height: 140px;
            background: #f0f7ff;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            border-bottom: 1px solid #f0f0f0;
            flex-shrink: 0;
            overflow: hidden;
        }
        .service-image i { font-size: 2.2rem !important; }
        .service-content { padding: 12px 15px; flex-grow: 1; display: flex; flex-direction: column; }
        .service-title { 
            font-size: 0.95rem; color: var(--secondary); margin-bottom: 5px; font-weight: 700; line-height: 1.3;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .service-category-badge { 
            display: inline-block; background: #e0f2fe; color: var(--secondary); 
            font-size: 0.65rem; padding: 3px 8px; border-radius: 4px; 
            text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px;
            align-self: flex-start; margin-bottom: 8px;
        }
        .service-desc { 
            color: var(--text-gray); line-height: 1.4; margin-bottom: 10px; flex-grow: 1; font-size: 0.8rem;
            display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;
        }
        .service-price { 
            font-size: 1rem; color: var(--secondary); font-weight: 800; margin-bottom: 10px; display: flex; align-items: baseline; margin-top: auto; 
        }
        .service-price small { font-size: 0.9rem; font-weight: 400; color: #888; margin-right: 2px; }
        .service-book-btn {
            background: var(--primary); color: white; text-align: center; padding: 8px;
            border-radius: 8px; font-weight: 600; text-decoration: none; transition: 0.2s;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            box-shadow: 0 4px 10px rgba(63, 157, 219, 0.3);
            margin: 0 15px 15px 15px; font-size: 0.85rem;
        }
        .service-book-btn:hover { background: #2b8cc9; transform: translateY(-2px); box-shadow: 0 6px 15px rgba(63, 157, 219, 0.4); }
        
        /* Override CTA Section for this page only */
        .cta-section { 
            background: transparent !important; 
            box-shadow: none !important; 
            padding: 1rem !important; 
        }
    </style>
</head>
<body>
    <header class="user-header">
        <img src="../assets/images/elista-logo.png" alt="E-LisTa Logo" class="logo">
        <h1>E-LisTa Dental</h1>
        <nav class="user-nav">
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="user-book.php">Book Appointment</a></li>
                <li><a href="user-services.php" class="active">Services</a></li>
                <li><a href="my-profile.php">Profile</a></li>
                <li><form action="logout.php" method="post" style="display:inline"><?= csrf_field() ?><button type="submit" style="border:0;background:none;color:inherit;font:inherit;cursor:pointer">Logout</button></form></li>
            </ul>
        </nav>
    </header>

    <main class="user-content">
            <div class="page-hero">
                <h1 class="page-title"><i class="fas fa-tooth"></i> Our Services</h1>
                <p class="page-subtitle">Discover comprehensive dental care tailored to your needs</p>
            </div>

            <?php if (empty($services)): ?>
                <div class="empty-state">
                    <i class="fas fa-tools" style="font-size:4rem; color:#ddd;"></i>
                    <h3>No services available</h3>
                    <p>Check back later for our full range of dental treatments.</p>
                </div>
            <?php else: ?>
                <?php foreach ($servicesByCategory as $category => $categoryServices): ?>
                    <?php 
                        // Select a representative image for the category header
                        $catHeaderMap = [
                            'General Dentistry'     => 'Dental Check-up.png',
                            'Preventive Care'       => 'Oral Prophylaxis .png',
                            'Cosmetic Dentistry'    => 'Teeth Whitening.png',
                            'Restorative Dentistry' => 'Dental Crown.png',
                            'Orthodontics'          => 'Braces Installation.png',
                            'Oral Surgery'          => 'Wisdom Tooth.png',
                            'Endodontics'           => 'Root Canal Treatment (Anterior).png',
                            'Pediatric Dentistry'   => 'Pediatric Dental Check-up.png'
                        ];
                        $catImagePath = "../assets/images/" . ($catHeaderMap[$category] ?? 'elista-logo.png');
                    ?>
                    <section class="service-category">
                        <h2 class="category-header">
                            <img src="<?php echo $catImagePath; ?>" alt="" style="width:45px; height:45px; border-radius:50%; object-fit:cover; border: 2px solid var(--primary);" onerror="this.style.display='none';">
                            <?php echo htmlspecialchars($category); ?>
                            <span class="category-count"> (<?php echo count($categoryServices); ?> services)</span>
                        </h2>
                        <div class="services-grid">
                            <?php foreach ($categoryServices as $svc): ?>
                                <?php 
                                    $svcName = $svc['service_name'];
                                    // Attempt to match exact service name to filename
                                    $svcImagePath = "../assets/images/" . $svcName . ".png";

                                    // Handle specific filename variations from your assets
                                    if ($svcName === 'Braces Installation (Metal)') $svcImagePath = "../assets/images/Braces Installation.png";
                                    elseif ($svcName === 'Oral Prophylaxis (Cleaning)') $svcImagePath = "../assets/images/Oral Prophylaxis .png";
                                    elseif ($svcName === 'Smile Makeover Consultation') $svcImagePath = "../assets/images/Smile Makeover.png";
                                    elseif ($svcName === 'Wisdom Tooth Extraction') $svcImagePath = "../assets/images/Wisdom Tooth.png";
                                    elseif ($svcName === 'Pediatric Tooth Extraction') $svcImagePath = "../assets/images/pediatric tooth extraction.png";
                                ?>
                                <div class="service-card">
                                    <div class="service-image">
                                        <img src="<?php echo $svcImagePath; ?>" alt="<?php echo htmlspecialchars($svcName); ?>" style="width:100%; height:100%; object-fit:cover;" onerror="this.src='<?php echo $catImagePath; ?>'; this.onerror=function(){this.src='../assets/images/elista-logo.png'};">
                                    </div>
                                    <div class="service-content">
                                        <h3 class="service-title"><?php echo htmlspecialchars($svc['service_name']); ?></h3>
                                        <span class="service-category-badge"><?php echo htmlspecialchars($svc['category']); ?></span>
                                        <p class="service-desc"><?php echo htmlspecialchars($svc['description'] ?: 'Comprehensive treatment for optimal oral health.'); ?></p>
                                        <?php 
                                            // Dynamic price range estimation
                                            $range = 300;
                                            if ($svc['price'] >= 5000) $range = 2500;
                                            elseif ($svc['price'] >= 2000) $range = 1000;
                                        ?>
                                        <div class="service-price">₱<?php echo number_format($svc['price']); ?> - ₱<?php echo number_format($svc['price'] + $range); ?></div>
                                    </div>
                                    <a href="user-book.php?service=<?php echo urlencode($svc['service_name']); ?>" class="service-book-btn">
                                        <i class="fas fa-calendar-check"></i> Book Now
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            <?php endif; ?>

            <div class="cta-section">
                <a href="index.php" class="cta-button">
                    ← Back to Home
                </a>
            </div>
    </main>

    <!-- Footer -->
    <footer class="site-footer">
        <p>&copy; <?php echo date('Y'); ?> Dr. Joy F. Bernabe Dental Clinic. All rights reserved.</p>
        <p>📍 123 Smile Street, Barangay Happy | 📞 (02) 123-4567 | ✉️ info@elisadental.com</p>
        <p>🕒 Mon–Sat: 8AM–6PM | Closed Sundays</p>
    </footer>

</body>
</html>
