# 📖 HostelNest — Complete System Documentation & User Manual

## 1. System Architecture & Role-Based Access Control (RBAC)

HostelNest implements strict role segregation across 5 primary user personas. Each role has access strictly to their required operational perimeter:

```
┌────────────────────────────────────────────────────────────────────────┐
│                          SUPER ADMIN (admin)                           │
│  - Panoramic System Dashboard       - Visit & IP Security Audit Logs   │
│  - User Accounts & Permissions      - Apartment & Room Architecture    │
│  - Master Pricing Schedules         - Full Data Export & Backups       │
└───────┬──────────────────────────────┬──────────────────────────┬──────┘
        │                              │                          │
        ▼                              ▼                          ▼
┌──────────────────┐          ┌──────────────────┐       ┌─────────────────┐
│ FINANCE OFFICER  │          │    HR MANAGER    │       │    SECURITY &   │
│ (finance)        │          │    (hr)          │       │    WARDENS      │
│ - M-Pesa Verif.  │          │ - Staff Onboard  │       │ - Visitor Log   │
│ - KES Collections│          │ - Leave Approval │       │ - Curfew Log    │
│ - Revenue Charts │          │ - Task Sched.    │       │ - Room Handover │
└──────────────────┘          └────────┬─────────┘       └─────────────────┘
                                       │
                                       ▼
                              ┌──────────────────┐
                              │  HOSTEL WORKER   │
                              │  (worker)        │
                              │ - Assigned Tasks │
                              │ - Start/Resolve  │
                              │ - Leave Request  │
                              └──────────────────┘
```

---

## 2. Detailed Role-by-Role Operations Guide

### A. Super Admin (`admin@dms.com`)
1. **Accessing Panoramic Metrics**:
   - Total Revenue Collected vs. Pending verification in Kenyan Shillings.
   - Current Bed & Room Occupancy percentage.
   - Total active workforce on duty.
   - Open work orders across all buildings.
2. **Visit & Login IP Audit Logs (`/admin/login-logs`)**:
   - Real-time audit trail capturing every login event.
   - Displays User Email, Role, IP Address, Browser / Operating System, and Status (Successful / Failed attempt).
   - Instant search and filtering by IP or User to detect unauthorized access attempts.
3. **Infrastructure Configuration**:
   - Create floors, apartments, and room numbers.
   - Set semester pricing tiers: Economy, Standard, and Private.

---

### B. Finance Officer (`finance@dms.com`)
1. **Student Payment Verification (`/admin/deposits`)**:
   - View pending payment requests initiated by student room reservations.
   - Cross-check student M-Pesa transaction reference code (e.g. `QKH782190B`) against the hostel's Safaricom Daraja/Paybill statement.
   - Click **Approve Payment**:
     - Automatically flips payment status to `approved`.
     - Confirms the student's room reservation as `completed`.
     - Marks the room as occupied (`is_available = false`).
     - Activates student resident privileges.
   - Click **Reject Payment**: Enter reason for invalid transaction code or underpayment.
2. **Financial Analytics**:
   - Monthly Revenue Inflow bar chart in KES.
   - Real-time breakdown of collected cash flow vs. pending student balances.

---

### C. Human Resources (HR) Manager (`hr@dms.com`)
1. **Hostel Staff Onboarding (`/admin/workers`)**:
   - Register new employees (cleaners, electricians, plumbers, wardens, guards).
   - Enter Staff ID, Department, Job Title, and Assigned Hostel Block.
   - System auto-generates secure temporary credentials and sends an onboarding notification.
2. **Staff Leave Approval & Off-Duty Tracking (`/admin/leave-requests`)**:
   - Review leave requests submitted by workers (*Annual, Sick, Compassionate, Emergency, Unpaid*).
   - One-click **Approve Leave**: System automatically sets the worker's operational status to `on_leave` during the active leave window.
   - One-click **Reject Leave**: Prompt to explain reason for denial.
3. **Leave-Aware Maintenance Scheduling (`/admin/maintenances`)**:
   - When assigning a task, the worker dropdown highlights current availability:
     - `Peter Kamau - Chief Electrician [Maintenance] ✅ (Available)`
     - `Grace Muthoni - Custodian [Housekeeping] ⚠️ (ON LEAVE)`
   - Set scheduled work date/time (`scheduled_date`), completion deadline (`due_date`), and priority badge (*Urgent, High, Medium, Low*).

---

### D. Hostel Worker / Technician (`worker@dms.com`)
1. **Assigned Work Orders**:
   - View repair tickets assigned to them in their assigned hostel blocks.
   - Click **Start Work**: Sets ticket status to `in_progress` to notify management that repair is underway.
   - Click **Mark Resolved**: Enter resolution notes (e.g. *"Replaced faulty ball valve in bathroom"*) and close ticket.
2. **Staff Leave Self-Service**:
   - Apply for leave directly from their staff dashboard by specifying dates and justification.
   - Track approval status in real-time.

---

### E. Security, Gate Guards & Wardens
1. **Visitor Log Book (`/admin/visitor-logs`)**:
   - Log visitors entering hostel premises: Visitor Name, Phone Number, National ID / Passport, Resident Student Visited, Room Number, and Purpose.
   - Gate guards click **Sign Out** when the visitor leaves to record departure time.
2. **Curfew Infraction Management (`/admin/curfew-logs`)**:
   - Record residents returning past official curfew (e.g. 22:00).
   - System calculates exact minutes late and logs disciplinary action (*Warning, Fine, Dean Referral*).
3. **Room Inventory & Check-In/Out Checklist (`/admin/room-inventories`)**:
   - **Check-In**: Inspect mattress, bed frame, desk, chair, wardrobe, curtains, sockets, and issue door keys.
   - **Check-Out**: Re-inspect before student departs. Any damage automatically calculates a `damage_fee` to deduct from the caution deposit before clearing the resident.

---

### F. Student Resident (`student@dms.com`)
1. **Room Reservation**: Select preferred apartment type (Economy, Standard, Private) and submit booking.
2. **Fee Payment**: Enter payment details (M-Pesa reference code or bank deposit slip) for finance verification.
3. **Room Handover**: Inspect room assets upon arrival and verify inventory checklist.
4. **Maintenance Requests**: Submit repair tickets directly to management if room fixtures malfunction.
