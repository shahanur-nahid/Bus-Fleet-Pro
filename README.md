# 🚌 BusFleet Pro — Bus Management System

A role-based web application to manage a bus fleet: buses, staff, attendance, salary payments, daily income, diesel bills and repair bills, with per-bus profit/loss analytics.

**Tech stack:** HTML5, CSS3, JavaScript (Fetch API), PHP, PHP Sessions, JSON file storage, Apache (XAMPP)

## Features

### 👑 Owner (full access)
- Add / edit / delete buses and staff
- View all income, diesel, repair and salary records
- Dashboard with monthly income, expenses and net profit
- Per-bus analytics: daily breakdown, charts, running calendar, all-time stats
- Reports and settings

### 🧑‍💼 Manager (restricted)
- Mark staff attendance (present / absent)
- Record monthly salary payments (no amounts shown)
- Add daily income, diesel bills and repair bills (input only)
- Cannot see income totals, profit or other financial data

## Project Structure

```
bus-management/
├── index.php          # Redirects to login
├── login.php          # Login page (session auth)
├── logout.php         # Clears session and cookies
├── auth.php           # Access-control helpers
├── dashboard.php      # Main dashboard (role-based UI)
├── buses.php          # All buses list
├── bus_detail.php     # Per-bus analytics
├── api.php            # JSON API for all create/update/delete actions
├── data_handler.php   # JSON storage + sample data
└── data/              # Auto-generated JSON files (git-ignored)
```

## How to Run (XAMPP)

1. Install [XAMPP](https://www.apachefriends.org) and start **Apache**.
2. Copy this folder to `C:\xampp\htdocs\bus-management\`.
3. Open: `http://localhost/bus-management/login.php`

## Demo Login

| Role    | Username   | Password   |
|---------|------------|------------|
| Owner   | `admin`    | `admin123` |
| Manager | `manager1` | `mgr123`   |

> ⚠️ Demo credentials only. Change them in `login.php` before any real use.

## Known Limitations / Future Work
- Passwords are plain text in `login.php` → use `password_hash()` / `password_verify()`
- JSON file storage → migrate to MySQL with PDO
- Add CSRF protection and input validation
- Edit forms for buses and staff are placeholders

## License
MIT
