# SendAfrica SMS Authentication System

**Want the fully working sample code?** Grab it here: https://github.com/mohamed-sinani/sendafrica-test-sdk

**SendAfrica PHP SDK:** https://github.com/SendAfrica/sendafrica-php-sdk

Phone-based authentication using the SendAfrica PHP SDK. Supports registration, login, and password reset — all verified via SMS OTP.

---

## Full Working Sample Code

### config.php

```php
<?php
require_once __DIR__ . '/vendor/autoload.php';

$config = [
    'sendafrica_api_key' => 'YOUR_API_KEY',
    'db_host' => 'localhost',
    'db_name' => 'sendafrica_test',
    'db_user' => 'root',
    'db_pass' => '',
];

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        global $config;
        $pdo = new PDO(
            "mysql:host={$config['db_host']};dbname={$config['db_name']}",
            $config['db_user'],
            $config['db_pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }
    return $pdo;
}

function client(): \SendAfrica\Client {
    static $client = null;
    if ($client === null) {
        global $config;
        $client = new \SendAfrica\Client($config['sendafrica_api_key']);
    }
    return $client;
}
```

### register.php

```php
<?php
session_start();
require_once __DIR__ . '/config.php';
header('Content-Type: application/json');

$name     = trim($_POST['name'] ?? '');
$phone    = trim($_POST['phone'] ?? '');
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
```

### verify.php

```php
<?php
session_start();
require_once __DIR__ . '/config.php';
header('Content-Type: application/json');

$phone = $_SESSION['pending_phone'] ?? '';
$code  = trim($_POST['code'] ?? '');

if (empty($phone)) {
    echo json_encode(['success' => false, 'message' => 'No pending registration. Please register first.']);
    exit();
}

if (empty($code)) {
    echo json_encode(['success' => false, 'message' => 'Please enter the verification code.']);
    exit();
}

$stmt = db()->prepare("SELECT id, reg_otp_hash, reg_otp_created_at FROM users WHERE phone = ?");
$stmt->execute([$phone]);
$user = $stmt->fetch();

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'User not found.']);
    exit();
}

$result = client()->auth->verifyWithExpiry($code, $user['reg_otp_hash'], $user['reg_otp_created_at'], expiryMinutes: 10);

if ($result['valid']) {
    db()->prepare("UPDATE users SET phone_verified = 1, reg_otp_hash = NULL, reg_otp_created_at = NULL WHERE id = ?")
        ->execute([$user['id']]);

    unset($_SESSION['pending_phone']);
    echo json_encode(['success' => true, 'message' => 'Phone verified! You can now log in.']);
} else {
    echo json_encode(['success' => false, 'message' => $result['message']]);
}
```

### login.php

```php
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
```

### login-verify.php

```php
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

    $_SESSION['user_id']   = $loggedUser['id'];
    $_SESSION['user_name'] = $loggedUser['name'];

    unset($_SESSION['login_user_id'], $_SESSION['login_phone']);

    echo json_encode(['success' => true, 'message' => 'Welcome back, ' . $loggedUser['name'] . '!', 'redirect' => 'dashboard.php']);
} else {
    echo json_encode(['success' => false, 'message' => $result['message']]);
}
```

### forgot-password.php

```php
<?php
session_start();
require_once __DIR__ . '/config.php';
header('Content-Type: application/json');

$phone = trim($_POST['phone'] ?? '');

if (empty($phone)) {
    echo json_encode(['success' => false, 'message' => 'Phone number is required.']);
    exit();
}

$stmt = db()->prepare("SELECT id, phone_verified FROM users WHERE phone = ?");
$stmt->execute([$phone]);
$user = $stmt->fetch();

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'No account found with that phone number.']);
    exit();
}

if (!$user['phone_verified']) {
    echo json_encode(['success' => false, 'message' => 'Phone not verified. Please register first.']);
    exit();
}

try {
    $otp = client()->auth->sendCustomOtp($phone, 'Your reset code: {{code}}', length: 6, expiry: 10);
} catch (\Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to send code: ' . $e->getMessage()]);
    exit();
}

$hash = client()->auth->hash($otp['otp']);
db()->prepare("UPDATE users SET login_otp_hash = ?, login_otp_created_at = NOW() WHERE id = ?")
    ->execute([$hash, $user['id']]);

$_SESSION['reset_user_id'] = $user['id'];

echo json_encode(['success' => true, 'message' => 'Password reset code sent to your phone.']);
```

### reset-password.php

```php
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
```

---

## How It Works

This system uses **two-factor authentication**. Every action (register, login, reset password) requires a 6-digit code sent to the user's phone via SMS.

```
User enters phone → System sends OTP via SMS → User enters code → System verifies → Access granted
```

**Key security points:**
- OTPs are never stored in plain text — only bcrypt hashes are saved in the database
- OTPs expire after 5-10 minutes
- Passwords are hashed with `password_hash()`
- All API errors are caught and returned as JSON

---

## Step 1 — Get a SendAfrica Account

