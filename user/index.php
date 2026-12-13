<?php
require_once __DIR__ . '/../includes/security.php';
$username = $_SESSION['username'] ?? 'Guest';

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/appointments.php';
$patientId = owned_patient_id($conn);
$completedVisits = 0;
$latestAppointments = [];
if ($patientId) {
    $profile = $conn->execute_query("SELECT CONCAT_WS(' ', first_name, NULLIF(middle_name, ''), last_name) AS name FROM patients WHERE id = ?", [$patientId])->fetch_assoc();
    $username = trim($profile['name'] ?? '') ?: $username;
    foreach (appointment_records($conn, $patientId) as $visit) {
        if ($visit['state'] === 'done') {
            $completedVisits++;
        } elseif (count($latestAppointments) < 5) {
            $latestAppointments[] = $visit;
        }
    }
}

// Fetch Service Categories
$definedCategories = [
    'General Dentistry', 'Preventive Care', 'Cosmetic Dentistry', 
    'Restorative Dentistry', 'Orthodontics', 'Oral Surgery', 
    'Endodontics', 'Pediatric Dentistry', 'Periodontics'
];

$categoryCounts = array_fill_keys($definedCategories, 0);

$res = $conn->query("SELECT category, COUNT(*) as count FROM services WHERE archived = 0 GROUP BY category");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $categoryCounts[$row['category']] = $row['count'];
    }
}

$categories = [];
foreach ($categoryCounts as $name => $count) {
    $categories[] = ['category' => $name, 'count' => $count];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-LisTa - Dr. Joy F. Bernabe Dental Clinic</title>
    <link rel="icon" type="image/png" href="../assets/images/elista-logo.png">
    <link rel="stylesheet" href="../assets/css/user-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Scroll Reveal Animation */
        .reveal {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.8s ease-out;
        }
        .reveal.active {
            opacity: 1;
            transform: translateY(0);
        }

        .location-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            align-items: center;
            background: white;
            padding: 2.5rem;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.05);
            margin: 3rem auto;
            max-width: 1200px;
        }
        .location-map iframe { width: 100%; border-radius: 15px; height: 350px; }
        .bottom-sections-container {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto 3rem;
        }
        .services-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr); /* 3 columns for 3x3 layout */
            gap: 1.5rem;
        }
        .service-card {
            border: 1px solid #f0f4f8;
            background: #ffffff;
            border-radius: 24px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275) !important;
        }
        .service-card:hover {
            background: #f0f7ff;
            border-color: #3f9ddb;
            transform: translateY(-15px) scale(1.02) !important;
        }

        @media (max-width: 992px) {
            .services-grid { grid-template-columns: repeat(2, 1fr); }
            .location-grid, .bottom-sections-container { grid-template-columns: 1fr; padding: 1rem; }
        }
        @media (max-width: 600px) {
            .services-grid { grid-template-columns: 1fr; }
        }

        /* Hero Slideshow Styles */
        .hero {
            position: relative;
            overflow: hidden;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #2b4a6f; /* Fallback color */
        }
        .hero-slideshow {
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            z-index: 1;
        }
        .hero-slideshow::after {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(43, 74, 111, 0.5); /* Dark overlay for readability */
            z-index: 2;
        }
        .hero-slide {
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background-size: cover;
            background-position: center;
            opacity: 0;
            animation: slideFade 15s infinite;
        }
        .hero-slide:nth-child(2) { animation-delay: 5s; }
        .hero-slide:nth-child(3) { animation-delay: 10s; }

        @keyframes slideFade {
            0% { opacity: 0; transform: scale(1); }
            10% { opacity: 1; }
            33% { opacity: 1; }
            43% { opacity: 0; transform: scale(1.1); }
            100% { opacity: 0; }
        }
        .hero-content { position: relative; z-index: 10; }
        .floating-decor { z-index: 11; }
    </style>
