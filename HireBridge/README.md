# HireBridge - Campus Placement and Job Portal

HireBridge is a modern, web-based Campus Placement and Job Portal built using Core PHP, MySQL, HTML5, CSS3, Tailwind CSS (v3 CDN), jQuery, AJAX, and JSON. It provides secure role-based access for Students, Recruiter Companies, and University Administrators.

## Core Features

-   **Student Panel**: Register, build academic profile, upload resume (PDF/DOCX), browse active placement opportunities with AJAX search/filters, submit applications, and track progress.
-   **Company Recruiter Panel**: Register corporate profile, post job openings, shortlist/reject applicants with AJAX, download candidate resumes, and schedule online/offline interviews.
-   **Admin Control Panel**: Approve/reject company recruiter sign-ups, moderate job listings, view aggregate placement graphs (powered by Chart.js), and download CSV reports.
-   **Simulated Notifications**: Visual alerts on dashboards + local email logging in `/logs/email_log.txt`.

---

## Tech Stack

-   **Backend**: Core PHP (v7.4 - v8.3)
-   **Database**: MySQL (using PDO, parameterized queries, and transactions)
-   **Frontend**: HTML5, Vanilla CSS3, Tailwind CSS v3 Play CDN
-   **Interactivity**: JavaScript, jQuery (v3.6), AJAX
-   **Visualizations**: Chart.js

---

## Installation & Setup

1.  **Clone / Copy Project Files**: Place the `HireBridge` directory inside your web server root directory (e.g. `htdocs` for XAMPP, `www` for WAMP, or any local site directory).
2.  **Database Import**:
    -   Open your database management tool (e.g. phpMyAdmin, MySQL Workbench, Adminer).
    -   Create a new database named `hirebridge`.
    -   Import/run the database schema and mock data script `schema.sql`.
3.  **Connection Settings**:
    -   Open `config/db.php` and verify the credentials (host, user, password, database name). By default, it is configured for:
        ```php
        define('DB_HOST', 'localhost');
        define('DB_USER', 'root');
        define('DB_PASS', '');
        define('DB_NAME', 'hirebridge');
        ```
4.  **Launch Server**:
    -   You can serve the directory using Apache (WAMP/XAMPP) or run PHP's built-in server inside the project root:
        ```bash
        php -S localhost:8000
        ```
    -   Access the web app via `http://localhost:8000`.

---

## Demo Accounts

All seed users have their password set to `password123`.

| Role | Email Login | Purpose |
| :--- | :--- | :--- |
| **System Admin** | `admin@hirebridge.com` | Audit dashboard, approve recruiters, export CSV reports. |
| **Student** | `john.doe@university.edu` | Applied history, resume, AJAX job search engine. |
| **Company Recruiter** | `careers@techcorp.com` | Post job openings, update statuses, schedule interviews. |

---

## Security Implementation Details

-   **Bcrypt Password Protection**: Enforced using `password_hash()` and verified with `password_verify()`.
-   **Prepared Statements**: Prevent SQL injection vulnerabilities using parameterized PDO queries.
-   **XSS Protection**: Output sanitization using custom `sanitize()` function.
-   **CSRF Protection**: Random cryptographic tokens generated on session initiation, loaded in forms, and validated on POST.
-   **Secure Sessions**: Configured with `httponly`, `secure`, and `samesite` settings, alongside ID regeneration to prevent session fixation.
-   **Strict File Checks**: Restricts uploads to `.pdf` and `.docx` formats, validates file headers/extensions, and limits file sizes.
