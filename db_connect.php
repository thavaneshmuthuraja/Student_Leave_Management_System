<?php
// --- DATABASE CREDENTIALS ---
// Replace with your actual database details.
$servername = "localhost";
$username = "root"; // Your database username (e.g., 'root')
$password = "";     // Your database password
$dbname = "leave_system_db"; // The name of your database

// --- CREATE CONNECTION ---
$conn = new mysqli($servername, $username, $password, $dbname);

// --- CHECK CONNECTION ---
if ($conn->connect_error) {
    // Stop the script and show an error if connection fails.
    die("Connection failed: " . $conn->connect_error);
}
?>