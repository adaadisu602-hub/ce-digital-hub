# Computer Engineering Department Portal

A dynamic, modern web application for the Computer Engineering Department — built with Plain PHP/PDO MySQL, styled with Tailwind CSS (dark mode), Bootstrap Icons, GSAP animations, and Chart.js.

---

## ✨ Features (v2 — Latest)

### Part 1 — System-Wide Dark / Light Mode
- Sun/moon icon toggle on landing page navbar and all dashboard topbars
- Smooth 300ms transition on all backgrounds/colors; icon rotates/animates on toggle
- Persisted in `localStorage` — survives page loads and navigation between pages
- Anti-FOUC inline script in `<head>` applies the class before first paint
- Tailwind `darkMode: 'class'` configured; all components have `dark:` variants
- Chart.js charts update gridlines, tick colors, and legend colors on theme change

### Part 2 — Luxury Dashboard Redesign
- **Stat cards** — glass-textured gradient cards, soft color glow shadows, icon badges, GSAP stagger entrance + count-up number animation
- **Sidebar** — desktop collapse/expand to icon-only mode (persisted), tooltips on hover when collapsed, active-item left-border indicator, animated on load
- **Topbar** — notification bell with real activity-log dropdown, functional search bar, profile dropdown with user details
- **Charts** — all updated with dark-mode-aware colors via `theme-changed` event listener
- **Tables** — sticky headers, zebra striping, row hover highlight, empty states with icon+message
- **Buttons** — scale/glow hover effects throughout
- **GSAP** — stat cards, chart cards, and page titles animate on dashboard load

### Part 3 — Auth as Modal Over Landing Page
- "Portal Login" navbar button and "Access Portal" hero CTA open a centered glass-morphic modal over the landing page
- Modal supports 3 panels: **Sign In**, **Create Account**, **Forgot Password** — smooth cross-fade transitions, no page reload
- AJAX-driven (fetch API) — login redirects to correct dashboard on success; register auto-logs-in
- Forgot password: generates a secure token in `password_resets` table (1hr expiry); shows dev reset link on-screen (PHPMailer comment left where real email sending goes)
- Standalone `login.php`, `reset-password.php` still exist as direct-link fallbacks
- Modal is responsive: full-screen on mobile, centered card on desktop
- Password strength indicator, confirm-password match feedback, shake animation on errors
- ESC key and backdrop click close the modal

---

## 📂 Project Folder Structure

```text
ce-department-website/
├── api/
│   ├── auth-action.php   # AJAX endpoint: login, register, forgot_password
│   └── submit-contact.php
├── config/
│   ├── config.php
│   └── config.example.php
├── dashboard/
│   ├── admin/            # Admin Control Center
│   ├── faculty/          # Faculty portal
│   ├── student/          # Student portal
│   └── change-password.php
├── database/
│   ├── schema.sql        # Full DB schema incl. password_resets table
│   └── seed.sql
├── includes/
│   ├── auth.php          # RBAC + session management
│   ├── dashboard-header.php  # Full dark-mode-aware dashboard shell
│   ├── dashboard-footer.php  # GSAP animations + global scripts
│   ├── sidebar.php       # Collapsible sidebar with tooltips
│   ├── topbar.php        # Notifications + search + theme toggle
│   ├── header.php        # Landing page header + auth modal
│   └── footer.php
├── public/
│   ├── index.php         # Landing page (modal-driven auth)
│   ├── login.php         # Standalone login/register/forgot
│   ├── reset-password.php # Token-validated password reset
│   └── assets/css/style.css
└── uploads/
```

---

## 🛠️ Installation & Setup Instructions

### Prerequisites
- **XAMPP** or **WAMP** (Apache, MySQL 8, PHP 8+) installed locally.

### Step 1: Clone and Configure Database
1. Launch **phpMyAdmin** or your preferred MySQL manager.
2. Create a new database named `ce_department`:
   ```sql
   CREATE DATABASE ce_department CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Import the schema script located at `database/schema.sql`.
4. Import the initial seed dataset located at `database/seed.sql`.

### Step 2: Establish configuration credentials
1. Navigate to the `config/` directory.
2. Copy `config.example.php` and rename the copy to `config.php`:
   ```bash
   cp config/config.example.php config/config.php
   ```
3. Open `config.php` and update the connection details matching your local environment database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_PORT', '3306');
   define('DB_USER', 'root');
   define('DB_PASS', 'YOUR_SQL_PASSWORD');
   define('DB_NAME', 'ce_department');
   ```

### Step 3: Run local Apache Server
1. Move the `ce-department-website` directory to your local web root (e.g., `C:/xampp/htdocs/`).
2. Open your web browser and load `http://localhost/ce-department-website/public/index.php`.

---

## 🔑 Default Portal Login Credentials

To test the role-based dashboard control panels, sign in using the following seeded accounts at `public/login.php`:

| Role | Username | Password |
|---|---|---|
| **System Administrator** | `admin1@ce.edu` | `password` |
| **Faculty Instructor** | `faculty1@ce.edu` | `password` |
| **Enrolled Student** | `student1@ce.edu` | `password` |

---

## 🛡️ Security Features Deployed
- **SQL Injection Prevention**: 100% of all user input parameters are bound using PDO prepared statements.
- **Password Protection**: Plaintext passwords are NEVER stored; all secrets utilize standard BCrypt hashing algorithms.
- **Upload Protections**: Strict MIME whitelisting, file size caps, and filename randomization prevent server naming collisions.
- **Remote Code Execution Block**: `.htaccess` files inside the `uploads/` directory block the execution of PHP scripts and shell codes.
- **Session Defenses**: Session cookie parameters set to HTTP-only to thwart cross-site scripting (XSS) tokens leakage, session IDs regenerate upon login, and automatic inactivity timeouts expire after 15 minutes of idle time.
