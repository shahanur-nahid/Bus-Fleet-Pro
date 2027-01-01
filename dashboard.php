<?php
require_once 'auth.php';
require_once 'data_handler.php';
requireLogin();

$role = getRole();
$name = getUserName();

$buses = loadData('buses');
$staff = loadData('staff');
$income = loadData('income');
$diesel = loadData('diesel');
$repairs = loadData('repairs');
$attendance = loadData('attendance');
$payments = loadData('payments');

// Stats
$totalBuses = count($buses);
$activeBuses = count(array_filter($buses, fn($b) => $b['status'] === 'active'));
$totalStaff = count($staff);
$currentMonth = date('Y-m');

$monthIncome = array_sum(array_map(fn($i) => floatval($i['amount']), array_filter($income, fn($i) => substr($i['date'], 0, 7) === $currentMonth)));
$monthDiesel = array_sum(array_map(fn($d) => floatval($d['amount']), array_filter($diesel, fn($d) => substr($d['date'], 0, 7) === $currentMonth)));
$monthRepairs = array_sum(array_map(fn($r) => floatval($r['amount']), array_filter($repairs, fn($r) => substr($r['date'], 0, 7) === $currentMonth)));
$monthProfit = $monthIncome - $monthDiesel - $monthRepairs;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BusFleet Pro — Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,400&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #080c18;
            --surface: #0d1526;
            --card: #111827;
            --card2: #131d30;
            --accent: #f59e0b;
            --accent2: #3b82f6;
            --green: #10b981;
            --red: #ef4444;
            --text: #f1f5f9;
            --muted: #64748b;
            --border: #1a2744;
            --sidebar-w: 260px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        html { height: 100%; }

        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: var(--surface); }
        ::-webkit-scrollbar-thumb { background: #1e3a5f; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--accent); }

        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            overflow-x: hidden;
        }

        /* SIDEBAR */
        .sidebar {
            width: var(--sidebar-w);
            background: var(--surface);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            z-index: 100;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .sidebar-brand {
            padding: 28px 24px 20px;
            border-bottom: 1px solid var(--border);
        }

        .sidebar-brand .logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo-icon {
            width: 42px;
            height: 42px;
            background: linear-gradient(135deg, var(--accent), #d97706);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }

        .logo-text h1 {
            font-family: 'Syne', sans-serif;
            font-size: 16px;
            font-weight: 800;
            color: var(--text);
        }

        .logo-text p {
            font-size: 11px;
            color: var(--muted);
        }

        .user-info {
            padding: 16px 24px;
            border-bottom: 1px solid var(--border);
        }

        .user-badge {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: <?= isOwner() ? 'linear-gradient(135deg, #f59e0b, #d97706)' : 'linear-gradient(135deg, #3b82f6, #1d4ed8)' ?>;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }

        .user-details h3 {
            font-size: 13px;
            font-weight: 600;
            color: var(--text);
        }

        .role-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            background: <?= isOwner() ? 'rgba(245,158,11,0.15)' : 'rgba(59,130,246,0.15)' ?>;
            color: <?= isOwner() ? 'var(--accent)' : 'var(--accent2)' ?>;
        }

        nav {
            flex: 1;
            padding: 16px 0;
        }

        .nav-section {
            padding: 8px 24px 4px;
            font-size: 10px;
            font-weight: 600;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 1.5px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 24px;
            color: var(--muted);
            text-decoration: none;
            font-size: 14px;
            font-weight: 400;
            transition: all 0.15s;
            cursor: pointer;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
        }

        .nav-item:hover {
            color: var(--text);
            background: rgba(255,255,255,0.04);
        }

        .nav-item.active {
            color: var(--accent);
            background: rgba(245,158,11,0.08);
            border-right: 2px solid var(--accent);
        }

        .nav-item .icon { font-size: 17px; width: 20px; text-align: center; }

        .nav-item .owner-only {
            margin-left: auto;
            font-size: 9px;
            background: rgba(245,158,11,0.15);
            color: var(--accent);
            padding: 2px 6px;
            border-radius: 4px;
        }

        .sidebar-footer {
            padding: 16px 24px;
            border-top: 1px solid var(--border);
        }

        .logout-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            background: rgba(239,68,68,0.08);
            border: 1px solid rgba(239,68,68,0.2);
            border-radius: 10px;
            color: #fca5a5;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.2s;
            width: 100%;
            cursor: pointer;
        }

        .logout-btn:hover {
            background: rgba(239,68,68,0.15);
        }

        /* MAIN CONTENT */
        .main {
            margin-left: var(--sidebar-w);
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            overflow-y: auto;
            overflow-x: hidden;
            width: calc(100% - var(--sidebar-w));
        }

        .topbar {
            padding: 20px 32px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: var(--surface);
            position: sticky;
            top: 0;
            z-index: 50;
            flex-shrink: 0;
        }

        .page-title {
            font-family: 'Syne', sans-serif;
            font-size: 22px;
            font-weight: 700;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .date-badge {
            font-size: 13px;
            color: var(--muted);
        }

        .content {
            padding: 32px;
            flex: 1;
        }

        /* SECTIONS */
        .section { display: none; }
        .section.active { display: block; }

        /* STATS GRID */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px;
            position: relative;
            overflow: hidden;
            transition: transform 0.2s;
        }

        .stat-card:hover { transform: translateY(-3px); }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
        }

        .stat-card.yellow::before { background: linear-gradient(90deg, var(--accent), transparent); }
        .stat-card.blue::before { background: linear-gradient(90deg, var(--accent2), transparent); }
        .stat-card.green::before { background: linear-gradient(90deg, var(--green), transparent); }
        .stat-card.red::before { background: linear-gradient(90deg, var(--red), transparent); }

        .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-bottom: 16px;
        }

        .stat-card.yellow .stat-icon { background: rgba(245,158,11,0.12); }
        .stat-card.blue .stat-icon { background: rgba(59,130,246,0.12); }
        .stat-card.green .stat-icon { background: rgba(16,185,129,0.12); }
        .stat-card.red .stat-icon { background: rgba(239,68,68,0.12); }

        .stat-value {
            font-family: 'Syne', sans-serif;
            font-size: 28px;
            font-weight: 800;
            margin-bottom: 4px;
        }

        .stat-card.yellow .stat-value { color: var(--accent); }
        .stat-card.blue .stat-value { color: var(--accent2); }
        .stat-card.green .stat-value { color: var(--green); }
        .stat-card.red .stat-value { color: var(--red); }

        .stat-label {
            font-size: 13px;
            color: var(--muted);
        }

        /* TABLES */
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            overflow: hidden;
            margin-bottom: 24px;
        }

        .table-wrap { overflow-x: auto; width: 100%; }

        .card-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card-title {
            font-family: 'Syne', sans-serif;
            font-size: 16px;
            font-weight: 700;
        }

        .btn {
            padding: 9px 18px;
            border-radius: 10px;
            font-family: 'Syne', sans-serif;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--accent), #d97706);
            color: #0a0e1a;
        }

        .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(245,158,11,0.35); }

        .btn-blue {
            background: rgba(59,130,246,0.15);
            color: var(--accent2);
            border: 1px solid rgba(59,130,246,0.3);
        }

        .btn-red {
            background: rgba(239,68,68,0.1);
            color: #fca5a5;
            border: 1px solid rgba(239,68,68,0.2);
        }

        .btn-green {
            background: rgba(16,185,129,0.1);
            color: var(--green);
            border: 1px solid rgba(16,185,129,0.2);
        }

        .btn-sm { padding: 6px 12px; font-size: 12px; }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 480px;
        }

        thead th {
            padding: 12px 20px;
            text-align: left;
            font-size: 11px;
            font-weight: 600;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 1px;
            background: rgba(255,255,255,0.02);
            border-bottom: 1px solid var(--border);
        }

        tbody td {
            padding: 14px 20px;
            font-size: 14px;
            border-bottom: 1px solid rgba(26,39,68,0.5);
        }

        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover td { background: rgba(255,255,255,0.02); }

        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-active { background: rgba(16,185,129,0.12); color: var(--green); }
        .badge-maintenance { background: rgba(245,158,11,0.12); color: var(--accent); }
        .badge-inactive { background: rgba(239,68,68,0.1); color: #fca5a5; }
        .badge-present { background: rgba(16,185,129,0.12); color: var(--green); }
        .badge-absent { background: rgba(239,68,68,0.1); color: #fca5a5; }
        .badge-paid { background: rgba(16,185,129,0.12); color: var(--green); }
        .badge-pending { background: rgba(245,158,11,0.12); color: var(--accent); }

        /* FORMS */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .form-group.full { grid-column: 1 / -1; }

        .form-label {
            font-size: 12px;
            font-weight: 600;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        .form-control {
            padding: 11px 14px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 10px;
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            outline: none;
            transition: all 0.2s;
        }

        .form-control:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(245,158,11,0.1);
        }

        .form-control option { background: var(--card); }

        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 8px;
        }

        /* MODAL */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.7);
            z-index: 200;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(4px);
        }

        .modal-overlay.open { display: flex; }

        .modal {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 32px;
            width: 90%;
            max-width: 540px;
            max-height: 85vh;
            overflow-y: auto;
            animation: modalIn 0.25s ease;
        }

        @keyframes modalIn {
            from { opacity: 0; transform: scale(0.95) translateY(10px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }

        .modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
        }

        .modal-title {
            font-family: 'Syne', sans-serif;
            font-size: 18px;
            font-weight: 700;
        }

        .modal-close {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: rgba(255,255,255,0.05);
            border: none;
            color: var(--muted);
            cursor: pointer;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-close:hover { background: rgba(255,255,255,0.1); color: var(--text); }

        /* ALERT */
        .alert {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .alert-success { background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.25); color: var(--green); }
        .alert-error { background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.25); color: #fca5a5; }
        .alert-warning { background: rgba(245,158,11,0.1); border: 1px solid rgba(245,158,11,0.25); color: var(--accent); }

        /* ACCESS DENIED */
        .access-denied {
            text-align: center;
            padding: 60px 20px;
        }

        .access-denied .icon { font-size: 64px; margin-bottom: 16px; }
        .access-denied h2 { font-family: 'Syne', sans-serif; color: var(--accent); margin-bottom: 8px; }
        .access-denied p { color: var(--muted); }

        /* SUMMARY CARDS ROW */
        .summary-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }

        .summary-card {
            background: var(--card2);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
        }

        .summary-card .val {
            font-family: 'Syne', sans-serif;
            font-size: 22px;
            font-weight: 700;
            color: var(--accent);
        }

        .summary-card .lbl { font-size: 12px; color: var(--muted); margin-top: 4px; }

        /* TABS */
        .tabs {
            display: flex;
            gap: 4px;
            background: var(--surface);
            border-radius: 10px;
            padding: 4px;
            margin-bottom: 24px;
            width: fit-content;
        }

        .tab {
            padding: 8px 18px;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            border: none;
            background: transparent;
            color: var(--muted);
            transition: all 0.2s;
        }

        .tab.active {
            background: var(--card);
            color: var(--text);
            box-shadow: 0 2px 8px rgba(0,0,0,0.3);
        }

        /* PROFIT indicator */
        .profit-positive { color: var(--green); }
        .profit-negative { color: var(--red); }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: var(--muted);
        }

        .empty-state .icon { font-size: 40px; margin-bottom: 10px; }

        /* Manager quick action buttons */
        .quick-action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            padding: 20px 14px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            color: var(--text);
            cursor: pointer;
            transition: all 0.2s;
            text-align: center;
        }

        .quick-action-btn:hover {
            border-color: var(--accent);
            background: rgba(245,158,11,0.06);
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.3);
        }

        .quick-action-btn strong {
            font-family: 'Syne', sans-serif;
            font-size: 14px;
            font-weight: 700;
        }

        .quick-action-btn span {
            font-size: 12px;
            color: var(--muted);
        }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="logo">
                <div class="logo-icon">🚌</div>
                <div class="logo-text">
                    <h1>BusFleet Pro</h1>
                    <p>Management System</p>
                </div>
            </div>
        </div>

        <div class="user-info">
            <div class="user-badge">
                <div class="user-avatar"><?= isOwner() ? '👑' : '🧑‍💼' ?></div>
                <div class="user-details">
                    <h3><?= htmlspecialchars($name) ?></h3>
                    <span class="role-badge"><?= strtoupper($role) ?></span>
                </div>
            </div>
        </div>

        <nav>
            <div class="nav-section">Main</div>
            <a class="nav-item active" onclick="showSection('dashboard', this)">
                <span class="icon">📊</span> Dashboard
            </a>
            <a class="nav-item" href="buses.php">
                <span class="icon">🚌</span> All Buses
            </a>

            <?php if (isOwner()): ?>
            <div class="nav-section">Fleet Management</div>
            <a class="nav-item" onclick="showSection('buses', this)">
                <span class="icon">🚌</span> Buses
                <span class="owner-only">Owner</span>
            </a>
            <a class="nav-item" onclick="showSection('routes', this)">
                <span class="icon">🗺️</span> Routes
                <span class="owner-only">Owner</span>
            </a>
            <?php endif; ?>

            <div class="nav-section">Staff & Payroll</div>
            <?php if (isOwner()): ?>
            <a class="nav-item" onclick="showSection('staff', this)">
                <span class="icon">👥</span> All Staff
                <span class="owner-only">Owner</span>
            </a>
            <?php endif; ?>
            <a class="nav-item" onclick="showSection('attendance', this)">
                <span class="icon">📅</span> Attendance
            </a>
            <a class="nav-item" onclick="showSection('payments', this)">
                <span class="icon">💰</span> Monthly Payments
            </a>

            <div class="nav-section">Financial</div>
            <a class="nav-item" onclick="showSection('income', this)">
                <span class="icon">📈</span> Daily Income
            </a>
            <a class="nav-item" onclick="showSection('diesel', this)">
                <span class="icon">⛽</span> Diesel Bills
            </a>
            <a class="nav-item" onclick="showSection('repairs', this)">
                <span class="icon">🔧</span> Repair Bills
            </a>

            <?php if (isOwner()): ?>
            <div class="nav-section">Reports</div>
            <a class="nav-item" onclick="showSection('reports', this)">
                <span class="icon">📋</span> Full Reports
                <span class="owner-only">Owner</span>
            </a>
            <a class="nav-item" onclick="showSection('settings', this)">
                <span class="icon">⚙️</span> Settings
                <span class="owner-only">Owner</span>
            </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <a href="logout.php" class="logout-btn">
                <span>🚪</span> Sign Out
            </a>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main">
        <header class="topbar">
            <div class="page-title" id="pageTitle">Dashboard</div>
            <div class="topbar-right">
                <span class="date-badge">📅 <?= date('D, d M Y') ?></span>
            </div>
        </header>

        <div class="content">
            <!-- DASHBOARD SECTION -->
            <div id="sec-dashboard" class="section active">
                <?php if (isOwner()): ?>
                <!-- OWNER DASHBOARD: full financial overview -->
                <div class="stats-grid">
                    <div class="stat-card yellow">
                        <div class="stat-icon">🚌</div>
                        <div class="stat-value"><?= $totalBuses ?></div>
                        <div class="stat-label">Total Buses (<?= $activeBuses ?> Active)</div>
                    </div>
                    <div class="stat-card blue">
                        <div class="stat-icon">👥</div>
                        <div class="stat-value"><?= $totalStaff ?></div>
                        <div class="stat-label">Total Staff Members</div>
                    </div>
                    <div class="stat-card green">
                        <div class="stat-icon">📈</div>
                        <div class="stat-value">৳<?= number_format($monthIncome) ?></div>
                        <div class="stat-label">Monthly Income</div>
                    </div>
                    <div class="stat-card <?= $monthProfit >= 0 ? 'green' : 'red' ?>">
                        <div class="stat-icon">💵</div>
                        <div class="stat-value">৳<?= number_format(abs($monthProfit)) ?></div>
                        <div class="stat-label">Net <?= $monthProfit >= 0 ? 'Profit' : 'Loss' ?> This Month</div>
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
                    <div class="card">
                        <div class="card-header"><span class="card-title">💰 Monthly Summary</span></div>                        <table>
                            <thead><tr><th>Category</th><th>Amount</th></tr></thead>
                            <tbody>
                                <tr><td>Total Income</td><td style="color:var(--green)">৳<?= number_format($monthIncome) ?></td></tr>
                                <tr><td>Diesel Expenses</td><td style="color:var(--red)">৳<?= number_format($monthDiesel) ?></td></tr>
                                <tr><td>Repair Costs</td><td style="color:var(--red)">৳<?= number_format($monthRepairs) ?></td></tr>
                                <tr>
                                    <td><strong>Net Profit/Loss</strong></td>
                                    <td class="<?= $monthProfit >= 0 ? 'profit-positive' : 'profit-negative' ?>"><strong>৳<?= number_format($monthProfit) ?></strong></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="card">
                        <div class="card-header"><span class="card-title">🚌 Fleet Status</span></div>
                        <table>
                            <thead><tr><th>Bus</th><th>Route</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach (array_slice($buses, 0, 5) as $bus): ?>
                                <tr>
                                    <td><?= htmlspecialchars($bus['number']) ?></td>
                                    <td style="font-size:12px;color:var(--muted)"><?= htmlspecialchars($bus['route'] ?? 'N/A') ?></td>
                                    <td><span class="status-badge badge-<?= $bus['status'] ?>"><?= ucfirst($bus['status']) ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- BUS QUICK ACCESS -->
                <div class="card" style="margin-top:4px">
                    <div class="card-header">
                        <span class="card-title">🚌 Quick Bus Access</span>
                        <a href="buses.php" style="padding:7px 16px;background:linear-gradient(135deg,var(--accent),#d97706);border-radius:9px;color:#0a0e1a;font-family:'Syne',sans-serif;font-size:13px;font-weight:700;text-decoration:none;">View All →</a>
                    </div>
                    <div style="display:flex;gap:12px;padding:16px;flex-wrap:wrap;">
                        <?php foreach($buses as $bus):
                            $bInc = array_sum(array_map(fn($i)=>floatval($i['amount']),array_filter($income,fn($i)=>$i['bus']===$bus['number']&&substr($i['date'],0,7)===$currentMonth)));
                        ?>
                        <a href="bus_detail.php?id=<?= urlencode($bus['id']) ?>" style="flex:1;min-width:150px;background:var(--surface);border:1px solid var(--border);border-radius:12px;padding:14px 16px;text-decoration:none;color:var(--text);transition:all 0.2s;display:block;" onmouseover="this.style.borderColor='var(--accent)'" onmouseout="this.style.borderColor='var(--border)'">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                                <strong style="font-family:'Syne',sans-serif;font-size:15px"><?= htmlspecialchars($bus['number']) ?></strong>
                                <span style="font-size:10px;padding:2px 7px;border-radius:8px;background:<?= $bus['status']==='active'?'rgba(16,185,129,0.15)':($bus['status']==='maintenance'?'rgba(245,158,11,0.15)':'rgba(239,68,68,0.1)') ?>;color:<?= $bus['status']==='active'?'var(--green)':($bus['status']==='maintenance'?'var(--accent)':'#fca5a5') ?>;font-weight:700"><?= ucfirst($bus['status']) ?></span>
                            </div>
                            <div style="font-size:12px;color:var(--muted);margin-bottom:4px"><?= htmlspecialchars($bus['route']??'') ?></div>
                            <div style="font-size:13px;color:var(--green);font-weight:600">৳<?= number_format($bInc) ?> <span style="color:var(--muted);font-weight:400;font-size:11px">this month</span></div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php else: ?>
                <!-- MANAGER DASHBOARD: tasks only, no financial data -->
                <?php
                $todayStr = date('Y-m-d');
                $todayAtt = count(array_filter($attendance, fn($a) => $a['date'] === $todayStr));
                $monthIncomeEntries = count(array_filter($income, fn($i) => substr($i['date'],0,7) === $currentMonth));
                $monthDieselEntries = count(array_filter($diesel, fn($d) => substr($d['date'],0,7) === $currentMonth));
                $monthRepairEntries = count(array_filter($repairs, fn($r) => substr($r['date'],0,7) === $currentMonth));
                ?>
                <div style="margin-bottom:20px;">
                    <h2 style="font-family:'Syne',sans-serif;font-size:20px;font-weight:700;color:var(--text)">
                        👋 Welcome, <?= htmlspecialchars($name) ?>
                    </h2>
                    <p style="color:var(--muted);font-size:13px;margin-top:4px;">
                        <?= date('l, d F Y') ?> &nbsp;·&nbsp; Manager Portal
                    </p>
                </div>
                <div class="stats-grid">
                    <div class="stat-card yellow">
                        <div class="stat-icon">📅</div>
                        <div class="stat-value"><?= $todayAtt ?></div>
                        <div class="stat-label">Attendance Marked Today</div>
                    </div>
                    <div class="stat-card blue">
                        <div class="stat-icon">📈</div>
                        <div class="stat-value"><?= $monthIncomeEntries ?></div>
                        <div class="stat-label">Income Entries This Month</div>
                    </div>
                    <div class="stat-card green">
                        <div class="stat-icon">⛽</div>
                        <div class="stat-value"><?= $monthDieselEntries ?></div>
                        <div class="stat-label">Diesel Entries This Month</div>
                    </div>
                    <div class="stat-card red">
                        <div class="stat-icon">🔧</div>
                        <div class="stat-value"><?= $monthRepairEntries ?></div>
                        <div class="stat-label">Repair Entries This Month</div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><span class="card-title">📋 Your Quick Actions</span></div>
                    <div style="padding:24px;display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;">
                        <button class="quick-action-btn" onclick="showSection('attendance', document.querySelectorAll('.nav-item')[1])">
                            <span style="font-size:28px">📅</span>
                            <strong>Mark Attendance</strong>
                            <span>Record staff present/absent</span>
                        </button>
                        <button class="quick-action-btn" onclick="showSection('payments', document.querySelectorAll('.nav-item')[2])">
                            <span style="font-size:28px">💰</span>
                            <strong>Monthly Payments</strong>
                            <span>Record salary payments</span>
                        </button>
                        <button class="quick-action-btn" onclick="showSection('income', document.querySelectorAll('.nav-item')[3])">
                            <span style="font-size:28px">📈</span>
                            <strong>Add Daily Income</strong>
                            <span>Enter today's income</span>
                        </button>
                        <button class="quick-action-btn" onclick="showSection('diesel', document.querySelectorAll('.nav-item')[4])">
                            <span style="font-size:28px">⛽</span>
                            <strong>Add Diesel Bill</strong>
                            <span>Record fuel expenses</span>
                        </button>
                        <button class="quick-action-btn" onclick="showSection('repairs', document.querySelectorAll('.nav-item')[5])">
                            <span style="font-size:28px">🔧</span>
                            <strong>Add Repair Bill</strong>
                            <span>Log maintenance cost</span>
                        </button>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- BUSES SECTION (Owner only) -->
            <div id="sec-buses" class="section">
                <?php if (!isOwner()): ?>
                    <div class="access-denied"><div class="icon">🔒</div><h2>Access Restricted</h2><p>Only owners can manage bus fleet.</p></div>
                <?php else: ?>
                <div class="card-header" style="margin-bottom:24px;padding:0;border:none;">
                    <span></span>
                    <button class="btn btn-primary" onclick="openModal('addBusModal')">+ Add Bus</button>
                </div>
                <div id="busAlert"></div>
                <div class="card">
                    <div class="card-header"><span class="card-title">🚌 Fleet Management</span></div>
                    <table>
                        <thead><tr><th>Bus No.</th><th>Model</th><th>Route</th><th>Capacity</th><th>Status</th><th>Actions</th></tr></thead>
                        <tbody id="busTable">
                            <?php foreach ($buses as $bus): ?>
                            <tr data-id="<?= $bus['id'] ?>">
                                <td><strong><?= htmlspecialchars($bus['number']) ?></strong></td>
                                <td><?= htmlspecialchars($bus['model'] ?? '') ?></td>
                                <td><?= htmlspecialchars($bus['route'] ?? '') ?></td>
                                <td><?= $bus['capacity'] ?? 0 ?> seats</td>
                                <td><span class="status-badge badge-<?= $bus['status'] ?>"><?= ucfirst($bus['status']) ?></span></td>
                                <td>
                                    <button class="btn btn-blue btn-sm" onclick="editBus('<?= $bus['id'] ?>')">Edit</button>
                                    <button class="btn btn-red btn-sm" onclick="deleteBus('<?= $bus['id'] ?>')">Delete</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

            <!-- STAFF SECTION (Owner only) -->
            <div id="sec-staff" class="section">
                <?php if (!isOwner()): ?>
                    <div class="access-denied"><div class="icon">🔒</div><h2>Access Restricted</h2><p>Only owners can manage all staff.</p></div>
                <?php else: ?>
                <div class="card-header" style="margin-bottom:24px;padding:0;border:none;">
                    <span></span>
                    <button class="btn btn-primary" onclick="openModal('addStaffModal')">+ Add Staff</button>
                </div>
                <div id="staffAlert"></div>
                <div class="card">
                    <div class="card-header"><span class="card-title">👥 Staff Directory</span></div>
                    <table>
                        <thead><tr><th>Name</th><th>Role</th><th>Bus</th><th>Salary</th><th>Phone</th><th>Join Date</th><th>Actions</th></tr></thead>
                        <tbody id="staffTable">
                            <?php foreach ($staff as $s): ?>
                            <tr data-id="<?= $s['id'] ?>">
                                <td><strong><?= htmlspecialchars($s['name']) ?></strong></td>
                                <td><?= htmlspecialchars($s['role']) ?></td>
                                <td><?= htmlspecialchars($s['bus']) ?></td>
                                <td>৳<?= number_format($s['salary']) ?></td>
                                <td><?= htmlspecialchars($s['phone']) ?></td>
                                <td><?= $s['join_date'] ?></td>
                                <td>
                                    <button class="btn btn-blue btn-sm" onclick="editStaff('<?= $s['id'] ?>')">Edit</button>
                                    <button class="btn btn-red btn-sm" onclick="deleteStaff('<?= $s['id'] ?>')">Delete</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

            <!-- ATTENDANCE SECTION -->
            <div id="sec-attendance" class="section">
                <div class="card-header" style="margin-bottom:24px;padding:0;border:none;">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <input type="month" id="attendanceMonth" class="form-control" value="<?= date('Y-m') ?>" onchange="loadAttendance()" style="width:160px">
                    </div>
                    <button class="btn btn-primary" onclick="openModal('markAttendanceModal')">+ Mark Attendance</button>
                </div>
                <div id="attendanceAlert"></div>
                <div class="card">
                    <div class="card-header"><span class="card-title">📅 Attendance Register</span></div>
                    <div id="attendanceContent">
                        <?php
                        $currentMonthAttendance = array_filter($attendance, fn($a) => substr($a['date'], 0, 7) === $currentMonth);
                        ?>
                        <table>
                            <thead><tr><th>Date</th><th>Staff Name</th><th>Bus</th><th>Status</th><th>Note</th><?php if(isOwner()):?><th>Action</th><?php endif;?></tr></thead>
                            <tbody id="attendanceTable">
                                <?php if (empty($currentMonthAttendance)): ?>
                                <tr><td colspan="6" class="empty-state"><div class="icon">📭</div><br>No attendance records this month</td></tr>
                                <?php else: ?>
                                <?php foreach (array_reverse(array_values($currentMonthAttendance)) as $a): ?>
                                <tr>
                                    <td><?= $a['date'] ?></td>
                                    <td><?= htmlspecialchars($a['staff_name']) ?></td>
                                    <td><?= htmlspecialchars($a['bus'] ?? '') ?></td>
                                    <td><span class="status-badge badge-<?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span></td>
                                    <td style="color:var(--muted);font-size:13px"><?= htmlspecialchars($a['note'] ?? '') ?></td>
                                    <?php if(isOwner()):?><td><button class="btn btn-red btn-sm" onclick="deleteAttendance('<?= $a['id'] ?>')">Del</button></td><?php endif;?>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- PAYMENTS SECTION -->
            <div id="sec-payments" class="section">
                <div class="card-header" style="margin-bottom:24px;padding:0;border:none;">
                    <div>
                        <input type="month" id="paymentMonth" class="form-control" value="<?= date('Y-m') ?>" style="width:160px">
                    </div>
                    <button class="btn btn-primary" onclick="openModal('addPaymentModal')">+ Record Payment</button>
                </div>
                <div id="paymentAlert"></div>
                <?php if (isOwner()): ?>
                <div class="summary-row" id="paymentSummary">
                    <?php
                    $monthPayments = array_filter($payments, fn($p) => substr($p['month'], 0, 7) === $currentMonth);
                    $totalPaid = array_sum(array_map(fn($p) => floatval($p['amount']), array_filter($monthPayments, fn($p) => $p['status'] === 'paid')));
                    $totalPending = array_sum(array_map(fn($p) => floatval($p['amount']), array_filter($monthPayments, fn($p) => $p['status'] === 'pending')));
                    ?>
                    <div class="summary-card"><div class="val"><?= count($monthPayments) ?></div><div class="lbl">Total Records</div></div>
                    <div class="summary-card"><div class="val" style="color:var(--green)">৳<?= number_format($totalPaid) ?></div><div class="lbl">Total Paid</div></div>
                    <div class="summary-card"><div class="val" style="color:var(--accent)">৳<?= number_format($totalPending) ?></div><div class="lbl">Total Pending</div></div>
                </div>
                <?php endif; ?>
                <div class="card">
                    <div class="card-header"><span class="card-title">💰 Monthly Salary Payments</span></div>
                    <div class="table-wrap">
                    <table>
                        <thead><tr><th>Month</th><th>Staff Name</th><th>Role</th><?php if(isOwner()):?><th>Amount</th><?php endif;?><th>Status</th><th>Paid Date</th><th>Actions</th></tr></thead>
                        <tbody id="paymentsTable">
                            <?php if (empty($payments)): ?>
                            <tr><td colspan="7"><div class="empty-state"><div class="icon">💸</div><br>No payment records yet</div></td></tr>
                            <?php else: ?>
                            <?php foreach (array_reverse(array_values($payments)) as $p): ?>
                            <tr>
                                <td><?= $p['month'] ?></td>
                                <td><strong><?= htmlspecialchars($p['staff_name']) ?></strong></td>
                                <td><?= htmlspecialchars($p['role'] ?? '') ?></td>
                                <?php if(isOwner()):?><td>৳<?= number_format($p['amount']) ?></td><?php endif;?>
                                <td><span class="status-badge badge-<?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span></td>
                                <td style="color:var(--muted);font-size:13px"><?= $p['paid_date'] ?? '—' ?></td>
                                <td>
                                    <?php if ($p['status'] === 'pending'): ?>
                                    <button class="btn btn-green btn-sm" onclick="markPaid('<?= $p['id'] ?>')">Mark Paid</button>
                                    <?php endif; ?>
                                    <?php if(isOwner()):?><button class="btn btn-red btn-sm" onclick="deletePayment('<?= $p['id'] ?>')">Del</button><?php endif;?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    </div>
                </div>
            </div>

            <!-- INCOME SECTION -->
            <div id="sec-income" class="section">
                <div class="card-header" style="margin-bottom:24px;padding:0;border:none;">
                    <span></span>
                    <button class="btn btn-primary" onclick="openModal('addIncomeModal')">+ Add Income</button>
                </div>
                <div id="incomeAlert"></div>
                <?php if (isOwner()): ?>
                <!-- Owner sees full records table -->
                <div class="card">
                    <div class="card-header"><span class="card-title">📈 Daily Income Records</span></div>
                    <div class="table-wrap">
                    <table>
                        <thead><tr><th>Date</th><th>Bus</th><th>Route</th><th>Amount</th><th>Note</th><th>Action</th></tr></thead>
                        <tbody id="incomeTable">
                            <?php if (empty($income)): ?>
                            <tr><td colspan="6"><div class="empty-state"><div class="icon">📭</div><br>No income records yet</div></td></tr>
                            <?php else: ?>
                            <?php foreach (array_reverse(array_values($income)) as $i): ?>
                            <tr>
                                <td><?= $i['date'] ?></td>
                                <td><?= htmlspecialchars($i['bus']) ?></td>
                                <td style="font-size:12px;color:var(--muted)"><?= htmlspecialchars($i['route'] ?? '') ?></td>
                                <td style="color:var(--green)">৳<?= number_format($i['amount']) ?></td>
                                <td style="color:var(--muted);font-size:13px"><?= htmlspecialchars($i['note'] ?? '') ?></td>
                                <td><button class="btn btn-red btn-sm" onclick="deleteIncome('<?= $i['id'] ?>')">Del</button></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    </div>
                </div>
                <?php else: ?>
                <!-- Manager sees only confirmation of their own entries today -->
                <div class="card">
                    <div class="card-header"><span class="card-title">📈 Income Entry — Input Only</span></div>
                    <div style="padding:24px;">
                        <div class="alert alert-warning" style="margin-bottom:0">
                            ℹ️ You can <strong>add</strong> income entries. Financial totals and full records are visible to the Owner only.
                        </div>
                        <?php
                        $myToday = array_filter($income, fn($i) => $i['date'] === date('Y-m-d') && ($i['recorded_by'] ?? '') === getUserName());
                        ?>
                        <?php if (!empty($myToday)): ?>
                        <div style="margin-top:20px;">
                            <p style="font-size:13px;color:var(--muted);margin-bottom:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;">Your entries today</p>
                            <?php foreach ($myToday as $i): ?>
                            <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 16px;background:var(--surface);border-radius:10px;margin-bottom:8px;border:1px solid var(--border);">
                                <span><?= htmlspecialchars($i['bus']) ?> — <?= htmlspecialchars($i['route'] ?? '') ?></span>
                                <span style="color:var(--green);font-weight:600;">✅ Submitted</span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- DIESEL SECTION -->
            <div id="sec-diesel" class="section">
                <div class="card-header" style="margin-bottom:24px;padding:0;border:none;">
                    <span></span>
                    <button class="btn btn-primary" onclick="openModal('addDieselModal')">+ Add Diesel Bill</button>
                </div>
                <div id="dieselAlert"></div>
                <?php if (isOwner()): ?>
                <div class="card">
                    <div class="card-header"><span class="card-title">⛽ Diesel/Fuel Records</span></div>
                    <div class="table-wrap">
                    <table>
                        <thead><tr><th>Date</th><th>Bus</th><th>Liters</th><th>Rate/Liter</th><th>Amount</th><th>Station</th><th>Action</th></tr></thead>
                        <tbody id="dieselTable">
                            <?php if (empty($diesel)): ?>
                            <tr><td colspan="7"><div class="empty-state"><div class="icon">⛽</div><br>No diesel records yet</div></td></tr>
                            <?php else: ?>
                            <?php foreach (array_reverse(array_values($diesel)) as $d): ?>
                            <tr>
                                <td><?= $d['date'] ?></td>
                                <td><?= htmlspecialchars($d['bus']) ?></td>
                                <td><?= $d['liters'] ?>L</td>
                                <td>৳<?= $d['rate'] ?></td>
                                <td style="color:var(--red)">৳<?= number_format($d['amount']) ?></td>
                                <td style="font-size:12px;color:var(--muted)"><?= htmlspecialchars($d['station'] ?? '') ?></td>
                                <td><button class="btn btn-red btn-sm" onclick="deleteDiesel('<?= $d['id'] ?>')">Del</button></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    </div>
                </div>
                <?php else: ?>
                <div class="card">
                    <div class="card-header"><span class="card-title">⛽ Diesel Bill Entry — Input Only</span></div>
                    <div style="padding:24px;">
                        <div class="alert alert-warning" style="margin-bottom:0">
                            ℹ️ You can <strong>add</strong> diesel bills. Full records and totals are visible to the Owner only.
                        </div>
                        <?php
                        $myDieselToday = array_filter($diesel, fn($d) => $d['date'] === date('Y-m-d') && ($d['recorded_by'] ?? '') === getUserName());
                        ?>
                        <?php if (!empty($myDieselToday)): ?>
                        <div style="margin-top:20px;">
                            <p style="font-size:13px;color:var(--muted);margin-bottom:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;">Your entries today</p>
                            <?php foreach ($myDieselToday as $d): ?>
                            <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 16px;background:var(--surface);border-radius:10px;margin-bottom:8px;border:1px solid var(--border);">
                                <span><?= htmlspecialchars($d['bus']) ?> — <?= $d['liters'] ?>L @ <?= htmlspecialchars($d['station'] ?? '') ?></span>
                                <span style="color:var(--green);font-weight:600;">✅ Submitted</span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- REPAIRS SECTION -->
            <div id="sec-repairs" class="section">
                <div class="card-header" style="margin-bottom:24px;padding:0;border:none;">
                    <span></span>
                    <button class="btn btn-primary" onclick="openModal('addRepairModal')">+ Add Repair Bill</button>
                </div>
                <div id="repairsAlert"></div>
                <?php if (isOwner()): ?>
                <div class="card">
                    <div class="card-header"><span class="card-title">🔧 Repair & Maintenance Bills</span></div>
                    <div class="table-wrap">
                    <table>
                        <thead><tr><th>Date</th><th>Bus</th><th>Description</th><th>Workshop</th><th>Amount</th><th>Action</th></tr></thead>
                        <tbody id="repairsTable">
                            <?php if (empty($repairs)): ?>
                            <tr><td colspan="6"><div class="empty-state"><div class="icon">🔧</div><br>No repair records yet</div></td></tr>
                            <?php else: ?>
                            <?php foreach (array_reverse(array_values($repairs)) as $r): ?>
                            <tr>
                                <td><?= $r['date'] ?></td>
                                <td><?= htmlspecialchars($r['bus']) ?></td>
                                <td><?= htmlspecialchars($r['description']) ?></td>
                                <td style="font-size:12px;color:var(--muted)"><?= htmlspecialchars($r['workshop'] ?? '') ?></td>
                                <td style="color:var(--red)">৳<?= number_format($r['amount']) ?></td>
                                <td><button class="btn btn-red btn-sm" onclick="deleteRepair('<?= $r['id'] ?>')">Del</button></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    </div>
                </div>
                <?php else: ?>
                <div class="card">
                    <div class="card-header"><span class="card-title">🔧 Repair Bill Entry — Input Only</span></div>
                    <div style="padding:24px;">
                        <div class="alert alert-warning" style="margin-bottom:0">
                            ℹ️ You can <strong>add</strong> repair bills. Full records and totals are visible to the Owner only.
                        </div>
                        <?php
                        $myRepairsToday = array_filter($repairs, fn($r) => $r['date'] === date('Y-m-d') && ($r['recorded_by'] ?? '') === getUserName());
                        ?>
                        <?php if (!empty($myRepairsToday)): ?>
                        <div style="margin-top:20px;">
                            <p style="font-size:13px;color:var(--muted);margin-bottom:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;">Your entries today</p>
                            <?php foreach ($myRepairsToday as $r): ?>
                            <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 16px;background:var(--surface);border-radius:10px;margin-bottom:8px;border:1px solid var(--border);">
                                <span><?= htmlspecialchars($r['bus']) ?> — <?= htmlspecialchars($r['description']) ?></span>
                                <span style="color:var(--green);font-weight:600;">✅ Submitted</span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- REPORTS SECTION (Owner only) -->
            <div id="sec-reports" class="section">
                <?php if (!isOwner()): ?>
                    <div class="access-denied"><div class="icon">🔒</div><h2>Access Restricted</h2><p>Only owners can view full reports.</p></div>
                <?php else: ?>
                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin-bottom:28px;">
                    <?php
                    $totalIncome = array_sum(array_map(fn($i) => floatval($i['amount']), $income));
                    $totalDiesel = array_sum(array_map(fn($d) => floatval($d['amount']), $diesel));
                    $totalRepairs = array_sum(array_map(fn($r) => floatval($r['amount']), $repairs));
                    $totalProfit = $totalIncome - $totalDiesel - $totalRepairs;
                    $totalSalary = array_sum(array_map(fn($s) => floatval($s['salary']), $staff));
                    ?>
                    <div class="stat-card green"><div class="stat-icon">📈</div><div class="stat-value">৳<?= number_format($totalIncome) ?></div><div class="stat-label">Total Income (All Time)</div></div>
                    <div class="stat-card red"><div class="stat-icon">💸</div><div class="stat-value">৳<?= number_format($totalDiesel + $totalRepairs) ?></div><div class="stat-label">Total Expenses</div></div>
                    <div class="stat-card <?= $totalProfit >= 0 ? 'green' : 'red' ?>"><div class="stat-icon">💰</div><div class="stat-value">৳<?= number_format($totalProfit) ?></div><div class="stat-label">Net <?= $totalProfit >= 0 ? 'Profit' : 'Loss' ?></div></div>
                </div>
                <div class="card">
                    <div class="card-header"><span class="card-title">📋 Financial Breakdown</span></div>
                    <table>
                        <thead><tr><th>Category</th><th>Amount</th><th>%</th></tr></thead>
                        <tbody>
                            <tr><td>Total Income</td><td style="color:var(--green)">৳<?= number_format($totalIncome) ?></td><td>100%</td></tr>
                            <tr><td>Diesel/Fuel Cost</td><td style="color:var(--red)">৳<?= number_format($totalDiesel) ?></td><td><?= $totalIncome > 0 ? round($totalDiesel/$totalIncome*100,1) : 0 ?>%</td></tr>
                            <tr><td>Repair Cost</td><td style="color:var(--red)">৳<?= number_format($totalRepairs) ?></td><td><?= $totalIncome > 0 ? round($totalRepairs/$totalIncome*100,1) : 0 ?>%</td></tr>
                            <tr><td>Monthly Salary (per month)</td><td style="color:var(--accent)">৳<?= number_format($totalSalary) ?></td><td>—</td></tr>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

            <!-- SETTINGS SECTION (Owner only) -->
            <div id="sec-settings" class="section">
                <?php if (!isOwner()): ?>
                    <div class="access-denied"><div class="icon">🔒</div><h2>Access Restricted</h2><p>Only owners can access settings.</p></div>
                <?php else: ?>
                <div class="card">
                    <div class="card-header"><span class="card-title">⚙️ System Settings</span></div>
                    <div style="padding:24px">
                        <div style="background:rgba(245,158,11,0.08);border:1px solid rgba(245,158,11,0.2);border-radius:12px;padding:20px;margin-bottom:20px;">
                            <h3 style="font-family:'Syne',sans-serif;color:var(--accent);margin-bottom:8px">🏢 Company Info</h3>
                            <div class="form-grid">
                                <div class="form-group"><label class="form-label">Company Name</label><input type="text" class="form-control" value="BusFleet Pro Ltd." /></div>
                                <div class="form-group"><label class="form-label">License No.</label><input type="text" class="form-control" value="BD-TRANS-2024-001" /></div>
                                <div class="form-group"><label class="form-label">Owner Name</label><input type="text" class="form-control" value="Owner Admin" /></div>
                                <div class="form-group"><label class="form-label">Contact</label><input type="text" class="form-control" value="+880 1700-000000" /></div>
                            </div>
                            <div style="margin-top:16px;text-align:right"><button class="btn btn-primary">Save Settings</button></div>
                        </div>
                        <div style="background:rgba(239,68,68,0.05);border:1px solid rgba(239,68,68,0.2);border-radius:12px;padding:20px;">
                            <h3 style="font-family:'Syne',sans-serif;color:#fca5a5;margin-bottom:8px">⚠️ Danger Zone</h3>
                            <p style="color:var(--muted);font-size:13px;margin-bottom:16px">These actions are irreversible. Please be careful.</p>
                            <button class="btn btn-red" onclick="if(confirm('Clear ALL data? This cannot be undone!')) clearAllData()">🗑️ Clear All Data</button>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- ROUTES SECTION -->
            <div id="sec-routes" class="section">
                <?php if (!isOwner()): ?>
                    <div class="access-denied"><div class="icon">🔒</div><h2>Access Restricted</h2></div>
                <?php else: ?>
                <div class="card">
                    <div class="card-header"><span class="card-title">🗺️ Bus Routes</span></div>
                    <table>
                        <thead><tr><th>Bus</th><th>Route</th><th>Distance</th><th>Fare</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($buses as $bus): ?>
                            <tr>
                                <td><?= htmlspecialchars($bus['number']) ?></td>
                                <td><?= htmlspecialchars($bus['route'] ?? 'N/A') ?></td>
                                <td style="color:var(--muted)">—</td>
                                <td style="color:var(--green)">—</td>
                                <td><span class="status-badge badge-<?= $bus['status'] ?>"><?= ucfirst($bus['status']) ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- ===== MODALS ===== -->

    <!-- Add Bus Modal -->
    <div class="modal-overlay" id="addBusModal">
        <div class="modal">
            <div class="modal-header">
                <span class="modal-title">🚌 Add New Bus</span>
                <button class="modal-close" onclick="closeModal('addBusModal')">×</button>
            </div>
            <div class="form-grid">
                <div class="form-group"><label class="form-label">Bus Number *</label><input type="text" class="form-control" id="busNumber" placeholder="e.g. DHK-1004"></div>
                <div class="form-group"><label class="form-label">Model</label><input type="text" class="form-control" id="busModel" placeholder="e.g. Hino AK"></div>
                <div class="form-group"><label class="form-label">Route</label><input type="text" class="form-control" id="busRoute" placeholder="e.g. Dhaka-Chittagong"></div>
                <div class="form-group"><label class="form-label">Capacity (seats)</label><input type="number" class="form-control" id="busCapacity" placeholder="45"></div>
                <div class="form-group"><label class="form-label">Status</label>
                    <select class="form-control" id="busStatus">
                        <option value="active">Active</option>
                        <option value="maintenance">Maintenance</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn-red" onclick="closeModal('addBusModal')">Cancel</button>
                <button class="btn btn-primary" onclick="addBus()">Add Bus</button>
            </div>
        </div>
    </div>

    <!-- Add Staff Modal -->
    <div class="modal-overlay" id="addStaffModal">
        <div class="modal">
            <div class="modal-header">
                <span class="modal-title">👤 Add Staff Member</span>
                <button class="modal-close" onclick="closeModal('addStaffModal')">×</button>
            </div>
            <div class="form-grid">
                <div class="form-group"><label class="form-label">Full Name *</label><input type="text" class="form-control" id="staffName" placeholder="Staff name"></div>
                <div class="form-group"><label class="form-label">Role *</label>
                    <select class="form-control" id="staffRole">
                        <option value="Driver">Driver</option>
                        <option value="Helper">Helper</option>
                        <option value="Conductor">Conductor</option>
                        <option value="Mechanic">Mechanic</option>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Assigned Bus *</label>
                    <select class="form-control" id="staffBus">
                        <?php foreach ($buses as $b): ?>
                        <option value="<?= $b['number'] ?>"><?= $b['number'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Monthly Salary (৳)</label><input type="number" class="form-control" id="staffSalary" placeholder="18000"></div>
                <div class="form-group"><label class="form-label">Phone</label><input type="text" class="form-control" id="staffPhone" placeholder="01700-000000"></div>
                <div class="form-group"><label class="form-label">Join Date</label><input type="date" class="form-control" id="staffJoinDate" value="<?= date('Y-m-d') ?>"></div>
            </div>
            <div class="form-actions">
                <button class="btn btn-red" onclick="closeModal('addStaffModal')">Cancel</button>
                <button class="btn btn-primary" onclick="addStaff()">Add Staff</button>
            </div>
        </div>
    </div>

    <!-- Mark Attendance Modal -->
    <div class="modal-overlay" id="markAttendanceModal">
        <div class="modal">
            <div class="modal-header">
                <span class="modal-title">📅 Mark Attendance</span>
                <button class="modal-close" onclick="closeModal('markAttendanceModal')">×</button>
            </div>
            <div class="form-grid">
                <div class="form-group"><label class="form-label">Date *</label><input type="date" class="form-control" id="attDate" value="<?= date('Y-m-d') ?>"></div>
                <div class="form-group"><label class="form-label">Staff Member *</label>
                    <select class="form-control" id="attStaff" onchange="updateAttBus()">
                        <?php foreach ($staff as $s): ?>
                        <option value="<?= $s['id'] ?>" data-bus="<?= $s['bus'] ?>" data-name="<?= htmlspecialchars($s['name']) ?>"><?= htmlspecialchars($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Status *</label>
                    <select class="form-control" id="attStatus">
                        <option value="present">Present</option>
                        <option value="absent">Absent</option>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Note</label><input type="text" class="form-control" id="attNote" placeholder="Optional note"></div>
            </div>
            <div class="form-actions">
                <button class="btn btn-red" onclick="closeModal('markAttendanceModal')">Cancel</button>
                <button class="btn btn-primary" onclick="markAttendance()">Save Attendance</button>
            </div>
        </div>
    </div>

    <!-- Add Payment Modal -->
    <div class="modal-overlay" id="addPaymentModal">
        <div class="modal">
            <div class="modal-header">
                <span class="modal-title">💰 Record Salary Payment</span>
                <button class="modal-close" onclick="closeModal('addPaymentModal')">×</button>
            </div>
            <div class="form-grid">
                <div class="form-group"><label class="form-label">Month *</label><input type="month" class="form-control" id="payMonth" value="<?= date('Y-m') ?>"></div>
                <div class="form-group"><label class="form-label">Staff Member *</label>
                    <select class="form-control" id="payStaff" onchange="fillSalary()">
                        <?php foreach ($staff as $s): ?>
                        <option value="<?= $s['id'] ?>" data-name="<?= htmlspecialchars($s['name']) ?>" data-salary="<?= $s['salary'] ?>" data-role="<?= $s['role'] ?>"><?= htmlspecialchars($s['name']) ?> (<?= $s['role'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Amount (৳) *</label><input type="number" class="form-control" id="payAmount" placeholder="18000"></div>
                <div class="form-group"><label class="form-label">Status</label>
                    <select class="form-control" id="payStatus">
                        <option value="paid">Paid</option>
                        <option value="pending">Pending</option>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn-red" onclick="closeModal('addPaymentModal')">Cancel</button>
                <button class="btn btn-primary" onclick="addPayment()">Save Payment</button>
            </div>
        </div>
    </div>

    <!-- Add Income Modal -->
    <div class="modal-overlay" id="addIncomeModal">
        <div class="modal">
            <div class="modal-header">
                <span class="modal-title">📈 Add Daily Income</span>
                <button class="modal-close" onclick="closeModal('addIncomeModal')">×</button>
            </div>
            <div class="form-grid">
                <div class="form-group"><label class="form-label">Date *</label><input type="date" class="form-control" id="incDate" value="<?= date('Y-m-d') ?>"></div>
                <div class="form-group"><label class="form-label">Bus *</label>
                    <select class="form-control" id="incBus" onchange="fillRoute()">
                        <?php foreach ($buses as $b): ?>
                        <option value="<?= $b['number'] ?>" data-route="<?= htmlspecialchars($b['route'] ?? '') ?>"><?= $b['number'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Route</label><input type="text" class="form-control" id="incRoute" placeholder="Route name"></div>
                <div class="form-group"><label class="form-label">Amount (৳) *</label><input type="number" class="form-control" id="incAmount" placeholder="15000"></div>
                <div class="form-group full"><label class="form-label">Note</label><input type="text" class="form-control" id="incNote" placeholder="Optional note"></div>
            </div>
            <div class="form-actions">
                <button class="btn btn-red" onclick="closeModal('addIncomeModal')">Cancel</button>
                <button class="btn btn-primary" onclick="addIncome()">Save Income</button>
            </div>
        </div>
    </div>

    <!-- Add Diesel Modal -->
    <div class="modal-overlay" id="addDieselModal">
        <div class="modal">
            <div class="modal-header">
                <span class="modal-title">⛽ Add Diesel Bill</span>
                <button class="modal-close" onclick="closeModal('addDieselModal')">×</button>
            </div>
            <div class="form-grid">
                <div class="form-group"><label class="form-label">Date *</label><input type="date" class="form-control" id="dslDate" value="<?= date('Y-m-d') ?>"></div>
                <div class="form-group"><label class="form-label">Bus *</label>
                    <select class="form-control" id="dslBus">
                        <?php foreach ($buses as $b): ?>
                        <option value="<?= $b['number'] ?>"><?= $b['number'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Liters</label><input type="number" step="0.5" class="form-control" id="dslLiters" placeholder="100" oninput="calcDiesel()"></div>
                <div class="form-group"><label class="form-label">Rate per Liter (৳)</label><input type="number" step="0.01" class="form-control" id="dslRate" placeholder="109" oninput="calcDiesel()"></div>
                <div class="form-group"><label class="form-label">Total Amount (৳) *</label><input type="number" class="form-control" id="dslAmount" placeholder="10900"></div>
                <div class="form-group"><label class="form-label">Fuel Station</label><input type="text" class="form-control" id="dslStation" placeholder="Station name"></div>
            </div>
            <div class="form-actions">
                <button class="btn btn-red" onclick="closeModal('addDieselModal')">Cancel</button>
                <button class="btn btn-primary" onclick="addDiesel()">Save Bill</button>
            </div>
        </div>
    </div>

    <!-- Add Repair Modal -->
    <div class="modal-overlay" id="addRepairModal">
        <div class="modal">
            <div class="modal-header">
                <span class="modal-title">🔧 Add Repair Bill</span>
                <button class="modal-close" onclick="closeModal('addRepairModal')">×</button>
            </div>
            <div class="form-grid">
                <div class="form-group"><label class="form-label">Date *</label><input type="date" class="form-control" id="repDate" value="<?= date('Y-m-d') ?>"></div>
                <div class="form-group"><label class="form-label">Bus *</label>
                    <select class="form-control" id="repBus">
                        <?php foreach ($buses as $b): ?>
                        <option value="<?= $b['number'] ?>"><?= $b['number'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group full"><label class="form-label">Description *</label><input type="text" class="form-control" id="repDesc" placeholder="e.g. Engine overhaul, Brake replacement..."></div>
                <div class="form-group"><label class="form-label">Workshop Name</label><input type="text" class="form-control" id="repWorkshop" placeholder="Workshop name"></div>
                <div class="form-group"><label class="form-label">Amount (৳) *</label><input type="number" class="form-control" id="repAmount" placeholder="5000"></div>
            </div>
            <div class="form-actions">
                <button class="btn btn-red" onclick="closeModal('addRepairModal')">Cancel</button>
                <button class="btn btn-primary" onclick="addRepair()">Save Bill</button>
            </div>
        </div>
    </div>

    <script>
    const IS_OWNER = <?= isOwner() ? 'true' : 'false' ?>;
    const CURRENT_MONTH = '<?= date('Y-m') ?>';

    // Navigation
    function showSection(id, el) {
        document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
        document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
        document.getElementById('sec-' + id).classList.add('active');
        if (el) el.classList.add('active');
        const titles = {
            dashboard: 'Dashboard', buses: 'Bus Fleet', staff: 'Staff Directory',
            attendance: 'Attendance Register', payments: 'Monthly Payments',
            income: 'Daily Income', diesel: 'Diesel Bills', repairs: 'Repair Bills',
            reports: 'Financial Reports', settings: 'Settings', routes: 'Routes'
        };
        document.getElementById('pageTitle').textContent = titles[id] || id;
    }

    // Modals
    function openModal(id) { document.getElementById(id).classList.add('open'); }
    function closeModal(id) { document.getElementById(id).classList.remove('open'); }

    // Close modal on overlay click
    document.querySelectorAll('.modal-overlay').forEach(m => {
        m.addEventListener('click', e => { if (e.target === m) m.classList.remove('open'); });
    });

    // Auto-fill helpers
    function updateAttBus() {}
    function fillSalary() {
        const sel = document.getElementById('payStaff');
        const opt = sel.options[sel.selectedIndex];
        document.getElementById('payAmount').value = opt.dataset.salary || '';
    }
    function fillRoute() {
        const sel = document.getElementById('incBus');
        const opt = sel.options[sel.selectedIndex];
        document.getElementById('incRoute').value = opt.dataset.route || '';
    }
    function calcDiesel() {
        const l = parseFloat(document.getElementById('dslLiters').value) || 0;
        const r = parseFloat(document.getElementById('dslRate').value) || 0;
        if (l && r) document.getElementById('dslAmount').value = (l * r).toFixed(2);
    }

    // Alert helper
    function showAlert(containerId, msg, type = 'success') {
        const el = document.getElementById(containerId);
        el.innerHTML = `<div class="alert alert-${type}">${msg}</div>`;
        setTimeout(() => el.innerHTML = '', 3000);
    }

    // AJAX helper
    async function api(action, data) {
        const res = await fetch('api.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action, ...data})
        });
        return res.json();
    }

    // ===== BUS CRUD =====
    async function addBus() {
        const num = document.getElementById('busNumber').value.trim();
        if (!num) return showAlert('busAlert', 'Bus number is required!', 'error');
        const res = await api('addBus', {
            number: num,
            model: document.getElementById('busModel').value,
            route: document.getElementById('busRoute').value,
            capacity: document.getElementById('busCapacity').value,
            status: document.getElementById('busStatus').value
        });
        if (res.success) { showAlert('busAlert', '✅ Bus added!'); closeModal('addBusModal'); location.reload(); }
        else showAlert('busAlert', '❌ ' + res.error, 'error');
    }

    async function deleteBus(id) {
        if (!confirm('Delete this bus?')) return;
        const res = await api('deleteBus', {id});
        if (res.success) location.reload();
        else showAlert('busAlert', '❌ ' + res.error, 'error');
    }

    function editBus(id) {
        // Simple implementation - in production use a proper edit form
        alert('Edit functionality - In production, open an edit modal with the bus data for ID: ' + id);
    }

    // ===== STAFF CRUD =====
    async function addStaff() {
        const name = document.getElementById('staffName').value.trim();
        if (!name) return showAlert('staffAlert', 'Name is required!', 'error');
        const res = await api('addStaff', {
            name,
            role: document.getElementById('staffRole').value,
            bus: document.getElementById('staffBus').value,
            salary: document.getElementById('staffSalary').value,
            phone: document.getElementById('staffPhone').value,
            join_date: document.getElementById('staffJoinDate').value
        });
        if (res.success) { showAlert('staffAlert', '✅ Staff added!'); closeModal('addStaffModal'); location.reload(); }
        else showAlert('staffAlert', '❌ ' + res.error, 'error');
    }

    async function deleteStaff(id) {
        if (!confirm('Delete this staff member?')) return;
        const res = await api('deleteStaff', {id});
        if (res.success) location.reload();
    }

    function editStaff(id) { alert('Edit staff - ID: ' + id); }

    // ===== ATTENDANCE =====
    async function markAttendance() {
        const staffSel = document.getElementById('attStaff');
        const staffOpt = staffSel.options[staffSel.selectedIndex];
        const res = await api('addAttendance', {
            date: document.getElementById('attDate').value,
            staff_id: staffSel.value,
            staff_name: staffOpt.dataset.name || staffOpt.text,
            bus: staffOpt.dataset.bus || '',
            status: document.getElementById('attStatus').value,
            note: document.getElementById('attNote').value
        });
        if (res.success) { showAlert('attendanceAlert', '✅ Attendance marked!'); closeModal('markAttendanceModal'); location.reload(); }
        else showAlert('attendanceAlert', '❌ ' + res.error, 'error');
    }

    async function deleteAttendance(id) {
        if (!confirm('Delete this record?')) return;
        await api('deleteAttendance', {id}); location.reload();
    }

    // ===== PAYMENTS =====
    async function addPayment() {
        const staffSel = document.getElementById('payStaff');
        const staffOpt = staffSel.options[staffSel.selectedIndex];
        const status = document.getElementById('payStatus').value;
        const res = await api('addPayment', {
            month: document.getElementById('payMonth').value,
            staff_id: staffSel.value,
            staff_name: staffOpt.dataset.name || staffOpt.text,
            role: staffOpt.dataset.role || '',
            amount: document.getElementById('payAmount').value,
            status,
            paid_date: status === 'paid' ? new Date().toISOString().split('T')[0] : null
        });
        if (res.success) { showAlert('paymentAlert', '✅ Payment recorded!'); closeModal('addPaymentModal'); location.reload(); }
        else showAlert('paymentAlert', '❌ ' + res.error, 'error');
    }

    async function markPaid(id) {
        const res = await api('updatePayment', {id, status: 'paid', paid_date: new Date().toISOString().split('T')[0]});
        if (res.success) location.reload();
    }

    async function deletePayment(id) {
        if (!confirm('Delete this payment record?')) return;
        await api('deletePayment', {id}); location.reload();
    }

    // ===== INCOME =====
    async function addIncome() {
        const amount = document.getElementById('incAmount').value;
        if (!amount) return showAlert('incomeAlert', 'Amount is required!', 'error');
        const res = await api('addIncome', {
            date: document.getElementById('incDate').value,
            bus: document.getElementById('incBus').value,
            route: document.getElementById('incRoute').value,
            amount,
            note: document.getElementById('incNote').value
        });
        if (res.success) { showAlert('incomeAlert', '✅ Income recorded!'); closeModal('addIncomeModal'); location.reload(); }
        else showAlert('incomeAlert', '❌ ' + res.error, 'error');
    }

    async function deleteIncome(id) {
        if (!confirm('Delete this record?')) return;
        await api('deleteIncome', {id}); location.reload();
    }

    // ===== DIESEL =====
    async function addDiesel() {
        const amount = document.getElementById('dslAmount').value;
        if (!amount) return showAlert('dieselAlert', 'Amount is required!', 'error');
        const res = await api('addDiesel', {
            date: document.getElementById('dslDate').value,
            bus: document.getElementById('dslBus').value,
            liters: document.getElementById('dslLiters').value,
            rate: document.getElementById('dslRate').value,
            amount,
            station: document.getElementById('dslStation').value
        });
        if (res.success) { showAlert('dieselAlert', '✅ Diesel bill saved!'); closeModal('addDieselModal'); location.reload(); }
        else showAlert('dieselAlert', '❌ ' + res.error, 'error');
    }

    async function deleteDiesel(id) {
        if (!confirm('Delete?')) return;
        await api('deleteDiesel', {id}); location.reload();
    }

    // ===== REPAIRS =====
    async function addRepair() {
        const desc = document.getElementById('repDesc').value.trim();
        if (!desc) return showAlert('repairsAlert', 'Description is required!', 'error');
        const res = await api('addRepair', {
            date: document.getElementById('repDate').value,
            bus: document.getElementById('repBus').value,
            description: desc,
            workshop: document.getElementById('repWorkshop').value,
            amount: document.getElementById('repAmount').value
        });
        if (res.success) { showAlert('repairsAlert', '✅ Repair bill saved!'); closeModal('addRepairModal'); location.reload(); }
        else showAlert('repairsAlert', '❌ ' + res.error, 'error');
    }

    async function deleteRepair(id) {
        if (!confirm('Delete?')) return;
        await api('deleteRepair', {id}); location.reload();
    }

    // Settings
    async function clearAllData() {
        await api('clearAll', {});
        location.reload();
    }

    // Init salary fill
    fillSalary();
    fillRoute();
    </script>
</body>
</html>
