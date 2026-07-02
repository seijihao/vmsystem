<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'volunteer') {
    header("Location: ../index.php");
    exit();
}

include("../config/db.php");

$page_title = "Browse Events";

$vol_id  = (int) $_SESSION['user_id'];
$message = "";

/* ================= APPLY TO EVENT ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_event'])) {

    $event_id = (int) $_POST['event_id'];

    $check = mysqli_query($conn,"
        SELECT id 
        FROM event_applications 
        WHERE event_id = $event_id AND volunteer_id = $vol_id
    ");

    if (mysqli_num_rows($check) > 0) {
        $message = "You already applied to this event.";
    } else {
        mysqli_query($conn,"
            INSERT INTO event_applications (event_id, volunteer_id, status, attendance_status)
            VALUES ($event_id, $vol_id, 'pending', 'not started')
        ");
        $message = "Application submitted successfully. Please wait for organization approval.";
    }
}

/* ================= COUNTS ================= */
function getCount($conn,$query){
    $res = mysqli_query($conn,$query);
    return ($res) ? (int)mysqli_fetch_assoc($res)['t'] : 0;
}

$total_applied   = getCount($conn,"SELECT COUNT(*) t FROM event_applications WHERE volunteer_id=$vol_id");
$total_pending   = getCount($conn,"SELECT COUNT(*) t FROM event_applications WHERE volunteer_id=$vol_id AND status='pending'");
$total_accepted  = getCount($conn,"SELECT COUNT(*) t FROM event_applications WHERE volunteer_id=$vol_id AND status='accepted'");
$total_rejected  = getCount($conn,"SELECT COUNT(*) t FROM event_applications WHERE volunteer_id=$vol_id AND status='rejected'");

/* ================= LOAD MY APPLICATION STATUS ================= */
$my_apps = [];
$app_query = mysqli_query($conn,"
    SELECT event_id, status
    FROM event_applications
    WHERE volunteer_id = $vol_id
");

while ($a = mysqli_fetch_assoc($app_query)) {
    $my_apps[$a['event_id']] = $a['status'];
}

/* ================= FETCH OPEN UPCOMING EVENTS ================= */
$result = mysqli_query($conn,"
    SELECT 
        e.*,
        o.org_name,

        (SELECT COUNT(*) 
         FROM event_applications ea 
         WHERE ea.event_id = e.id AND ea.status='accepted') AS accepted_total

    FROM events e
    JOIN organizations o ON e.org_id = o.id
    WHERE e.event_date >= CURDATE()
    AND e.event_status='open'
    ORDER BY e.event_date ASC
");

include("../includes/layout.php");
?>

<?php if ($message): ?>
<div class="alert alert-success"><?= htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- SUMMARY -->
<div class="stats stats-4">
    <div class="stat-box"><h2><?= $total_applied ?></h2><p>Total Applied</p></div>
    <div class="stat-box"><h2><?= $total_pending ?></h2><p>Pending Review</p></div>
    <div class="stat-box"><h2><?= $total_accepted ?></h2><p>Accepted</p></div>
    <div class="stat-box"><h2><?= $total_rejected ?></h2><p>Rejected</p></div>
</div>

<div class="card">
    <div class="card-header">
        <h3>Available Volunteer Opportunities</h3>
        <p>Browse active volunteer events posted by partner organizations and submit your participation request.</p>
    </div>

    <?php if(mysqli_num_rows($result)>0): ?>
        <div class="event-card-list">

        <?php while($row = mysqli_fetch_assoc($result)): ?>

            <?php
                $event_id = $row['id'];
                $my_status = $my_apps[$event_id] ?? null;
                $desc = strlen($row['description']) > 130 ? substr($row['description'],0,130).'...' : $row['description'];

                $accepted_now = (int)$row['accepted_total'];
                $needed_now   = (int)$row['volunteers_needed'];

                $slot_percent = ($needed_now > 0) ? ($accepted_now / $needed_now) * 100 : 0;
            ?>

            <div class="vol-event-card">

                <div class="vol-event-top">
                    <div>
                        <h4><?= htmlspecialchars($row['title']); ?></h4>
                        <span class="org-name"><?= htmlspecialchars($row['org_name']); ?></span>
                    </div>

                    <div>
                        <?php if($my_status): ?>

                            <?php if($my_status=='pending'): ?>
                                <span class="badge badge-pending">Pending Review</span>
                            <?php elseif($my_status=='accepted'): ?>
                                <span class="badge badge-approved">Accepted</span>
                            <?php else: ?>
                                <span class="badge badge-rejected">Rejected</span>
                            <?php endif; ?>

                        <?php endif; ?>
                    </div>
                </div>

                <div class="vol-event-meta">
                    <span><strong>Location:</strong> <?= htmlspecialchars($row['location']); ?></span>
                    <span><strong>Date:</strong> <?= date('M d, Y', strtotime($row['event_date'])); ?></span>
                    <span><strong>Shift:</strong> <?= date('g:i A', strtotime($row['shift_start'])); ?> - <?= date('g:i A', strtotime($row['shift_end'])); ?></span>
                </div>

                <p class="vol-event-desc"><?= htmlspecialchars($desc); ?></p>

                <div class="slot-label">
                    Volunteer Slots Filled: <?= $accepted_now ?>/<?= $needed_now ?>
                </div>

                <div class="slot-bar">
                    <div class="slot-fill" style="width:<?= min($slot_percent,100); ?>%"></div>
                </div>

                <div class="vol-event-bottom">
                    <div class="slot-note">
                        <?= $needed_now - $accepted_now > 0 ? ($needed_now - $accepted_now)." slot(s) still needed" : "Target manpower reached"; ?>
                    </div>

                    <div>
                        <?php if(!$my_status): ?>
                            <form method="POST" style="margin:0;">
                                <input type="hidden" name="event_id" value="<?= $event_id; ?>">
                                <button type="submit"
                                        name="apply_event"
                                        class="btn btn-primary btn-sm"
                                        onclick="return confirm('Apply to this volunteer event?')">
                                    Apply Now
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

        <?php endwhile; ?>

        </div>
    <?php else: ?>
        <p class="text-muted" style="text-align:center;">No open volunteer opportunities available at the moment.</p>
    <?php endif; ?>
</div>

<?php include("../includes/footer.php"); ?>