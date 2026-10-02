# 🏢 Modern Role-Based Employee Attendance Management System

A production-grade, responsive, role-based **Employee Attendance Management System** built with **Laravel 11, PHP 8.3, MySQL, Blade, Tailwind CSS, Alpine.js, and Chart.js**.

Designed specifically for modern 24/7 corporate and industrial office environments featuring Day Shifts, Night Shifts (crossing midnight), Employee & Staff Monitoring, Overtime Tracking, Leave Quotas, and Dynamic Analytic Dashboards.

> ⚠️ **Design Compliance:** This system strictly excludes departments. All management, assignment, reporting, and monitoring operate on an individual employee and shift roster basis.

---

## 🚀 Key Highlights & Dashboards

The system features **three dedicated, role-tailored dashboards**:

### 1. 🛡️ Admin Analytics & Operations Dashboard (`/admin/dashboard`)
* **Real-Time KPIs**: Total active workforce, present today, late arrivals past grace period, unexcused absences, day-shift headcount, and night-shift headcount.
* **Secondary Metrics**: Currently clocked-in workers, total work hours logged today, approved overtime hours, pending leave requests, and company-wide attendance percentage.
* **Interactive Chart.js Visualizations**:
  1. *7-Day Attendance Trend* (Stacked daily volume of Present, Late, and Absent workers).
  2. *Day vs. Night Shift Volume* (Attendance breakdown across daytime vs. overnight schedules).
  3. *Today's Status Distribution* (Donut chart showing real-time Present, Late, Absent, Half-Day, and Leave ratios).
  4. *Overtime Hours Trend* (Line graph tracking approved overtime hours over the past week).
* **Live Operations Table**: Real-time check-in and check-out logs with instant status filter (`Present`, `Late`, `Absent`, `Half Day`, `Leave`) and shift filter.
* **Quick Actions**: 1-click Attendance Logger, Shift Assignment manager, and CSV Report Export.

### 2. 📋 Staff Monitoring Dashboard (`/staff/dashboard`)
* **Display-Only Surveillance**: Clean, read-only interface with visible `READ-ONLY` status indicators.
* **Live Roster**: Instant visibility into today's check-ins, check-outs, break statuses, and late arrivals.
* **Separated Shift Feeds**: Dedicated filters for Day Shifts (09:00 - 18:00) and Overnight Night Shifts (20:00 - 05:00).
* **Audit & Reports**: Full read-only access to employee leave requests, overtime logs, and monthly attendance summaries without modification capabilities.

### 3. 👤 Employee Personal Portal (`/employee/dashboard`)
* **Live Web Punch Clock**: Interactive, 1-click Punch In / Punch Out with anti-double punch safeguards and shift detection.
* **Today's Assigned Shift Card**: Displays shift start time, end time, grace period, and overnight indicator.
* **Personal Monthly Metrics**: Attendance score, present days, late count, total hours logged, and overtime hours.
* **Leave Quota Cards**: Visual progress tracking remaining Annual, Sick, and Casual leave balances.
* **Personal Attendance History**: Complete history table with formatted check-in/out timestamps and status badges.

---

## 🌙 Day & Night Shift Logic (Midnight Crossing)

Handling overnight shifts is one of the most critical aspects of this system:
* **Night Shift Example**: Shift runs from **8:00 PM (20:00)** to **5:00 AM (05:00) the next morning**.
* **Unified Shift Date Attribution**: When an employee clocks out at 05:00 AM on September 30th for a shift that started at 20:00 on September 29th, the system attributes the entire attendance record to **September 29th**.
* **Zero Duplicate Days**: A checkout in the early morning never spawns a false second attendance record for September 30th.
* **Grace Period & Late Detection**: Configurable per-shift grace periods (e.g., 15 minutes). Checking in at 09:16 AM for a 09:00 AM shift automatically tags the employee as `late` and calculates exact late minutes.
* **Automated Duration Calculation**: Seamless calculation across midnight boundaries (e.g., 20:00 to 05:00 minus 60 min break = 8.0 working hours).

---

## 🔐 User Roles & Permissions Matrix

