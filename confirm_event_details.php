<?php
require_once 'config.php';
// Security checks for teacher login & POST request...

$master_proof_id = $_POST['master_proof_id'];
$action = $_POST['action'];

if ($action == 'confirm') {
    $event_name = $_POST['event_name'];
    $club_name = $_POST['club_name'];
    $sql = "UPDATE master_proofs SET event_name = ?, club_name = ?, status = 'confirmed' WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ssi", $event_name, $club_name, $master_proof_id);
    mysqli_stmt_execute($stmt);
} elseif ($action == 'delete') {
    // Logic to get file_path and unlink() the file from 'uploads/proofs/'
    $sql = "DELETE FROM master_proofs WHERE id = ?"; // Deletes master and cascades to participants
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $master_proof_id);
    mysqli_stmt_execute($stmt);
}

header("Location: manage_event_proofs.php");
exit();