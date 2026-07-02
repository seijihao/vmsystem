<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

include("../config/db.php");

$page_title = "Attendance";

/* ===============================
   SUMMARY COUNTS
================================= */
$total_records = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) AS t
    FROM event_applications
    WHERE status='accepted'
"))['t'] ?? 0;

$total_done = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) AS t
    FROM event_applications
    WHERE attendance_status='done'
"))['t'] ?? 0;

$total_incomplete = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) AS t
    FROM event_applications
    WHERE attendance_status='incomplete'
"))['t'] ?? 0;

$total_ongoing = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) AS t
    FROM event_applications
    WHERE attendance_status='ongoing'
"))['t'] ?? 0;

/* ===============================
   FETCH ATTENDANCE RECORDS
================================= */
$stmt = $conn->prepare("
    SELECT 
        u.full_name,
        e.title,
        e.event_date,
        e.shift_start,
        e.shift_end,
        ea.clock_in,
        ea.clock_out,
        ea.early_clockout,
        ea.attendance_status,

        ROUND(TIME_TO_SEC(TIMEDIFF(e.shift_end, e.shift_start))/3600,2) AS hours_required,

        CASE 
            WHEN ea.clock_out IS NOT NULL
            THEN ROUND(TIME_TO_SEC(TIMEDIFF(ea.clock_out, ea.clock_in))/3600,2)
            ELSE NULL
        END AS hours_rendered,

        CASE
            WHEN ea.clock_out IS NOT NULL AND ea.early_clockout = 1
            THEN ROUND(
                (TIME_TO_SEC(TIMEDIFF(e.shift_end, e.shift_start)) -
                TIME_TO_SEC(TIMEDIFF(ea.clock_out, ea.clock_in))) / 3600,2
            )
            ELSE 0
        END AS hours_missed

    FROM event_applications ea
    INNER JOIN volunteer u ON ea.volunteer_id = u.id
    INNER JOIN events e ON ea.event_id = e.id
    WHERE ea.status='accepted'
    ORDER BY e.event_date DESC, u.full_name ASC
");
$stmt->execute();
$attendance = $stmt->get_result();

include("../includes/layout.php");
?>

<!-- HEADER -->
<div class="card">
    <div class="report-header">
        <div class="report-title">
            <h3>Attendance Monitoring</h3>
            <p>Administrative attendance tracking of volunteer participation and rendered service hours.</p>
        </div>

        <button onclick="window.print()" class="btn btn-primary no-print">
            Print Report
        </button>
    </div>
</div>

<!-- SUMMARY -->
<div class="stats">
    <div class="stat-box">
        <h2><?= $total_records; ?></h2>
        <p>Total Accepted Records</p>
    </div>

    <div class="stat-box">
        <h2><?= $total_done; ?></h2>
        <p>Completed Attendance</p>
    </div>

    <div class="stat-box">
        <h2><?= $total_incomplete; ?></h2>
        <p>Incomplete Attendance</p>
    </div>

    <div class="stat-box">
        <h2><?= $total_ongoing; ?></h2>
        <p>Ongoing Duty</p>
    </div>
</div>

<!-- TABLE -->
<div class="card">

    <div class="card-header">
        <h3>Volunteer Attendance Record</h3>
        <p>Rendered hours, early clock-out deduction, and attendance completion status.</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Volunteer</th>
                <th>Event</th>
                <th>Date</th>
                <th>Shift</th>
                <th>Clock In</th>
                <th>Clock Out</th>
                <th>Required</th>
                <th>Rendered</th>
                <th>Missed</th>
                <th>Status</th>
            </tr>
        </thead>

        <tbody>
        <?php if($attendance->num_rows > 0): ?>
            <?php $i=1; while($row = $attendance->fetch_assoc()): ?>
            <tr>

                <td><?= $i++; ?></td>
                <td><?= htmlspecialchars($row['full_name']); ?></td>
                <td><?= htmlspecialchars($row['title']); ?></td>
                <td><?= date('M d, Y', strtotime($row['event_date'])); ?></td>

                <td>
                    <?= date('g:i A', strtotime($row['shift_start'])); ?> -
                    <?= date('g:i A', strtotime($row['shift_end'])); ?>
                </td>

                <td>
                    <?= $row['clock_in'] ? date('g:i A', strtotime($row['clock_in'])) : '—'; ?>
                </td>

                <td>
                    <?= $row['clock_out'] ? date('g:i A', strtotime($row['clock_out'])) : '—'; ?>
                </td>

                <td><?= $row['hours_required']; ?> hrs</td>

                <td>
                    <?= $row['hours_rendered'] !== null
                        ? "<span class='hours-good'>{$row['hours_rendered']} hrs</span>"
                        : '—'; ?>
                </td>

                <td>
                    <?php if($row['hours_missed'] > 0): ?>
                        <span class="hours-missed">-<?= $row['hours_missed']; ?> hrs</span>
                    <?php else: ?>
                        <span class="hours-good">0 hrs</span>
                    <?php endif; ?>
                </td>

                <td>
                    <?php
                    $status = strtolower($row['attendance_status']);

                    if($status == 'done'){
                        echo '<span class="badge badge-approved">Done</span>';
                    }elseif($status == 'ongoing'){
                        echo '<span class="badge badge-pending">Ongoing</span>';
                    }elseif($status == 'not started'){
                        echo '<span class="badge badge-pending">Not Started</span>';
                    }else{
                        echo '<span class="badge badge-rejected">Incomplete</span>';
                    }
                    ?>
                </td>

            </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="11" style="text-align:center;">No attendance records available.</td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>

</div>

<?php include("../includes/footer.php"); ?>