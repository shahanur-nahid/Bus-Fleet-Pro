<?php
require_once 'auth.php';
require_once 'data_handler.php';
requireLogin();

$busId = $_GET['id'] ?? '';
$buses = loadData('buses');
$bus   = null;
foreach ($buses as $b) { if ($b['id'] === $busId) { $bus = $b; break; } }
if (!$bus) { header('Location: buses.php'); exit; }

$allIncome  = loadData('income');
$allDiesel  = loadData('diesel');
$allRepairs = loadData('repairs');
$allStaff   = loadData('staff');
$allAtt     = loadData('attendance');

$bn = $bus['number'];

// Filter by bus
$income  = array_values(array_filter($allIncome,  fn($i) => $i['bus'] === $bn));
$diesel  = array_values(array_filter($allDiesel,  fn($d) => $d['bus'] === $bn));
$repairs = array_values(array_filter($allRepairs, fn($r) => $r['bus'] === $bn));
$staff   = array_values(array_filter($allStaff,   fn($s) => $s['bus'] === $bn));
$att     = array_values(array_filter($allAtt,     fn($a) => $a['bus'] === $bn));

// Month filter
$selMonth = $_GET['month'] ?? date('Y-m');

$mIncome  = array_filter($income,  fn($i) => substr($i['date'],0,7) === $selMonth);
$mDiesel  = array_filter($diesel,  fn($d) => substr($d['date'],0,7) === $selMonth);
$mRepairs = array_filter($repairs, fn($r) => substr($r['date'],0,7) === $selMonth);
$mAtt     = array_filter($att,     fn($a) => substr($a['date'],0,7) === $selMonth);

$totalInc  = array_sum(array_map(fn($i) => floatval($i['amount']), $mIncome));
$totalDsl  = array_sum(array_map(fn($d) => floatval($d['amount']), $mDiesel));
$totalRep  = array_sum(array_map(fn($r) => floatval($r['amount']), $mRepairs));
$totalCost = $totalDsl + $totalRep;
$profit    = $totalInc - $totalCost;
$runDays   = count(array_unique(array_map(fn($i) => $i['date'], $mIncome)));
$presentDays = count(array_filter($mAtt, fn($a) => $a['status'] === 'present'));
$absentDays  = count(array_filter($mAtt, fn($a) => $a['status'] === 'absent'));
$avgDailyInc = $runDays > 0 ? $totalInc / $runDays : 0;

// Build daily data map for the selected month
$daysInMonth = date('t', strtotime($selMonth . '-01'));
$dailyData = [];
for ($d = 1; $d <= $daysInMonth; $d++) {
    $dateStr = $selMonth . '-' . str_pad($d, 2, '0', STR_PAD_LEFT);
    $dayInc = array_sum(array_map(fn($i) => floatval($i['amount']), array_filter($mIncome, fn($i) => $i['date'] === $dateStr)));
    $dayDsl = array_sum(array_map(fn($di) => floatval($di['amount']), array_filter($mDiesel, fn($di) => $di['date'] === $dateStr)));
    $dayRep = array_sum(array_map(fn($r) => floatval($r['amount']), array_filter($mRepairs, fn($r) => $r['date'] === $dateStr)));
    $dayAtt = array_filter($mAtt, fn($a) => $a['date'] === $dateStr);
    $attStatus = '';
    foreach ($dayAtt as $a) { $attStatus = $a['status']; break; }
    $dailyData[$dateStr] = [
        'day'     => $d,
        'date'    => $dateStr,
        'income'  => $dayInc,
        'diesel'  => $dayDsl,
        'repairs' => $dayRep,
        'profit'  => $dayInc - $dayDsl - $dayRep,
        'ran'     => $dayInc > 0,
        'att'     => $attStatus,
    ];
}

// All-time stats
$allInc  = array_sum(array_map(fn($i) => floatval($i['amount']), $income));
$allDsl  = array_sum(array_map(fn($d) => floatval($d['amount']), $diesel));
$allRep  = array_sum(array_map(fn($r) => floatval($r['amount']), $repairs));
$allProf = $allInc - $allDsl - $allRep;
$allDays = count(array_unique(array_map(fn($i) => $i['date'], $income)));

