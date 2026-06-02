-- ============================================================
-- Market Vendor Management System - Database Schema
-- Database: SQLite (market.db)
-- Run against the SQLite database file via:
--   sqlite3 database/market.db < database/schema.sql
-- Description: Complete schema for Kigali market vendor management
-- ============================================================

-- Enable foreign key enforcement
PRAGMA foreign_keys = ON;

-- ============================================================
-- USERS TABLE
-- Stores system users with role-based access control
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    user_id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    full_name TEXT NOT NULL,
    phone TEXT,
    role TEXT NOT NULL DEFAULT 'Officer' CHECK(role IN ('Admin', 'Officer')),
    status TEXT NOT NULL DEFAULT 'Active' CHECK(status IN ('Active', 'Inactive')),
    last_login TEXT,
    created_at TEXT DEFAULT (datetime('now')),
    updated_at TEXT DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_users_role ON users(role);
CREATE INDEX IF NOT EXISTS idx_users_status ON users(status);

-- Trigger to auto-update updated_at on row modification
CREATE TRIGGER IF NOT EXISTS trg_users_updated
    AFTER UPDATE ON users
    FOR EACH ROW
BEGIN
    UPDATE users SET updated_at = datetime('now') WHERE user_id = OLD.user_id;
END;

-- ============================================================
-- VENDORS TABLE
-- Stores vendor/business owner information
-- ============================================================
CREATE TABLE IF NOT EXISTS vendors (
    vendor_id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    phone TEXT NOT NULL,
    email TEXT,
    national_id TEXT NOT NULL UNIQUE,
    business_type TEXT NOT NULL,
    business_name TEXT,
    address TEXT,
    registration_date TEXT NOT NULL DEFAULT (date('now')),
    status TEXT NOT NULL DEFAULT 'Active' CHECK(status IN ('Active', 'Inactive', 'Suspended')),
    notes TEXT,
    created_by INTEGER,
    created_at TEXT DEFAULT (datetime('now')),
    updated_at TEXT DEFAULT (datetime('now')),
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_vendors_status ON vendors(status);
CREATE INDEX IF NOT EXISTS idx_vendors_business_type ON vendors(business_type);
CREATE INDEX IF NOT EXISTS idx_vendors_phone ON vendors(phone);
CREATE INDEX IF NOT EXISTS idx_vendors_national_id ON vendors(national_id);

CREATE TRIGGER IF NOT EXISTS trg_vendors_updated
    AFTER UPDATE ON vendors
    FOR EACH ROW
BEGIN
    UPDATE vendors SET updated_at = datetime('now') WHERE vendor_id = OLD.vendor_id;
END;

-- ============================================================
-- STALLS TABLE
-- Manages market stall/location information
-- ============================================================
CREATE TABLE IF NOT EXISTS stalls (
    stall_id INTEGER PRIMARY KEY AUTOINCREMENT,
    stall_number TEXT NOT NULL UNIQUE,
    location TEXT NOT NULL,
    section TEXT,
    size_sqm REAL NOT NULL DEFAULT 0,
    monthly_fee REAL NOT NULL DEFAULT 0,
    status TEXT NOT NULL DEFAULT 'Available' CHECK(status IN ('Available', 'Occupied', 'Under Maintenance', 'Reserved')),
    description TEXT,
    created_at TEXT DEFAULT (datetime('now')),
    updated_at TEXT DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_stalls_status ON stalls(status);
CREATE INDEX IF NOT EXISTS idx_stalls_location ON stalls(location);
CREATE INDEX IF NOT EXISTS idx_stalls_section ON stalls(section);

CREATE TRIGGER IF NOT EXISTS trg_stalls_updated
    AFTER UPDATE ON stalls
    FOR EACH ROW
BEGIN
    UPDATE stalls SET updated_at = datetime('now') WHERE stall_id = OLD.stall_id;
END;

-- ============================================================
-- ALLOCATIONS TABLE
-- Manages stall-to-vendor assignments, transfers, cancellations
-- ============================================================
CREATE TABLE IF NOT EXISTS allocations (
    allocation_id INTEGER PRIMARY KEY AUTOINCREMENT,
    vendor_id INTEGER NOT NULL,
    stall_id INTEGER NOT NULL,
    assigned_by INTEGER,
    allocation_date TEXT NOT NULL DEFAULT (date('now')),
    start_date TEXT NOT NULL,
    end_date TEXT,
    status TEXT NOT NULL DEFAULT 'Active' CHECK(status IN ('Active', 'Transferred', 'Cancelled', 'Expired')),
    transfer_reason TEXT,
    cancellation_reason TEXT,
    created_at TEXT DEFAULT (datetime('now')),
    updated_at TEXT DEFAULT (datetime('now')),
    FOREIGN KEY (vendor_id) REFERENCES vendors(vendor_id) ON DELETE CASCADE,
    FOREIGN KEY (stall_id) REFERENCES stalls(stall_id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_by) REFERENCES users(user_id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_allocations_status ON allocations(status);
CREATE INDEX IF NOT EXISTS idx_allocations_date ON allocations(allocation_date);
CREATE INDEX IF NOT EXISTS idx_allocations_vendor ON allocations(vendor_id);
CREATE INDEX IF NOT EXISTS idx_allocations_stall ON allocations(stall_id);

CREATE TRIGGER IF NOT EXISTS trg_allocations_updated
    AFTER UPDATE ON allocations
    FOR EACH ROW
BEGIN
    UPDATE allocations SET updated_at = datetime('now') WHERE allocation_id = OLD.allocation_id;
END;

-- ============================================================
-- ALLOCATION HISTORY TABLE
-- Tracks allocation changes (transfers, cancellations)
-- ============================================================
CREATE TABLE IF NOT EXISTS allocation_history (
    history_id INTEGER PRIMARY KEY AUTOINCREMENT,
    allocation_id INTEGER NOT NULL,
    vendor_id INTEGER NOT NULL,
    stall_id INTEGER NOT NULL,
    action TEXT NOT NULL CHECK(action IN ('Created', 'Transferred', 'Cancelled', 'Expired')),
    previous_stall_id INTEGER,
    new_stall_id INTEGER,
    reason TEXT,
    performed_by INTEGER,
    action_date TEXT DEFAULT (datetime('now')),
    FOREIGN KEY (allocation_id) REFERENCES allocations(allocation_id) ON DELETE CASCADE,
    FOREIGN KEY (vendor_id) REFERENCES vendors(vendor_id) ON DELETE CASCADE,
    FOREIGN KEY (stall_id) REFERENCES stalls(stall_id) ON DELETE CASCADE,
    FOREIGN KEY (performed_by) REFERENCES users(user_id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_history_allocation ON allocation_history(allocation_id);
CREATE INDEX IF NOT EXISTS idx_history_action ON allocation_history(action);

-- ============================================================
-- PAYMENTS TABLE
-- Records all payments with receipt tracking
-- ============================================================
CREATE TABLE IF NOT EXISTS payments (
    payment_id INTEGER PRIMARY KEY AUTOINCREMENT,
    vendor_id INTEGER NOT NULL,
    allocation_id INTEGER,
    amount REAL NOT NULL,
    payment_date TEXT NOT NULL DEFAULT (date('now')),
    payment_month TEXT NOT NULL, -- Format: YYYY-MM
    payment_method TEXT NOT NULL DEFAULT 'Cash' CHECK(payment_method IN ('Cash', 'Mobile Money', 'Bank Transfer', 'Cheque')),
    transaction_ref TEXT,
    receipt_number TEXT NOT NULL UNIQUE,
    notes TEXT,
    recorded_by INTEGER,
    created_at TEXT DEFAULT (datetime('now')),
    updated_at TEXT DEFAULT (datetime('now')),
    FOREIGN KEY (vendor_id) REFERENCES vendors(vendor_id) ON DELETE CASCADE,
    FOREIGN KEY (allocation_id) REFERENCES allocations(allocation_id) ON DELETE SET NULL,
    FOREIGN KEY (recorded_by) REFERENCES users(user_id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_payments_date ON payments(payment_date);
CREATE INDEX IF NOT EXISTS idx_payments_month ON payments(payment_month);
CREATE INDEX IF NOT EXISTS idx_payments_vendor ON payments(vendor_id);
CREATE INDEX IF NOT EXISTS idx_payments_method ON payments(payment_method);
CREATE INDEX IF NOT EXISTS idx_payments_receipt ON payments(receipt_number);

CREATE TRIGGER IF NOT EXISTS trg_payments_updated
    AFTER UPDATE ON payments
    FOR EACH ROW
BEGIN
    UPDATE payments SET updated_at = datetime('now') WHERE payment_id = OLD.payment_id;
END;

-- ============================================================
-- AUDIT LOGS TABLE
-- Tracks all system activities for security and reporting
-- ============================================================
CREATE TABLE IF NOT EXISTS audit_logs (
    log_id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    action TEXT NOT NULL,
    module TEXT NOT NULL,
    record_id INTEGER,
    description TEXT,
    ip_address TEXT,
    user_agent TEXT,
    created_at TEXT DEFAULT (datetime('now')),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_audit_action ON audit_logs(action);
CREATE INDEX IF NOT EXISTS idx_audit_module ON audit_logs(module);
CREATE INDEX IF NOT EXISTS idx_audit_created ON audit_logs(created_at);
CREATE INDEX IF NOT EXISTS idx_audit_user ON audit_logs(user_id);

-- ============================================================
-- NOTIFICATIONS TABLE
-- Stores system notifications for the admin dashboard
-- ============================================================
CREATE TABLE IF NOT EXISTS notifications (
    notification_id INTEGER PRIMARY KEY AUTOINCREMENT,
    type TEXT NOT NULL CHECK(type IN ('payment_overdue', 'allocation_expiring', 'new_vendor', 'system')),
    title TEXT NOT NULL,
    message TEXT NOT NULL,
    related_module TEXT,
    related_id INTEGER,
    is_read INTEGER NOT NULL DEFAULT 0,
    created_at TEXT DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_notifications_read ON notifications(is_read);
CREATE INDEX IF NOT EXISTS idx_notifications_type ON notifications(type);
CREATE INDEX IF NOT EXISTS idx_notifications_created ON notifications(created_at);
