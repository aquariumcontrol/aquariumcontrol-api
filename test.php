<?php
$servername = "host.docker.internal";
$username = "aquarium";
$password = "4w4umx7AzdAwCXi7";
$dbname = "aquarium";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}
echo "Connected successfully to Aquarium DB!";
?>
