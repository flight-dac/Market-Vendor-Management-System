-- ============================================================
-- Market Vendor Management System - Sample Data
-- Database: SQLite (market.db)
-- ============================================================

-- ============================================================
-- DEFAULT USERS (password: admin123 / officer123)
-- ============================================================
INSERT INTO users (username, email, password_hash, full_name, phone, role, status) VALUES
('admin', 'admin@market.gov.rw', '$2y$10$XwrsSRfBNyhd3dceRGu4n.epfl/qapF3JbQrcqfjMnQ3sQjuUt0DC', 'System Administrator', '+250788100001', 'Admin', 'Active'),
('officer1', 'officer1@market.gov.rw', '$2y$10$QcAe6GA./I.RR.8KE9/hvuEKswPApBy02K09eyhzafoDLeTcla25u', 'Jean Pierre Habimana', '+250788100002', 'Officer', 'Active');

-- ============================================================
-- SAMPLE VENDORS
-- ============================================================
INSERT INTO vendors (full_name, phone, email, national_id, business_type, business_name, address, status) VALUES
('Alice Mukamana', '+250788200001', 'alice.muka@email.rw', '1198012345678901', 'Groceries', 'Mukamana Fresh Produce', 'Kimironko, KG 15 Ave', 'Active'),
('David Niyonzima', '+250788200002', 'david.niyo@email.rw', '1199012345678902', 'Textiles', 'Niyonzima Fabrics', 'Nyabugogo, KN 3 Rd', 'Active'),
('Grace Uwimana', '+250788200003', 'grace.uwimana@email.rw', '1200012345678903', 'Electronics', 'Uwimana Electronics', 'Remera, KG 9 Ave', 'Active'),
('Patrick Mugabo', '+250788200004', 'patrick.muga@email.rw', '1201012345678904', 'Fruits & Vegetables', 'Mugabo Farm Fresh', 'Kimironko, KG 12 Ave', 'Active'),
('Jeannette Nyiraneza', '+250788200005', 'jeannette.nyira@email.rw', '1197012345678905', 'Clothing', 'Nyiraneza Fashion', 'Nyabugogo, KN 5 Rd', 'Active'),
('Emmanuel Habimana', '+250788200006', 'emmanuel.habi@email.rw', '1196012345678906', 'Household Items', 'Habimana Home Supplies', 'Gikondo, KG 8 Ave', 'Active'),
('Chantal Mukeshimana', '+250788200007', 'chantal.muke@email.rw', '1195012345678907', 'Beauty Products', 'Mukeshimana Beauty', 'Remera, KG 10 Ave', 'Active'),
('Pierre Nkurunziza', '+250788200008', 'pierre.nkuru@email.rw', '1202012345678908', 'Hardware', 'Nkurunziza Hardware', 'Gikondo, KG 6 Ave', 'Inactive'),
('Alice Nyirabizimana', '+250788200009', 'alice.nyirabizi@email.rw', '1194012345678909', 'Food & Beverages', 'Nyirabizimana Eatery', 'Kimironko, KG 14 Ave', 'Active'),
('Olivier Bayisenge', '+250788200010', 'olivier.bayi@email.rw', '1193012345678910', 'Accessories', 'Bayisenge Collections', 'Nyabugogo, KN 2 Rd', 'Active');

-- ============================================================
-- SAMPLE STALLS
-- ============================================================
INSERT INTO stalls (stall_number, location, section, size_sqm, monthly_fee, status) VALUES
('A-001', 'Kimironko Market', 'Section A - Fresh Produce', 12.5, 50000.00, 'Occupied'),
('A-002', 'Kimironko Market', 'Section A - Fresh Produce', 10.0, 45000.00, 'Occupied'),
('A-003', 'Kimironko Market', 'Section A - Fresh Produce', 8.0, 35000.00, 'Available'),
('B-001', 'Kimironko Market', 'Section B - Dry Goods', 15.0, 60000.00, 'Occupied'),
('B-002', 'Kimironko Market', 'Section B - Dry Goods', 12.0, 50000.00, 'Available'),
('C-001', 'Nyabugogo Market', 'Section C - Textiles', 20.0, 75000.00, 'Occupied'),
('C-002', 'Nyabugogo Market', 'Section C - Textiles', 18.0, 70000.00, 'Occupied'),
('D-001', 'Remera Market', 'Section D - Electronics', 16.0, 65000.00, 'Occupied'),
('D-002', 'Remera Market', 'Section D - Electronics', 14.0, 55000.00, 'Available'),
('E-001', 'Gikondo Market', 'Section E - Mixed', 25.0, 80000.00, 'Occupied'),
('E-002', 'Gikondo Market', 'Section E - Mixed', 20.0, 70000.00, 'Under Maintenance'),
('F-001', 'Kimironko Market', 'Section F - Beverages', 10.0, 40000.00, 'Occupied'),
('F-002', 'Kimironko Market', 'Section F - Beverages', 10.0, 40000.00, 'Reserved'),
('G-001', 'Nyabugogo Market', 'Section G - Accessories', 8.0, 30000.00, 'Occupied'),
('G-002', 'Nyabugogo Market', 'Section G - Accessories', 8.0, 30000.00, 'Available');

