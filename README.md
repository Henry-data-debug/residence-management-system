# 🏢 HostelNest — Residence & Dormitory Management System

> **Enterprise Cloud Management Platform for Student Hostels, University Accommodations & Private Residences.**

![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-11-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![Filament](https://img.shields.io/badge/Filament-v3-FFA500?style=for-the-badge&logo=livewire&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/TailwindCSS-3.4-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)
![Currency](https://img.shields.io/badge/Currency-Kenyan%20Shilling%20(KES)-green?style=for-the-badge)

---

## 🌟 Executive Overview

**HostelNest** is an all-in-one property and resident management platform engineered specifically for student housing and residential facilities. It replaces disjointed paper logs, manual receipt books, and unmonitored maintenance with an integrated digital workflow connecting **Super Admins, Finance, Human Resources, Hostel Workers, Security Guards, and Student Residents**.

---

## 🔑 Account Roles & Default Logins

All test accounts in the development environment share the initial password:
**`Henry254@!`**

| Account Role | Email Address | Access Level & Core Responsibilities |
| :--- | :--- | :--- |
| 🛡️ **Super Admin** | `admin@dms.com` | **Full Master Access**: Panoramic metrics, user management, apartment architecture, security audit logs with IP & device tracking, pricing tiers. |
| 💰 **Finance Officer** | `finance@dms.com` | **Fees & Billing (KES)**: View student payment requests, verify M-Pesa transaction references (`QKH782190B`), 1-click Approve/Reject, monthly revenue inflow charts. |
| 👥 **HR Manager** | `hr@dms.com` | **Staff & Workforce Management**: Onboard workers with auto-generated credentials, review & approve staff leaves, assign maintenance with live availability awareness. |
| 🔧 **Hostel Worker (Technician)** | `worker@dms.com` | **Work Orders & Tasks**: Dedicated technician dashboard, view assigned repairs by hostel block, 1-click "Start Work" and "Resolve", submit leave requests. |
| 🧹 **Hostel Worker (Housekeeping)** | `grace@dms.com` | **Linens & Housekeeping**: Hostel custodian dashboard, cleaning schedules, room turnover status (*currently on approved leave*). |
| 🎓 **Student Resident (Resident 1)** | `student@dms.com` | **Resident Portal**: Room 101 resident, verified M-Pesa payment, view check-in inventory checklist, submit repair tickets. |
| 🎓 **Student Resident (Resident 2)** | `sarah@dms.com` | **Applicant Portal**: Pending payment verification for Room 201 (used to test Finance approval flow). |

---

## 🚀 Core Modules & Capabilities

```mermaid
flowchart TD
    A["🏢 HostelNest Core"] --> B["💰 Finance & M-Pesa (KES)"]
    A --> C["👥 HR & Worker Operations"]
    A --> D["📋 Room Inventory & Check-In/Out"]
    A --> E["🛡️ Security, Visitors & Curfew"]
    A --> F["📈 Analytics & IP Audit Logs"]
    
    B --> B1["M-Pesa Verification"]
    B --> B2["Monthly Inflow Chart"]
    
    C --> C1["Worker Onboarding"]
    C --> C2["Leave Management"]
    C --> C3["Task Scheduling"]
    
    D --> D1["Furnishings Checklist"]
    D --> D2["Caution Deposit Fines"]
    
    E --> E1["Gate Visitor Log Book"]
    E --> E2["Curfew Infractions"]
    
    F --> F1["Login & IP Auditing"]
    F --> F2["Occupancy Doughnuts"]
```

### 1. Finance & M-Pesa Fee Collections (KES)
- Complete native currency localization in **Kenyan Shillings (KES / KSh)**.
- Track student fee deposits linked to room reservations.
- Capture M-Pesa transaction reference codes and bank payment slips.
- 1-click approval triggers instant room confirmation and status update.

### 2. Human Resources & Leave-Aware Task Scheduling
- Onboard workers across departments (*Maintenance, Housekeeping, Wardens, Security*).
- Auto-generate secure temporary credentials with automated email dispatch.
- **Worker Leave Portal**: Workers apply for Annual, Sick, Compassionate, Emergency, or Unpaid leave.
- **Leave-Aware Task Assignment**: HR sees real-time availability badges:
  - `Peter Kamau - Chief Electrician ✅ (Available)`
  - `Grace Muthoni - Custodian ⚠️ (ON LEAVE)`
- Schedule tasks with specific start dates (`scheduled_date`), deadlines (`due_date`), and priority urgency badges.

### 3. Room Inventory & Check-In / Check-Out Checklist
- Eliminate damage disputes and lost room items at semester end.
- Inspect and log physical ratings (*Good, Fair, Damaged, Missing*) for:
  - *Mattresses & Covers*
  - *Bed Frames & Slats*
  - *Study Desks & Chairs*
  - *Wardrobes & Closets*
  - *Curtains & Sockets*
  - *Keys Issued & Handed Over*
- Automatically assess damage fines to deduct from refundable caution deposits.
- Student digital confirmation signature flag.

### 4. Security & Gate Management
- **Visitor Log Book**: Record visitor full name, national ID / passport, phone number, resident student visited, room number, purpose, and check-in timestamp.
- **1-Click Visitor Sign-Out**: Gate guards sign out visitors with one click when leaving premises.
- **Curfew & Late Entry Log**: Records students returning past official curfew (e.g. 22:00), minutes delayed, explanations, and disciplinary actions (*Warning, Fine, Dean Committee Referral*).

### 5. Super Admin Visit & Security Audit Logs
- Automatically captures every user login (successful and failed attempts) via Laravel system events.
- Logs exact IP addresses, browser / device user-agents, timestamps, and account roles.
- Restricted exclusively to Super Admin for institutional compliance and cybersecurity.

### 6. Modern Analytics Dashboard
- **Monthly Revenue Inflow**: Full-width bar chart comparing Approved Collections vs. Pending Inflow in KES across academic months.
- **Room Occupancy & Allocation**: Borderless 72% cutout doughnut chart showing Occupied vs. Available rooms.
- **Hostel Repairs & Maintenance**: Live work order progress (*Pending Review, In Progress, Resolved*).
- **Resident Demographics**: Male vs. Female resident distribution.

---

## 🛠️ Technology Stack

- **Framework**: Laravel 11 (PHP 8.3+)
- **Admin Panel & UI**: Filament v3 with Livewire 3
- **CSS Engine**: Tailwind CSS with Filament Color Palettes
- **Charts Engine**: Chart.js v4 with customized scales & legends
- **Database Engine**: SQLite (Development) / MySQL or PostgreSQL (Production)
- **Authentication**: Laravel Session Guard & Filament Multi-Role Auth

---

## 💻 Installation & Quickstart

### Prerequisites
- PHP 8.3 or higher with extensions: `pdo_sqlite`, `mbstring`, `openssl`, `curl`, `fileinfo`, `gd`, `intl`
- Composer 2.x
- Node.js 18+ and npm

### Setup Steps
```bash
# 1. Clone repository
git clone https://github.com/Henry-data-debug/residence-management-system.git
cd residence-management-system

# 2. Install PHP dependencies
composer install

# 3. Install & build frontend assets
npm install
npm run build

# 4. Configure environment
cp .env.example .env
php artisan key:generate

# 5. Run migrations and database seeder
php artisan migrate --seed

# 6. Start development server
php artisan serve
```

Access the application in your browser at:
👉 **`http://127.0.0.1:8000/admin`**

---

## 📄 License & Commercial Rights
This project is licensed under the MIT License for institutional and commercial deployment.
Developed by Henry & Engineering Team.
