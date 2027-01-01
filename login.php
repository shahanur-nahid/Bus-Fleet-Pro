<?php
// Start session FIRST before any output
session_start();

$users = [
    'admin'    => ['password' => 'admin123', 'role' => 'owner',   'name' => 'Owner Admin'],
    'manager1' => ['password' => 'mgr123',   'role' => 'manager', 'name' => 'Bus Manager'],
];

$error = '';

// If already logged in, go to dashboard
if (isset($_SESSION['bms_logged_in']) && $_SESSION['bms_logged_in'] === true) {
    header('Location: dashboard.php');
    exit();
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (array_key_exists($username, $users) && $users[$username]['password'] === $password) {
        session_regenerate_id(true);
        $_SESSION['bms_logged_in'] = true;
        $_SESSION['bms_user']      = $username;
        $_SESSION['bms_role']      = $users[$username]['role'];
        $_SESSION['bms_name']      = $users[$username]['name'];
        header('Location: dashboard.php');
        exit();
    } else {
        $error = 'Wrong username or password!';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BusFleet Pro — Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #0a0e1a;
            --surface: #111827;
            --card: #161e2e;
            --accent: #f59e0b;
            --text: #f1f5f9;
            --muted: #64748b;
            --border: #1e2d45;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body { height: 100%; overflow: auto; }
        body {
            min-height: 100vh;
            background: var(--bg);
            font-family: 'DM Sans', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .bg-grid {
            position: fixed; inset: 0;
            background-image:
                linear-gradient(rgba(245,158,11,0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(245,158,11,0.04) 1px, transparent 1px);
            background-size: 60px 60px;
            pointer-events: none;
        }
        .bg-orb { position: fixed; border-radius: 50%; filter: blur(80px); pointer-events: none; opacity: 0.25; }
        .orb1 { width: 400px; height: 400px; background: #f59e0b; top: -100px; left: -100px; }
        .orb2 { width: 300px; height: 300px; background: #3b82f6; bottom: -80px; right: -80px; }
        .login-wrapper {
            width: 100%; max-width: 420px; padding: 20px;
            position: relative; z-index: 10;
            animation: fadeUp 0.6s ease;
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(24px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .brand { text-align: center; margin-bottom: 36px; }
        .bus-icon {
            width: 72px; height: 72px;
            background: linear-gradient(135deg, var(--accent), #d97706);
            border-radius: 20px; display: flex; align-items: center;
            justify-content: center; margin: 0 auto 16px;
            font-size: 34px; box-shadow: 0 0 40px rgba(245,158,11,0.35);
        }
        .brand h1 { font-family: 'Syne', sans-serif; font-size: 26px; font-weight: 800; color: var(--text); }
        .brand p  { color: var(--muted); font-size: 12px; margin-top: 4px; letter-spacing: 2px; text-transform: uppercase; }
        .login-card {
            background: var(--card); border: 1px solid var(--border);
            border-radius: 24px; padding: 36px;
            box-shadow: 0 25px 60px rgba(0,0,0,0.5);
        }
        .login-card h2 { font-family: 'Syne', sans-serif; font-size: 18px; font-weight: 700; color: var(--text); margin-bottom: 24px; }
        .form-group { margin-bottom: 18px; }
        label { display: block; font-size: 11px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 7px; }
        input[type="text"], input[type="password"] {
            width: 100%; padding: 13px 16px;
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 10px; color: var(--text);
            font-family: 'DM Sans', sans-serif; font-size: 15px;
            outline: none; transition: border-color 0.2s, box-shadow 0.2s;
        }
        input[type="text"]:focus, input[type="password"]:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(245,158,11,0.12);
        }
        .error-box {
            background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.35);
            color: #fca5a5; padding: 12px 16px; border-radius: 10px;
            font-size: 13px; margin-bottom: 18px;
        }
        .login-btn {
            width: 100%; padding: 14px;
            background: linear-gradient(135deg, var(--accent), #d97706);
            border: none; border-radius: 10px; color: #0a0e1a;
            font-family: 'Syne', sans-serif; font-size: 15px; font-weight: 700;
            cursor: pointer; transition: transform 0.15s, box-shadow 0.15s; margin-top: 4px;
        }
        .login-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(245,158,11,0.4); }
        .demo-box {
            margin-top: 24px; padding: 16px;
            background: rgba(245,158,11,0.05); border: 1px solid rgba(245,158,11,0.15);
            border-radius: 12px;
        }
        .demo-box p { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px; }
        .cred-row { display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 5px; }
        .cred-row .role { color: var(--accent); font-weight: 600; }
        .cred-row .info { color: var(--text); font-family: monospace; font-size: 12px; }
        .quick-btns { display: flex; gap: 8px; margin-top: 12px; }
        .quick-btn {
            flex: 1; padding: 9px;
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 8px; color: var(--accent); font-size: 12px;
            cursor: pointer; transition: all 0.15s; font-family: 'DM Sans', sans-serif;
        }
        .quick-btn:hover { border-color: var(--accent); background: rgba(245,158,11,0.08); }
        .debug-bar {
            margin-top: 14px; padding: 10px 14px;
            background: rgba(59,130,246,0.07); border: 1px solid rgba(59,130,246,0.18);
            border-radius: 8px; font-size: 11px; color: #7dd3fc; font-family: monospace;
            display: flex; gap: 12px; flex-wrap: wrap;
        }
    </style>
</head>
<body>
    <div class="bg-grid"></div>
    <div class="bg-orb orb1"></div>
    <div class="bg-orb orb2"></div>

    <div class="login-wrapper">
        <div class="brand">
            <div class="bus-icon">🚌</div>
            <h1>BusFleet Pro</h1>
            <p>Management System</p>
        </div>

        <div class="login-card">
            <h2>Sign In to Continue</h2>

            <?php if ($error !== ''): ?>
                <div class="error-box">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username"
                           placeholder="e.g. admin"
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                           autocomplete="username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password"
                           placeholder="Enter password"
                           autocomplete="current-password" required>
                </div>
                <button type="submit" class="login-btn">🔓 Sign In</button>
            </form>

            <div class="demo-box">
                <p>📋 Demo Credentials</p>
                <div class="cred-row">
                    <span class="role">👑 Owner</span>
                    <span class="info">admin / admin123</span>
                </div>
                <div class="cred-row">
                    <span class="role">🧑‍💼 Manager</span>
                    <span class="info">manager1 / mgr123</span>
                </div>
                <div class="quick-btns">
                    <button class="quick-btn" onclick="fill('admin','admin123')">⚡ Owner Login</button>
                    <button class="quick-btn" onclick="fill('manager1','mgr123')">⚡ Manager Login</button>
                </div>
            </div>

            <div class="debug-bar">
                <span>PHP <?= phpversion() ?></span>
                <span>Session: <?= session_id() ? '✅ Active' : '❌ Failed' ?></span>
                <span>Method: <?= $_SERVER['REQUEST_METHOD'] ?></span>
            </div>
        </div>
    </div>

    <script>
        function fill(user, pass) {
            document.getElementById('username').value = user;
            document.getElementById('password').value = pass;
            document.querySelector('form').submit();
        }
    </script>
</body>
</html>
