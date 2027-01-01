<?php
require_once 'auth.php';
require_once 'data_handler.php';
requireLogin();

$buses  = loadData('buses');
$income = loadData('income');
$diesel = loadData('diesel');
$repairs= loadData('repairs');
$staff  = loadData('staff');

// Per-bus quick stats
function busStat($busNum, $income, $diesel, $repairs) {
    $inc = array_sum(array_map(fn($i) => floatval($i['amount']), array_filter($income,  fn($i) => $i['bus'] === $busNum)));
    $dsl = array_sum(array_map(fn($d) => floatval($d['amount']), array_filter($diesel,  fn($d) => $d['bus'] === $busNum)));
    $rep = array_sum(array_map(fn($r) => floatval($r['amount']), array_filter($repairs, fn($r) => $r['bus'] === $busNum)));
    $days = count(array_unique(array_map(fn($i) => $i['date'], array_filter($income, fn($i) => $i['bus'] === $busNum))));
    return ['income'=>$inc,'diesel'=>$dsl,'repairs'=>$rep,'profit'=>$inc-$dsl-$rep,'days'=>$days];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>BusFleet Pro — All Buses</title>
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
.nav-item .icon{font-size:17px;width:20px;text-align:center;}
.sidebar-footer{padding:14px 20px;border-top:1px solid var(--border);}
.logout-btn{display:flex;align-items:center;gap:10px;padding:10px 14px;background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.2);border-radius:10px;color:#fca5a5;text-decoration:none;font-size:13px;font-weight:500;transition:all 0.2s;width:100%;}
.logout-btn:hover{background:rgba(239,68,68,0.15);}

.main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;min-height:100vh;overflow-y:auto;width:calc(100% - var(--sidebar-w));}
.topbar{padding:18px 28px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;background:var(--surface);position:sticky;top:0;z-index:50;flex-shrink:0;}
.topbar-left{display:flex;align-items:center;gap:14px;}
.back-btn{display:flex;align-items:center;gap:6px;padding:8px 14px;background:var(--card);border:1px solid var(--border);border-radius:10px;color:var(--muted);text-decoration:none;font-size:13px;transition:all 0.2s;}
.back-btn:hover{color:var(--text);border-color:var(--accent);}
.page-title{font-family:'Syne',sans-serif;font-size:20px;font-weight:700;}
.content{padding:28px;flex:1;}

/* SEARCH & FILTER BAR */
.filter-bar{display:flex;gap:12px;margin-bottom:24px;flex-wrap:wrap;}
.search-box{flex:1;min-width:200px;position:relative;}
.search-box input{width:100%;padding:10px 14px 10px 38px;background:var(--card);border:1px solid var(--border);border-radius:10px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:14px;outline:none;transition:all 0.2s;}
.search-box input:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(245,158,11,0.1);}
.search-icon{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:15px;}
.filter-select{padding:10px 14px;background:var(--card);border:1px solid var(--border);border-radius:10px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:14px;outline:none;cursor:pointer;}
.filter-select:focus{border-color:var(--accent);}
.filter-select option{background:var(--card);}

/* BUS GRID */
.buses-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:20px;}

.bus-card{background:var(--card);border:1px solid var(--border);border-radius:18px;overflow:hidden;transition:all 0.25s;cursor:pointer;text-decoration:none;display:block;position:relative;}
.bus-card:hover{transform:translateY(-5px);box-shadow:0 20px 50px rgba(0,0,0,0.5);border-color:var(--accent);}
.bus-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;}
.bus-card.active::before{background:linear-gradient(90deg,var(--green),transparent);}
.bus-card.maintenance::before{background:linear-gradient(90deg,var(--accent),transparent);}
.bus-card.inactive::before{background:linear-gradient(90deg,var(--red),transparent);}

