<?php
// Start a secure session memory for whoever logs in
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Talk to our Database Filing Cabinet
$host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "radio_system";

$conn = new mysqli($host, $db_user, $db_pass, $db_name);

// If the cabinet is locked or broken, stop everything!
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// 2. The Station Logo Checker
$logo_path = "uploads/logo.jpg";
// If you put an image named logo.png inside the uploads folder, we use it!
$system_logo = file_exists($logo_path) ? $logo_path : "";

//// 3. The Wi-Fi Security Guard
$user_ip = $_SERVER['REMOTE_ADDR'];

// We allow local testing computers ('127.0.0.1' or '::1') 
// AND we allow any device connected to your actual router ('172.23.64.')
$allowed_prefix = '172.23.64.';
$local_testing = ['127.0.0.1', '::1'];

$is_on_wifi = false;

// Check A: Is it a local testing computer?
if (in_array($user_ip, $local_testing)) {
    $is_on_wifi = true;
}

// Check B: Does the user's IP start with the station router's family name?
// (This looks at the first few characters of the IP address)
if (strpos($user_ip, $allowed_prefix) === 0) {
    $is_on_wifi = true;
}

// If they fail both checks, they are locked out!
if (!$is_on_wifi) {
    die("<h2 style='color:red; text-align:center; margin-top:50px; font-family:sans-serif;'>🔒 Access Denied: You must be connected to the MSU Radio Wi-Fi to use this system. Your current IP is: $user_ip</h2>");
}