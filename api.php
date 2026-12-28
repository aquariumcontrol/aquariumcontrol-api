<?php
/* Copyright 2025 Uwe Martin

Permission is hereby granted, free of charge, to any person obtaining a copy of this software and associated documentation files (the “Software”), to deal in the Software without restriction, including without limitation the rights to use, copy, modify, merge, publish, distribute, sublicense, and/or sell copies of the Software, and to permit persons to whom the Software is furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED “AS IS”, WITHOUT WARRANTY OF ANY KIND, EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE SOFTWARE.
*/

// api.php
require_once 'db.php';
require_once 'functions.php';

header("Access-Control-Allow-Origin: *"); 
header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allow necessary methods
header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allow necessary headers
header("Access-Control-Max-Age: 86400"); // Cache preflight for 24 hours

// 0. Handle the OPTIONS (Preflight) request first and exit.
// [impl->SW_REQ__api__cors_preflight]
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    // Send the headers and exit successfully with a 200 OK status.
    http_response_code(200);
    exit(); 
}

// 1. AUTHENTICATION
// For each request, the API shall validate the credentials
// [impl->SW_REQ__api__basic_auth_bcrypt]
if (!isset($_SERVER['PHP_AUTH_USER'])) {
    header('WWW-Authenticate: Basic realm="Aquarium Controller"');
    header('X-Debug-Reason: No Auth Headers Received');
    sendJson(["error" => "Authentication required"], 401);
}

$u = $_SERVER['PHP_AUTH_USER'] ?? 'NOT_SET';
$p = $_SERVER['PHP_AUTH_PW'] ?? 'NOT_SET';

// Log debugging info to a file
$logMsg = date("H:i:s") . " - Login attempt: User=[$u] PassLength=" . strlen($p) . "\n";

// Fetch user and hash from DB
$stmt = $conn->prepare("SELECT password FROM users WHERE name = ?");
$stmt->bind_param("s", $u);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("X-Debug-User-Received: $u");
    header("X-Debug-Reason: User Not Found in DB");
    file_put_contents('auth_debug.log', $logMsg . " -> FAIL: User not found in DB\n", FILE_APPEND);
    sendJson(["error" => "Invalid credentials"], 401);
}

$row = $result->fetch_assoc();
$storedHash = $row['password'];

// Requirements: "The API shall compute the hash function... when validating"
// Using standard password_verify (assumes bcrypt hash in DB)
if (!password_verify($p, $storedHash)) {
    header('WWW-Authenticate: Basic realm="Aquarium Controller"');
    // Send safe debug info to headers
    header("X-Debug-User-Received: $u");
    header("X-Debug-Pass-Len: " . strlen($p));
    header("X-Debug-Hash-Start: " . substr($storedHash, 0, 10) . "...");
    header("X-Debug-Verify-Result: FAIL");
    
    file_put_contents('auth_debug.log', $logMsg . " -> FAIL: Hash mismatch. Stored hash starts with: " . substr($storedHash, 0, 10) . "...\n", FILE_APPEND);
    sendJson(["error" => "Invalid credentials"], 401);
}

file_put_contents('auth_debug.log', $logMsg . " -> SUCCESS!\n", FILE_APPEND);
$stmt->close();

// 2. ROUTING
$action = $_GET['action'] ?? '';

