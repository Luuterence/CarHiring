<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: bookingform.php');
    exit;
}

function e($value) { return htmlspecialchars(trim((string)$value), ENT_QUOTES, 'UTF-8'); }

$full_name = e($_POST['full-name'] ?? '');
$email = e($_POST['email'] ?? '');
$phone = e($_POST['phone'] ?? '');
$vehicle_map = [
    'toyota-corolla' => 'Toyota Corolla',
    'ford-ranger' => 'Ford Ranger',
    'vw-polo' => 'Volkswagen Polo',
    'bmw-x5' => 'BMW X5',
    'mercedes-sclass' => 'Mercedes S-Class'
];
$payment_map = [
    'bank-transfer' => 'Bank Transfer',
    'credit-card' => 'Credit Card',
    'cash-on-delivery' => 'Cash on Delivery'
];
$vehicle = $vehicle_map[$_POST['vehicle'] ?? ''] ?? '';
$pickup_date = e($_POST['pickup-date'] ?? '');
$return_date = e($_POST['return-date'] ?? '');
$additional_requests = e($_POST['additional-requests'] ?? '');
$payment_method = $payment_map[$_POST['payment-method'] ?? ''] ?? '';

$db = new SQLite3(__DIR__ . '/car_hiring.db');
$db->exec('CREATE TABLE IF NOT EXISTS bookings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    email TEXT NOT NULL,
    phone TEXT NOT NULL,
    vehicle TEXT NOT NULL,
    pickup_date TEXT NOT NULL,
    return_date TEXT NOT NULL,
    additional_requests TEXT,
    payment_method TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)');

$stmt = $db->prepare('INSERT INTO bookings (full_name, email, phone, vehicle, pickup_date, return_date, additional_requests, payment_method) VALUES (:full_name,:email,:phone,:vehicle,:pickup_date,:return_date,:additional_requests,:payment_method)');
$stmt->bindValue(':full_name', $full_name, SQLITE3_TEXT);
$stmt->bindValue(':email', $email, SQLITE3_TEXT);
$stmt->bindValue(':phone', $phone, SQLITE3_TEXT);
$stmt->bindValue(':vehicle', $vehicle, SQLITE3_TEXT);
$stmt->bindValue(':pickup_date', $pickup_date, SQLITE3_TEXT);
$stmt->bindValue(':return_date', $return_date, SQLITE3_TEXT);
$stmt->bindValue(':additional_requests', $additional_requests, SQLITE3_TEXT);
$stmt->bindValue(':payment_method', $payment_method, SQLITE3_TEXT);
$ok = $stmt->execute();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Booking Result</title></head>
<body>
    <h1><?php echo $ok ? 'Booking submitted successfully!' : 'Failed to submit booking.'; ?></h1>
    <p><a href="bookingform.php">Back to booking form</a></p>
</body>
</html>