| Feature / Action | Admin | Staff | Employee |
| :--- | :---: | :---: | :---: |
| **Admin Dashboard & Charts** | ✅ Full Access | ❌ `403 Forbidden` | ❌ `403 Forbidden` |
| **Staff Monitoring Dashboard** | ✅ Full Access | ✅ Read-Only | ❌ `403 Forbidden` |
| **Employee Self Portal** | ✅ Full Access | ❌ Read-Only Staff | ✅ Personal View Only |
| **Create / Edit / Delete Employees** | ✅ Full CRUD | ❌ `403 Forbidden` | ❌ `403 Forbidden` |
| **Create / Assign Shifts** | ✅ Full CRUD | ❌ `403 Forbidden` | ❌ `403 Forbidden` |
| **Manual Clock In / Out Entry** | ✅ Full CRUD | ❌ `403 Forbidden` | ❌ `403 Forbidden` |
| **Self Web Clock In / Clock Out** | ✅ Supported | ❌ Read-Only | ✅ Own Record Only |
| **Approve / Reject Leave Requests** | ✅ Full Access | ❌ `403 Forbidden` | ❌ (Submit Only) |
| **Approve / Reject Overtime** | ✅ Full Access | ❌ `403 Forbidden` | ❌ (Submit Only) |
| **System Settings Configuration** | ✅ Full Access | ❌ `403 Forbidden` | ❌ `403 Forbidden` |
| **Monthly Work Summary (Days & Hours)** | ✅ Everyone's Records | ✅ Everyone's Records (Read-Only) | ✅ Own Records Only (`/employee/monthly-summary`) |
| **CSV Export of Reports** | ✅ Full Access | ✅ Allowed (GET) | ❌ `403 Forbidden` |

Backend enforcement is secured using Laravel Route Middlewares (`role:admin`, `role:staff`, `role:employee`, `staff.readonly`) and Authorization Gates (`AppServiceProvider`). Any mutating request (`POST`, `PUT`, `PATCH`, `DELETE`) by Staff or Employee on unauthorized endpoints aborts with `HTTP 403 Forbidden`. Attempting cross-employee data access in personal portals is strictly prohibited.

---

## 🔑 Demo Login Credentials

All accounts are pre-seeded in the database with password: `password`.

| Role | Name | Email | Password | Assigned Shift |
| :--- | :--- | :--- | :--- | :--- |
| **Admin** | System Admin | `admin@attendance.com` | `password` | Complete CRUD & Monitoring |
| **Staff** | Staff Monitor | `staff@attendance.com` | `password` | Read-only Operations Monitoring |
| **Employee** | Ravindu | `ravindu@attendance.com` | `password` | Day Shift (09:00 – 17:00) |
| **Employee** | Tharun | `tharun@attendance.com` | `password` | Day Shift (09:00 – 17:00) |
| **Employee** | Jerry | `jerry@attendance.com` | `password` | Day Shift (09:00 – 17:00) |
| **Employee** | Saduka | `saduka@attendance.com` | `password` | Day Shift (09:00 – 17:00) |
| **Employee** | Sadeepa | `sadeepa@attendance.com` | `password` | Day Shift (09:00 – 17:00) |

> 💡 **Quick Login**: The login screen (`/login`) features **1-click quick-fill buttons** for Admin, Staff, Ravindu, Tharun, Jerry, and Saduka.

---

## 🛠️ Technology Stack

* **Backend**: Laravel 11 / PHP 8.3
* **Database**: MySQL (`attendance`)
* **Templating & UI**: Laravel Blade, Tailwind CSS (modern responsive design system)
* **Interactivity**: Alpine.js (reactive tabs, dropdowns, and modal state)
* **Data Visualization**: Chart.js (trend lines, doughnut distributions, comparison bar charts)
* **Authentication**: Laravel Session-based Auth with custom Role Middleware & Gates
* **Exporting**: Streaming CSV generator for instant payroll and attendance audits

---

## 💻 Installation & Setup Instructions

### 1. Prerequisites
Ensure **PHP 8.2+**, **Composer**, and **MySQL** (WAMP/XAMPP/Docker) are running.

### 2. Environment Configuration
Verify your `.env` database configuration:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=attendance
DB_USERNAME=root
DB_PASSWORD=
```

### 3. Run Migrations & Comprehensive Seeder
```bash
php artisan migrate:fresh --seed
```
*Creates all tables, system settings, leave types, 4 day/night shifts, 1 Admin, 3 Staff, 20 Employees, and 14 days of realistic attendance history with overnight shifts and overtime logs.*

### 4. Run Automated Test Suite
```bash
php artisan test
```
*Validates role authentication, 403 authorization rejections, cross-midnight shift date attribution, late arrival penalties, CSV export, and leave status updates (12 tests, 23 assertions, 100% pass).*

### 5. Start Development Server
```bash
php artisan serve
```
Open **[http://127.0.0.1:8000](http://127.0.0.1:8000)** in your browser.
