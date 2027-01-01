<?php
// Simple JSON-based data storage (replace with MySQL in production)

$dataDir = __DIR__ . '/data/';

function ensureDataDir() {
    global $dataDir;
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0755, true);
    }
}

function loadData($file) {
    global $dataDir;
    ensureDataDir();
    $path = $dataDir . $file . '.json';
    if (!file_exists($path)) return [];
    return json_decode(file_get_contents($path), true) ?? [];
}

function saveData($file, $data) {
    global $dataDir;
    ensureDataDir();
    $path = $dataDir . $file . '.json';
    file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT));
}

function generateId() {
    return uniqid('', true);
}

// Initialize sample data if empty
function initSampleData() {
    // Sample buses
    $buses = loadData('buses');
    if (empty($buses)) {
        $buses = [
            ['id' => '1', 'number' => 'DHK-1001', 'model' => 'Hino AK', 'route' => 'Dhaka-Chittagong', 'status' => 'active', 'capacity' => 45],
            ['id' => '2', 'number' => 'DHK-1002', 'model' => 'Tata LP', 'route' => 'Dhaka-Sylhet', 'status' => 'active', 'capacity' => 40],
            ['id' => '3', 'number' => 'DHK-1003', 'model' => 'Volvo B7R', 'route' => 'Dhaka-Rajshahi', 'status' => 'maintenance', 'capacity' => 50],
        ];
        saveData('buses', $buses);
    }

    // Sample staff
    $staff = loadData('staff');
    if (empty($staff)) {
        $staff = [
            ['id' => '1', 'name' => 'Karim Uddin', 'role' => 'Driver', 'bus' => 'DHK-1001', 'salary' => 18000, 'phone' => '01711-111111', 'join_date' => '2023-01-15'],
            ['id' => '2', 'name' => 'Rahim Mia', 'role' => 'Helper', 'bus' => 'DHK-1001', 'salary' => 10000, 'phone' => '01711-222222', 'join_date' => '2023-02-01'],
            ['id' => '3', 'name' => 'Jabbar Ali', 'role' => 'Driver', 'bus' => 'DHK-1002', 'salary' => 18000, 'phone' => '01711-333333', 'join_date' => '2022-11-10'],
            ['id' => '4', 'name' => 'Salam Khan', 'role' => 'Helper', 'bus' => 'DHK-1002', 'salary' => 10000, 'phone' => '01711-444444', 'join_date' => '2023-03-05'],
        ];
        saveData('staff', $staff);
    }
}

initSampleData();
?>
