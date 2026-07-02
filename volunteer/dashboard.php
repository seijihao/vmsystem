<?php
session_start();
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'volunteer') {
    header("Location: ../index.php");
    exit();
}

include("../config/db.php");

$page_title = "Dashboard";
$vol_id = (int) $_SESSION['user_id'];

/* ================= HELPER ================= */
function getCount($conn,$query){
    $res = mysqli_query($conn,$query);
    return ($res) ? (int)mysqli_fetch_assoc($res)['t'] : 0;
}

/* ================= VOLUNTEER INFO ================= */
$volunteerQuery = mysqli_query($conn,"SELECT * FROM users WHERE id=$vol_id");
$vol = mysqli_fetch_assoc($volunteerQuery);

/* ================= COUNTS ================= */
$total_applied    = getCount($conn,"SELECT COUNT(*) t FROM event_applications WHERE volunteer_id=$vol_id");
$total_accepted   = getCount($conn,"SELECT COUNT(*) t FROM event_applications WHERE volunteer_id=$vol_id AND status='accepted'");
$total_pending    = getCount($conn,"SELECT COUNT(*) t FROM event_applications WHERE volunteer_id=$vol_id AND status='pending'");
$total_completed  = getCount($conn,"SELECT COUNT(*) t FROM event_applications WHERE volunteer_id=$vol_id AND attendance_status='done'");
$incomplete_count = getCount($conn,"
    SELECT COUNT(*) t
    FROM event_applications
    WHERE volunteer_id=$vol_id
    AND attendance_status='incomplete'
");
/* ================= TOTAL HOURS ================= */
$hours_query = mysqli_query($conn,"
    SELECT SUM(
        CASE
            WHEN clock_in IS NOT NULL AND clock_out IS NOT NULL
            THEN TIME_TO_SEC(TIMEDIFF(clock_out,clock_in))/3600
            ELSE 0
        END
    ) as total_hours
    FROM event_applications
    WHERE volunteer_id=$vol_id
");
$total_hours = round(mysqli_fetch_assoc($hours_query)['total_hours'] ?? 0,2);

/* ================= UPCOMING ACCEPTED EVENT ================= */
$nextDuty = mysqli_query($conn,"
    SELECT e.title,e.event_date,e.shift_start,e.shift_end,o.org_name
    FROM event_applications ea
    JOIN events e ON ea.event_id=e.id
    JOIN organizations o ON e.org_id=o.id
    WHERE ea.volunteer_id=$vol_id
    AND ea.status='accepted'
    AND e.event_date >= CURDATE()
    ORDER BY e.event_date ASC
    LIMIT 1
");
$next = mysqli_fetch_assoc($nextDuty);

/* ================= RECENT APPLICATIONS ================= */
$applications = mysqli_query($conn,"
    SELECT 
        ea.*,
        e.title,
        e.event_date,
        e.shift_start,
        e.shift_end,
        o.org_name
    FROM event_applications ea
    JOIN events e ON ea.event_id=e.id
    JOIN organizations o ON e.org_id=o.id
    WHERE ea.volunteer_id=$vol_id
    ORDER BY ea.applied_at DESC
    LIMIT 5
");

include("../includes/layout.php");
?>

<div class="card dashboard-welcome">
    <div>
        <h3>Welcome, <?= htmlspecialchars($vol['full_name']); ?>!</h3>
        <p>Track your volunteer applications, attendance participation, rendered hours, and volunteer service completion.</p>
    </div>

    <div class="dashboard-date">
        <?= date('l, F d, Y'); ?>
    </div>
</div>

<div class="stats stats-5">
    <div class="stat-box"><h2><?= $total_applied; ?></h2><p>Total Applied Events</p></div>
    <div class="stat-box"><h2><?= $total_accepted; ?></h2><p>Accepted Events</p></div>
    <div class="stat-box"><h2><?= $total_pending; ?></h2><p>Pending Review</p></div>
    <div class="stat-box"><h2><?= $total_completed; ?></h2><p>Completed Events</p></div>
    <div class="stat-box"><h2><?= $total_hours; ?></h2><p>Total Hours Rendered</p></div>
</div>

<div class="dashboard-two-grid">

    <div class="card">
        <div class="card-header">
            <h3>Volunteer Availability Status</h3>
            <p>Your current participation availability based on attendance logs.</p>
        </div>
<?php
$clock = trim(strtolower($vol['clock_status'] ?? 'vacant'));

if($clock == '' || $clock == 'vacant'){

    echo '<span class="badge badge-approved">Vacant for Volunteer Work</span>';

    if($incomplete_count > 0){
        echo '<p class="text-muted" style="margin-top:10px;">
                You have '.$incomplete_count.' previous incomplete attendance record(s).
              </p>';
    }

}elseif($clock == 'ongoing'){

    echo '<span class="badge badge-vacant">Currently On Duty</span>';

}else{

    echo '<span class="badge badge-pending">Status Unavailable</span>';
}
?>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>Upcoming Accepted Duty</h3>
            <p>Your nearest confirmed volunteer event assignment.</p>
        </div>

        <?php if($next): ?>
            <strong><?= htmlspecialchars($next['title']); ?></strong><br>
            <span class="text-muted"><?= htmlspecialchars($next['org_name']); ?></span><br><br>
            <span><?= date('M d, Y', strtotime($next['event_date'])); ?></span><br>
            <span>
                <?= date('g:i A', strtotime($next['shift_start'])); ?> -
                <?= date('g:i A', strtotime($next['shift_end'])); ?>
            </span>
        <?php else: ?>
            <span class="text-muted">No upcoming accepted volunteer duty.</span>
        <?php endif; ?>
    </div>

</div>

<div class="card">

    <div class="card-header">
        <h3>Recent Event Applications</h3>
        <p>Your latest volunteer applications and attendance actions.</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Event Title</th>
                <th>Organization</th>
                <th>Date</th>
                <th>Shift Schedule</th>
                <th>Status</th>
                <th>Attendance Action</th>
            </tr>
        </thead>

        <tbody>
        <?php if(mysqli_num_rows($applications)>0): ?>
            <?php while($row=mysqli_fetch_assoc($applications)): ?>

            <?php
                $now = time();
                $shift_start = strtotime($row['event_date'].' '.$row['shift_start']);
            ?>

            <tr>

                <td><?= htmlspecialchars($row['title']); ?></td>
                <td><?= htmlspecialchars($row['org_name']); ?></td>
                <td><?= date('M d, Y', strtotime($row['event_date'])); ?></td>

                <td>
                    <?= date('g:i A', strtotime($row['shift_start'])); ?> -
                    <?= date('g:i A', strtotime($row['shift_end'])); ?>
                </td>

                <td>
                    <span class="badge badge-<?= strtolower($row['status']); ?>">
                        <?= ucfirst($row['status']); ?>
                    </span>
                </td>

                <td style="white-space:nowrap;">

                    <?php if($row['status']==='accepted'): ?>

                        <?php if(!$row['clock_in'] && $now >= $shift_start): ?>
                            <a href="clock.php?action=in&app_id=<?= $row['id']; ?>" class="btn btn-success btn-sm">Clock In</a>

                        <?php elseif($row['clock_in'] && !$row['clock_out']): ?>
                            <a href="clock.php?action=out&app_id=<?= $row['id']; ?>" class="btn btn-warning btn-sm">Clock Out</a>

                        <?php elseif(!$row['clock_in'] && $now < $shift_start): ?>
                            <span class="badge badge-pending">Duty Not Started</span>

                        <?php else: ?>
                            <span class="badge badge-approved">Completed</span>
                        <?php endif; ?>

                    <?php else: ?>
                        <span class="text-muted">Awaiting Approval</span>
                    <?php endif; ?>

                </td>

            </tr>

            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="6" style="text-align:center;" class="text-muted">
                    No volunteer applications submitted yet.
                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>

    <div style="margin-top:18px;">
        <a href="my_applications.php" class="btn btn-primary">View All Applications</a>
    </div>

</div>

<?php include("../includes/footer.php"); ?>