# Market Vendor Management System - System Documentation

---

## Data Flow Diagram (DFD)

### Context Diagram (Level 0)
The Market Vendor Management System interacts with three main external entities:

```
                    +-------------------+
                    |                   |
    +---------------+   Market Vendor   +---------------+
    |               |   Management      |               |
    |               |   System          |               |
    |               |                   |               |
    |               +--------+----------+               |
    |                        |                          |
    v                        v                          v
+--------+              +----------+              +----------+
| Admin  |              | Officer  |              | Vendors  |
+--------+              +----------+              +----------+
```

**External Entities:**
- **Admin**: Full system access, user management, reports, configuration
- **Officer**: Manages vendors, stalls, allocations, payments
- **Vendors**: Receive allocation notifications, make payments

### Level 1 DFD - Major Processes

```
                    +-------------------+
                    |   1.0             |
                    | Authentication    |
                    +--------+----------+
                             |
                             v
                    +-------------------+
                    |   2.0             |
                    | Vendor Management +----> Vendors DB
                    +--------+----------+
                             |
              +--------------+--------------+
              |              |              |
              v              v              v
     +----------+     +-----------+    +----------+
     | 3.0      |     | 4.0       |    | 5.0      |
     | Stall    |     |Allocation |    | Payment  |
     | Mgmt     |     | Mgmt      |    | Mgmt     |
     +----+-----+     +-----+-----+    +----+-----+
          |                 |               |
     Stalls DB         Alloc DB         Payments DB
```

**Process Descriptions:**
1. **1.0 Authentication**: Login/logout, session management, role verification
2. **2.0 Vendor Management**: Register, update, view, suspend vendors
3. **3.0 Stall Management**: Add, edit, assign status to market stalls
4. **4.0 Allocation Management**: Assign stalls, transfer, cancel, track history
5. **5.0 Payment Management**: Record payments, generate receipts, track overdue

### Level 2 DFD - Detailed Data Flows

**Vendor Registration (Process 2.1):**
```
Admin/Officer --> Registration Form --> Validate Input --> Check Duplicates 
    --> Insert to Vendors DB --> Create Notification --> Confirm Success
```

**Payment Recording (Process 5.1):**
```
Officer --> Select Vendor --> Verify Allocation --> Enter Amount 
    --> Select Month --> Generate Receipt --> Insert to Payments DB 
    --> Update Payment Status --> Print Receipt
```

**Stall Allocation (Process 4.1):**
```
Officer --> Select Vendor --> Select Available Stall --> Set Dates 
    --> Validate Availability --> Insert Allocation --> Update Stall Status to 'Occupied'
    --> Record in History --> Confirm Success
```

---

## 1. Introduction

### 1.1 Purpose
The Market Vendor Management System (MVMS) is a web-based application designed to digitize the management of vendors, stalls, payments, and allocations for local markets in Kigali, Rwanda. The system replaces manual paper-based processes with an efficient, secure, and user-friendly digital platform.

### 1.2 Scope
The system provides comprehensive functionality for:
- Vendor registration and management
- Stall allocation and tracking
- Payment recording and receipt generation
- User management with role-based access
- Reporting and data export
- Dashboard analytics with visual charts

### 1.3 Target Users
- **Market Administrators**: Full system access including user management and reporting
- **Market Officers**: Day-to-day operations for vendor and payment management

## 2. System Architecture

### 2.1 Technology Stack
| Component | Technology |
|-----------|------------|
| Frontend | HTML5, CSS3, JavaScript, Bootstrap 5 |
| Backend | PHP 7.4+ (PDO for database access) |
| Database | MySQL 5.7+ / MariaDB 10.3+ |
| Web Server | Apache 2.4+ |
| Charts | Chart.js 4.4 |
| Icons | Bootstrap Icons, Font Awesome |
| Data Tables | DataTables |

### 2.2 Architecture Pattern
The system follows an MVC-inspired architecture:
- **Model**: Database tables and queries (PDO prepared statements)
- **View**: PHP files with embedded HTML/CSS/JS
- **Controller**: PHP scripts handling business logic, input validation, and data processing

