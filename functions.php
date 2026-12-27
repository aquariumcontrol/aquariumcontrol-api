<?php
/* Copyright 2025 Uwe Martin

Permission is hereby granted, free of charge, to any person obtaining a copy of this software and associated documentation files (the “Software”), to deal in the Software without restriction, including without limitation the rights to use, copy, modify, merge, publish, distribute, sublicense, and/or sell copies of the Software, and to permit persons to whom the Software is furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED “AS IS”, WITHOUT WARRANTY OF ANY KIND, EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE SOFTWARE.
*/

// functions.php

// Helper to convert snake_case keys to camelCase
// [impl->SW_REQ__api__json_and_naming_conventions]
function convertKeysToCamelCase($data) {
    $result = [];
    foreach ($data as $key => $value) {
        // Convert key: "feed_profile_id" -> "feedProfileId"
        $camelKey = lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $key))));
        
        // Recursively fix nested arrays if needed
        if (is_array($value)) {
            $value = convertKeysToCamelCase($value);
        }
        
        $result[$camelKey] = $value;
    }
    return $result;
}

// Helper to convert camelCase keys to snake_case (JSON -> DB)
// [impl->SW_REQ__api__json_and_naming_conventions]
function convertKeysToSnakeCase($data) {
    $result = [];
    foreach ($data as $key => $value) {
        // Step 1: Insert underscore between letters and numbers (feed01 -> feed_01)
        // EXCEPTION: Do not insert if the suffix is "pump" (e.g. pump1 stays pump1)
        // (?<=\D)  : Lookbehind - ensure preceding char is not a digit
        // (?<!pump): Negative Lookbehind - ensure preceding chars are NOT 'pump'
        // (?=\d)   : Lookahead - ensure following char is a digit
        // /i       : Case-insensitive flag (matches Pump, pump, PUMP)
        $snakeKey = preg_replace('/(?<=\D)(?<!pump)(?=\d)/i', '_', $key);
        
        // Step 2: Insert underscore before uppercase letters (01Duration -> 01_Duration)
        // Looks for an uppercase letter that is not at the start
        $snakeKey = preg_replace('/(?<!^)[A-Z]/', '_$0', $snakeKey);
        
        // Step 3: Lowercase the entire string
        $snakeKey = strtolower($snakeKey);

        // Recursively fix nested arrays if needed
        if (is_array($value)) {
            $value = convertKeysToSnakeCase($value);
        }
        
        $result[$snakeKey] = $value;
    }
    return $result;
}

// Helper to send JSON response with proper headers and converted content
// [impl->SW_REQ__api__json_and_naming_conventions]
function sendJson($data, $code = 200) {
    // conversion to camelCase
    if (is_array($data)) {
        // If it's a list of rows (numeric index), loop through them
        if (array_keys($data) === range(0, count($data) - 1)) {
            $cleanData = array_map('convertKeysToCamelCase', $data);
        } else {
            // If it's a single object (associative array)
            $cleanData = convertKeysToCamelCase($data);
        }
    } else {
        $cleanData = $data;
    }

    header('Content-Type: application/json');
    http_response_code($code);
    echo json_encode($cleanData);
    exit();
}

// Helper to read files safely (Returns mock data if file is missing)
// The function will generate the following output for mocking:
//{
//    "timestamp": "25.6",
//    "waterTemperature": 83,
//    "filteredWaterTemperature": 32.4,
//    "phValue": 99.2,
//    "filteredPhValue": 16.4,
//    "conductivity": 11.7,
//    "filteredConductivity": 49.4,
//    "tankLevelSwitchPosition": "64.7",
//    "surfaceVentilationStatus": "66.6",
//    "ambientTemperature": 25.9,
//    "ambientHumidity": 67.7,
//    "heatingStatus": "34.6"
//}    
// [impl->SW_REQ__api__load_overview_signals]
// [impl->SW_REQ__api__load_refill_state]
function getSignalValue($path, $type = 'float') {
    // 1. Try to read the real file
    if (file_exists($path)) {
        $val = trim(file_get_contents($path));
        return ($type === 'float') ? (float)$val : $val;
    }
    
    // 2. MOCK DATA: Generate a deterministic number from the $path string
    
    // Convert the string path into an integer (using checksum)
    // We use abs() to ensure the result is positive
    $pathHash = abs(crc32($path));
    
    // Use modulo (%) to keep the number within a reasonable size.
    // % 1000 gives us a number between 0 and 999.
    // Dividing by 10 turns it into a float (e.g., 45.2)
    $mockValue = ($pathHash % 1000) / 10; 

    if ($type === 'float') {
        return (float)$mockValue;
    }
    
    return (string)$mockValue;
}

// Helper to execute shell scripts safely
// [impl->SW_REQ__api__execute_balling_profile]
// [impl->SW_REQ__api__execute_feed_profile]
// [impl->SW_REQ__api__set_refill_state]
function executeCommand($cmd) {
    // detailed logging for dev
    error_log("Executing shell command: " . $cmd);

    // If on Mac/Dev, don't actually run it, just pretend
    if (!file_exists('/usr/local/bin/aquarium_client')) {
        return "Simulation: Command '$cmd' executed successfully.";
    }

    return shell_exec($cmd);
}

// Helper to validate input parameters
// [impl->SW_REQ__api__json_and_naming_conventions]
function requireParams($params, $source) {
    foreach ($params as $p) {
        if (!isset($source[$p])) {
            sendJson(["error" => "Missing parameter: $p"], 400);
        }
    }
}
?>