-- ============================================================
-- SAMPLE ALLOCATIONS
-- ============================================================
INSERT INTO allocations (vendor_id, stall_id, assigned_by, start_date, end_date, status) VALUES
(1, 1, 1, '2025-01-15', '2026-01-15', 'Active'),
(2, 5, 1, '2025-02-01', '2026-02-01', 'Active'),
(3, 7, 1, '2025-03-01', '2026-03-01', 'Active'),
(4, 2, 1, '2025-01-20', '2026-01-20', 'Active'),
(5, 6, 1, '2025-02-15', '2026-02-15', 'Active'),
(6, 9, 1, '2025-03-10', '2026-03-10', 'Active'),
(7, 8, 1, '2025-04-01', '2026-04-01', 'Active'),
(8, 10, 2, '2024-06-01', '2025-06-01', 'Expired'),
(9, 12, 1, '2025-05-01', '2026-05-01', 'Active'),
(10, 14, 2, '2025-06-01', '2026-06-01', 'Active');

-- ============================================================
-- ALLOCATION HISTORY
-- ============================================================
INSERT INTO allocation_history (allocation_id, vendor_id, stall_id, action, reason, performed_by) VALUES
(1, 1, 1, 'Created', 'Initial stall assignment', 1),
(2, 2, 5, 'Created', 'Initial stall assignment', 1),
(3, 3, 7, 'Created', 'Initial stall assignment', 1),
(4, 4, 2, 'Created', 'Initial stall assignment', 1),
(5, 5, 6, 'Created', 'Initial stall assignment', 1),
(6, 6, 9, 'Created', 'Initial stall assignment', 1),
(7, 7, 8, 'Created', 'Initial stall assignment', 1),
(8, 8, 10, 'Created', 'Initial stall assignment', 2),
(9, 9, 12, 'Created', 'Initial stall assignment', 1),
(10, 10, 14, 'Created', 'Initial stall assignment', 2);

-- ============================================================
-- SAMPLE PAYMENTS
-- ============================================================
INSERT INTO payments (vendor_id, allocation_id, amount, payment_date, payment_month, payment_method, transaction_ref, receipt_number) VALUES
(1, 1, 50000.00, '2025-05-05', '2025-05', 'Mobile Money', 'MM2505001', 'RCPT-2025-0001'),
(1, 1, 50000.00, '2025-06-03', '2025-06', 'Mobile Money', 'MM2506001', 'RCPT-2025-0002'),
(1, 1, 50000.00, '2025-07-05', '2025-07', 'Cash', 'CASH-001', 'RCPT-2025-0003'),
(2, 2, 75000.00, '2025-05-10', '2025-05', 'Bank Transfer', 'BT2505001', 'RCPT-2025-0004'),
(2, 2, 75000.00, '2025-06-08', '2025-06', 'Mobile Money', 'MM2506002', 'RCPT-2025-0005'),
(3, 3, 65000.00, '2025-05-15', '2025-05', 'Mobile Money', 'MM2505003', 'RCPT-2025-0006'),
(3, 3, 65000.00, '2025-06-12', '2025-06', 'Cash', 'CASH-002', 'RCPT-2025-0007'),
(4, 4, 45000.00, '2025-05-08', '2025-05', 'Mobile Money', 'MM2505004', 'RCPT-2025-0008'),
(4, 4, 45000.00, '2025-06-10', '2025-06', 'Mobile Money', 'MM2506005', 'RCPT-2025-0009'),
(5, 5, 70000.00, '2025-05-20', '2025-05', 'Bank Transfer', 'BT2505002', 'RCPT-2025-0010'),
(5, 5, 70000.00, '2025-06-18', '2025-06', 'Mobile Money', 'MM2506006', 'RCPT-2025-0011'),
(6, 6, 80000.00, '2025-05-25', '2025-05', 'Cash', 'CASH-002', 'RCPT-2025-0012'),
(7, 7, 55000.00, '2025-05-12', '2025-05', 'Mobile Money', 'MM2505007', 'RCPT-2025-0013'),
(9, 9, 40000.00, '2025-06-05', '2025-06', 'Mobile Money', 'MM2506008', 'RCPT-2025-0014'),
(10, 10, 30000.00, '2025-06-15', '2025-06', 'Cash', 'CASH-004', 'RCPT-2025-0015');

-- ============================================================
-- SAMPLE NOTIFICATIONS
-- ============================================================
INSERT INTO notifications (type, title, message, related_module, related_id) VALUES
('new_vendor', 'New Vendor Registered', 'Alice Nyirabizimana has been registered as a new vendor.', 'vendors', 9),
('payment_overdue', 'Payment Overdue', 'Emmanuel Habimana has an overdue payment for July 2025.', 'payments', 6),
('allocation_expiring', 'Allocation Expiring Soon', 'Pierre Nkurunziza''s stall allocation expires in 30 days.', 'allocations', 8),
('system', 'System Setup Complete', 'Market Vendor Management System has been successfully initialized.', NULL, NULL);

-- ============================================================
-- SAMPLE AUDIT LOGS
-- ============================================================
INSERT INTO audit_logs (user_id, action, module, record_id, description, ip_address) VALUES
(1, 'Login', 'Auth', NULL, 'User admin logged into the system', '127.0.0.1'),
(1, 'Create', 'Vendors', 1, 'Created vendor: Alice Mukamana', '127.0.0.1'),
(1, 'Create', 'Allocations', 1, 'Assigned stall A-001 to Alice Mukamana', '127.0.0.1'),
(1, 'Create', 'Payments', 1, 'Recorded payment of 50,000 RWF from Alice Mukamana', '127.0.0.1'),
(2, 'Login', 'Auth', NULL, 'User officer1 logged into the system', '127.0.0.1');
