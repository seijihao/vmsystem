<?php
session_start();
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'volunteer') {
    header("Location: ../index.php");
    exit();
}

include("../config/db.php");

$vol_id = $_SESSION['user_id'];
$page_title = "My Applications";

/* ===== FETCH APPLICATION DATA ===== */
$stmt = $conn->prepare("
    SELECT 
        ea.*,
        e.title,
        e.event_date,
        e.shift_start,
        e.shift_end,
        e.location,
        o.org_name,

        ROUND(TIME_TO_SEC(TIMEDIFF(e.shift_end,e.shift_start))/3600,2) AS hours_required,

        CASE 
            WHEN ea.clock_out IS NOT NULL
            THEN ROUND(TIME_TO_SEC(TIMEDIFF(ea.clock_out,ea.clock_in))/3600,2)
            ELSE NULL
        END AS hours_rendered,

        CASE
            WHEN ea.clock_out IS NOT NULL AND ea.early_clockout = 1
            THEN ROUND(
                (TIME_TO_SEC(TIMEDIFF(e.shift_end,e.shift_start)) -
                TIME_TO_SEC(TIMEDIFF(ea.clock_out,ea.clock_in)))/3600,2
            )
            ELSE 0
        END AS hours_missed

    FROM event_applications ea
    JOIN events e ON ea.event_id = e.id
    JOIN organizations o ON e.org_id = o.id
    WHERE ea.volunteer_id = ?
    ORDER BY ea.applied_at DESC
");
$stmt->bind_param("i",$vol_id);
$stmt->execute();
$result = $stmt->get_result();

include("../includes/layout.php");
?>

<div class="card">

    <div class="card-header">
        <div>
            <h3>My Volunteer Applications</h3>
            <p>Monitor your accepted duties, rendered service hours, attendance completion, and certificate qualification.</p>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Volunteer Event</th>
                <th>Schedule</th>
                <th>Service Hours</th>
                <th>Application Status</th>
                <th>Attendance</th>
                <th>Certificate</th>
                <th>Duty Action</th>
            </tr>
        </thead>

        <tbody>

        <?php if($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>

            <?php
    $now = time();
    $shift_start = strtotime($row['event_date'].' '.$row['shift_start']);
    $shift_end   = strtotime($row['event_date'].' '.$row['shift_end']);
?>

            <tr>

                <!-- EVENT -->
                <td>
                    <strong><?= htmlspecialchars($row['title']); ?></strong><br>
                    <small class="text-muted"><?= htmlspecialchars($row['org_name']); ?></small><br>
                    <small class="text-muted"><?= htmlspecialchars($row['location']); ?></small>
                </td>

                <!-- SCHEDULE -->
                <td>
                    <?= date('M d, Y', strtotime($row['event_date'])); ?><br>
                    <small class="text-muted">
                        <?= date('g:i A', strtotime($row['shift_start'])); ?> -
                        <?= date('g:i A', strtotime($row['shift_end'])); ?>
                    </small>
                </td>

                <!-- HOURS -->
                <td>
                    <div><strong><?= $row['hours_required']; ?> hrs required</strong></div>

                    <?php if($row['hours_rendered'] !== null): ?>
                        <small class="hours-good">Rendered: <?= $row['hours_rendered']; ?> hrs</small><br>
                    <?php else: ?>
                        <small class="text-muted">Rendered: --</small><br>
                    <?php endif; ?>

                    <?php if($row['clock_out'] && $row['hours_missed'] > 0): ?>
                        <small class="hours-missed">Missed: <?= $row['hours_missed']; ?> hrs</small>
                    <?php else: ?>
                        <small class="hours-good">Missed: 0 hr</small>
                    <?php endif; ?>
                </td>

                <!-- APPLICATION STATUS -->
                <td>
                    <?php
                    if($row['status']=='accepted'){
                        echo '<span class="badge badge-approved">Accepted</span>';
                    }elseif($row['status']=='pending'){
                        echo '<span class="badge badge-pending">Pending</span>';
                    }else{
                        echo '<span class="badge badge-rejected">Rejected</span>';
                    }
                    ?>
                </td>

                <!-- ATTENDANCE -->
                <td>
                    <?php
                    if($row['attendance_status']=='done'){
                        echo '<span class="badge badge-approved">Completed</span>';
                    }elseif($row['attendance_status']=='ongoing'){
                        echo '<span class="badge badge-vacant">On Duty</span>';
                    }elseif($row['attendance_status']=='incomplete'){
                        echo '<span class="badge badge-rejected">Incomplete</span>';
                    }else{
                        echo '<span class="badge badge-pending">Not Started</span>';
                    }
                    ?>
                </td>

                <!-- CERTIFICATE -->
                <td>
                    <?php if($row['attendance_status']=='done'): ?>
                        <a href="certificate.php?app_id=<?= $row['id']; ?>" target="_blank" class="btn btn-primary btn-sm">Open</a>
                    <?php elseif($row['attendance_status']=='incomplete'): ?>
                        <span class="badge badge-rejected">Not Qualified</span>
                    <?php else: ?>
                        <span class="badge badge-pending">Pending</span>
                    <?php endif; ?>
                </td>

                <!-- ACTION -->
                <td style="white-space:nowrap;">

    <?php if($row['status']=='accepted'): ?>

        <?php if(!$row['clock_in'] && $now < $shift_start): ?>
            <span class="badge badge-pending">Awaiting Duty</span>

        <?php elseif(!$row['clock_in'] && $now >= $shift_start): ?>
            <a href="clock.php?action=in&app_id=<?= $row['id']; ?>" class="btn btn-success btn-sm">
                Clock In
            </a>

        <?php elseif($row['clock_in'] && !$row['clock_out']): ?>
            <a href="clock.php?action=out&app_id=<?= $row['id']; ?>"
               class="btn btn-warning btn-sm"
               onclick="return confirm('Clock out now?')">
               Clock Out
            </a>

        <?php else: ?>
            <span class="badge badge-approved">Finished</span>
        <?php endif; ?>

    <?php else: ?>
        <span class="badge badge-pending">Unavailable</span>
    <?php endif; ?>

</td>

            </tr>

            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="7" style="text-align:center;" class="text-muted">
                    No volunteer applications found.
                </td>
            </tr>
        <?php endif; ?>

        </tbody>
    </table>
</div>

<?php include("../includes/footer.php"); ?>