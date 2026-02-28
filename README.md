# 🎓 SchoolERP — QR Attendance Management System

A complete, production-ready School ERP system with QR-based attendance tracking, role-based dashboards, and real-time analytics.

---

## 📁 Project Structure

```
school-erp/
├── backend/                    # PHP REST API
│   ├── api/
│   │   ├── login.php
│   │   ├── registerUser.php
│   │   ├── forgotPassword.php
│   │   ├── verifyOTP.php
│   │   ├── resetPassword.php
│   │   ├── changePassword.php
│   │   ├── addClass.php
│   │   ├── addStudent.php
│   │   ├── generateQR.php
│   │   ├── scanAttendance.php
│   │   ├── getAttendance.php
│   │   ├── getDashboardData.php
│   │   └── getMonthlyReport.php
│   ├── config/
│   │   └── database.php        # DB connection + constants
│   ├── middleware/
│   │   └── cors.php            # CORS headers + helpers
│   ├── utils/
│   │   └── auth.php            # JWT + password helpers
│   ├── cron/
│   │   └── markAbsent.php      # Auto-mark absent after class
│   ├── .htaccess               # Security rules
│   └── database.sql            # Full schema + seed data
│
└── frontend/                   # React + Vite
    ├── src/
    │   ├── api/index.js        # Axios API calls
    │   ├── context/AuthContext.jsx
    │   ├── components/
    │   │   └── common/
    │   │       ├── Sidebar.jsx
    │   │       └── DashboardLayout.jsx
    │   ├── pages/
    │   │   ├── LoginPage.jsx
    │   │   ├── ForgotPassword.jsx
    │   │   ├── ChangePassword.jsx
    │   │   ├── AdminDashboard.jsx
    │   │   ├── TeacherDashboard.jsx
    │   │   ├── StudentDashboard.jsx
    │   │   ├── ParentDashboard.jsx
    │   │   ├── QRScannerPage.jsx
    │   │   ├── AttendanceHistory.jsx
    │   │   └── MonthlyGraphPage.jsx
    │   ├── styles/main.scss
    │   ├── App.jsx
    │   └── main.jsx
    ├── index.html
    ├── vite.config.js
    └── package.json
```

---

## 🚀 Setup Instructions

### Prerequisites

- **PHP** 8.0+ with PDO, PDO_MySQL extensions
- **MySQL** 5.7+ or MariaDB 10.3+
- **Node.js** 18+ and npm
- **Apache** with mod_rewrite enabled (or Nginx)

---

### Step 1 — Database Setup

```sql
-- Open MySQL and run:
mysql -u root -p < backend/database.sql
```

Or open phpMyAdmin → Import → select `backend/database.sql`

**Default Admin Account:**
- Email: `admin@school.com`
- Password: `Admin@123`

---

### Step 2 — Backend (PHP) Setup

1. Copy the `backend/` folder to your web server:
   - XAMPP: `C:/xampp/htdocs/school-erp/backend/`
   - Ubuntu: `/var/www/html/school-erp/backend/`

2. Edit `backend/config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'school_erp');
define('DB_USER', 'root');      // ← your DB username
define('DB_PASS', '');          // ← your DB password

// IMPORTANT: Change this in production!
define('JWT_SECRET', 'your-super-secret-64-char-string-here-change-this-now');
```

3. Verify PHP extensions are enabled (php.ini):
```ini
extension=pdo_mysql
extension=openssl
```

4. Test the API:
```bash
curl http://localhost/school-erp/backend/api/login.php \
  -X POST \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@school.com","password":"Admin@123"}'
```

---

### Step 3 — Frontend (React Vite) Setup

```bash
cd frontend

# Copy env file
cp .env.example .env

# Edit .env if backend is not at localhost
# VITE_API_URL=http://localhost/school-erp/backend

# Install dependencies
npm install

# Start dev server
npm run dev
```

App runs at: **http://localhost:5173**

---

### Step 4 — Production Build

```bash
cd frontend
npm run build
# Output in frontend/dist/
# Deploy dist/ to your web server's public folder
```

---

### Step 5 — Cron Job (Auto-mark Absent)

Add this to crontab (`crontab -e`):

```
*/15 * * * * php /var/www/html/school-erp/backend/cron/markAbsent.php >> /var/log/school_erp.log 2>&1
```

---

## 🔐 Default Password System

For Students and Teachers, passwords are auto-generated:

```
Password = first 4 letters of name (lowercase) + DDMM of DOB
```

Examples:
- `Rohan Kumar` born 15-08-2010 → `roha1508`
- `Anjali Sharma` born 02-12-1990 → `anja0212`

