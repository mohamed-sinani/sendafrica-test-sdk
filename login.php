<?php
session_start();
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

$phone    = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($phone) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Phone and password are required.']);
    exit();
}

$stmt = db()->prepare("SELECT id, name, phone, password_hash, phone_verified FROM users WHERE phone = ?");
$stmt->execute([$phone]);
$user = $stmt->fetch();

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'No account found with that phone number.']);
    exit();
}

if (!$user['phone_verified']) {
    echo json_encode(['success' => false, 'message' => 'Phone not verified. Please verify first.']);
    exit();
}

if (!password_verify($password, $user['password_hash'])) {
    echo json_encode(['success' => false, 'message' => 'Incorrect password.']);
    exit();
}

try {
    $otp = client()->auth->sendCustomOtp($phone, 'Your login code: {{code}}', length: 6, expiry: 5);
} catch (\Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to send code: ' . $e->getMessage()]);
    exit();
}

$hash = client()->auth->hash($otp['otp']);
db()->prepare("UPDATE users SET login_otp_hash = ?, login_otp_created_at = NOW() WHERE id = ?")
    ->execute([$hash, $user['id']]);

$_SESSION['login_user_id'] = $user['id'];
$_SESSION['login_phone']   = $phone;

echo json_encode(['success' => true, 'message' => 'Login code sent to your phone.']);
