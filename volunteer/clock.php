<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'volunteer') {
    header("Location: ../index.php");
    exit();
}

include("../config/db.php");
include("../config/email.php");

$vol_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';
$app_id = isset($_GET['app_id']) ? (int)$_GET['app_id'] : 0;

/* =====================================================
   CLOCK IN
===================================================== */
if ($action == 'in') {

    $now = date('Y-m-d H:i:s');

    // fetch event details
    $stmt0 = $conn->prepare("
        SELECT ea.id, ea.attendance_status, e.event_date, e.shift_start
        FROM event_applications ea
        JOIN events e ON ea.event_id = e.id
        WHERE ea.id = ? AND ea.volunteer_id = ? AND ea.status='accepted'
    ");
    $stmt0->bind_param("ii", $app_id, $vol_id);
    $stmt0->execute();
    $app = $stmt0->get_result()->fetch_assoc();

    if ($app) {

        $event_start = $app['event_date'] . ' ' . $app['shift_start'];

        // only allow clock in on or after actual shift start
        if (strtotime($now) >= strtotime($event_start)) {

            $stmt = $conn->prepare("
                UPDATE event_applications 
                SET clock_in = ?, 
                    attendance_status = 'ongoing'
                WHERE id = ? AND volunteer_id = ?
            ");
            $stmt->bind_param("sii", $now, $app_id, $vol_id);
            $stmt->execute();

            // user becomes ongoing
            $stmt2 = $conn->prepare("
                UPDATE users 
                SET clock_status = 'ongoing'
                WHERE id = ?
            ");
            $stmt2->bind_param("i", $vol_id);
            $stmt2->execute();
        }
    }

    header("Location: my_applications.php");
    exit();
}

/* =====================================================
   CLOCK OUT
===================================================== */
elseif ($action == 'out') {

    $now = date('Y-m-d H:i:s');

    $stmt = $conn->prepare("
        SELECT ea.*, 
               e.event_date,
               e.shift_end,
               e.title, 
               o.email AS org_email, 
               o.org_name, 
               u.full_name
        FROM event_applications ea
        JOIN events e ON ea.event_id = e.id
        JOIN organizations o ON e.org_id = o.id
        JOIN users u ON ea.volunteer_id = u.id
        WHERE ea.id = ? AND ea.volunteer_id = ?
    ");
    $stmt->bind_param("ii", $app_id, $vol_id);
    $stmt->execute();
    $app = $stmt->get_result()->fetch_assoc();

    if ($app) {

        // proper event end datetime
        $shift_end_dt = $app['event_date'] . ' ' . $app['shift_end'];

        // detect early clock out
        $early_clockout = (strtotime($now) < strtotime($shift_end_dt)) ? 1 : 0;

        // determine final attendance
        $attendance_status = $early_clockout ? 'incomplete' : 'done';

        // update event application
        $stmt2 = $conn->prepare("
            UPDATE event_applications 
            SET clock_out = ?, 
                early_clockout = ?, 
                attendance_status = ?
            WHERE id = ? AND volunteer_id = ?
        ");
        $stmt2->bind_param("sisii", $now, $early_clockout, $attendance_status, $app_id, $vol_id);
        $stmt2->execute();

        // user becomes vacant again
        $stmt3 = $conn->prepare("
            UPDATE users 
            SET clock_status = 'vacant'
            WHERE id = ?
        ");
        $stmt3->bind_param("i", $vol_id);
        $stmt3->execute();

        // notify org if volunteer left early
        if ($early_clockout == 1) {
            emailEarlyClockout(
                $app['org_email'],
                $app['org_name'],
                $app['full_name'],
                $app['title']
            );
        }
    }

    header("Location: my_applications.php");
    exit();
}

header("Location: dashboard.php");
exit();
?>