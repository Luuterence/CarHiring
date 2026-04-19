<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: contactus.php');
    exit;
}

function e($value) { return htmlspecialchars(trim((string)$value), ENT_QUOTES, 'UTF-8'); }
$name = e($_POST['name'] ?? '');
$email = e($_POST['email'] ?? '');
$subject = e($_POST['subject'] ?? '');
$message = e($_POST['message'] ?? '');

$db = new SQLite3(__DIR__ . '/car_hiring.db');
$db->exec('CREATE TABLE IF NOT EXISTS contact_inquiries (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL,
    subject TEXT NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)');

$stmt = $db->prepare('INSERT INTO contact_inquiries (name, email, subject, message) VALUES (:name,:email,:subject,:message)');
$stmt->bindValue(':name', $name, SQLITE3_TEXT);
$stmt->bindValue(':email', $email, SQLITE3_TEXT);
$stmt->bindValue(':subject', $subject, SQLITE3_TEXT);
$stmt->bindValue(':message', $message, SQLITE3_TEXT);
$ok = $stmt->execute();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Contact Result</title></head>
<body>
    <h1><?php echo $ok ? 'Contact form submitted successfully!' : 'Failed to submit contact form.'; ?></h1>
    <p><a href="contactus.php">Back to contact page</a></p>
</body>
</html>