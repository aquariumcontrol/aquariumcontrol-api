<?php
/* Copyright 2025 Uwe Martin

Permission is hereby granted, free of charge, to any person obtaining a copy of this software and associated documentation files (the “Software”), to deal in the Software without restriction, including without limitation the rights to use, copy, modify, merge, publish, distribute, sublicense, and/or sell copies of the Software, and to permit persons to whom the Software is furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED “AS IS”, WITHOUT WARRANTY OF ANY KIND, EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE SOFTWARE.
*/

// test_reset_db.php
// This script resets the database to a clean state for testing purposes.
// Do not deploy this script in a production environment.
require_once 'db.php';

// disable foreign key checks to allow truncation
$conn->query("SET FOREIGN_KEY_CHECKS = 0");

// Truncate tables to clean state
$tables = ['data', 'balling_log', 'feed_log', 'feed_profiles', 'feed_schedule', 'refill_log', 'schedule', 'balling_set_vals', 'heating_set_vals', 'heating_stats', 'ventilation_set_vals', 'users'];
foreach ($tables as $table) {
    $conn->query("TRUNCATE TABLE $table");
}

// Re-enable checks
$conn->query("SET FOREIGN_KEY_CHECKS = 1");

// SEED DATA: We need a user to Authenticate, and initial set values to Update
// User: admin / password123
$adminPass = password_hash('password123', PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO users (name, password) VALUES ('admin', ?)");
$stmt->bind_param("s", $adminPass);
$stmt->execute();

// Seed initial values so GET/UPDATE requests have something to work with
$conn->query("INSERT INTO heating_set_vals VALUES (26.0, 25.0)");
$conn->query("INSERT INTO ventilation_set_vals VALUES (27.0, 28.0)");
$conn->query("INSERT INTO balling_set_vals VALUES (1, 0.5, 0.6, 'Ca'), (2, 0.5, 0.5, 'Mg')");
$conn->query("INSERT INTO schedule (schedule_type, start_time, stop_time, is_active) VALUES 
('balling', '08:00', '20:00', 1), ('refill', '09:00', '19:00', 0), ('ventilation', '10:00', '18:00', 1), ('heating', '11:15', '17:44', 0)");
$conn->query("INSERT INTO heating_stats VALUES ('2025-11-25', 1.1, 22.0, 64000, 25.5, 65000, 72000)");
$query_feed_profile = "INSERT INTO `feed_profiles` (
    -- General Information
    `profile_id`, `profile_name`,

    -- Group 01
    `pause_01_duration`, `pause_01_skimmer`, `pause_01_main_pump1`, `pause_01_main_pump2`, `pause_01_aux_pump1`, `pause_01_aux_pump2`,
    `feed_01_duration`,  `feed_01_skimmer`,  `feed_01_main_pump1`,  `feed_01_main_pump2`,  `feed_01_aux_pump1`,  `feed_01_aux_pump2`,

    -- Group 02
    `pause_02_duration`, `pause_02_skimmer`, `pause_02_main_pump1`, `pause_02_main_pump2`, `pause_02_aux_pump1`, `pause_02_aux_pump2`,
    `feed_02_duration`,  `feed_02_skimmer`,  `feed_02_main_pump1`,  `feed_02_main_pump2`,  `feed_02_aux_pump1`,  `feed_02_aux_pump2`,

    -- Group 03
    `pause_03_duration`, `pause_03_skimmer`, `pause_03_main_pump1`, `pause_03_main_pump2`, `pause_03_aux_pump1`, `pause_03_aux_pump2`,
    `feed_03_duration`,  `feed_03_skimmer`,  `feed_03_main_pump1`,  `feed_03_main_pump2`,  `feed_03_aux_pump1`,  `feed_03_aux_pump2`,

    -- Group 04
    `pause_04_duration`, `pause_04_skimmer`, `pause_04_main_pump1`, `pause_04_main_pump2`, `pause_04_aux_pump1`, `pause_04_aux_pump2`,
    `feed_04_duration`,  `feed_04_skimmer`,  `feed_04_main_pump1`,  `feed_04_main_pump2`,  `feed_04_aux_pump1`,  `feed_04_aux_pump2`,

    -- Group 05
    `pause_05_duration`, `pause_05_skimmer`, `pause_05_main_pump1`, `pause_05_main_pump2`, `pause_05_aux_pump1`, `pause_05_aux_pump2`,
    `feed_05_duration`,  `feed_05_skimmer`,  `feed_05_main_pump1`,  `feed_05_main_pump2`,  `feed_05_aux_pump1`,  `feed_05_aux_pump2`,

    -- Group 06
    `pause_06_duration`, `pause_06_skimmer`, `pause_06_main_pump1`, `pause_06_main_pump2`, `pause_06_aux_pump1`, `pause_06_aux_pump2`,
    `feed_06_duration`,  `feed_06_skimmer`,  `feed_06_main_pump1`,  `feed_06_main_pump2`,  `feed_06_aux_pump1`,  `feed_06_aux_pump2`,

    -- Group 07
    `pause_07_duration`, `pause_07_skimmer`, `pause_07_main_pump1`, `pause_07_main_pump2`, `pause_07_aux_pump1`, `pause_07_aux_pump2`,
    `feed_07_duration`,  `feed_07_skimmer`,  `feed_07_main_pump1`,  `feed_07_main_pump2`,  `feed_07_aux_pump1`,  `feed_07_aux_pump2`,

    -- Group 08
    `pause_08_duration`, `pause_08_skimmer`, `pause_08_main_pump1`, `pause_08_main_pump2`, `pause_08_aux_pump1`, `pause_08_aux_pump2`,
    `feed_08_duration`,  `feed_08_skimmer`,  `feed_08_main_pump1`,  `feed_08_main_pump2`,  `feed_08_aux_pump1`,  `feed_08_aux_pump2`,

    -- Group 09
    `pause_09_duration`, `pause_09_skimmer`, `pause_09_main_pump1`, `pause_09_main_pump2`, `pause_09_aux_pump1`, `pause_09_aux_pump2`,
    `feed_09_duration`,  `feed_09_skimmer`,  `feed_09_main_pump1`,  `feed_09_main_pump2`,  `feed_09_aux_pump1`,  `feed_09_aux_pump2`,

    -- Group 10
    `pause_10_duration`, `pause_10_skimmer`, `pause_10_main_pump1`, `pause_10_main_pump2`, `pause_10_aux_pump1`, `pause_10_aux_pump2`,
    `feed_10_duration`,  `feed_10_skimmer`,  `feed_10_main_pump1`,  `feed_10_main_pump2`,  `feed_10_aux_pump1`,  `feed_10_aux_pump2`
) VALUES (
    -- General Info (NULL for auto_increment ID)
    1, 'mock',

    -- Group 01 (Active: 60s Pause, 30s Feed)
    60, 0, 0, 0, 0, 0,   -- Pause 01: All pumps/skimmer OFF for 60s
    30, 0, 1, 1, 0, 0,   -- Feed 01: Main pumps ON, Skimmer OFF for 30s

    -- Group 02 (Inactive)
    0, 0, 0, 0, 0, 0,
    0, 0, 0, 0, 0, 0,

    -- Group 03 (Inactive)
    0, 0, 0, 0, 0, 0,
    0, 0, 0, 0, 0, 0,

    -- Group 04 (Inactive)
    0, 0, 0, 0, 0, 0,
    0, 0, 0, 0, 0, 0,

    -- Group 05 (Inactive)
    0, 0, 0, 0, 0, 0,
    0, 0, 0, 0, 0, 0,

    -- Group 06 (Inactive)
    0, 0, 0, 0, 0, 0,
    0, 0, 0, 0, 0, 0,

    -- Group 07 (Inactive)
    0, 0, 0, 0, 0, 0,
    0, 0, 0, 0, 0, 0,

    -- Group 08 (Inactive)
    0, 0, 0, 0, 0, 0,
    0, 0, 0, 0, 0, 0,

    -- Group 09 (Inactive)
    0, 0, 0, 0, 0, 0,
    0, 0, 0, 0, 0, 0,

    -- Group 10 (Inactive)
    0, 0, 0, 0, 0, 0,
    0, 0, 0, 0, 0, 0
);";
$conn->query($query_feed_profile);

$conn->query("INSERT INTO feed_schedule VALUES ('" . date("Y-m-d") . " 10:00:00', 1, 0, 1)");

$conn->query("INSERT INTO refill_log (timestamp, duration, volume, error_code, aborted) VALUES ('" . date("Y-m-d") . " 10:00:00', 5.0, 2.0, 1, 1)");
$conn->query("INSERT INTO feed_log (timestamp, feeder_on_time, profile_id, aborted) VALUES ('" . date("Y-m-d") . " 12:00:00', 5.0, 1, 0)");
$conn->query("INSERT INTO balling_log (timestamp, pump_id, dosing_volume, aborted) VALUES ('" . date("Y-m-d") . " 12:00:00', 1, 2.0, 0)");
$conn->query("INSERT INTO data (timestamp, water_temperature, water_temperature_filtered, ph_value, ph_value_filtered, conductivity, conductivity_filtered, refill_in_progress, tank_level_switch_position, tank_level_switch_invalid, tank_level_switch_position_stabilized, surface_ventilation_status, ambient_temperature, ambient_humidity, heater_status) VALUES ('" . date("Y-m-d") . " 12:00:00', 25.0, 25.5, 7.0, 7.5, 50000, 65000, 1, 1, 0, 1, 0, 22.0, 50.0, 1)");

echo json_encode(["status" => "reset_complete"]);
?>