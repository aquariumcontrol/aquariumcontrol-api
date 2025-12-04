<?php
/* Copyright 2025 Uwe Martin

Permission is hereby granted, free of charge, to any person obtaining a copy of this software and associated documentation files (the “Software”), to deal in the Software without restriction, including without limitation the rights to use, copy, modify, merge, publish, distribute, sublicense, and/or sell copies of the Software, and to permit persons to whom the Software is furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED “AS IS”, WITHOUT WARRANTY OF ANY KIND, EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE SOFTWARE.
*/

// test_reset_db.php
// WARNING: This script resets the database. Do not use in production.

require_once 'db.php';

// Increase time limit for generating 1440 records
set_time_limit(300);

header('Content-Type: application/json');

// 1. CLEANUP
// disable foreign key checks to allow truncation
$conn->query("SET FOREIGN_KEY_CHECKS = 0");

$tables = ['data', 'users'];
foreach ($tables as $table) {
    $conn->query("TRUNCATE TABLE $table");
}

$conn->query("SET FOREIGN_KEY_CHECKS = 1");

// 2. CREATE USER
// User: admin / password123
$adminPass = password_hash('password123', PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO users (name, password) VALUES ('admin', ?)");
$stmt->bind_param("s", $adminPass);
$stmt->execute();
$stmt->close();

// 3. GENERATE MOCK DATA
// Configuration
$endTime = time();
$startTime = $endTime - (24 * 60 * 60); // 24 hours ago

// Base Values
$baseTempWater = 25.0; // Between 20 and 30
$baseTempAmb = 22.0;   // Between 20 and 30
$basePh = 7.5;         // Between 7 and 8
$baseCond = 50000;
$baseHum = 50.0;

// Prepare the INSERT statement once for performance
$sql = "INSERT INTO data (
            timestamp, 
            water_temperature, water_temperature_filtered, 
            ph_value, ph_value_filtered, 
            conductivity, conductivity_filtered, 
            refill_in_progress, 
            tank_level_switch_position, tank_level_switch_invalid, tank_level_switch_position_stabilized, 
            surface_ventilation_status, 
            ambient_temperature, ambient_humidity, 
            heater_status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode(["error" => $conn->error]);
    exit;
}

// Variables for binding
$ts_str = "";
$w_temp = 0.0; $w_temp_f = 0.0;
$ph = 0.0; $ph_f = 0.0;
$cond = 0; $cond_f = 0;
$refill = 0;
$tank_pos = 0; $tank_inv = 0; $tank_stab = 0;
$vent = 0;
$a_temp = 0.0; $a_hum = 0.0;
$heater = 0;

// "s" for string, "d" for double, "i" for integer
$stmt->bind_param("sddddiiiiiiddii", 
    $ts_str, 
    $w_temp, $w_temp_f, 
    $ph, $ph_f, 
    $cond, $cond_f, 
    $refill, 
    $tank_pos, $tank_inv, $tank_stab, 
    $vent, 
    $a_temp, $a_hum, 
    $heater
);

$conn->begin_transaction();

try {
    // Loop through every minute (60 seconds)
    for ($t = $startTime; $t <= $endTime; $t += 60) {
        $ts_str = date("Y-m-d H:i:s", $t);
        
        // Calculate minutes elapsed for sine wave calculation
        $minutesElapsed = ($t - $startTime) / 60;
        
        // --- ANALOG VALUES (Oscillation) ---
        // Formula: Base + (Base * Amplitude * sin(2 * PI * t / Period))
        // Period = 60 minutes, Amplitude = 0.10 (10%)
        
        $radian = ($minutesElapsed / 60.0) * 2 * M_PI;
        $sineFactor = sin($radian) * 0.10; // -0.10 to +0.10

        // Water Temp
        $w_temp_f = $baseTempWater + ($baseTempWater * $sineFactor);
        $w_temp = $w_temp_f + (mt_rand(-10, 10) / 100); // Add slight noise to raw value

        // pH
        $ph_f = $basePh + ($basePh * $sineFactor);
        $ph = $ph_f + (mt_rand(-5, 5) / 100);

        // Conductivity (Offset sine wave slightly for variety by adding PI/2)
        $cond_sine = sin($radian + M_PI_2) * 0.10;
        $cond_f = intval($baseCond + ($baseCond * $cond_sine));
        $cond = intval($cond_f + mt_rand(-500, 500));

        // Ambient (Less amplitude, 5%)
        $a_temp = $baseTempAmb + ($baseTempAmb * 0.05 * $sineFactor);
        $a_hum = $baseHum + ($baseHum * 0.10 * cos($radian)); // Cosine for variation

        // --- DIGITAL VALUES (Steps) ---
        // Toggle every 2 hours (120 minutes). 
        // We use offsets (+0, +30, +60, +90) to ensure they switch at distinct times.
        
        // Heater: Changes at min 0, 120, 240...
        $heater = floor($minutesElapsed / 120) % 2;

        // Ventilation: Changes at min 30, 150, 270...
        $vent = floor(($minutesElapsed + 30) / 120) % 2;

        // Tank Level: Changes at min 60, 180, 300...
        $tank_pos = floor(($minutesElapsed + 60) / 120) % 2;
        $tank_stab = $tank_pos; // Simulate stabilized follows position
        $tank_inv = 0; // Keep valid

        // Refill: Changes at min 90, 210, 330...
        $refill = floor(($minutesElapsed + 90) / 120) % 2;

        $stmt->execute();
    }
    
    $conn->commit();
    echo json_encode(["status" => "success", "message" => "Database reset and populated with 24h of mock data."]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(["error" => "Transaction failed: " . $e->getMessage()]);
}

$stmt->close();
?>