# SendAfrica SMS Authentication System

**Want the fully working sample code?** Grab it here: https://github.com/mohamed-sinani/sendafrica-test-sdk

Phone-based authentication using the [SendAfrica PHP SDK](https://github.com/mohamed-sinani/sendafrica-test-sdk). Supports registration, login, and password reset — all verified via SMS OTP.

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
