<?php
session_start();
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'organization') {
    header("Location: ../index.php");
    exit();
}

include("../config/db.php");

$org_id   = (int) $_SESSION['org_id'];
$org_name = htmlspecialchars($_SESSION['org_name']);
$page_title = "Dashboard";

/* TOTAL EVENTS */
$total_events = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) AS total
    FROM events
    WHERE org_id = $org_id
"))['total'] ?? 0;

/* ACCEPTED */
$total_accepted = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) AS total
    FROM event_applications ea
    JOIN events e ON ea.event_id = e.id
    WHERE e.org_id = $org_id
    AND ea.status='accepted'
"))['total'] ?? 0;

/* PENDING */
$pending = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) AS total
    FROM event_applications ea
    JOIN events e ON ea.event_id = e.id
    WHERE e.org_id = $org_id
    AND ea.status='pending'
"))['total'] ?? 0;

/* COMPLETED ATTENDANCE */
$total_completed = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) AS total
    FROM event_applications ea
    JOIN events e ON ea.event_id = e.id
    WHERE e.org_id = $org_id
    AND ea.attendance_status='done'
"))['total'] ?? 0;

/* EARLY CLOCK OUT */
$early_clockouts = mysqli_query($conn,"
    SELECT ea.clock_out, e.title, u.full_name
    FROM event_applications ea
    JOIN events e ON ea.event_id = e.id
    JOIN volunteer u ON ea.volunteer_id = u.id
    WHERE e.org_id = $org_id
    AND ea.early_clockout = 1
    ORDER BY ea.clock_out DESC
    LIMIT 5
");

/* RECENT APPLICATIONS */
$recent_apps = mysqli_query($conn,"
    SELECT ea.status, ea.applied_at, e.title, u.full_name
    FROM event_applications ea
    JOIN events e ON ea.event_id = e.id
    JOIN volunteer u ON ea.volunteer_id = u.id
    WHERE e.org_id = $org_id
    ORDER BY ea.applied_at DESC
    LIMIT 5
");

include("../includes/layout.php");
?>

<div class="card">
    <div class="event-header">
        <div class="header-text">
            <h3>Welcome, <?= $org_name; ?>!</h3>
            <p>Today is <?= date('l, F d, Y'); ?>. Monitor your volunteer events, applications, and attendance records.</p>
        </div>

        <a href="post_event.php" class="applicant-btn">+ Post New Event</a>
    </div>
</div>

<div class="stats">
    <div class="stat-box">
        <h2><?= $total_events; ?></h2>
        <p>Total Events Posted</p>
    </div>

    <div class="stat-box">
        <h2><?= $total_accepted; ?></h2>
        <p>Accepted Volunteers</p>
    </div>

    <div class="stat-box">
        <h2><?= $pending; ?></h2>
        <p>Pending Applications</p>
    </div>

    <div class="stat-box">
        <h2><?= $total_completed; ?></h2>
        <p>Completed Attendances</p>
    </div>
</div>

<div class="dashboard-half">

    <!-- EARLY CLOCK OUT -->
    <div class="card">
        <div class="card-header">
            <h3>Early Clock-Out Monitoring</h3>
            <p>Recent volunteers who clocked out before the scheduled shift completion.</p>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Volunteer</th>
                    <th>Event</th>
                    <th>Clock Out Time</th>
                </tr>
            </thead>
            <tbody>
            <?php if(mysqli_num_rows($early_clockouts)>0): ?>
                <?php while($row=mysqli_fetch_assoc($early_clockouts)): ?>
                <tr>
                    <td><?= htmlspecialchars($row['full_name']); ?></td>
                    <td><?= htmlspecialchars($row['title']); ?></td>
                    <td><?= date('M d, Y h:i A', strtotime($row['clock_out'])); ?></td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="3" style="text-align:center;">No early clock-out records.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- RECENT APPLICATIONS -->
    <div class="card">
        <div class="card-header">
            <h3>Recent Volunteer Applicants</h3>
            <p>Newest volunteer submissions waiting for organization review.</p>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Volunteer</th>
                    <th>Event</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if(mysqli_num_rows($recent_apps)>0): ?>
                <?php while($row=mysqli_fetch_assoc($recent_apps)): ?>
                <tr>
                    <td><?= htmlspecialchars($row['full_name']); ?></td>
                    <td><?= htmlspecialchars($row['title']); ?></td>
                    <td>
                        <?php
                        if($row['status']=='pending'){
                            echo '<span class="badge badge-pending">Pending</span>';
                        }elseif($row['status']=='accepted'){
                            echo '<span class="badge badge-approved">Accepted</span>';
                        }else{
                            echo '<span class="badge badge-rejected">Rejected</span>';
                        }
                        ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="3" style="text-align:center;">No applications yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<?php include("../includes/footer.php"); ?>