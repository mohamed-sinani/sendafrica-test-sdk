<?php
session_start();
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

$name  = trim($_POST['name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($name) || empty($phone) || strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'All fields required. Password min 6 characters.']);
    exit();
}

$exists = db()->prepare("SELECT id FROM users WHERE phone = ?");
$exists->execute([$phone]);
if ($exists->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Phone number already registered.']);
    exit();
}

try {
    $otp = client()->auth->sendCustomOtp($phone, 'Your code: {{code}}', length: 6, expiry: 10);
} catch (\Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to send code: ' . $e->getMessage()]);
    exit();
}

$hash = client()->auth->hash($otp['otp']);
db()->prepare("INSERT INTO users (phone, name, password_hash, reg_otp_hash, reg_otp_created_at) VALUES (?, ?, ?, ?, NOW())")
    ->execute([$phone, $name, password_hash($password, PASSWORD_DEFAULT), $hash]);

$_SESSION['pending_phone'] = $phone;

echo json_encode(['success' => true, 'message' => 'Code sent to your phone.']);
