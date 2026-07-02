<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'organization') {
    header("Location: ../index.php");
    exit();
}

include("../config/db.php");

$org_id = (int) $_SESSION['org_id'];
$page_title = "My Events";

/* ===============================
   HANDLE CLOSE / REOPEN EVENT
================================= */
if(isset($_GET['toggle']) && isset($_GET['id'])){

    $event_id = (int) $_GET['id'];
    $req = $_GET['toggle'];

    if($req === 'close'){
        $new_status = 'closed';
        $msg = "Event closed successfully.";
    }elseif($req === 'reopen'){
        $new_status = 'open';
        $msg = "Event reopened successfully.";
    }else{
        $new_status = null;
    }

    if($new_status){
        $up = $conn->prepare("UPDATE events SET event_status=? WHERE id=? AND org_id=?");
        $up->bind_param("sii",$new_status,$event_id,$org_id);
        $up->execute();
    }

    header("Location: my_events.php?msg=".urlencode($msg));
    exit();
}

/* ===============================
   SUMMARY COUNTS
================================= */
$total_events = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) t FROM events WHERE org_id=$org_id
"))['t'];

$total_open = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) t FROM events WHERE org_id=$org_id AND event_status='open'
"))['t'];

$total_closed = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) t FROM events WHERE org_id=$org_id AND event_status='closed'
"))['t'];

$total_accepted = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) t
    FROM event_applications ea
    JOIN events e ON ea.event_id=e.id
    WHERE e.org_id=$org_id AND ea.status='accepted'
"))['t'];

/* ===============================
   FETCH EVENTS WITH COUNTS
================================= */
$stmt = $conn->prepare("
    SELECT 
        e.*,

        (SELECT COUNT(*) 
         FROM event_applications ea 
         WHERE ea.event_id = e.id) AS applicants,

        (SELECT COUNT(*) 
         FROM event_applications ea 
         WHERE ea.event_id = e.id 
         AND ea.status = 'accepted') AS accepted_count

    FROM events e
    WHERE e.org_id = ?
    ORDER BY e.event_date DESC
");
$stmt->bind_param("i", $org_id);
$stmt->execute();
$result = $stmt->get_result();

include("../includes/layout.php");
?>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success">
        <?= htmlspecialchars($_GET['msg']); ?>
    </div>
<?php endif; ?>

<!-- ================= SUMMARY CARDS ================= -->
<div class="stats stats-4">
    <div class="stat-box">
        <h2><?= $total_events ?></h2>
        <p>Total Posted Events</p>
    </div>

    <div class="stat-box">
        <h2><?= $total_open ?></h2>
        <p>Open Events</p>
    </div>

    <div class="stat-box">
        <h2><?= $total_closed ?></h2>
        <p>Closed Events</p>
    </div>

    <div class="stat-box">
        <h2><?= $total_accepted ?></h2>
        <p>Accepted Volunteers</p>
    </div>
</div>

<!-- ================= MAIN TABLE ================= -->
<div class="card">

    <div class="event-header">
        <div class="header-text">
            <h3>My Posted Events</h3>
            <p>Manage volunteer opportunities, monitor manpower, and control applications.</p>
        </div>

        <div class="header-action">
            <a href="post_event.php" class="btn btn-primary">+ Post New Event</a>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Event</th>
                <th>Date</th>
                <th>Shift</th>
                <th>Needed</th>
                <th>Applicants</th>
                <th>Accepted</th>
                <th>Manpower</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

        <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>

            <?php
                $needed = (int)$row['volunteers_needed'];
                $accepted = (int)$row['accepted_count'];
            ?>

            <tr>

                <td>
                    <strong><?= htmlspecialchars($row['title']); ?></strong><br>
                    <small class="text-muted"><?= htmlspecialchars($row['location']); ?></small>
                </td>

                <td><?= date('M d, Y', strtotime($row['event_date'])); ?></td>

                <td>
                    <?= date('g:i A', strtotime($row['shift_start'])); ?> -
                    <?= date('g:i A', strtotime($row['shift_end'])); ?>
                </td>

                <td><?= $needed ?></td>

                <td>
                    <a href="applications.php?event_id=<?= $row['id']; ?>" class="applicant-btn">
                        <?= $row['applicants']; ?> Applicant(s)
                    </a>
                </td>

                <td>
                    <span class="badge badge-approved"><?= $accepted ?></span>
                </td>

                <td>
                    <?php
                    if($accepted >= $needed && $needed != 0){
                        echo '<span class="badge badge-approved">Full Slot</span>';
                    }elseif($accepted > 0){
                        echo '<span class="badge badge-pending">'.$accepted.'/'.$needed.' Filled</span>';
                    }else{
                        echo '<span class="badge badge-rejected">No Volunteers Yet</span>';
                    }
                    ?>
                </td>

                <td>
                    <?php if(($row['event_status'] ?? 'open') == 'open'): ?>
                        <span class="badge badge-approved">Open</span>
                    <?php else: ?>
                        <span class="badge badge-rejected">Closed</span>
                    <?php endif; ?>
                </td>

                <td>
                    <div class="table-actions">

                        <a href="edit_event.php?id=<?= $row['id']; ?>" class="table-btn btn-primary">
                            Edit Event
                        </a>

                        <?php if(($row['event_status'] ?? 'open') == 'open'): ?>
                            <a href="my_events.php?toggle=close&id=<?= $row['id']; ?>"
                               class="table-btn btn-danger"
                               onclick="return confirm('Close this event and stop volunteer applications?')">
                               Close Event
                            </a>
                        <?php else: ?>
                            <a href="my_events.php?toggle=reopen&id=<?= $row['id']; ?>"
                               class="table-btn btn-success"
                               onclick="return confirm('Reopen this volunteer event?')">
                               Reopen Event
                            </a>
                        <?php endif; ?>

                    </div>
                </td>

            </tr>

            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="9" style="text-align:center;" class="text-muted">
                    No volunteer events have been posted yet.
                </td>
            </tr>
        <?php endif; ?>

        </tbody>
    </table>

</div>

<?php include("../includes/footer.php"); ?>