# pce-cms
PCE-CMS A high-performance College Management System designed for Pillai College of Engineering. Features include an Admin Class Architect, Faculty Gradebook, and a Student Dashboard with Personalized Timetables and Assignment tracking. Built with PHP, MySQL, and a Neomorphic UI.
# PCE College Management System (v1.0) 🏗️

A robust, Neomorphic-styled web application built for **Pillai College of Engineering** to manage academic workflows, including student enrollment, faculty assignments, and automated timetables.

## 🚀 Features

### Admin Terminal
* **Class Architect:** Build divisions and batches (B1, B2, B3) dynamically.
* **Quick Enroll:** Assign students to specific classes and batches with real-time validation.
* **Approval Queue:** Secure gatekeeping for new registrations.
* **Timetable Architect:** Push schedules directly to student dashboards.

### Faculty Command
* **Attendance Terminal:** Mark attendance for specific mapped batches.
* **Assignment Control:** Post assignments and grade student submissions.

### Student Log
* **Personalized Dashboard:** Real-time view of specific Batch Timetables based on Admin enrollment.
* **Assignment Uplink:** Upload submissions and track grading status.
* **Virtual ID:** Dynamic ID card with a unique QR code.

---

## 🛠️ Technical Stack
* **Frontend:** HTML5, CSS3 (Neomorphic UI), JavaScript (AJAX/DOM)
* **Backend:** PHP 8.x
* **Database:** MySQL (MariaDB)

---

## 💻 Installation Guide

1. **Clone/Download:** Place the project folder in `C:\xampp\htdocs\pce-cms`.
2. **Database Setup:**
   * Create a database named `pce_college_db` in phpMyAdmin.
   * Import the provided `.sql` file.
3. **Config:** Update `db_connect.php` with your local DB credentials and port.