Users are forced to change this on first login.

---

## 👥 User Roles & Access

| Feature              | Admin | Teacher | Student | Parent |
|----------------------|-------|---------|---------|--------|
| Manage Users         | ✅    | ❌      | ❌      | ❌     |
| Create Classes       | ✅    | ✅      | ❌      | ❌     |
| QR Scanner           | ❌    | ✅      | ❌      | ❌     |
| View My QR Code      | ❌    | ❌      | ✅      | ❌     |
| View Own Attendance  | ❌    | ❌      | ✅      | ❌     |
| View Child Attendance| ❌    | ❌      | ❌      | ✅     |
| Analytics Dashboard  | ✅    | ✅      | ✅      | ✅     |
| Monthly Reports      | ✅    | ✅      | ✅      | ✅     |

---

## 🔒 Security Best Practices

### Implemented
- **Passwords**: bcrypt with cost factor 12 (`password_hash` / `password_verify`)
- **SQL Injection**: All queries use PDO prepared statements
- **JWT Auth**: Stateless token-based authentication (24hr expiry)
- **CORS**: Restricted to specific frontend origins
- **Input Sanitization**: All inputs sanitized with `htmlspecialchars` + `strip_tags`
- **Email Enumeration Prevention**: Forgot password always returns success
- **Role-Based Access**: Server-side role verification on every API call
- **Directory Listing**: Disabled via `.htaccess`

### Production Checklist
- [ ] Change `JWT_SECRET` to a random 64-character string
- [ ] Set strong MySQL credentials
- [ ] Enable HTTPS (SSL certificate)
- [ ] Remove `otp_demo` from `forgotPassword.php` response
- [ ] Configure real email sending (PHPMailer + SMTP)
- [ ] Set `APP_ENV=production` and disable error display in php.ini
- [ ] Configure proper CORS origins in `middleware/cors.php`
- [ ] Enable PHP `opcache` for performance
- [ ] Set up database backups

---

## 📧 Email Setup (Production)

Install PHPMailer:
```bash
composer require phpmailer/phpmailer
```

Replace the OTP section in `forgotPassword.php`:
```php
use PHPMailer\PHPMailer\PHPMailer;

$mail = new PHPMailer();
$mail->isSMTP();
$mail->Host = 'smtp.gmail.com';
$mail->SMTPAuth = true;
$mail->Username = 'your@gmail.com';
$mail->Password = 'your-app-password';
$mail->SMTPSecure = 'tls';
$mail->Port = 587;
$mail->setFrom('noreply@yourschool.com', 'SchoolERP');
$mail->addAddress($email, $user['name']);
$mail->Subject = 'Password Reset OTP';
$mail->Body = "Your OTP is: $otp (valid for 10 minutes)";
$mail->send();
```

---

## 📡 API Reference

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/api/login.php` | None | Login |
| POST | `/api/forgotPassword.php` | None | Send OTP |
| POST | `/api/verifyOTP.php` | None | Verify OTP |
| POST | `/api/resetPassword.php` | None | Reset password |
| POST | `/api/changePassword.php` | Any | Change password |
| POST | `/api/registerUser.php` | Admin | Create user |
| GET/POST | `/api/addClass.php` | Admin/Teacher | Classes CRUD |
| GET/PUT/DELETE | `/api/addStudent.php` | Admin | Students CRUD |
| GET | `/api/generateQR.php` | Any | Get QR data |
| POST | `/api/scanAttendance.php` | Teacher | Mark attendance |
| GET | `/api/getAttendance.php` | Any | Get attendance |
| GET | `/api/getDashboardData.php` | Any | Dashboard data |
| GET | `/api/getMonthlyReport.php` | Any | Monthly report |

---

## 🛠 Tech Stack

**Frontend**: React 18 · Vite · React Router · SCSS · Recharts · QRCode.react · html5-qrcode · Lucide Icons

**Backend**: PHP 8 · PDO · MySQL · Custom JWT (no library needed)

**Security**: bcrypt · Prepared statements · CORS · JWT

---

## 🎯 Features Summary

- ✅ QR code generation per student
- ✅ Camera-based QR scanning
- ✅ Late entry detection
- ✅ One attendance per class per student
- ✅ Forced password change on first login
- ✅ OTP-based password reset
- ✅ Monthly attendance charts (bar + pie)
- ✅ Role-based protected routes
- ✅ Parent can view child's attendance
- ✅ Auto-mark absent via cron job
- ✅ Real-time class status (upcoming/ongoing/completed)
- ✅ Attendance percentage calculation

---

*Built with ❤️ for School ERP*
