<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/db.php';

$newServices = [
    [
        'name' => 'Pediatric Dental Check-up',
        'category' => 'Pedodontics',
        'desc' => 'Comprehensive oral evaluation and growth assessment for infants to teenagers.',
        'price' => 1800
    ],
    [
        'name' => 'Oral Prophylaxis (Child)',
        'category' => 'Pedodontics',
        'desc' => 'Professional teeth cleaning and plaque removal using kid-friendly polishing tools.',
        'price' => 900
    ],
    [
        'name' => 'Topical Fluoride Therapy',
        'category' => 'Pedodontics',
        'desc' => 'Application of protective fluoride varnish to strengthen enamel and prevent cavities.',
        'price' => 1000
    ],
    [
        'name' => 'Pit and Fissure Sealant',
        'category' => 'Pedodontics',
        'desc' => 'Protective coating applied to the deep grooves of molars to seal out food and bacteria.',
        'price' => 1500
    ],
    [
        'name' => 'Composite Filling (Pediatric)',
        'category' => 'Pedodontics',
        'desc' => 'Tooth-colored restoration used to repair small to medium-sized cavities in baby teeth.',
        'price' => 1500
    ],
    [
        'name' => 'Pulpotomy',
        'category' => 'Pedodontics',
        'desc' => 'Specialized nerve treatment to save a severely decayed primary (baby) tooth.',
        'price' => 5000
    ]
];

echo "<h2>Adding Pedodontics Services</h2><ul>";

foreach ($newServices as $svc) {
    $stmt = $conn->prepare("INSERT INTO services (service_name, category, description, price, archived) VALUES (?, ?, ?, ?, 0)");
    $stmt->bind_param("sssd", $svc['name'], $svc['category'], $svc['desc'], $svc['price']);
    if ($stmt->execute()) echo "<li>✅ Added: {$svc['name']}</li>";
    else echo "<li>❌ Failed: {$svc['name']} (" . $stmt->error . ")</li>";
}
echo "</ul><a href='user-services.php'>View Services</a>";
?>