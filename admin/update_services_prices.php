<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../db.php';

if (($argv[1] ?? '') !== '--apply') { exit("Pass --apply to update service prices.\n"); }
echo "<h2>Services Price Update</h2>";

$results = $conn->query("UPDATE services SET price = ROUND(price * 1.5, 0) WHERE archived = 0;");
if ($results) {
    echo "<p style='color:green; font-size:18px;'>✅ Updated " . $conn->affected_rows . " services prices ×1.5.</p>";
} else {
    echo "<p style='color:red;'>❌ Update failed.</p>";
}

echo "<h3>Current Prices:</h3>";
$res = $conn->query("SELECT service_id, service_name, ROUND(price, 0) as price FROM services WHERE archived=0 ORDER BY price ASC");
if ($res) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Service</th><th>Price</th></tr>";
    while ($row = $res->fetch_assoc()) {
        echo "<tr><td>{$row['service_id']}</td><td>" . htmlspecialchars($row['service_name']) . "</td><td>₱" . number_format($row['price']) . "</td></tr>";
    }
    echo "</table>";
} else {
    echo "Query failed.";
}

echo "<br><a href='services.php'>Back to Services Admin</a>";
?>