switch ($action) {

    // === GENERAL ===
    // [impl->SW_REQ__api__check_auth]
    case 'check_auth':
        sendJson(["status" => "authorized", "message" => "Credentials valid"]);
        break;

    // [impl->SW_REQ__api__test_hash]
    case 'test_hash':
        // Requirement: "calculate the hash function of a string given as parameter"
        $input = $_GET['string'] ?? '';
        sendJson(["input" => $input, "hash" => password_hash($input, PASSWORD_DEFAULT)]);
        break;

    // === OVERVIEW FEATURE ===
    // [impl->SW_REQ__api__load_overview_signals]
    case 'load_overview_signals':
        $basePath = '/var/local/aquarium-ctrl/';
        $data = [
            "timestamp" => getSignalValue($basePath . 'aquarium-ctrl-ts', 'string'),
            "waterTemperature" => getSignalValue($basePath . 'atlsscntfc-temp'),
            "filteredWaterTemperature" => getSignalValue($basePath . 'atlsscntfc-tempfltrd'),
            "phValue" => getSignalValue($basePath . 'atlsscntfc-ph'),
            "filteredPhValue" => getSignalValue($basePath . 'atlsscntfc-phfltrd'),
            "conductivity" => getSignalValue($basePath . 'atlsscntfc-conduc'),
            "filteredConductivity" => getSignalValue($basePath . 'atlsscntfc-conducfltrd'),
            "tankLevelSwitchPosition" => getSignalValue($basePath . 'tnklvlswtch', 'string'),
            "surfaceVentilationStatus" => getSignalValue($basePath . 'srfcvntltn', 'string'),
            "ambientTemperature" => getSignalValue($basePath . 'ambtemp'),
            "ambientHumidity" => getSignalValue($basePath . 'ambhum'),
            "heatingStatus" => getSignalValue($basePath . 'htng', 'string'),
        ];
        sendJson($data);
        break;

    // === BALLING FEATURE ===
    // [impl->SW_REQ__api__load_balling_log_start]
    case 'load_balling_log_start':
        $stmt = $conn->prepare("
            SELECT timestamp FROM balling_log ORDER by timestamp ASC LIMIT 1;
        ");
        $stmt->execute();
        $res = $stmt->get_result();
        sendJson($res->fetch_assoc());
        break;
    // [impl->SW_REQ__api__load_balling_log]
    case 'load_balling_log':
        $date = $_GET['date'] ?? null; // Format expected: 'YYYY-MM-DD'
        $period = $_GET['period'] ?? '24h'; // '24h' or '7d'
        $interval = ($period === '7d') ? '7 DAY' : '1 DAY';
        
        if ($date) {
            // Logic for a specific date (Basis for Paging)
            // Use DATE() to compare only the date part of the timestamp
            $stmt = $conn->prepare("
                SELECT b.timestamp, b.pump_id, b.dosing_volume, s.label, b.aborted 
                FROM balling_log AS b 
                LEFT JOIN balling_set_vals AS s ON b.pump_id = s.pump_id 
                WHERE DATE(b.timestamp) = ? 
                ORDER BY b.timestamp DESC
            ");
            $stmt->bind_param("s", $date);
            $stmt->execute();
            $res = $stmt->get_result();
        }
        else {    
            $sql = "SELECT b.timestamp, b.pump_id, b.dosing_volume, s.label, b.aborted 
                    FROM balling_log AS b 
                    LEFT JOIN balling_set_vals AS s ON b.pump_id = s.pump_id 
                    WHERE b.timestamp > (NOW() - INTERVAL $interval) 
                    ORDER BY b.timestamp";
        
            $res = $conn->query($sql);
        }
        $rows = $res->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as &$row) {
            $row['aborted'] = (bool)$row['aborted'];
        }
        unset($row);
        sendJson($rows);
        break;

    // [impl->SW_REQ__api__load_balling_set_vals]
    case 'load_balling_set_vals':
        $res = $conn->query("SELECT pump_id, dosing_volume, label FROM balling_set_vals");
        sendJson($res->fetch_all(MYSQLI_ASSOC));
        break;

    // [impl->SW_REQ__api__update_balling_set_vals]
    case 'update_balling_set_vals':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendJson(["error" => "POST required"], 405);
        $input = json_decode(file_get_contents('php://input'), true);
        requireParams(['dosingVolume', 'pumpId'], $input);

        $stmt = $conn->prepare("UPDATE balling_set_vals SET dosing_volume=? WHERE pump_id=?");
        $stmt->bind_param("di", $input['dosingVolume'], $input['pumpId']);
        $stmt->execute();
        sendJson(["status" => "success"]);
        break;

    // [impl->SW_REQ__api__execute_balling_profile]
    case 'execute_balling_profile':
        $id = $_GET['pumpId'] ?? null;
        if (!$id) sendJson(["error" => "Missing pumpId"], 400);

        // Check existence
        $check = $conn->prepare("SELECT pump_id FROM balling_set_vals WHERE pump_id = ?");
        $check->bind_param("i", $id);
        $check->execute();
        if ($check->get_result()->num_rows === 0) {
            sendJson(["error" => "Balling profile not found"], 404);
        }

        $output = executeCommand("/usr/local/bin/aquarium_client balling execute " . escapeshellarg($id));
        sendJson(["status" => "executed", "output" => $output]);
        break;

    // === FEED FEATURE ===
    // [impl->SW_REQ__api__load_feed_log_start]
    case 'load_feed_log_start':
        $stmt = $conn->prepare("
            SELECT timestamp FROM feed_log ORDER by timestamp ASC LIMIT 1;
        ");
        $stmt->execute();
        $res = $stmt->get_result();
        sendJson($res->fetch_assoc());
        break;
    // [impl->SW_REQ__api__load_feed_log]
    case 'load_feed_log':
        $date = $_GET['date'] ?? null; // Format expected: 'YYYY-MM-DD'
        $period = $_GET['period'] ?? '24h';
        $interval = ($period === '7d') ? '7 DAY' : '1 DAY';
        
        if ($date) {
            // Logic for a specific date (Basis for Paging)
            // Use DATE() to compare only the date part of the timestamp
            $stmt = $conn->prepare("
                SELECT fl.timestamp, fl.feeder_on_time, fp.profile_name, fl.profile_id, fl.aborted 
                FROM feed_log AS fl 
                LEFT JOIN feed_profiles AS fp ON fl.profile_id = fp.profile_id 
                WHERE DATE(fl.timestamp) = ? 
                ORDER BY fl.timestamp DESC
            ");
            $stmt->bind_param("s", $date);
            $stmt->execute();
            $res = $stmt->get_result();
        }
        else {
            $sql = "SELECT fl.timestamp, fl.feeder_on_time, fp.profile_name, fl.profile_id, fl.aborted 
                    FROM feed_log AS fl 
                    LEFT JOIN feed_profiles AS fp ON fl.profile_id = fp.profile_id 
                    WHERE fl.timestamp > (NOW() - INTERVAL $interval) 
                    ORDER BY fl.timestamp";
        
            $res = $conn->query($sql);
        }
        $rows = $res->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as &$row) {
            $row['aborted'] = (bool)$row['aborted'];
        }
        unset($row);
        sendJson($rows);
        break;

    // [impl->SW_REQ__api__load_feed_profiles]
    case 'load_feed_profiles':
        $res = $conn->query("SELECT * FROM feed_profiles");
        sendJson($res->fetch_all(MYSQLI_ASSOC));
        break;

    // [impl->SW_REQ__api__update_feed_profile]
    case 'update_feed_profile':
        // This would require a dynamic UPDATE based on which fields are sent
        // Implementing generic logic for brevity
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendJson(["error" => "POST required"], 405);
        $input = json_decode(file_get_contents('php://input'), true);
        requireParams(['profileId'], $input);
        
        // Convert input keys to snake_case for database compatibility
        // Note: This relies on the convertKeysToSnakeCase function in functions.php
        $dbData = convertKeysToSnakeCase($input);
        
        // Construct dynamic update
        $fields = [];
        $types = "";
        $values = [];
        foreach($dbData as $key => $val) {
            // Skip the ID in the SET clause, it goes in WHERE
            if($key !== 'profile_id') {
                $fields[] = "$key=?";
                $types .= (is_int($val) ? "i" : "s"); // Simplified type check
                $values[] = $val;
            }
        }
        // Use the snake_case key for the ID
        $values[] = $dbData['profile_id'];
        $types .= "i";

        $sql = "UPDATE feed_profiles SET " . implode(", ", $fields) . " WHERE profile_id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$values);
        $stmt->execute();
        sendJson(["status" => "success"]);
        break;

    // [impl->SW_REQ__api__create_feed_profile]
    case 'create_feed_profile':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendJson(["error" => "POST required"], 405);
        $input = json_decode(file_get_contents('php://input'), true);
        requireParams(['profileName'], $input);

        // Check existence
        $check = $conn->prepare("SELECT profile_id FROM feed_profiles WHERE profile_name = ?");
        $check->bind_param("s", $input['profileName']);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            sendJson(["error" => "Profile already exists"], 409);
        }

        $stmt = $conn->prepare("INSERT INTO feed_profiles(profile_name) VALUES(?)");
        $stmt->bind_param("s", $input['profileName']);
        if ($stmt->execute()) {
            sendJson(["status" => "success", "id" => $conn->insert_id]);
        } else {
            sendJson(["error" => "Insert failed"], 500);
        }
        break;

    // [impl->SW_REQ__api__execute_feed_profile]
    case 'execute_feed_profile':
        $id = $_GET['profileId'] ?? null;
        if (!$id) sendJson(["error" => "Missing profileId"], 400);

        // Check existence
        $check = $conn->prepare("SELECT profile_id FROM feed_profiles WHERE profile_id = ?");
        $check->bind_param("i", $id);
        $check->execute();
        if ($check->get_result()->num_rows === 0) {
            sendJson(["error" => "Profile not found"], 404);
        }

        $output = executeCommand("/usr/local/bin/aquarium_client feed execute " . escapeshellarg($id));
        sendJson(["status" => "executed", "output" => $output]);
        break;

    // [impl->SW_REQ__api__delete_feed_profile]
    case 'delete_feed_profile':
        $id = $_GET['profileId'] ?? null;
        if (!$id) sendJson(["error" => "Missing profileId"], 400);
        
        $stmt = $conn->prepare("DELETE FROM feed_profiles WHERE profile_id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        sendJson(["status" => "deleted"]);
        break;

    // [impl->SW_REQ__api__load_feed_schedule]
    case 'load_feed_schedule':       
        $sql = "SELECT fs.timestamp, fs.profile_id, fp.profile_name, fs.is_weekly, fs.is_daily
                FROM feed_schedule AS fs
                LEFT JOIN feed_profiles AS fp
                ON fs.profile_id = fp.profile_id;";
        
        $res = $conn->query($sql);
        sendJson($res->fetch_all(MYSQLI_ASSOC));
        break;

    // [impl->SW_REQ__api__create_feed_schedule_entry]
    case 'create_feed_schedule_entry':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendJson(["error" => "POST required"], 405);
        $input = json_decode(file_get_contents('php://input'), true);
        requireParams(['profileId', 'timestamp', 'isWeekly', 'isDaily'], $input);

        // Check existence of feed profile
        $check_feed_profile = $conn->prepare("SELECT profile_id FROM feed_profiles WHERE profile_id = ?");
        $check_feed_profile->bind_param("s", $input['profileId']);
        $check_feed_profile->execute();
        if ($check_feed_profile->get_result()->num_rows == 0) {
            sendJson(["error" => "Profile does not exist"], 409);
        }

        // Check if timestamp already exists
        $check_timestamp = $conn->prepare("SELECT timestamp FROM feed_schedule WHERE timestamp = ?");
        $check_timestamp->bind_param("s", $input['timestamp']);
        $check_timestamp->execute();
        if ($check_timestamp->get_result()->num_rows > 0) {
            sendJson(["error" => "Timestamp already exists"], 409);
        }

        $stmt = $conn->prepare("INSERT INTO feed_schedule(timestamp, profile_id, is_weekly, is_daily) VALUES(?, ?, ?, ?)");
        $stmt->bind_param("siii", $input['timestamp'], $input['profileId'], $input['isWeekly'], $input['isDaily']);
        if ($stmt->execute()) {
            sendJson(["status" => "success"]);
        } else {
            sendJson(["error" => "Insert failed"], 500);
        }
        break;

    // [impl->SW_REQ__api__update_feed_schedule_entry]
    case 'update_feed_schedule_entry':
        // Requirements: "Combined transaction of DELETE and INSERT"
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendJson(["error" => "POST required"], 405);
        $input = json_decode(file_get_contents('php://input'), true);
        requireParams(['timestamp', 'profileId', 'isWeekly', 'isDaily', 'timestampNew'], $input);

        $conn->begin_transaction();
        try {
            // Delete existing
            $del = $conn->prepare("DELETE FROM feed_schedule WHERE timestamp=?");
            $del->bind_param("s", $input['timestamp']);
            $del->execute();

            // Insert new
            $ins = $conn->prepare("INSERT into feed_schedule(timestamp, profile_id, is_weekly, is_daily) VALUES(?, ?, ?, ?)");
            $ins->bind_param("siii", $input['timestampNew'], $input['profileId'], $input['isWeekly'], $input['isDaily']);
            $ins->execute();
            
            $conn->commit();
            sendJson(["status" => "success"]);
        } catch (Exception $e) {
            $conn->rollback();
            sendJson(["error" => "Transaction failed: " . $e->getMessage()], 500);
        }
        break;
    
    // [impl->SW_REQ__api__delete_feed_schedule_entry]
    case 'delete_feed_schedule_entry':
       if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendJson(["error" => "POST required"], 405);
        $input = json_decode(file_get_contents('php://input'), true);
        requireParams(['timestamp'], $input);

        $stmt = $conn->prepare("DELETE FROM feed_schedule WHERE timestamp=?");
        $stmt->bind_param("s", $input['timestamp']);
        $stmt->execute();
        sendJson(["status" => "deleted"]);
        break;

    // === HEATING FEATURE ===
    // [impl->SW_REQ__api__load_heating_set_vals]
    case 'load_heating_set_vals':
        $res = $conn->query("SELECT heating_switch_off_temp, heating_switch_on_temp FROM heating_set_vals");
        sendJson($res->fetch_all(MYSQLI_ASSOC));
        break;

    // [impl->SW_REQ__api__update_heating_set_vals]
    case 'update_heating_set_vals':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendJson(["error" => "POST required"], 405);
        $input = json_decode(file_get_contents('php://input'), true);
        requireParams(['heatingSwitchOnTemp', 'heatingSwitchOffTemp'], $input);
        
        // Req note: Overwrite all entries
        $stmt = $conn->prepare("UPDATE heating_set_vals SET heating_switch_on_temp=?, heating_switch_off_temp=?");
        $stmt->bind_param("dd", $input['heatingSwitchOnTemp'], $input['heatingSwitchOffTemp']);
        $stmt->execute();
        sendJson(["status" => "success"]);
        break;

    // [impl->SW_REQ__api__load_heating_stats]
    case 'load_heating_stats':
        $res = $conn->query("SELECT date, energy, ambient_temp_average, water_temp_average, heating_control_runtime FROM heating_stats");
        sendJson($res->fetch_all(MYSQLI_ASSOC));
        break;

    // === REFILL FEATURE ===
    // [impl->SW_REQ__api__load_refill_log_start]
    case 'load_refill_log_start':
        $stmt = $conn->prepare("
            SELECT timestamp FROM refill_log ORDER by timestamp ASC LIMIT 1;
        ");
        $stmt->execute();
        $res = $stmt->get_result();
        sendJson($res->fetch_assoc());
        break;
    // [impl->SW_REQ__api__load_refill_log]
    case 'load_refill_log':
        $date = $_GET['date'] ?? null; // Format expected: 'YYYY-MM-DD'
        $period = $_GET['period'] ?? '24h';
        $interval = ($period === '7d') ? '7 DAY' : '1 DAY';
        
        if ($date) {
            // Logic for a specific date (Basis for Paging)
            // Use DATE() to compare only the date part of the timestamp
            $stmt = $conn->prepare("
                SELECT timestamp, duration, volume, error_code, aborted 
                FROM refill_log 
                WHERE DATE(timestamp) = ? 
                ORDER BY timestamp DESC
            ");
            $stmt->bind_param("s", $date);
            $stmt->execute();
            $res = $stmt->get_result();
        }
        else {
            $sql = "SELECT timestamp, duration, volume, error_code, aborted FROM refill_log WHERE Timestamp > (NOW() - INTERVAL $interval)";
            $res = $conn->query($sql);
        }
        $rows = $res->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as &$row) {
            $row['aborted'] = (bool)$row['aborted'];
        }
        unset($row);
        sendJson($rows);
        break;

    // [impl->SW_REQ__api__load_refill_state]
    case 'load_refill_state':
        $path = '/var/local/aquarium-ctrl/refillctrl';
        sendJson(["refill_control_state" => getSignalValue($path, 'string')]);
        break;

    // [impl->SW_REQ__api__set_refill_state]
    case 'set_refill_state':
        $cmd = $_GET['command'] ?? ''; // reset, start, stop
        $validCmds = ['reset', 'start', 'stop'];
        if (!in_array($cmd, $validCmds)) sendJson(["error" => "Invalid command"], 400);

        $output = executeCommand("/usr/local/bin/aquarium_client refill " . escapeshellarg($cmd));
        sendJson(["status" => "executed", "output" => $output]);
        break;

    // === ACTUATOR SCHEDULE FEATURE ===
    // [impl->SW_REQ__api__load_actuator_schedule]
    case 'load_actuator_schedule':
        $res = $conn->query("SELECT schedule_type, start_time, stop_time, is_active FROM schedule");
        sendJson($res->fetch_all(MYSQLI_ASSOC));
        break;

    // [impl->SW_REQ__api__update_actuator_schedule]
    case 'update_actuator_schedule':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendJson(["error" => "POST required"], 405);
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Check all required keys exist
        $required = [
            'ballingRangeStartTime', 'ballingRangeFinishTime', 'ballingRangeIsActive',
            'refillRangeStartTime', 'refillRangeFinishTime', 'refillRangeIsActive',
            'ventilationRangeStartTime', 'ventilationRangeFinishTime', 'ventilationRangeIsActive',
            'heatingRangeStartTime', 'heatingRangeFinishTime', 'heatingRangeIsActive'
        ];
        requireParams($required, $input);

        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("UPDATE schedule SET start_time=?, stop_time=?, is_active=? WHERE schedule_type=?");
            
            // Helper local function for binding
            $updateType = function($type, $start, $end, $active) use ($stmt) {
                $stmt->bind_param("ssis", $start, $end, $active, $type);
                $stmt->execute();
            };

            $updateType("balling", $input['ballingRangeStartTime'], $input['ballingRangeFinishTime'], $input['ballingRangeIsActive']);
            $updateType("refill", $input['refillRangeStartTime'], $input['refillRangeFinishTime'], $input['refillRangeIsActive']);
            $updateType("ventilation", $input['ventilationRangeStartTime'], $input['ventilationRangeFinishTime'], $input['ventilationRangeIsActive']);
            $updateType("heating", $input['heatingRangeStartTime'], $input['heatingRangeFinishTime'], $input['heatingRangeIsActive']);

            $conn->commit();
            sendJson(["status" => "success"]);
        } catch (Exception $e) {
            $conn->rollback();
            sendJson(["error" => "Update failed: " . $e->getMessage()], 500);
        }
        break;

    // === TIME DATA FEATURE ===
    // [impl->SW_REQ__api__load_time_data]
    case 'load_time_data':
        $sql = "SELECT timestamp, water_temperature, water_temperature_filtered, ph_value, ph_value_filtered, conductivity, 
                conductivity_filtered, refill_in_progress, tank_level_switch_position, tank_level_switch_invalid, 
                tank_level_switch_position_stabilized, surface_ventilation_status, ambient_temperature, ambient_humidity, heater_status 
                FROM data 
                WHERE (timestamp > (CURRENT_TIMESTAMP() - INTERVAL 1 DAY))";
        $res = $conn->query($sql);
        sendJson($res->fetch_all(MYSQLI_ASSOC));
        break;

    // === VENTILATION FEATURE ===
    // [impl->SW_REQ__api__load_ventilation_set_vals]
    case 'load_ventilation_set_vals':
        $res = $conn->query("SELECT ventilation_switch_off_temp, ventilation_switch_on_temp FROM ventilation_set_vals");
        sendJson($res->fetch_all(MYSQLI_ASSOC));
        break;

    // [impl->SW_REQ__api__update_ventilation_set_vals]
    case 'update_ventilation_set_vals':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendJson(["error" => "POST required"], 405);
        $input = json_decode(file_get_contents('php://input'), true);
        requireParams(['ventilationSwitchOnTemp', 'ventilationSwitchOffTemp'], $input);
        
        $stmt = $conn->prepare("UPDATE ventilation_set_vals SET ventilation_switch_on_temp=?, ventilation_switch_off_temp=?");
        $stmt->bind_param("dd", $input['ventilationSwitchOnTemp'], $input['ventilationSwitchOffTemp']);
        $stmt->execute();
        sendJson(["status" => "success"]);
        break;

    // [impl->SW_REQ__api__invalid_action_error]
    default:
        sendJson(["error" => "Invalid or missing action parameter"], 400);
}
?>