</head>
<body>
    <header class="user-header">
        <img src="../assets/images/elista-logo.png" alt="E-LisTa Logo" class="logo">
        <h1>E-LisTa Dental</h1>
        <nav class="user-nav">
            <ul>
                <li><a href="index.php" class="active">Home</a></li>
                <li><a href="user-book.php">Book Appointment</a></li>
                <li><a href="user-services.php">Services</a></li>
                <li><a href="my-profile.php">Profile</a></li>
                <li><form action="logout.php" method="post" style="display:inline"><?= csrf_field() ?><button type="submit" style="border:0;background:none;color:inherit;font:inherit;cursor:pointer">Logout</button></form></li>
            </ul>
        </nav>
    </header>

    <main>
        <!-- Hero -->
        <section class="hero">
            <!-- Slideshow Background -->
            <div class="hero-slideshow">
                <div class="hero-slide" style="background-image: url('../assets/images/elista-bg-1.jpg');"></div>
                <div class="hero-slide" style="background-image: url('../assets/images/elista-bg-2.jpg');"></div>
                <div class="hero-slide" style="background-image: url('../assets/images/elista-bg-3.jpg');"></div>
            </div>

            <!-- Interactive Floating Decor -->
            <i class="fas fa-sparkles gliding-sparkle"></i>
            <i class="fas fa-tooth floating-decor" style="top: 10%; left: 10%; font-size: 3rem; animation-delay: 0s;"></i>
            <i class="fas fa-star floating-decor" style="bottom: 20%; right: 15%; font-size: 2rem; animation-delay: 2s;"></i>
            <i class="fas fa-shield-alt floating-decor" style="top: 30%; right: 10%; font-size: 2.5rem; animation-delay: 4s;"></i>

            <div class="reveal hero-content" id="heroContent">
                <h2 style="font-size: 3.5rem; line-height: 1.2; color: #fff; margin-top: 0;">Your Smile, <br><span style="color: #48c279;">Our Passion</span></h2>
                <p style="font-size: 1.2rem; max-width: 700px; margin: 1.5rem auto 2.5rem; opacity: 0.9;">
                    Experience expert dental care with a personal touch. We use the latest technology to ensure your comfort and the health of your smile.
                </p>
                <a href="user-book.php" class="cta-button" style="padding: 1.2rem 3.5rem; font-size: 1.2rem;">
                    <i class="fas fa-calendar-check" style="margin-right: 10px;"></i> Book an Appointment
                </a>
            </div>
        </section>

        <?php if ($patientId): ?>
        <section class="user-section">
            <h2>Welcome, <?= htmlspecialchars($username) ?></h2>
            <h3>Your appointments</h3>
            <?php if (!$latestAppointments): ?><p>You have no upcoming appointments or recent requests.</p><?php endif; ?>
            <?php foreach ($latestAppointments as $visit): ?>
                <p><strong><?= htmlspecialchars(ucfirst($visit['state'])) ?></strong> ?
                    <?= htmlspecialchars($visit['appointment_date'] ?: '') ?>
                    <?= htmlspecialchars(substr($visit['appointment_time'] ?: '', 0, 5)) ?> ?
                    <?= htmlspecialchars($visit['dentist_name']) ?></p>
            <?php endforeach; ?>
            <p><a href="my-profile.php">View your profile and completed visits (<?= $completedVisits ?>)</a></p>
        </section>
        <?php endif; ?>

        <!-- Service Categories -->
        <section class="user-section reveal">
            <div style="text-align: center; margin-bottom: 3rem;">
                <h2 style="font-size:2.8rem; color:#2b4a6f; margin-bottom:0.5rem;">Explore Our Services</h2>
                <div style="width: 80px; height: 4px; background: #3f9ddb; margin: 0 auto; border-radius: 2px;"></div>
            </div>
            <div class="services-grid">
                <?php foreach ($categories as $cat): 
                    $catName = htmlspecialchars($cat['category']);
                    
                    // Map categories to the specific representative filenames you provided
                    $categoryImageMap = [
                        'General Dentistry'     => 'Dental Check-up.png',
                        'Preventive Care'       => 'Oral Prophylaxis .png',
                        'Cosmetic Dentistry'    => 'Teeth Whitening.png',
                        'Restorative Dentistry' => 'Dental Crown.png',
                        'Orthodontics'          => 'Braces Installation.png',
                        'Oral Surgery'          => 'Wisdom Tooth.png',
                        'Endodontics'           => 'Root Canal Treatment (Anterior).png',
                        'Pediatric Dentistry'   => 'Pediatric Dental Check-up.png',
                        'Periodontics'          => 'Dental Check-up.png' // Fallback
                    ];
                    
                    $imagePath = "../assets/images/" . ($categoryImageMap[$cat['category']] ?? 'elista-logo.png');
                ?>
                <a href="user-services.php" style="text-decoration:none; color:inherit; display:block;">
                    <div class="service-card" style="text-align:center; padding:30px; height:100%; display:flex; flex-direction:column; align-items:center; justify-content:center; transition:transform 0.3s;">
                        <div style="margin-bottom:20px; width:110px; height:110px; border-radius:50%; overflow:hidden; background:#f0f7ff; display:flex; align-items:center; justify-content:center; border: 4px solid #fff; box-shadow: 0 10px 25px rgba(0,0,0,0.1);">
                            <img src="<?php echo $imagePath; ?>" alt="<?php echo $catName; ?>" style="width:100%; height:100%; object-fit:cover;" onerror="this.src='../assets/images/elista-logo.png';">
                        </div>
                        <h3 style="margin-bottom:10px; color:#2b4a6f; font-size:1.3rem;"><?php echo $catName; ?></h3>
                        <p class="desc" style="margin:0; color:#666;"><?php echo $cat['count']; ?> Services Available</p>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
            <div style="text-align:center; margin-top:2rem;">
                <a href="user-services.php" class="cta-button" style="background:#3f9ddb;">View All Services</a>
            </div>
        </section>

        <!-- Dentists -->
        <section class="user-section reveal">
            <h2 style="text-align:center; font-size:2.8rem; color:#2b4a6f; margin-bottom:3rem;">Meet Our Experts</h2>
            <div class="dentists-grid">
                <div class="dentist-card">
                    <img src="../assets/images/Dr. Cruz.png" alt="Dr. Cruz" class="dentist-photo">
                    <h3>Dr. Cruz</h3>
                    <p class="title">General Dentistry</p>
                </div>
                <div class="dentist-card">
                    <img src="../assets/images/Dr. Reyes.png" alt="Dr. Reyes" class="dentist-photo">
                    <h3>Dr. Reyes</h3>
                    <p class="title">Orthodontics</p>
                </div>
                <div class="dentist-card">
                    <img src="../assets/images/Dr. Mariel Quinez.png" alt="Dr. Mariel Quinez" class="dentist-photo">
                    <h3>Dr. Mariel Quinez</h3>
                    <p class="title">Pediatric Dentistry</p>
                </div>
            </div>
        </section>

        <!-- Clinic Location & Explanation -->
        <section class="user-section reveal">
            <div class="location-grid">
                <div class="location-text">
                    <h2 style="color:#2b4a6f; font-size:2rem; margin-bottom:1rem;">Visit Our Clinic</h2>
                    <p style="font-size:1.1rem; color:#666; line-height:1.6;">
                        Dr. Joy F. Bernabe Dental Clinic is dedicated to providing high-quality dental care in a comfortable and welcoming environment. 
                        Located conveniently in the heart of town, our facility is equipped with modern technology to handle everything from routine check-ups to complex procedures. 
                        We invite you to experience personalized dental services tailored to your needs.
                    </p>
                    <p style="margin-top:1.5rem; color:#2b4a6f; font-weight:600;">
                        <i class="fas fa-map-marker-alt" style="color:#3f9ddb;"></i> 123 Smile Street, Barangay Happy, City Center
                    </p>
                </div>
                <div class="location-map">
                    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3860.68604364629!2d121.16710341138115!3d14.616952376615744!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3397b8d3223e4397%3A0x87a4c107ed1191dd!2sDr.%20Joy%20F.%20Bernabe%20Dental%20Clinic!5e0!3m2!1sen!2sph!4v1775097508751!5m2!1sen!2sph" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
            </div>
        </section>

        <div class="bottom-sections-container reveal">
            <!-- Testimonials Side -->
            <section class="testimonials" style="background:white; padding:2rem; border-radius:20px; box-shadow:0 10px 40px rgba(0,0,0,0.05);">
                <h2 style="text-align:center; font-size:1.8rem; color:#2b4a6f; margin-bottom:1.5rem;">What Our Patients Say</h2>
                <div class="testimonial-grid" style="grid-template-columns: 1fr; gap: 1rem;">
                    <?php
                    $res = $conn->query("SELECT r.comment, CONCAT(u.first_name, ' ', u.last_name) as author 
                                         FROM reviews r 
                                         JOIN users u ON r.user_id = u.id 
                                         WHERE r.approved = 1 
                                         ORDER BY r.created_at DESC LIMIT 2");
                    
                    if ($res && $res->num_rows > 0):
                        while ($t = $res->fetch_assoc()):
                    ?>
                    <div class="testimonial" style="margin-bottom:10px; padding:15px; border-left:4px solid #3f9ddb;">
                        <p style="font-size:0.95rem;">"<?php echo htmlspecialchars($t['comment']); ?>"</p>
                        <div class="testimonial-author" style="font-weight:700; color:#3f9ddb; margin-top:5px;">- <?php echo htmlspecialchars($t['author']); ?></div>
                    </div>
                    <?php endwhile; 
                    else: ?>
                        <p style="text-align:center; color:#94a3b8; padding: 20px;">No patient reviews yet.</p>
                    <?php endif; ?>
                </div>
            </section>

            <!-- CTA Section Side -->
            <section style="text-align:center; padding:2rem; background:#3f9ddb; border-radius:20px; box-shadow:0 10px 40px rgba(0,0,0,0.1); color:white; display:flex; flex-direction:column; justify-content:center; align-items:center;">
                <h2 style="color:white; font-size:1.8rem; margin-bottom:1rem;">Ready for Your Best Smile?</h2>
                <p style="font-size:1rem; opacity:0.9; margin-bottom:2rem;">Book your appointment today and discover personalized dental care.</p>
                <a href="user-book.php" class="cta-button" style="background:white; color:#3f9ddb; font-size:1.1rem; padding:1rem 2rem; width:80%;">Schedule Now</a>
            </section>
        </div>
    </main>

    <!-- Footer -->
    <footer class="site-footer">
        <p>&copy; <?php echo date('Y'); ?> Dr. Joy F. Bernabe Dental Clinic. All rights reserved.</p>
        <p>📍 123 Smile Street, Barangay Happy | 📞 (02) 123-4567 | ✉️ info@elisadental.com</p>
        <div class="footer-links">
            <a href="../terms.php">Terms & Conditions</a> | <a href="../privacy.php">Privacy Policy</a>
        </div>
        <p>🕒 Mon–Sat: 8AM–6PM | Closed Sundays</p>
    </footer>
</body>
<script>
    // 0. Mouse Parallax Effect for Hero
    document.addEventListener('mousemove', (e) => {
        const moveX = (e.clientX - window.innerWidth / 2) * 0.01;
        const moveY = (e.clientY - window.innerHeight / 2) * 0.01;
        
        document.querySelectorAll('.floating-decor').forEach(icon => {
            icon.style.marginRight = moveX + 'px';
            icon.style.marginTop = moveY + 'px';
        });
    });

    // 1. Scroll Reveal Logic
    const observerOptions = { threshold: 0.1 };
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('active');
            }
        });
    }, observerOptions);

    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

</script>
</html>