### 2.3 Directory Structure
```
market-management-system/
├── config/             # Application and database configuration
│   ├── database.php    # PDO database connection
│   └── app.php        # Application constants
├── assets/            # Static resources
│   ├── css/style.css  # Custom styles (green/orange/purple theme)
│   ├── js/main.js     # Core JavaScript functionality
│   └── js/chart.js    # Chart.js dashboard charts
├── includes/          # Reusable components
│   ├── header.php     # HTML head, meta, CSS links
│   ├── footer.php     # JS scripts, closing tags
│   ├── sidebar.php    # Navigation sidebar + top navbar
│   ├── functions.php  # Helper functions (formatting, alerts, pagination)
│   └── auth_check.php # Session validation
├── auth/              # Authentication
│   ├── login.php      # Login form with password_verify()
│   └── logout.php     # Session destruction
├── vendors/           # Vendor CRUD (index, create, edit, view, delete)
├── stalls/            # Stall CRUD (index, create, edit, view, delete)
├── allocations/       # Allocation management (index, create, view, transfer, cancel)
├── payments/          # Payment management (index, create, receipt, history)
├── users/             # User management (Admin only)
├── reports/           # Reports and exports (view, Excel, CSV, PDF)
├── notifications/     # AJAX notification endpoints
├── database/          # SQL files
│   ├── schema.sql     # Database schema (7 tables)
│   └── seed.sql       # Sample data for testing
├── documentation/     # Documentation
│   ├── installation_guide.md
│   └── system_documentation.md
├── search.php         # Global search across all modules
├── settings.php       # Password change and system info
└── .htaccess          # Security rules and URL optimization
```

## 3. Database Design

### 3.1 Entity Relationship Diagram (ERD)
```
┌───────────┐     ┌──────────────┐     ┌───────────┐
│   users   │     │   vendors    │     │   stalls   │
├───────────┤     ├──────────────┤     ├───────────┤
│ user_id PK│──┐  │ vendor_id PK │──┐  │ stall_id PK│
│ username  │  │  │ full_name    │  │  │ stall_no   │
│ password  │  │  │ phone        │  │  │ location   │
│ role      │  │  │ national_id  │  │  │ status     │
│ status    │  │  │ business_type│  │  │ monthly_fee│
└───────────┘  │  │ status       │  │  └───────────┘
               │  └──────┬───────┘  │       │
               │         │          │       │
               │  ┌──────┴──────────┴───┐   │
               │  │    allocations     │   │
               │  ├────────────────────┤   │
               └──│ allocation_id PK   │   │
                  │ vendor_id FK       │───┘
                  │ stall_id FK        │───┘
                  │ status             │
                  │ start_date         │
                  │ end_date           │
                  └────────┬───────────┘
                           │
                  ┌────────┴───────────┐
                  │  allocation_history │
                  ├────────────────────┤
                  │ history_id PK      │
                  │ allocation_id FK   │
                  │ action             │
                  └────────────────────┘

┌───────────────┐    ┌────────────────┐
│   payments    │    │  audit_logs    │
├───────────────┤    ├────────────────┤
│ payment_id PK │    │ log_id PK      │
│ vendor_id FK  │─── │ user_id FK     │
│ allocation FK │    │ action         │
│ amount        │    │ module         │
│ receipt_no    │    │ description    │
│ payment_month │    │ created_at     │
└───────────────┘    └────────────────┘

┌────────────────┐
│ notifications │
├────────────────┤
│ notif_id PK    │
│ type           │
│ title          │
│ message        │
│ is_read        │
└────────────────┘
```

### 3.2 Table Specifications

#### users
| Column | Type | Description |
|--------|------|-------------|
| user_id | INT (PK, AUTO_INCREMENT) | Primary key |
| username | VARCHAR(50) UNIQUE | Login username |
| email | VARCHAR(100) UNIQUE | User email |
| password_hash | VARCHAR(255) | bcrypt hashed password |
| full_name | VARCHAR(100) | Display name |
| role | ENUM('Admin','Officer') | Access level |
| status | ENUM('Active','Inactive') | Account status |
| last_login | DATETIME | Last login timestamp |

#### vendors
| Column | Type | Description |
|--------|------|-------------|
| vendor_id | INT (PK) | Primary key |
| full_name | VARCHAR(100) | Vendor's full name |
| phone | VARCHAR(20) | Contact number |
| email | VARCHAR(100) | Email address |
| national_id | VARCHAR(30) UNIQUE | Rwanda National ID |
| business_type | VARCHAR(80) | Type of business |
| registration_date | DATE | Date of registration |

#### stalls
| Column | Type | Description |
|--------|------|-------------|
| stall_id | INT (PK) | Primary key |
| stall_number | VARCHAR(20) UNIQUE | Stall identifier (e.g., A-001) |
| location | VARCHAR(100) | Market location |
| size_sqm | DECIMAL(6,2) | Stall size |
| monthly_fee | DECIMAL(12,2) | Monthly rental fee |
| status | ENUM('Available','Occupied','Under Maintenance','Reserved') | Current status |