1. Sign up at [sendafrica.online](https://sendafrica.online)
2. Go to **Settings > API Keys** in your dashboard
3. Create an API key and copy it

---

## Step 2 — Install Dependencies

```bash
cd your-project-folder
composer require sendafrica/php-sdk
```

This creates the `vendor/` folder with the SDK autoloader.

---

## Step 3 — Create the Database

Run this SQL in MySQL (or phpMyAdmin):

```sql
CREATE DATABASE IF NOT EXISTS sendafrica_test;
USE sendafrica_test;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    phone VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    phone_verified TINYINT(1) DEFAULT 0,
    reg_otp_hash VARCHAR(255),
    reg_otp_created_at DATETIME,
    login_otp_hash VARCHAR(255),
    login_otp_created_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
```

---

## Step 4 — Configure Your API Key

Open `config.php` and replace the placeholder with your real API key:

```php
'sendafrica_api_key' => 'paste your api key here',
```

Also update database credentials if needed:

```php
'db_host' => 'localhost',
'db_name' => 'sendafrica_test',
'db_user' => 'root',
'db_pass' => '',
```

---

## Step 5 — File Structure

```
sendafrica-test/
├── config.php              # Database + SendAfrica connection
├── register.php            # Backend: sends registration OTP
├── verify.php              # Backend: verifies registration OTP
├── login.php               # Backend: checks password, sends login OTP
├── login-verify.php        # Backend: verifies login OTP, starts session
├── forgot-password.php     # Backend: sends password reset OTP
├── reset-password.php      # Backend: verifies OTP, updates password
├── dashboard.php           # Logged-in landing page
├── logout.php              # Destroys session
├── index.html              # Registration form
├── verify.html             # Registration OTP input form
├── login.html              # Login form (phone + password)
├── login-verify.html       # Login OTP input form
├── forgot-password.html    # Phone number input for reset
├── reset-password.html     # Reset code + new password form
├── test.php                # Standalone SMS test script
├── database.sql            # Database schema
└── vendor/                 # SDK (auto-installed by Composer)
```

---

## Step 6 — How Each Flow Works

### Registration Flow

```
index.html → register.php → verify.html → verify.php → login.html
```

1. User fills in name, phone, and password on `index.html`
2. `register.php` checks if phone is already registered
3. Sends a 6-digit OTP via SendAfrica API: `client()->auth->sendCustomOtp()`
4. Hashes the OTP and stores it in the database along with user details
5. User enters the code on `verify.html`
6. `verify.php` verifies the code against the hash using `client()->auth->verifyWithExpiry()`
7. If valid, marks `phone_verified = 1` and clears the OTP from the database
8. User is redirected to login

### Login Flow

```
login.html → login.php → login-verify.html → login-verify.php → dashboard.php
```

1. User enters phone and password on `login.html`
2. `login.php` verifies the password with `password_verify()`
3. If correct, sends a login OTP via SendAfrica API
4. Hashes the OTP and stores it in the database
5. User enters the code on `login-verify.html`
6. `login-verify.php` verifies the code and creates a PHP session
7. User is redirected to `dashboard.php`

### Password Reset Flow

```
forgot-password.html → forgot-password.php → reset-password.html → reset-password.php → login.html
```

1. User enters phone number on `forgot-password.html`
2. `forgot-password.php` checks if user exists and phone is verified
3. Sends a reset OTP via SendAfrica API
4. Hashes the OTP and stores it in the database
5. User enters the code and new password on `reset-password.html`
6. `reset-password.php` verifies the OTP and updates the password
7. User is redirected to login

---

## Step 7 — OTP Verification Process

When verifying any OTP, the system does:

1. **Expiry check** — Is the OTP still within the valid time window? (5-10 minutes)
2. **Hash comparison** — Does the entered code match the stored bcrypt hash?

```php
// This is how verification works internally
$client->auth->verifyWithExpiry($enteredCode, $storedHash, $createdAt, expiryMinutes: 10);
```

- If expired: returns `"OTP has expired. Please request a new code."`
- If wrong: returns `"Invalid code. Please try again."`
- If valid: returns `true`

---

## Step 8 — Testing

### Test SMS Sending

Edit `test.php` with your phone number and API key, then run:

```bash
php test.php
```

This sends a test SMS directly without the auth flow.

### Test the Full Flow

1. Open `index.html` in your browser (e.g., `http://localhost/sendafrica-test/`)
2. Register with a real phone number
3. Check your phone for the SMS code
4. Enter it on the verification page
5. Log in with your credentials

---

## Step 9 — API Endpoints Reference

All backend files return JSON responses.

| Endpoint | Method | Input | Purpose |
|----------|--------|-------|---------|
| `register.php` | POST | `name`, `phone`, `password` | Create account, send OTP |
| `verify.php` | POST | `code` | Verify registration OTP |
| `login.php` | POST | `phone`, `password` | Validate credentials, send OTP |
| `login-verify.php` | POST | `code` | Verify login OTP, start session |
| `forgot-password.php` | POST | `phone` | Send password reset OTP |
| `reset-password.php` | POST | `code`, `new_password` | Verify OTP, update password |

### Response Format

```json
// Success
{"success": true, "message": "Code sent to your phone."}

// Failure
{"success": false, "message": "Incorrect password."}
```

---

## Requirements

- PHP 7.4+
- MySQL 5.7+ or MariaDB 10.3+
- Composer
- cURL extension enabled (`php -m | grep curl`)
- SendAfrica account with credits

---

**Want the fully working sample code?** Grab it here: https://github.com/mohamed-sinani/sendafrica-test-sdk