.bus-card-top{padding:20px 20px 16px;display:flex;align-items:center;justify-content:space-between;}
.bus-number-big{font-family:'Syne',sans-serif;font-size:22px;font-weight:800;color:var(--text);}
.status-pill{padding:4px 12px;border-radius:20px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;}
.pill-active{background:rgba(16,185,129,0.15);color:var(--green);}
.pill-maintenance{background:rgba(245,158,11,0.15);color:var(--accent);}
.pill-inactive{background:rgba(239,68,68,0.12);color:#fca5a5;}

.bus-meta{padding:0 20px 16px;display:flex;gap:16px;}
.meta-item{font-size:12px;color:var(--muted);}
.meta-item span{color:var(--text);font-weight:500;}

.bus-stats{padding:14px 20px;background:rgba(255,255,255,0.02);border-top:1px solid var(--border);display:grid;grid-template-columns:repeat(3,1fr);gap:8px;}
.bs{text-align:center;}
.bs .val{font-family:'Syne',sans-serif;font-size:14px;font-weight:700;}
.bs .lbl{font-size:10px;color:var(--muted);margin-top:2px;text-transform:uppercase;letter-spacing:0.5px;}
.val-green{color:var(--green);}
.val-red{color:var(--red);}
.val-blue{color:var(--accent2);}

.bus-card-footer{padding:12px 20px;display:flex;align-items:center;justify-content:space-between;border-top:1px solid var(--border);}
.staff-avatars{display:flex;gap:-4px;}
.staff-pill{font-size:12px;color:var(--muted);}
.view-btn{font-size:12px;color:var(--accent);font-weight:600;display:flex;align-items:center;gap:4px;}

/* EMPTY */
.empty-state{text-align:center;padding:60px 20px;color:var(--muted);}
.empty-state .icon{font-size:52px;margin-bottom:14px;}
.empty-state h3{font-family:'Syne',sans-serif;font-size:18px;color:var(--text);margin-bottom:8px;}

/* SUMMARY TOP ROW */
.summary-strip{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;margin-bottom:24px;}
.ss-card{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:16px 18px;display:flex;flex-direction:column;gap:4px;}
.ss-val{font-family:'Syne',sans-serif;font-size:20px;font-weight:800;}
.ss-lbl{font-size:12px;color:var(--muted);}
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
        <?php if(isOwner()): ?>
        <a href="dashboard.php" onclick="localStorage.setItem('sec','staff')" class="nav-item"><span class="icon">👥</span> Staff</a>
        <?php endif; ?>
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
            <a href="dashboard.php" class="back-btn">← Back</a>
            <div class="page-title">🚌 All Buses</div>
        </div>
        <span style="font-size:13px;color:var(--muted)">📅 <?= date('D, d M Y') ?></span>
    </header>

    <div class="content">
        <?php
        // Overall fleet summary
        $totalInc = array_sum(array_map(fn($i) => floatval($i['amount']), $income));
        $totalDsl = array_sum(array_map(fn($d) => floatval($d['amount']), $diesel));
        $totalRep = array_sum(array_map(fn($r) => floatval($r['amount']), $repairs));
        $totalProf = $totalInc - $totalDsl - $totalRep;
        $activeCnt = count(array_filter($buses, fn($b) => $b['status']==='active'));
        $maintCnt  = count(array_filter($buses, fn($b) => $b['status']==='maintenance'));
        ?>
        <?php if(isOwner()): ?>
        <div class="summary-strip">
            <div class="ss-card"><div class="ss-val"><?= count($buses) ?></div><div class="ss-lbl">Total Buses</div></div>
            <div class="ss-card"><div class="ss-val" style="color:var(--green)"><?= $activeCnt ?></div><div class="ss-lbl">Active</div></div>
            <div class="ss-card"><div class="ss-val" style="color:var(--accent)"><?= $maintCnt ?></div><div class="ss-lbl">In Maintenance</div></div>
            <div class="ss-card"><div class="ss-val" style="color:var(--green)">৳<?= number_format($totalInc) ?></div><div class="ss-lbl">Total Income</div></div>
            <div class="ss-card"><div class="ss-val" style="color:var(--red)">৳<?= number_format($totalDsl+$totalRep) ?></div><div class="ss-lbl">Total Expenses</div></div>
            <div class="ss-card"><div class="ss-val" style="color:<?= $totalProf>=0?'var(--green)':'var(--red)' ?>">৳<?= number_format($totalProf) ?></div><div class="ss-lbl">Net Profit</div></div>
        </div>
        <?php endif; ?>

        <div class="filter-bar">
            <div class="search-box">
                <span class="search-icon">🔍</span>
                <input type="text" id="searchInput" placeholder="Search bus number, model, route..." oninput="filterBuses()">
            </div>
            <select class="filter-select" id="statusFilter" onchange="filterBuses()">
                <option value="">All Status</option>
                <option value="active">Active</option>
                <option value="maintenance">Maintenance</option>
                <option value="inactive">Inactive</option>
            </select>
        </div>

        <?php if (empty($buses)): ?>
        <div class="empty-state">
            <div class="icon">🚌</div>
            <h3>No Buses Added Yet</h3>
            <p>Go to Dashboard → Buses to add your first bus.</p>
        </div>
        <?php else: ?>
        <div class="buses-grid" id="busesGrid">
            <?php foreach ($buses as $bus):
                $s = busStat($bus['number'], $income, $diesel, $repairs);
                $busStaff = array_filter($staff, fn($st) => $st['bus'] === $bus['number']);
                $statusClass = $bus['status'] ?? 'active';
                $pillClass = 'pill-' . $statusClass;
            ?>
            <a href="bus_detail.php?id=<?= urlencode($bus['id']) ?>"
               class="bus-card <?= $statusClass ?>"
               data-number="<?= strtolower($bus['number']) ?>"
               data-model="<?= strtolower($bus['model'] ?? '') ?>"
               data-route="<?= strtolower($bus['route'] ?? '') ?>"
               data-status="<?= $statusClass ?>">

                <div class="bus-card-top">
                    <div>
                        <div class="bus-number-big"><?= htmlspecialchars($bus['number']) ?></div>
                        <div style="font-size:13px;color:var(--muted);margin-top:2px"><?= htmlspecialchars($bus['model'] ?? '') ?></div>
                    </div>
                    <span class="status-pill <?= $pillClass ?>"><?= ucfirst($statusClass) ?></span>
                </div>

                <div class="bus-meta">
                    <div class="meta-item">🗺️ <span><?= htmlspecialchars($bus['route'] ?? 'N/A') ?></span></div>
                    <div class="meta-item">💺 <span><?= $bus['capacity'] ?? '—' ?> seats</span></div>
                </div>

                <?php if(isOwner()): ?>
                <div class="bus-stats">
                    <div class="bs">
                        <div class="val val-green">৳<?= number_format($s['income']) ?></div>
                        <div class="lbl">Income</div>
                    </div>
                    <div class="bs">
                        <div class="val val-red">৳<?= number_format($s['diesel']+$s['repairs']) ?></div>
                        <div class="lbl">Expenses</div>
                    </div>
                    <div class="bs">
                        <div class="val <?= $s['profit']>=0?'val-green':'val-red' ?>">৳<?= number_format($s['profit']) ?></div>
                        <div class="lbl">Profit</div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="bus-card-footer">
                    <span class="staff-pill">👥 <?= count($busStaff) ?> staff &nbsp;·&nbsp; 📅 <?= $s['days'] ?> days run</span>
                    <span class="view-btn">View Details →</span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</main>

<script>
function filterBuses() {
    const q = document.getElementById('searchInput').value.toLowerCase();
    const st = document.getElementById('statusFilter').value;
    document.querySelectorAll('.bus-card').forEach(card => {
        const matchQ = !q || card.dataset.number.includes(q) || card.dataset.model.includes(q) || card.dataset.route.includes(q);
        const matchS = !st || card.dataset.status === st;
        card.style.display = matchQ && matchS ? 'block' : 'none';
    });
}
</script>
</body>
</html>