// Monthly income for spark trend (last 6 months)
$months6 = [];
for ($m = 5; $m >= 0; $m--) {
    $mo = date('Y-m', strtotime("-$m months"));
    $mo_inc = array_sum(array_map(fn($i) => floatval($i['amount']), array_filter($income, fn($i) => substr($i['date'],0,7) === $mo)));
    $months6[$mo] = $mo_inc;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>BusFleet Pro — <?= htmlspecialchars($bn) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
:root{--bg:#080c18;--surface:#0d1526;--card:#111827;--card2:#131d30;--accent:#f59e0b;--accent2:#3b82f6;--green:#10b981;--red:#ef4444;--text:#f1f5f9;--muted:#64748b;--border:#1a2744;--sidebar-w:260px;}
*{margin:0;padding:0;box-sizing:border-box;}
html,body{height:100%;overflow:auto;}
::-webkit-scrollbar{width:6px;height:6px;}
::-webkit-scrollbar-track{background:var(--surface);}
::-webkit-scrollbar-thumb{background:#1e3a5f;border-radius:3px;}
::-webkit-scrollbar-thumb:hover{background:var(--accent);}
body{background:var(--bg);color:var(--text);font-family:'DM Sans',sans-serif;min-height:100vh;display:flex;}

.sidebar{width:var(--sidebar-w);background:var(--surface);border-right:1px solid var(--border);display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:100;overflow-y:auto;}
.sidebar-brand{padding:24px 20px 16px;border-bottom:1px solid var(--border);}
.logo{display:flex;align-items:center;gap:10px;}
.logo-icon{width:40px;height:40px;background:linear-gradient(135deg,var(--accent),#d97706);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;}
.logo h1{font-family:'Syne',sans-serif;font-size:15px;font-weight:800;color:var(--text);}
.logo p{font-size:11px;color:var(--muted);}
.user-info{padding:14px 20px;border-bottom:1px solid var(--border);}
.user-badge{display:flex;align-items:center;gap:10px;}
.user-avatar{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#f59e0b,#d97706);display:flex;align-items:center;justify-content:center;font-size:15px;}
.user-details h3{font-size:13px;font-weight:600;}
.role-badge{display:inline-block;padding:2px 8px;border-radius:20px;font-size:10px;font-weight:600;text-transform:uppercase;background:rgba(245,158,11,0.15);color:var(--accent);}
nav{flex:1;padding:12px 0;}
.nav-section{padding:8px 20px 4px;font-size:10px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:1.5px;}
.nav-item{display:flex;align-items:center;gap:10px;padding:10px 20px;color:var(--muted);text-decoration:none;font-size:14px;transition:all 0.15s;}
.nav-item:hover{color:var(--text);background:rgba(255,255,255,0.04);}
.nav-item.active{color:var(--accent);background:rgba(245,158,11,0.08);border-right:2px solid var(--accent);}
.nav-item .icon{font-size:16px;width:20px;text-align:center;}
.sidebar-footer{padding:14px 20px;border-top:1px solid var(--border);}
.logout-btn{display:flex;align-items:center;gap:10px;padding:10px 14px;background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.2);border-radius:10px;color:#fca5a5;text-decoration:none;font-size:13px;font-weight:500;width:100%;}
.logout-btn:hover{background:rgba(239,68,68,0.15);}

.main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;min-height:100vh;overflow-y:auto;width:calc(100% - var(--sidebar-w));}
.topbar{padding:16px 28px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;background:var(--surface);position:sticky;top:0;z-index:50;flex-shrink:0;}
.topbar-left{display:flex;align-items:center;gap:12px;}
.back-btn{display:flex;align-items:center;gap:6px;padding:7px 14px;background:var(--card);border:1px solid var(--border);border-radius:9px;color:var(--muted);text-decoration:none;font-size:13px;transition:all 0.2s;}
.back-btn:hover{color:var(--text);border-color:var(--accent);}
.page-title{font-family:'Syne',sans-serif;font-size:18px;font-weight:700;}
.content{padding:24px 28px;flex:1;}

/* BUS HERO */
.bus-hero{background:var(--card);border:1px solid var(--border);border-radius:18px;padding:24px;margin-bottom:24px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;position:relative;overflow:hidden;}
.bus-hero::before{content:'🚌';position:absolute;right:20px;bottom:-10px;font-size:100px;opacity:0.04;pointer-events:none;}
.bus-hero-left{display:flex;align-items:center;gap:18px;}
.bus-icon-big{width:64px;height:64px;background:linear-gradient(135deg,var(--accent),#d97706);border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:30px;box-shadow:0 0 30px rgba(245,158,11,0.3);flex-shrink:0;}
.bus-hero-info h2{font-family:'Syne',sans-serif;font-size:28px;font-weight:800;}
.bus-hero-info .sub{color:var(--muted);font-size:13px;margin-top:4px;display:flex;gap:14px;flex-wrap:wrap;}
.bus-hero-info .sub span{display:flex;align-items:center;gap:4px;}
.bus-hero-right{display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.status-big{padding:6px 16px;border-radius:20px;font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;}
.s-active{background:rgba(16,185,129,0.15);color:var(--green);}
.s-maintenance{background:rgba(245,158,11,0.15);color:var(--accent);}
.s-inactive{background:rgba(239,68,68,0.12);color:#fca5a5;}

/* MONTH PICKER */
.month-bar{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px;}
.month-bar h3{font-family:'Syne',sans-serif;font-size:16px;font-weight:700;}
.month-form{display:flex;align-items:center;gap:8px;}
.month-input{padding:8px 12px;background:var(--card);border:1px solid var(--border);border-radius:9px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:14px;outline:none;}
.month-input:focus{border-color:var(--accent);}
.month-btn{padding:8px 16px;background:linear-gradient(135deg,var(--accent),#d97706);border:none;border-radius:9px;color:#0a0e1a;font-family:'Syne',sans-serif;font-size:13px;font-weight:700;cursor:pointer;}

/* STAT CARDS */
.stat-strip{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:14px;margin-bottom:24px;}
.sc{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:18px;position:relative;overflow:hidden;}
.sc::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;}
.sc.green::before{background:linear-gradient(90deg,var(--green),transparent);}
.sc.red::before{background:linear-gradient(90deg,var(--red),transparent);}
.sc.blue::before{background:linear-gradient(90deg,var(--accent2),transparent);}
.sc.yellow::before{background:linear-gradient(90deg,var(--accent),transparent);}
.sc .icon{font-size:20px;margin-bottom:10px;}
.sc .val{font-family:'Syne',sans-serif;font-size:22px;font-weight:800;}
.sc.green .val{color:var(--green);}
.sc.red .val{color:var(--red);}
.sc.blue .val{color:var(--accent2);}
.sc.yellow .val{color:var(--accent);}
.sc .lbl{font-size:12px;color:var(--muted);margin-top:4px;}

/* TWO COL LAYOUT */
.two-col{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px;}
@media(max-width:900px){.two-col{grid-template-columns:1fr;}}

/* CARD */
.card{background:var(--card);border:1px solid var(--border);border-radius:16px;overflow:hidden;margin-bottom:20px;}
.card-header{padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;}
.card-title{font-family:'Syne',sans-serif;font-size:15px;font-weight:700;}
.card-sub{font-size:12px;color:var(--muted);}
.table-wrap{overflow-x:auto;}
table{width:100%;border-collapse:collapse;min-width:400px;}
thead th{padding:10px 16px;text-align:left;font-size:11px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:1px;background:rgba(255,255,255,0.02);border-bottom:1px solid var(--border);}
tbody td{padding:12px 16px;font-size:13px;border-bottom:1px solid rgba(26,39,68,0.5);}
tbody tr:last-child td{border-bottom:none;}
tbody tr:hover td{background:rgba(255,255,255,0.02);}

/* BAR CHART */
.chart-wrap{padding:16px 20px 8px;}
.chart-bars{display:flex;align-items:flex-end;gap:3px;height:120px;overflow-x:auto;padding-bottom:4px;}
.bar-col{display:flex;flex-direction:column;align-items:center;gap:2px;min-width:20px;flex:1;}
.bar{width:100%;border-radius:3px 3px 0 0;min-height:2px;transition:height 0.4s ease;cursor:pointer;position:relative;}
.bar:hover::after{content:attr(data-tip);position:absolute;bottom:calc(100% + 4px);left:50%;transform:translateX(-50%);background:#0a0e1a;color:var(--text);font-size:10px;white-space:nowrap;padding:3px 7px;border-radius:5px;border:1px solid var(--border);pointer-events:none;z-index:10;}
.bar-label{font-size:9px;color:var(--muted);text-align:center;}
.bar-income{background:rgba(16,185,129,0.7);}
.bar-cost{background:rgba(239,68,68,0.6);}
.chart-legend{display:flex;gap:14px;padding:8px 20px 14px;flex-wrap:wrap;}
.legend-item{display:flex;align-items:center;gap:6px;font-size:12px;color:var(--muted);}
.legend-dot{width:10px;height:10px;border-radius:2px;}

/* CALENDAR */
.calendar-wrap{padding:16px;}
.cal-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:4px;}
.cal-day-header{text-align:center;font-size:10px;font-weight:600;color:var(--muted);text-transform:uppercase;padding:4px 0;}
.cal-day{aspect-ratio:1;border-radius:8px;display:flex;flex-direction:column;align-items:center;justify-content:center;font-size:11px;font-weight:600;cursor:default;position:relative;transition:transform 0.15s;}
.cal-day:hover{transform:scale(1.1);z-index:2;}
.cal-day.empty{background:transparent;}
.cal-day.no-data{background:rgba(255,255,255,0.03);color:var(--muted);}
.cal-day.ran{background:rgba(16,185,129,0.18);color:var(--green);border:1px solid rgba(16,185,129,0.3);}
.cal-day.cost-only{background:rgba(239,68,68,0.1);color:#fca5a5;border:1px solid rgba(239,68,68,0.2);}
.cal-day.today{box-shadow:0 0 0 2px var(--accent);}
.cal-legend{display:flex;gap:14px;padding:6px 0 2px;flex-wrap:wrap;}
.cl-item{display:flex;align-items:center;gap:5px;font-size:11px;color:var(--muted);}
.cl-box{width:12px;height:12px;border-radius:3px;}

/* STAFF TABLE */
.staff-row{display:flex;align-items:center;justify-content:space-between;padding:12px 16px;border-bottom:1px solid rgba(26,39,68,0.5);}
.staff-row:last-child{border-bottom:none;}
.staff-info{display:flex;align-items:center;gap:10px;}
.staff-avatar{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,var(--accent2),#1d4ed8);display:flex;align-items:center;justify-content:center;font-size:15px;flex-shrink:0;}
.staff-name{font-size:14px;font-weight:600;}
.staff-role{font-size:12px;color:var(--muted);}
.staff-salary{font-size:13px;font-weight:600;color:var(--green);}

/* ALL TIME BOX */
.alltime-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:12px;padding:16px;}
.at-card{background:var(--surface);border:1px solid var(--border);border-radius:10px;padding:14px;text-align:center;}
.at-val{font-family:'Syne',sans-serif;font-size:17px;font-weight:800;}
.at-lbl{font-size:11px;color:var(--muted);margin-top:3px;}

/* STATUS badge */
.badge{display:inline-block;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600;}
.badge-present{background:rgba(16,185,129,0.12);color:var(--green);}
.badge-absent{background:rgba(239,68,68,0.1);color:#fca5a5;}
.badge-ran{background:rgba(16,185,129,0.12);color:var(--green);}
.badge-norun{background:rgba(100,116,139,0.15);color:var(--muted);}

/* TABS */
.tabs{display:flex;gap:4px;background:var(--surface);border-radius:10px;padding:4px;margin-bottom:20px;width:fit-content;}
.tab{padding:7px 16px;border-radius:7px;font-size:13px;font-weight:500;cursor:pointer;border:none;background:transparent;color:var(--muted);transition:all 0.2s;}
.tab.active{background:var(--card);color:var(--text);}
.tab-section{display:none;}
.tab-section.active{display:block;}

.alert-info{padding:12px 16px;background:rgba(59,130,246,0.08);border:1px solid rgba(59,130,246,0.2);border-radius:10px;font-size:13px;color:#93c5fd;margin-bottom:16px;}
</style>
</head>
<body>
<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="logo">
            <div class="logo-icon">🚌</div>
            <div>
                <h1>BusFleet Pro</h1>
                <p>Management System</p>
            </div>
        </div>
    </div>
    <div class="user-info">
        <div class="user-badge">
            <div class="user-avatar"><?= isOwner() ? '👑' : '🧑‍💼' ?></div>
            <div class="user-details">
                <h3><?= htmlspecialchars(getUserName()) ?></h3>
                <span class="role-badge"><?= strtoupper(getRole()) ?></span>
            </div>
        </div>
    </div>
    <nav>
        <div class="nav-section">Navigation</div>
        <a href="dashboard.php" class="nav-item"><span class="icon">📊</span> Dashboard</a>
        <a href="buses.php" class="nav-item active"><span class="icon">🚌</span> All Buses</a>
        <a href="dashboard.php" class="nav-item"><span class="icon">📅</span> Attendance</a>
        <a href="dashboard.php" class="nav-item"><span class="icon">💰</span> Payments</a>
        <a href="dashboard.php" class="nav-item"><span class="icon">📈</span> Income</a>
        <a href="dashboard.php" class="nav-item"><span class="icon">⛽</span> Diesel</a>
        <a href="dashboard.php" class="nav-item"><span class="icon">🔧</span> Repairs</a>
    </nav>
    <div class="sidebar-footer">
        <a href="logout.php" class="logout-btn"><span>🚪</span> Sign Out</a>
    </div>
</aside>

<main class="main">
    <header class="topbar">
        <div class="topbar-left">
            <a href="buses.php" class="back-btn">← All Buses</a>
            <div class="page-title">🚌 <?= htmlspecialchars($bn) ?> — Detail</div>
        </div>
        <span style="font-size:13px;color:var(--muted)">📅 <?= date('D, d M Y') ?></span>
    </header>

    <div class="content">

        <!-- BUS HERO -->
        <div class="bus-hero">
            <div class="bus-hero-left">
                <div class="bus-icon-big">🚌</div>
                <div class="bus-hero-info">
                    <h2><?= htmlspecialchars($bn) ?></h2>
                    <div class="sub">
                        <span>🔧 <?= htmlspecialchars($bus['model'] ?? 'N/A') ?></span>
                        <span>🗺️ <?= htmlspecialchars($bus['route'] ?? 'N/A') ?></span>
                        <span>💺 <?= $bus['capacity'] ?? '—' ?> seats</span>
                        <span>👥 <?= count($staff) ?> staff</span>
                    </div>
                </div>
            </div>
            <div class="bus-hero-right">
                <span class="status-big s-<?= $bus['status'] ?>"><?= ucfirst($bus['status']) ?></span>
            </div>
        </div>

        <!-- MONTH FILTER -->
        <div class="month-bar">
            <h3>📊 Monthly Analysis</h3>
            <form class="month-form" method="GET">
                <input type="hidden" name="id" value="<?= htmlspecialchars($busId) ?>">
                <input type="month" name="month" class="month-input" value="<?= $selMonth ?>">
                <button type="submit" class="month-btn">View →</button>
            </form>
        </div>

        <!-- MONTH STAT CARDS -->
        <?php if (isOwner()): ?>
        <div class="stat-strip">
            <div class="sc green">
                <div class="icon">📈</div>
                <div class="val">৳<?= number_format($totalInc) ?></div>
                <div class="lbl">Total Income</div>
            </div>
            <div class="sc red">
                <div class="icon">⛽</div>
                <div class="val">৳<?= number_format($totalDsl) ?></div>
                <div class="lbl">Diesel Cost</div>
            </div>
            <div class="sc red">
                <div class="icon">🔧</div>
                <div class="val">৳<?= number_format($totalRep) ?></div>
                <div class="lbl">Repair Cost</div>
            </div>
            <div class="sc <?= $profit>=0?'green':'red' ?>">
                <div class="icon">💰</div>
                <div class="val">৳<?= number_format($profit) ?></div>
                <div class="lbl">Net <?= $profit>=0?'Profit':'Loss' ?></div>
            </div>
            <div class="sc blue">
                <div class="icon">📅</div>
                <div class="val"><?= $runDays ?></div>
                <div class="lbl">Days Running</div>
            </div>
            <div class="sc yellow">
                <div class="icon">📊</div>
                <div class="val">৳<?= number_format($avgDailyInc) ?></div>
                <div class="lbl">Avg Daily Income</div>
            </div>
        </div>
        <?php else: ?>
        <div class="stat-strip">
            <div class="sc blue">
                <div class="icon">📅</div>
                <div class="val"><?= $runDays ?></div>
                <div class="lbl">Days Running</div>
            </div>
            <div class="sc green">
                <div class="icon">✅</div>
                <div class="val"><?= $presentDays ?></div>
                <div class="lbl">Present Days</div>
            </div>
            <div class="sc red">
                <div class="icon">❌</div>
                <div class="val"><?= $absentDays ?></div>
                <div class="lbl">Absent Days</div>
            </div>
            <div class="sc yellow">
                <div class="icon">📝</div>
                <div class="val"><?= count($mIncome) ?></div>
                <div class="lbl">Income Entries</div>
            </div>
        </div>
        <?php endif; ?>

        <!-- TABS -->
        <div class="tabs">
            <button class="tab active" onclick="switchTab('daily',this)">📅 Daily Breakdown</button>
            <button class="tab" onclick="switchTab('chart',this)">📊 Chart</button>
            <button class="tab" onclick="switchTab('calendar',this)">📆 Calendar</button>
            <button class="tab" onclick="switchTab('staff',this)">👥 Staff</button>
            <?php if(isOwner()): ?><button class="tab" onclick="switchTab('alltime',this)">🏆 All-Time</button><?php endif; ?>
        </div>

        <!-- TAB: DAILY BREAKDOWN -->
        <div id="tab-daily" class="tab-section active">
            <div class="card">
                <div class="card-header">
                    <span class="card-title">📅 Daily Breakdown — <?= date('F Y', strtotime($selMonth.'-01')) ?></span>
                    <span class="card-sub"><?= $runDays ?> days with activity</span>
                </div>
                <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Day</th>
                            <?php if(isOwner()): ?>
                            <th>Income</th>
                            <th>Diesel</th>
                            <th>Repair</th>
                            <th>Profit/Loss</th>
                            <?php endif; ?>
                            <th>Ran?</th>
                            <th>Attendance</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $today = date('Y-m-d');
                    foreach ($dailyData as $dateStr => $row):
                        $dayName = date('D', strtotime($dateStr));
                        $isToday = $dateStr === $today;
                        $isFuture = $dateStr > $today;
                    ?>
                    <tr style="<?= $isToday ? 'background:rgba(245,158,11,0.04)' : '' ?>">
                        <td>
                            <strong style="<?= $isToday ? 'color:var(--accent)' : '' ?>"><?= $dateStr ?></strong>
                            <?= $isToday ? '<span style="font-size:10px;background:rgba(245,158,11,0.15);color:var(--accent);padding:1px 6px;border-radius:4px;margin-left:4px">Today</span>' : '' ?>
                        </td>
                        <td style="color:var(--muted)"><?= $dayName ?></td>
                        <?php if(isOwner()): ?>
                        <td style="color:var(--green)"><?= $row['income']>0 ? '৳'.number_format($row['income']) : '<span style="color:var(--muted)">—</span>' ?></td>
                        <td style="color:var(--red)"><?= $row['diesel']>0 ? '৳'.number_format($row['diesel']) : '<span style="color:var(--muted)">—</span>' ?></td>
                        <td style="color:var(--red)"><?= $row['repairs']>0 ? '৳'.number_format($row['repairs']) : '<span style="color:var(--muted)">—</span>' ?></td>
                        <td>
                            <?php if(!$isFuture && ($row['income']>0 || $row['diesel']>0 || $row['repairs']>0)): ?>
                            <span style="color:<?= $row['profit']>=0?'var(--green)':'var(--red)' ?>;font-weight:600">
                                <?= $row['profit']>=0?'+':'' ?>৳<?= number_format($row['profit']) ?>
                            </span>
                            <?php else: ?><span style="color:var(--muted)">—</span><?php endif; ?>
                        </td>
                        <?php endif; ?>
                        <td>
                            <?php if($isFuture): ?>
                            <span style="color:var(--muted);font-size:12px">—</span>
                            <?php elseif($row['ran']): ?>
                            <span class="badge badge-ran">✅ Yes</span>
                            <?php else: ?>
                            <span class="badge badge-norun">❌ No</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($row['att'] === 'present'): ?>
                            <span class="badge badge-present">Present</span>
                            <?php elseif($row['att'] === 'absent'): ?>
                            <span class="badge badge-absent">Absent</span>
                            <?php else: ?>
                            <span style="color:var(--muted);font-size:12px">Not marked</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>

        <!-- TAB: CHART -->
        <div id="tab-chart" class="tab-section">
            <?php if(isOwner()): ?>
            <div class="card">
                <div class="card-header">
                    <span class="card-title">📊 Income vs Cost — <?= date('F Y', strtotime($selMonth.'-01')) ?></span>
                </div>
                <div class="chart-wrap">
                    <div class="chart-bars" id="chartBars">
                    <?php
                    $maxVal = 1;
                    foreach($dailyData as $r) $maxVal = max($maxVal, $r['income'], $r['diesel']+$r['repairs']);
                    foreach($dailyData as $dateStr => $row):
                        $incH = $maxVal > 0 ? max(2, round(($row['income']/($maxVal))*110)) : 2;
                        $cstH = $maxVal > 0 ? max(2, round((($row['diesel']+$row['repairs'])/$maxVal)*110)) : 2;
                        $hasData = $row['income']>0 || $row['diesel']>0 || $row['repairs']>0;
                    ?>
                    <div class="bar-col">
                        <?php if($hasData): ?>
                        <div class="bar bar-income" style="height:<?= $incH ?>px"
                             data-tip="<?= date('d M',strtotime($dateStr)) ?>: ৳<?= number_format($row['income']) ?>"></div>
                        <div class="bar bar-cost" style="height:<?= $cstH ?>px"
                             data-tip="Cost: ৳<?= number_format($row['diesel']+$row['repairs']) ?>"></div>
                        <?php else: ?>
                        <div style="height:2px;width:100%;background:rgba(255,255,255,0.04);border-radius:2px"></div>
                        <?php endif; ?>
                        <div class="bar-label"><?= $row['day'] ?></div>
                    </div>
                    <?php endforeach; ?>
                    </div>
                    <div class="chart-legend">
                        <div class="legend-item"><div class="legend-dot" style="background:rgba(16,185,129,0.7)"></div> Income</div>
                        <div class="legend-item"><div class="legend-dot" style="background:rgba(239,68,68,0.6)"></div> Cost (Diesel + Repair)</div>
                    </div>
                </div>
            </div>

            <!-- 6-month trend -->
            <div class="card">
                <div class="card-header">
                    <span class="card-title">📈 6-Month Income Trend</span>
                </div>
                <div class="chart-wrap">
                    <?php $maxM = max(1, max($months6)); ?>
                    <div class="chart-bars" style="height:100px;">
                    <?php foreach($months6 as $mo => $moInc):
                        $h = max(3, round(($moInc/$maxM)*90));
                    ?>
                    <div class="bar-col">
                        <div class="bar bar-income" style="height:<?= $h ?>px"
                             data-tip="<?= date('M Y',strtotime($mo.'-01')) ?>: ৳<?= number_format($moInc) ?>"></div>
                        <div class="bar-label"><?= date('M',strtotime($mo.'-01')) ?></div>
                    </div>
                    <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div style="padding:24px"><div class="alert-info">📊 Financial charts are visible to the Owner only.</div></div>
            <?php endif; ?>
        </div>

        <!-- TAB: CALENDAR -->
        <div id="tab-calendar" class="tab-section">
            <div class="card">
                <div class="card-header">
                    <span class="card-title">📆 Running Calendar — <?= date('F Y', strtotime($selMonth.'-01')) ?></span>
                </div>
                <div class="calendar-wrap">
                    <div class="cal-grid">
                        <?php
                        $days = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
                        foreach($days as $d) echo "<div class='cal-day-header'>$d</div>";
                        $firstDay = date('w', strtotime($selMonth.'-01'));
                        for($i=0;$i<$firstDay;$i++) echo "<div class='cal-day empty'></div>";
                        foreach($dailyData as $dateStr => $row):
                            $classes = 'cal-day';
                            $tip = '';
                            if ($row['ran']) { $classes .= ' ran'; $tip = '✅ Ran'; }
                            elseif ($row['diesel']>0||$row['repairs']>0) { $classes .= ' cost-only'; $tip = '⚠ Cost only'; }
                            else { $classes .= ' no-data'; $tip = 'No data'; }
                            if ($dateStr === date('Y-m-d')) $classes .= ' today';
                            $title = htmlspecialchars($tip);
                            if(isOwner() && ($row['income']>0||$row['diesel']>0)):
                                $title .= " | Inc:৳".number_format($row['income'])." Cost:৳".number_format($row['diesel']+$row['repairs']);
                            endif;
                        ?>
                        <div class="<?= $classes ?>" title="<?= $dateStr ?>: <?= $title ?>">
                            <?= $row['day'] ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="cal-legend" style="margin-top:12px;">
                        <div class="cl-item"><div class="cl-box" style="background:rgba(16,185,129,0.18);border:1px solid rgba(16,185,129,0.3)"></div> Ran / Income</div>
                        <div class="cl-item"><div class="cl-box" style="background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.2)"></div> Cost Only</div>
                        <div class="cl-item"><div class="cl-box" style="background:rgba(255,255,255,0.03);border:1px solid var(--border)"></div> No Data</div>
                        <div class="cl-item"><div class="cl-box" style="box-shadow:0 0 0 2px var(--accent);background:rgba(255,255,255,0.03)"></div> Today</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB: STAFF -->
        <div id="tab-staff" class="tab-section">
            <div class="card">
                <div class="card-header">
                    <span class="card-title">👥 Assigned Staff</span>
                    <span class="card-sub"><?= count($staff) ?> members</span>
                </div>
                <?php if(empty($staff)): ?>
                <div style="padding:30px;text-align:center;color:var(--muted)">No staff assigned to this bus.</div>
                <?php else: ?>
                <?php foreach($staff as $s):
                    $sPresent = count(array_filter($mAtt, fn($a) => $a['staff_name'] === $s['name'] && $a['status']==='present'));
                    $sAbsent  = count(array_filter($mAtt, fn($a) => $a['staff_name'] === $s['name'] && $a['status']==='absent'));
                ?>
                <div class="staff-row">
                    <div class="staff-info">
                        <div class="staff-avatar">👤</div>
                        <div>
                            <div class="staff-name"><?= htmlspecialchars($s['name']) ?></div>
                            <div class="staff-role"><?= htmlspecialchars($s['role']) ?> · Joined <?= $s['join_date'] ?></div>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:20px;">
                        <div style="text-align:center;">
                            <div style="font-size:13px;font-weight:700;color:var(--green)"><?= $sPresent ?></div>
                            <div style="font-size:10px;color:var(--muted)">Present</div>
                        </div>
                        <div style="text-align:center;">
                            <div style="font-size:13px;font-weight:700;color:var(--red)"><?= $sAbsent ?></div>
                            <div style="font-size:10px;color:var(--muted)">Absent</div>
                        </div>
                        <?php if(isOwner()): ?>
                        <div class="staff-salary">৳<?= number_format($s['salary']) ?>/mo</div>
                        <?php endif; ?>
                        <div style="font-size:12px;color:var(--muted)"><?= htmlspecialchars($s['phone']) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- TAB: ALL TIME (Owner only) -->
        <?php if(isOwner()): ?>
        <div id="tab-alltime" class="tab-section">
            <div class="card">
                <div class="card-header">
                    <span class="card-title">🏆 All-Time Stats for <?= htmlspecialchars($bn) ?></span>
                </div>
                <div class="alltime-grid">
                    <div class="at-card">
                        <div class="at-val" style="color:var(--green)">৳<?= number_format($allInc) ?></div>
                        <div class="at-lbl">Total Income</div>
                    </div>
                    <div class="at-card">
                        <div class="at-val" style="color:var(--red)">৳<?= number_format($allDsl) ?></div>
                        <div class="at-lbl">Total Diesel</div>
                    </div>
                    <div class="at-card">
                        <div class="at-val" style="color:var(--red)">৳<?= number_format($allRep) ?></div>
                        <div class="at-lbl">Total Repairs</div>
                    </div>
                    <div class="at-card">
                        <div class="at-val" style="color:<?= $allProf>=0?'var(--green)':'var(--red)' ?>">৳<?= number_format($allProf) ?></div>
                        <div class="at-lbl">Net <?= $allProf>=0?'Profit':'Loss' ?></div>
                    </div>
                    <div class="at-card">
                        <div class="at-val" style="color:var(--accent2)"><?= $allDays ?></div>
                        <div class="at-lbl">Days Run Total</div>
                    </div>
                    <div class="at-card">
                        <div class="at-val" style="color:var(--accent)">৳<?= number_format($allDays>0?$allInc/$allDays:0) ?></div>
                        <div class="at-lbl">Avg Income/Day</div>
                    </div>
                    <div class="at-card">
                        <div class="at-val" style="color:var(--accent2)"><?= count($income) ?></div>
                        <div class="at-lbl">Income Entries</div>
                    </div>
                    <div class="at-card">
                        <div class="at-val" style="color:var(--accent2)"><?= count($repairs) ?></div>
                        <div class="at-lbl">Repair Records</div>
                    </div>
                </div>

                <!-- Monthly breakdown table -->
                <div class="card-header" style="border-top:1px solid var(--border)">
                    <span class="card-title">Month-by-Month Summary</span>
                </div>
                <div class="table-wrap">
                <table>
                    <thead><tr><th>Month</th><th>Days Run</th><th>Income</th><th>Diesel</th><th>Repair</th><th>Profit</th></tr></thead>
                    <tbody>
                    <?php
                    // Get all unique months
                    $allMonths = array_unique(array_merge(
                        array_map(fn($i) => substr($i['date'],0,7), $income),
                        array_map(fn($d) => substr($d['date'],0,7), $diesel),
                        array_map(fn($r) => substr($r['date'],0,7), $repairs)
                    ));
                    rsort($allMonths);
                    if(empty($allMonths)): ?>
                    <tr><td colspan="6" style="text-align:center;padding:20px;color:var(--muted)">No data yet.</td></tr>
                    <?php else:
                    foreach($allMonths as $mo):
                        $mI = array_sum(array_map(fn($i)=>floatval($i['amount']),array_filter($income, fn($i)=>substr($i['date'],0,7)===$mo)));
                        $mD = array_sum(array_map(fn($d)=>floatval($d['amount']),array_filter($diesel, fn($d)=>substr($d['date'],0,7)===$mo)));
                        $mR = array_sum(array_map(fn($r)=>floatval($r['amount']),array_filter($repairs,fn($r)=>substr($r['date'],0,7)===$mo)));
                        $mP = $mI - $mD - $mR;
                        $mDays = count(array_unique(array_map(fn($i)=>$i['date'],array_filter($income,fn($i)=>substr($i['date'],0,7)===$mo))));
                    ?>
                    <tr>
                        <td><strong><?= date('F Y',strtotime($mo.'-01')) ?></strong>
                            <?php if($mo===$selMonth): ?><span style="font-size:10px;background:rgba(245,158,11,0.15);color:var(--accent);padding:1px 6px;border-radius:4px;margin-left:6px">Current</span><?php endif; ?>
                        </td>
                        <td><?= $mDays ?></td>
                        <td style="color:var(--green)">৳<?= number_format($mI) ?></td>
                        <td style="color:var(--red)">৳<?= number_format($mD) ?></td>
                        <td style="color:var(--red)">৳<?= number_format($mR) ?></td>
                        <td style="color:<?= $mP>=0?'var(--green)':'var(--red)' ?>;font-weight:600">
                            <?= $mP>=0?'+':'' ?>৳<?= number_format($mP) ?>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div><!-- /content -->
</main>

<script>
function switchTab(id, el) {
    document.querySelectorAll('.tab-section').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    document.getElementById('tab-' + id).classList.add('active');
    el.classList.add('active');
}
</script>
</body>
</html>
