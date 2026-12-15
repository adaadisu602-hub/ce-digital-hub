# Computer Engineering Department Portal

A modern, dynamic web-based portal designed to support the academic and administrative activities of the Computer Engineering Department. The system provides a centralized platform for students, faculty members, and administrators to access department information and manage academic activities.

<p align="center">
  <a href="https://adatech.freedev.app">
    <strong>🌐 Visit Live Website</strong>
  </a>
</p>

**Live Website:** https://adatech.freedev.app

---

##  Project Overview

The Computer Engineering Department Portal is a PHP-based web application developed to improve communication, information sharing, and digital access within the department.

It provides a public-facing website alongside role-based dashboards for different portal users.

The application focuses on a modern user interface, responsive design, secure authentication, and convenient access to department resources.

##  Key Features

### 1. Public Department Website
- Modern landing page and department introduction.
- About the department and its academic programs.
- Faculty and staff information.
- Department gallery and image resources.
- Contact information and contact form.
- Program details and academic information.
- Responsive navigation and page layouts.

### 2. Authentication and User Management
- User login and logout functionality.
- Account registration where enabled.
- Session-based authentication.
- Role-based access control.
- Protected dashboard pages.
- Access-denied and error pages.

### 3. Role-Based Dashboards

The portal provides separate dashboard areas for different user roles:

- **Administrator:** Department-level system administration and management.
- **Faculty:** Faculty-related portal access and functionality.
- **Student:** Student-facing portal access and functionality.

Access to dashboard features depends on the assigned user role and permissions.

### 4. Modern Dashboard Interface
- Dark and light theme support.
- Responsive dashboard layouts.
- Sidebar navigation.
- Dashboard topbar and header components.
- Statistics and information cards.
- Interactive charts where implemented.
- Smooth animations and interface transitions.
- Consistent design across dashboard pages.

### 5. User Experience
- Responsive desktop and mobile layouts.
- Modern visual design.
- Interactive navigation elements.
- User-friendly forms and feedback.
- Custom error and access-denied pages.

---

##  Technologies Used

| Technology | Purpose |
|---|---|
| PHP | Backend development and application logic |
| MySQL | Relational database management |
| PDO | Database connectivity and prepared statements |
| HTML5 | Web page structure |
| CSS3 | Styling and responsive layouts |
| JavaScript | Client-side functionality |
| Tailwind CSS | Utility-based interface styling |
| Bootstrap Icons | Interface icons |
| GSAP | Animations and transitions |
| Chart.js | Data visualization |

---

##  Project Structure

```text
ce-digital-hub/
│
├── api/
│   ├── Authentication endpoints
│   └── Contact form endpoints
│
├── config/
│   ├── config.php
│   └── Database configuration
│
├── dashboard/
│   ├── admin/
│   ├── faculty/
│   └── student/
│
├── database/
│   └── Database scripts and documentation
│
├── includes/
│   ├── dashboard-header.php
│   ├── db.php
│   ├── footer.php
│   ├── header.php
│   ├── sidebar.php
│   └── topbar.php
│
├── public/
│   ├── assets/
│   │   ├── css/
│   │   ├── images/
│   │   └── js/
│   │
│   ├── 404.php
│   ├── 500.php
│   ├── about.php
│   ├── access-denied.php
│   ├── contact.php
│   ├── faculty.php
│   ├── gallery.php
│   ├── index.php
│   ├── login.php
│   ├── logout.php
│   ├── program-detail.php
│   └── programs.php
│
├── .gitignore
├── .htaccess
├── README.md
└── index.php
```

*Note: This structure describes the main application components. Some configuration, temporary, upload, and database files are intentionally excluded from the public Git repository.*

---

##  Installation and Local Setup

### Prerequisites

Install the following software:

- PHP 8.0 or later.
- MySQL 8.0 or compatible version.
- Apache web server.
- XAMPP, WAMP, or an equivalent local development environment.
- Git.

### Step 1: Clone the Repository

```bash
git clone https://github.com/adaadisu602-hub/ce-digital-hub.git
```

Navigate into the project:

```bash
cd ce-digital-hub
```

### Step 2: Configure the Database

1. Start Apache and MySQL through XAMPP.
2. Open phpMyAdmin.
3. Create a database named:

