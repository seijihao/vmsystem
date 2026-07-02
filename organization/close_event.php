<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'organization') {
    header("Location: ../index.php");
    exit();
}

include("../config/db.php");

$org_id = (int) $_SESSION['org_id'];

/* ================= VALIDATE ================= */
if (!isset($_GET['id']) || !isset($_GET['status'])) {
    header("Location: my_events.php");
    exit();
}

$event_id = (int) $_GET['id'];
$new_status = $_GET['status'] === 'closed' ? 'closed' : 'open';

/* ================= SECURITY CHECK =================
   make sure this event belongs to current organization
================================================== */
$check = $conn->prepare("
    SELECT id 
    FROM events 
    WHERE id = ? AND org_id = ?
");
$check->bind_param("ii", $event_id, $org_id);
$check->execute();
$found = $check->get_result()->fetch_assoc();

if (!$found) {
    header("Location: my_events.php");
    exit();
}

/* ================= UPDATE STATUS ================= */
$update = $conn->prepare("
    UPDATE events
    SET event_status = ?
    WHERE id = ?
");
$update->bind_param("si", $new_status, $event_id);
$update->execute();

/* ================= RETURN ================= */
header("Location: my_events.php");
exit();
?>