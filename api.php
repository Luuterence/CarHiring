<?php
header('Content-Type: application/json');

function get_db() {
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
    $db->exec('CREATE TABLE IF NOT EXISTS contact_inquiries (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL,
        subject TEXT NOT NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )');
    return $db;
}

function json_response($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function get_json_input() {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function is_valid_phone($phone) {
    return preg_match('/^\+?\d{10,12}$/', $phone) === 1;
}

function is_valid_date($date) {
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt && $dt->format('Y-m-d') === $date;
}

function send_confirmation_email($to, $subject, $body) {
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type:text/plain;charset=UTF-8\r\n";
    $headers .= "From: your_email@example.com\r\n";
    return @mail($to, $subject, $body, $headers);
}

$db = get_db();
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
$endpoint = basename($path);

if ($endpoint === 'vehicles' && $method === 'GET') {
    json_response([
        ['name' => 'Toyota Corolla', 'price' => 'R500/day'],
        ['name' => 'Ford Ranger', 'price' => 'R750/day'],
        ['name' => 'Volkswagen Polo', 'price' => 'R450/day'],
        ['name' => 'BMW X5', 'price' => 'R1200/day'],
        ['name' => 'Mercedes S-Class', 'price' => 'R1500/day']
    ]);
}

if ($endpoint === 'bookings' && $method === 'POST') {
    $data = get_json_input();
    $full_name = trim($data['full_name'] ?? '');
    $email = trim($data['email'] ?? '');
    $phone = trim($data['phone'] ?? '');
    $vehicle = trim($data['vehicle'] ?? '');
    $pickup_date = trim($data['pickup_date'] ?? '');
    $return_date = trim($data['return_date'] ?? '');
    $additional_requests = trim($data['additional_requests'] ?? '');
    $payment_method = trim($data['payment_method'] ?? '');

    if (!$full_name || !$email || !$phone || !$vehicle || !$pickup_date || !$return_date || !$payment_method) {
        json_response(['error' => 'All required fields must be filled'], 400);
    }
    if (!is_valid_email($email)) {
        json_response(['error' => 'Invalid email format'], 400);
    }
    if (!is_valid_phone($phone)) {
        json_response(['error' => 'Invalid phone number format'], 400);
    }
    if (!is_valid_date($pickup_date) || !is_valid_date($return_date)) {
        json_response(['error' => 'Invalid date format'], 400);
    }
    if (strtotime($pickup_date) >= strtotime($return_date)) {
        json_response(['error' => 'Return date must be after pickup date'], 400);
    }

    $valid_vehicles = ['Toyota Corolla', 'Ford Ranger', 'Volkswagen Polo', 'BMW X5', 'Mercedes S-Class'];
    $valid_payments = ['Bank Transfer', 'Credit Card', 'Cash on Delivery'];
    if (!in_array($vehicle, $valid_vehicles, true)) {
        json_response(['error' => 'Invalid vehicle selection'], 400);
    }
    if (!in_array($payment_method, $valid_payments, true)) {
        json_response(['error' => 'Invalid payment method'], 400);
    }

    $stmt = $db->prepare('INSERT INTO bookings (full_name, email, phone, vehicle, pickup_date, return_date, additional_requests, payment_method) VALUES (:full_name, :email, :phone, :vehicle, :pickup_date, :return_date, :additional_requests, :payment_method)');
    $stmt->bindValue(':full_name', $full_name, SQLITE3_TEXT);
    $stmt->bindValue(':email', $email, SQLITE3_TEXT);
    $stmt->bindValue(':phone', $phone, SQLITE3_TEXT);
    $stmt->bindValue(':vehicle', $vehicle, SQLITE3_TEXT);
    $stmt->bindValue(':pickup_date', $pickup_date, SQLITE3_TEXT);
    $stmt->bindValue(':return_date', $return_date, SQLITE3_TEXT);
    $stmt->bindValue(':additional_requests', $additional_requests, SQLITE3_TEXT);
    $stmt->bindValue(':payment_method', $payment_method, SQLITE3_TEXT);
    $result = $stmt->execute();

    if (!$result) {
        json_response(['error' => 'Database error: ' . $db->lastErrorMsg()], 500);
    }

    $email_body = "Booking Confirmation\nName: {$full_name}\nVehicle: {$vehicle}\nPickup Date: {$pickup_date}\nReturn Date: {$return_date}\nPayment Method: {$payment_method}\nThank you for choosing LTD Car Hiring Services!";
    send_confirmation_email($email, 'Booking Confirmation', $email_body);
    json_response(['message' => 'Booking created successfully'], 201);
}

if ($endpoint === 'contact' && $method === 'POST') {
    $data = get_json_input();
    $name = trim($data['name'] ?? '');
    $email = trim($data['email'] ?? '');
    $subject = trim($data['subject'] ?? '');
    $message = trim($data['message'] ?? '');

    if (!$name || !$email || !$subject || !$message) {
        json_response(['error' => 'All fields are required'], 400);
    }
    if (!is_valid_email($email)) {
        json_response(['error' => 'Invalid email format'], 400);
    }

    $stmt = $db->prepare('INSERT INTO contact_inquiries (name, email, subject, message) VALUES (:name, :email, :subject, :message)');
    $stmt->bindValue(':name', $name, SQLITE3_TEXT);
    $stmt->bindValue(':email', $email, SQLITE3_TEXT);
    $stmt->bindValue(':subject', $subject, SQLITE3_TEXT);
    $stmt->bindValue(':message', $message, SQLITE3_TEXT);
    $result = $stmt->execute();

    if (!$result) {
        json_response(['error' => 'Database error: ' . $db->lastErrorMsg()], 500);
    }

    $email_body = "Thank you for contacting LTD Car Hiring Services!\nName: {$name}\nSubject: {$subject}\nMessage: {$message}\nWe'll get back to you soon.";
    send_confirmation_email($email, 'Contact Form Submission', $email_body);
    json_response(['message' => 'Contact form submitted successfully'], 201);
}

json_response(['error' => 'Endpoint not found'], 404);
?>