```sql
CREATE DATABASE ce_department
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

4. Obtain the project's database export from the project administrator or a trusted backup.
5. Import the SQL database into `ce_department`.

**Important:** The database export is not included in the public repository. Do not commit production database backups or real user data to GitHub.

### Step 3: Configure Database Credentials

Create your local database configuration file using the project's expected configuration format.

Example database connection settings:

```php
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ce_department');
```

Use the actual configuration format expected by the application and replace the example credentials with your local database credentials.

Do not upload passwords, API keys, or production credentials to GitHub.

### Step 4: Run the Application

Place the project inside your XAMPP web directory:

```text
C:\xampp\htdocs\ce-digital-hub\
```

Start Apache and MySQL.

Open the application:

```text
http://localhost/ce-digital-hub/
```

If your local Apache configuration uses a different document root or URL, adjust the address accordingly.

---

##  Security Considerations

The application uses security-oriented implementation practices, including:

- **PDO Prepared Statements:** Used for parameterized database queries to help prevent SQL injection.
- **Password Hashing:** Passwords should be stored using secure password hashing rather than plaintext.
- **Session Management:** Authentication sessions are used to control access to protected pages.
- **Role-Based Access Control:** Dashboard access is restricted according to user roles.
- **Upload Protection:** File upload validation and restrictions should be applied to uploaded content.
- **Protected Configuration:** Database credentials and environment-specific configuration files are excluded from version control.
- **Error Handling:** Dedicated error pages provide more consistent user-facing error responses.

Security settings should be reviewed and tested before production deployment.

---

## 🌍 Live Deployment

The application is deployed and accessible online.

**Live Website:** https://adatech.freedev.app

**Source Code:** https://github.com/adaadisu602-hub/ce-digital-hub

---

##  Future Improvements

Potential future enhancements include:

- Advanced student and faculty management.
- Academic announcements and notifications.
- Course and learning resource management.
- Improved reporting and analytics.
- Email notification integration.
- Enhanced account recovery.
- Additional security monitoring.
- Improved accessibility and mobile experience.

---

##  Development

This project was developed as a Computer Engineering Department digital platform using PHP, MySQL, and modern frontend technologies.

The goal is to provide a centralized, accessible, and user-friendly digital environment for department information and academic activities.

##  License

This project is intended for educational and departmental use. Reuse, modification, and distribution should follow the permissions granted by the project owner and the department.

---

<p align="center">
  <strong>Computer Engineering Department Portal</strong><br>
  Building a more connected digital academic environment.
</p>




<h2>It's Hero page Views </h2>


<img width="1366" height="620" alt="{C249A9CE-85D4-4CA4-ABAD-7DA2DDAAB28A}" src="https://github.com/user-attachments/assets/96bf1bd3-9cf6-4130-b8b3-6f8a5ba5949d" />


<h2>It's  About Page View</h2>


<img width="1358" height="593" alt="{438179D8-296A-432A-BC48-44775542B123}" src="https://github.com/user-attachments/assets/88f57b42-5f32-424a-ad0a-89ed1c75bafc" />


<h2>Here Is  Login Page </h2>


<img width="1330" height="572" alt="{E14C352F-3C7B-4095-9D17-6E52E5D77EBF}" src="https://github.com/user-attachments/assets/5973b23b-ceb3-4e56-b8cb-f841eecea98c" />


<h2>Here is a Program Under the Bahirdar University</h2>


<img width="1364" height="576" alt="{5DE6303A-8F4F-4516-896E-7DB729987972}" src="https://github.com/user-attachments/assets/5e9050e2-7dbe-42ee-96d2-14e5006dc1f2" />


<h2>Our Faculty Director</h2>

<img width="1343" height="605" alt="{64205AF7-11D1-4383-BECC-CDA9C9F3CCC8}" src="https://github.com/user-attachments/assets/98eac29d-5735-42fa-ba7c-9339819e0d12" />


<h2>Here Is Some Gallary  Memories  in  Campus </h2>


<img width="1357" height="595" alt="{673BAAAF-6B2B-40C8-AD5D-5764077C116E}" src="https://github.com/user-attachments/assets/7066ad63-181c-46fb-ae69-f34aa89fbfe8" />

<h2>Here Is contact page View </h2>


<img width="1292" height="588" alt="{99FC8A38-525F-41F6-94AC-42C63ED538B1}" src="https://github.com/user-attachments/assets/6ee7c322-d193-48bb-bb60-d416578bad16" />


<h2>Footer View  </h2>


<img width="1329" height="585" alt="{82BB184C-244B-4975-ABB7-60DEB4919AFF}" src="https://github.com/user-attachments/assets/2e34ec92-46c1-4bc4-8f2b-1d2f4eaac08e" />













