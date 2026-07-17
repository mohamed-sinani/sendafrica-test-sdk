<?php
session_start();
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

$userId = $_SESSION['login_user_id'] ?? null;
$phone  = $_SESSION['login_phone'] ?? '';
$code   = trim($_POST['code'] ?? '');

if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'No pending login. Please login first.']);
    exit();
}

if (empty($code)) {
    echo json_encode(['success' => false, 'message' => 'Please enter the login code.']);
    exit();
}

$stmt = db()->prepare("SELECT login_otp_hash, login_otp_created_at FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user || !$user['login_otp_hash']) {
    echo json_encode(['success' => false, 'message' => 'No pending OTP. Please request a new code.']);
    exit();
}

$result = client()->auth->verifyWithExpiry($code, $user['login_otp_hash'], $user['login_otp_created_at'], expiryMinutes: 5);

if ($result['valid']) {
    db()->prepare("UPDATE users SET login_otp_hash = NULL, login_otp_created_at = NULL WHERE id = ?")
        ->execute([$userId]);

    $stmt = db()->prepare("SELECT id, name, phone FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $loggedUser = $stmt->fetch();

    $_SESSION['user_id'] = $loggedUser['id'];
    $_SESSION['user_name'] = $loggedUser['name'];

    unset($_SESSION['login_user_id'], $_SESSION['login_phone']);

    echo json_encode(['success' => true, 'message' => 'Welcome back, ' . $loggedUser['name'] . '!', 'redirect' => 'dashboard.php']);
} else {
    echo json_encode(['success' => false, 'message' => $result['message']]);
}
