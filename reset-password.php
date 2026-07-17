<?php
session_start();
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

$userId      = $_SESSION['reset_user_id'] ?? null;
$code        = trim($_POST['code'] ?? '');
$newPassword = $_POST['new_password'] ?? '';

if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'No pending reset. Please start from forgot password.']);
    exit();
}

if (empty($code) || strlen($newPassword) < 6) {
    echo json_encode(['success' => false, 'message' => 'Code and new password (min 6 chars) are required.']);
    exit();
}

$stmt = db()->prepare("SELECT login_otp_hash, login_otp_created_at FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user || !$user['login_otp_hash']) {
    echo json_encode(['success' => false, 'message' => 'No pending OTP. Please request a new code.']);
    exit();
}

$result = client()->auth->verifyWithExpiry($code, $user['login_otp_hash'], $user['login_otp_created_at'], expiryMinutes: 10);

if ($result['valid']) {
    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    db()->prepare("UPDATE users SET password_hash = ?, login_otp_hash = NULL, login_otp_created_at = NULL WHERE id = ?")
        ->execute([$newHash, $userId]);

    unset($_SESSION['reset_user_id']);
    echo json_encode(['success' => true, 'message' => 'Password updated! You can now log in.']);
} else {
    echo json_encode(['success' => false, 'message' => $result['message']]);
}
