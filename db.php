<?php
// db.php

// Detect if running in Docker/Dev environment
$host = 'localhost';
if (file_exists('/.dockerenv') || $_SERVER['SERVER_NAME'] === 'localhost') {
    // If using Docker setup (for development purposes)
    $host = 'host.docker.internal'; 
}

$db_user = 'aquarium';      
$db_pass = '4w4umx7AzdAwCXi7';
$db_name = 'aquarium';

$conn = new mysqli($host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed: " . $conn->connect_error]);
    exit();
}

$conn->set_charset("utf8mb4");
?>