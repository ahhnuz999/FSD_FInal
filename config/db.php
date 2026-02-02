<?php
$host = "localhost";
$user = "np03cs4a240345";        
$password = "FXWmKHyHr5";        
$database = "np03cs4a240345";

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Database connection failed");
}
?>
