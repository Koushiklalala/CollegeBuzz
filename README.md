# CollegeBuzz

A role-based **College Notification & Academic Communication System** built as a BCA undergraduate mini project using **PHP**, **MySQL**, **HTML5**, **CSS3**, and **Vanilla JavaScript**.

CollegeBuzz digitizes traditional campus notice boards by providing dedicated portals for **Administrators**, **Faculty**, and **Students** with account approval workflows, expiring announcements, and profile management.

---

## Features

* **Authentication & Security**
  * Unified login portal with math CAPTCHA verification
  * Role-based registration (`Student`, `Faculty`, `Admin` — capped at 2 admins) with auto-generated unique IDs (`S#####`, `F#####`, `A#####`)
  * Account approval workflow before students and faculty can log in
  * Security-question based **Forgot Password** recovery and clean session **Logout**
* **Admin Dashboard**
  * Overview cards for approved students/faculty, pending approvals, active notices, and recent activities
  * Create, edit, sort, and delete campus-wide notifications
  * Approve or reject pending faculty and student registrations
  * Manage registered faculty/students and admin profile settings
* **Faculty Dashboard**
  * Overview cards and live recent-activity JSON feed
  * Create, edit, sort, and delete notifications (automatically tagged with faculty department)
  * Approve/reject pending students and inspect full student details
  * View/remove students and update faculty profile/password
* **Student Dashboard**
  * View all active (non-expired) notices from both faculty and administrators
  * Sort announcements by newest, oldest, or poster (A–Z / Z–A)
  * Edit personal details and change password with security-question verification

---

## Screenshots

### Landing & Authentication
![Landing Page](docs/screenshots/01_landing_page.png)
![Login Modal](docs/screenshots/02_login_modal.png)

### Admin Portal
![Admin Dashboard](docs/screenshots/03_admin_dashboard.png)
![Admin Approval Requests](docs/screenshots/04_admin_approvals.png)
![Admin Notifications Management](docs/screenshots/05_admin_notifications.png)

### Faculty Portal
![Faculty Dashboard](docs/screenshots/06_faculty_dashboard.png)
![Faculty Notifications Management](docs/screenshots/07_faculty_notifications.png)

### Student Portal
![Student Dashboard](docs/screenshots/08_student_dashboard.png)
![Student Profile](docs/screenshots/09_student_profile.png)

---

## Architecture & Diagrams

### Data Flow Diagram — Level 0 (Context)
![DFD Level 0](docs/diagrams/dfd_level_0.png)

### Data Flow Diagram — Level 1
![DFD Level 1](docs/diagrams/dfd_level_1.png)

### Entity-Relationship (ER) Schema
![ER Diagram](docs/diagrams/er_diagram.png)

---

## Tech Stack

* **Backend:** PHP 8.x (MySQLi)
* **Database:** MySQL / MariaDB (`clgbz`)
* **Frontend:** HTML5, CSS3, Vanilla JavaScript (Fetch API / XMLHttpRequest)
* **Local Environment:** XAMPP (Apache / PHP / MySQL)

---

## Project Structure

```text
CollegeBuzz/
├── index.php                       # Redirects to Login/login.php
├── db_connection.php               # Shared MySQLi connection
├── database/
│   └── clgbz.sql                   # Database schema (tables: admin, faculty, student, notification)
├── docs/
│   ├── screenshots/                # UI screenshots of Login, Admin, Faculty & Student portals
│   └── diagrams/                   # DFD Level 0, DFD Level 1 & ER schema diagrams
├── images/                         # App logo and background assets
├── Login/
│   ├── login.php                   # Landing, login, registration & forgot-password modals
│   ├── valid.php                   # Auth, registration & password reset handler
│   ├── logout.php                  # Session destroy & redirect
│   ├── script.js                   # Frontend modal & AJAX form handlers
│   ├── loginstyle.css
│   ├── features.php
│   ├── about.php
│   └── contact.php
└── dashboard/
    ├── admin/                      # Admin dashboard, approvals, notifications, user lists, profile
    ├── faculty/                    # Faculty dashboard, approvals, notifications, APIs, profile
    └── student/                    # Student notifications feed & profile
```

---

## Setup & Installation (XAMPP)

1. **Clone the repository**
   ```bash
   git clone https://github.com/Koushiklalala/CollegeBuzz.git
   ```
   Place the folder inside `C:\xampp\htdocs\CollegeBuzz` (or serve directly with PHP's built-in server).

2. **Import the database**
   * Start **MySQL** in XAMPP Control Panel.
   * Open `http://localhost/phpmyadmin` (or use `mysql` CLI) and import `database/clgbz.sql` to create the `clgbz` database and its tables.

3. **Run the application**
   * **Option A (XAMPP Apache):** Start **Apache** and visit `http://localhost/CollegeBuzz/`
   * **Option B (PHP built-in server):**
     ```bash
     php -S 127.0.0.1:8085
     ```
     Then open `http://127.0.0.1:8085/`.

4. **First-time Admin Setup**
   * On the login page, click **Register**, click the hint text `(Click here 3 times for admin registration)` 3 times to unlock the **Admin** role, and create your first admin account.
