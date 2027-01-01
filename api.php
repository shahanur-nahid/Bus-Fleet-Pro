<?php
require_once 'auth.php';
require_once 'data_handler.php';

requireLogin();

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

function respond($data) {
    echo json_encode($data);
    exit;
}

function success($msg = 'OK') {
    respond(['success' => true, 'message' => $msg]);
}

function error($msg) {
    respond(['success' => false, 'error' => $msg]);
}

switch ($action) {

    // ===== BUSES (Owner only) =====
    case 'addBus':
        if (!isOwner()) error('Access denied');
        $buses = loadData('buses');
        $buses[] = [
            'id' => generateId(),
            'number' => $input['number'],
            'model' => $input['model'] ?? '',
            'route' => $input['route'] ?? '',
            'capacity' => intval($input['capacity'] ?? 0),
            'status' => $input['status'] ?? 'active',
        ];
        saveData('buses', $buses);
        success('Bus added');
        break;

    case 'deleteBus':
        if (!isOwner()) error('Access denied');
        $buses = loadData('buses');
        $buses = array_values(array_filter($buses, fn($b) => $b['id'] !== $input['id']));
        saveData('buses', $buses);
        success('Bus deleted');
        break;

    case 'updateBus':
        if (!isOwner()) error('Access denied');
        $buses = loadData('buses');
        foreach ($buses as &$b) {
            if ($b['id'] === $input['id']) {
                $b['number'] = $input['number'] ?? $b['number'];
                $b['model'] = $input['model'] ?? $b['model'];
                $b['route'] = $input['route'] ?? $b['route'];
                $b['capacity'] = intval($input['capacity'] ?? $b['capacity']);
                $b['status'] = $input['status'] ?? $b['status'];
            }
        }
        saveData('buses', $buses);
        success('Bus updated');
        break;

    // ===== STAFF (Owner only) =====
    case 'addStaff':
        if (!isOwner()) error('Access denied');
        $staff = loadData('staff');
        $staff[] = [
            'id' => generateId(),
            'name' => $input['name'],
            'role' => $input['role'] ?? 'Driver',
            'bus' => $input['bus'] ?? '',
            'salary' => floatval($input['salary'] ?? 0),
            'phone' => $input['phone'] ?? '',
            'join_date' => $input['join_date'] ?? date('Y-m-d'),
        ];
        saveData('staff', $staff);
        success('Staff added');
        break;

    case 'deleteStaff':
        if (!isOwner()) error('Access denied');
        $staff = loadData('staff');
        $staff = array_values(array_filter($staff, fn($s) => $s['id'] !== $input['id']));
        saveData('staff', $staff);
        success('Staff deleted');
        break;

    case 'updateStaff':
        if (!isOwner()) error('Access denied');
        $staff = loadData('staff');
        foreach ($staff as &$s) {
            if ($s['id'] === $input['id']) {
                $s['name'] = $input['name'] ?? $s['name'];
                $s['role'] = $input['role'] ?? $s['role'];
                $s['bus'] = $input['bus'] ?? $s['bus'];
                $s['salary'] = floatval($input['salary'] ?? $s['salary']);
                $s['phone'] = $input['phone'] ?? $s['phone'];
            }
        }
        saveData('staff', $staff);
        success('Staff updated');
        break;

    // ===== ATTENDANCE =====
    case 'addAttendance':
        $attendance = loadData('attendance');
        $attendance[] = [
            'id' => generateId(),
            'date' => $input['date'],
            'staff_id' => $input['staff_id'] ?? '',
            'staff_name' => $input['staff_name'],
            'bus' => $input['bus'] ?? '',
            'status' => $input['status'],
            'note' => $input['note'] ?? '',
            'recorded_by' => getUserName(),
        ];
        saveData('attendance', $attendance);
        success('Attendance marked');
        break;

    case 'deleteAttendance':
        if (!isOwner()) error('Access denied');
        $attendance = loadData('attendance');
        $attendance = array_values(array_filter($attendance, fn($a) => $a['id'] !== $input['id']));
        saveData('attendance', $attendance);
        success('Record deleted');
        break;

    // ===== PAYMENTS =====
    case 'addPayment':
        $payments = loadData('payments');
        $payments[] = [
            'id' => generateId(),
            'month' => $input['month'],
            'staff_id' => $input['staff_id'] ?? '',
            'staff_name' => $input['staff_name'],
            'role' => $input['role'] ?? '',
            'amount' => floatval($input['amount']),
            'status' => $input['status'] ?? 'pending',
            'paid_date' => $input['paid_date'] ?? null,
            'recorded_by' => getUserName(),
        ];
        saveData('payments', $payments);
        success('Payment recorded');
        break;

    case 'updatePayment':
        $payments = loadData('payments');
        foreach ($payments as &$p) {
            if ($p['id'] === $input['id']) {
                $p['status'] = $input['status'] ?? $p['status'];
                if ($input['paid_date'] ?? null) $p['paid_date'] = $input['paid_date'];
            }
        }
        saveData('payments', $payments);
        success('Payment updated');
        break;

    case 'deletePayment':
        if (!isOwner()) error('Access denied');
        $payments = loadData('payments');
        $payments = array_values(array_filter($payments, fn($p) => $p['id'] !== $input['id']));
        saveData('payments', $payments);
        success('Record deleted');
        break;

    // ===== INCOME =====
    case 'addIncome':
        $income = loadData('income');
        $income[] = [
            'id' => generateId(),
            'date' => $input['date'],
            'bus' => $input['bus'],
            'route' => $input['route'] ?? '',
            'amount' => floatval($input['amount']),
            'note' => $input['note'] ?? '',
            'recorded_by' => getUserName(),
        ];
        saveData('income', $income);
        success('Income recorded');
        break;

    case 'deleteIncome':
        if (!isOwner()) error('Access denied');
        $income = loadData('income');
        $income = array_values(array_filter($income, fn($i) => $i['id'] !== $input['id']));
        saveData('income', $income);
        success('Record deleted');
        break;

    // ===== DIESEL =====
    case 'addDiesel':
        $diesel = loadData('diesel');
        $diesel[] = [
            'id' => generateId(),
            'date' => $input['date'],
            'bus' => $input['bus'],
            'liters' => floatval($input['liters'] ?? 0),
            'rate' => floatval($input['rate'] ?? 0),
            'amount' => floatval($input['amount']),
            'station' => $input['station'] ?? '',
            'recorded_by' => getUserName(),
        ];
        saveData('diesel', $diesel);
        success('Diesel bill saved');
        break;

    case 'deleteDiesel':
        if (!isOwner()) error('Access denied');
        $diesel = loadData('diesel');
        $diesel = array_values(array_filter($diesel, fn($d) => $d['id'] !== $input['id']));
        saveData('diesel', $diesel);
        success('Record deleted');
        break;

    // ===== REPAIRS =====
    case 'addRepair':
        $repairs = loadData('repairs');
        $repairs[] = [
            'id' => generateId(),
            'date' => $input['date'],
            'bus' => $input['bus'],
            'description' => $input['description'],
            'workshop' => $input['workshop'] ?? '',
            'amount' => floatval($input['amount']),
            'recorded_by' => getUserName(),
        ];
        saveData('repairs', $repairs);
        success('Repair bill saved');
        break;

    case 'deleteRepair':
        if (!isOwner()) error('Access denied');
        $repairs = loadData('repairs');
        $repairs = array_values(array_filter($repairs, fn($r) => $r['id'] !== $input['id']));
        saveData('repairs', $repairs);
        success('Record deleted');
        break;

    // ===== SETTINGS =====
    case 'clearAll':
        if (!isOwner()) error('Access denied');
        $files = ['income', 'diesel', 'repairs', 'attendance', 'payments'];
        foreach ($files as $f) saveData($f, []);
        success('All data cleared');
        break;

    default:
        error('Unknown action: ' . $action);
}
?>
