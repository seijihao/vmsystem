<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'organization') {
    header("Location: ../index.php");
    exit();
}

include("../config/db.php");
include("../config/email.php");

$org_id = (int) $_SESSION['org_id'];
$message = "";
$page_title = "Applications";

/* ================= PROCESS ACCEPT/REJECT ================= */
if (isset($_GET['action'], $_GET['id'])) {

    $app_id = (int) $_GET['id'];
    $action = $_GET['action'];

    $stmt = $conn->prepare("
        SELECT 
            ea.*,
            u.full_name,
            u.email AS vol_email,
            e.title
        FROM event_applications ea
        JOIN volunteer u ON ea.volunteer_id = u.id
        JOIN events e ON ea.event_id = e.id
        WHERE ea.id = ?
    ");
    $stmt->bind_param("i", $app_id);
    $stmt->execute();
    $app = $stmt->get_result()->fetch_assoc();

    if ($app) {

        if ($action == 'accept') {
            $up = $conn->prepare("UPDATE event_applications SET status='accepted' WHERE id=?");
            $up->bind_param("i",$app_id);
            $up->execute();

            emailEventAccepted($app['vol_email'], $app['full_name'], $app['title']);
            $message = "Volunteer application accepted successfully.";

        } elseif ($action == 'reject') {
            $up = $conn->prepare("UPDATE event_applications SET status='rejected' WHERE id=?");
            $up->bind_param("i",$app_id);
            $up->execute();

            emailEventRejected($app['vol_email'], $app['full_name'], $app['title']);
            $message = "Volunteer application rejected successfully.";
        }
    }
}

/* ================= EVENT FILTER ================= */
$event_id = (int)($_GET['event_id'] ?? 0);

/* ORG EVENTS FOR DROPDOWN */
$events = mysqli_query($conn,"
    SELECT id, title, volunteers_needed
    FROM events
    WHERE org_id = $org_id
    ORDER BY event_date DESC
");

/* SUMMARY COUNTS */
$total_pending = 0;
$total_accepted = 0;
$target_needed = 0;

if($event_id > 0){

    $sum = mysqli_query($conn,"
        SELECT
            SUM(status='pending') AS pending_count,
            SUM(status='accepted') AS accepted_count
        FROM event_applications
        WHERE event_id = $event_id
    ");
    $s = mysqli_fetch_assoc($sum);

    $total_pending = $s['pending_count'] ?? 0;
    $total_accepted = $s['accepted_count'] ?? 0;

    $need = mysqli_query($conn,"SELECT volunteers_needed FROM events WHERE id=$event_id");
    $target_needed = mysqli_fetch_assoc($need)['volunteers_needed'] ?? 0;
}

/* FETCH APPLICATIONS */
if($event_id > 0){

    $stmt = $conn->prepare("
        SELECT 
            ea.*,
            u.full_name,
            u.skills,
            e.title
        FROM event_applications ea
        JOIN volunteer u ON ea.volunteer_id = u.id
        JOIN events e ON ea.event_id = e.id
        WHERE e.org_id = ? AND ea.event_id = ?
        ORDER BY ea.applied_at DESC
    ");
    $stmt->bind_param("ii",$org_id,$event_id);

}else{

    $stmt = $conn->prepare("
        SELECT 
            ea.*,
            u.full_name,
            u.skills,
            e.title
        FROM event_applications ea
        JOIN volunteer u ON ea.volunteer_id = u.id
        JOIN events e ON ea.event_id = e.id
        WHERE e.org_id = ?
        ORDER BY ea.applied_at DESC
    ");
    $stmt->bind_param("i",$org_id);
}

$stmt->execute();
$result = $stmt->get_result();

include("../includes/layout.php");
?>

<?php if($message): ?>
<div class="alert alert-success"><?= htmlspecialchars($message); ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3>Volunteer Applications Management</h3>
        <p>Review volunteer applicants, inspect qualifications, and manually decide acceptance per event.</p>
    </div>

    <form method="GET" style="margin-bottom:20px;">
        <select name="event_id" onchange="this.form.submit()">
            <option value="0">-- View All Event Applications --</option>
            <?php while($ev = mysqli_fetch_assoc($events)): ?>
                <option value="<?= $ev['id']; ?>" <?= $event_id==$ev['id']?'selected':''; ?>>
                    <?= htmlspecialchars($ev['title']); ?>
                </option>
            <?php endwhile; ?>
        </select>
    </form>

    <?php if($event_id > 0): ?>
    <div class="stats stats-3">
        <div class="stat-box">
            <h2><?= $target_needed; ?></h2>
            <p>Target Volunteers Needed</p>
        </div>
        <div class="stat-box">
            <h2><?= $total_pending; ?></h2>
            <p>Pending Applicants</p>
        </div>
        <div class="stat-box">
            <h2><?= $total_accepted; ?></h2>
            <p>Accepted Volunteers</p>
        </div>
    </div>

    <?php if($total_accepted >= $target_needed && $target_needed > 0): ?>
        <div class="alert alert-success">
            Target manpower requirement has been reached for this event.
        </div>
    <?php endif; ?>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>Volunteer Applicant</th>
                <th>Event</th>
                <th>Applied Date</th>
                <th>Status</th>
                <th>Review Profile</th>
                <th>Decision</th>
            </tr>
        </thead>

        <tbody>
        <?php if($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>

            <?php
            $skills = $row['skills'] ? substr($row['skills'],0,40) : 'No skills listed';
            ?>

            <tr>
                <td>
                    <strong><?= htmlspecialchars($row['full_name']); ?></strong><br>
                    <small><?= htmlspecialchars($skills); ?></small>
                </td>

                <td><?= htmlspecialchars($row['title']); ?></td>

                <td><?= date('M d, Y', strtotime($row['applied_at'])); ?></td>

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

                <td>
                    <a href="view_profile.php?vol_id=<?= $row['volunteer_id']; ?>" class="btn btn-primary" target="_blank">
                        View Profile
                    </a>
                </td>

                <td style="white-space:nowrap;">
                    <?php if($row['status']=='pending'): ?>

                        <a href="applications.php?action=accept&id=<?= $row['id']; ?><?= $event_id ? "&event_id=$event_id" : ""; ?>"
                           class="btn btn-success"
                           onclick="return confirm('Accept this volunteer applicant?')">Accept</a>

                        <a href="applications.php?action=reject&id=<?= $row['id']; ?><?= $event_id ? "&event_id=$event_id" : ""; ?>"
                           class="btn btn-danger"
                           onclick="return confirm('Reject this volunteer applicant?')">Reject</a>

                    <?php else: ?>
                        <span class="badge badge-approved">Processed</span>
                    <?php endif; ?>
                </td>
            </tr>

            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="6" style="text-align:center;">No volunteer applications available.</td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include("../includes/footer.php"); ?>