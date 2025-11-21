<?php
// functions.php

// functions.php

// Helper to convert snake_case keys to camelCase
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

// Helper to send JSON response with proper headers and converted content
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

// Helper to read files safely (Returns dummy data on Mac if file missing)
function getSignalValue($path, $type = 'float') {
    if (file_exists($path)) {
        $val = trim(file_get_contents($path));
        return ($type === 'float') ? (float)$val : $val;
    }
    
    // MOCK DATA for Development/MacBook
    if ($type === 'float') return (float)rand(200, 300) / 10; // e.g. 25.5
    return "ACTIVE (MOCKED)";
}

// Helper to execute shell scripts safely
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
function requireParams($params, $source) {
    foreach ($params as $p) {
        if (!isset($source[$p])) {
            sendJson(["error" => "Missing parameter: $p"], 400);
        }
    }
}
?>