#### allocations
| Column | Type | Description |
|--------|------|-------------|
| allocation_id | INT (PK) | Primary key |
| vendor_id | INT (FK) | References vendors |
| stall_id | INT (FK) | References stalls |
| start_date | DATE | Allocation start |
| end_date | DATE | Allocation end (nullable) |
| status | ENUM('Active','Transferred','Cancelled','Expired') | Current status |

#### payments
| Column | Type | Description |
|--------|------|-------------|
| payment_id | INT (PK) | Primary key |
| vendor_id | INT (FK) | References vendors |
| amount | DECIMAL(12,2) | Payment amount |
| payment_month | VARCHAR(7) | YYYY-MM format |
| receipt_number | VARCHAR(50) UNIQUE | Auto-generated receipt |
| payment_method | ENUM | Cash, Mobile Money, etc. |

## 4. Security Features

### 4.1 Authentication
- Password hashing using `password_hash()` with bcrypt (PASSWORD_DEFAULT)
- Password verification using `password_verify()`
- Session-based authentication with timeout (1 hour)
- Role-based access control (Admin / Officer)

### 4.2 SQL Injection Prevention
- All database queries use PDO prepared statements with parameterized queries
- No direct string interpolation in SQL queries

### 4.3 Input Validation
- Server-side validation on all form submissions
- Input sanitization using `htmlspecialchars()` and custom `sanitize()` function
- Email validation using `filter_var()`

### 4.4 Session Security
- Session timeout after 1 hour of inactivity
- Session regeneration on login
- HTTP-only session cookies
- Session name customization

### 4.5 Access Control
- Admin-only pages check `isAdmin()` function
- Direct URL access to admin features blocked for Officer role
- Delete operations restricted to Admin role

## 5. Module Descriptions

### 5.1 Dashboard
- Real-time statistics (vendors, stalls, allocations, payments)
- Chart.js visualizations (payment trends, vendor registrations, stall distribution)
- Recent allocations and payments tables
- Overdue payments alert
- Recent activities timeline from audit logs

### 5.2 Vendors Module
- Full CRUD operations
- Search by name, phone, ID, business type
- Status filter (Active, Inactive, Suspended)
- Duplicate National ID validation
- Auto-notification on new vendor registration

### 5.3 Stalls Module
- Full CRUD operations
- Status management (Available, Occupied, Maintenance, Reserved)
- Location and section management
- Automatic status updates on allocation/transfer/cancellation

### 5.4 Allocations Module
- Assign stalls to vendors with availability validation
- Prevent duplicate active allocations
- Transfer vendors between stalls
- Cancel allocations with reason
- Complete allocation history tracking

### 5.5 Payments Module
- Record payments with receipt auto-generation
- Monthly payment tracking
- Multiple payment methods (Cash, Mobile Money, Bank Transfer, Cheque)
- Professional receipt view with print support
- Payment history per vendor with summary statistics

### 5.6 Reports Module
- Detailed reports for vendors, payments, stalls, allocations
- Filter by status, month, location, etc.
- Export to Excel (.xls), CSV, and PDF (printable format)

### 5.7 Users Module (Admin only)
- Create, edit, delete system users
- Role assignment (Admin, Officer)
- Password hashing for new and updated passwords
- Activity tracking per user

### 5.8 Global Search
- Unified search across vendors, stalls, allocations, and payments
- Result grouping by module
- Quick links to detailed views

## 6. User Roles

### 6.1 Admin
- Full access to all modules
- User management (create, edit, delete users)
- Can delete vendors and stalls
- Access to settings and system information

### 6.2 Officer
- Dashboard view
- Vendor management (create, edit, view)
- Stall management (create, edit, view)
- Allocation management (create, transfer, cancel)
- Payment management (create, view receipts)
- Reports and exports
- Cannot delete records or manage users

## 7. Color Scheme
| Element | Color | Hex Code |
|---------|-------|----------|
| Primary | Green | #2E7D32 |
| Primary Dark | Dark Green | #1B5E20 |
| Secondary | Orange | #FF9800 |
| Accent | Purple | #6A1B9A |
| Background | Light Gray | #F5F5F5 |
| Text | Dark | #212121 |
| Success | Green | #4CAF50 |
| Warning | Orange | #FF9800 |
| Danger | Red | #F44336 |

## 8. Testing Information

### 8.1 Default Accounts
| Username | Password | Role |
|----------|----------|------|
| admin | admin123 | Admin |
| officer1 | officer123 | Officer |

### 8.2 Sample Data
- 10 vendors with diverse business types
- 15 stalls across 4 market locations
- 10 active allocations with history
- 15 payment records across multiple months
- Sample notifications and audit logs
