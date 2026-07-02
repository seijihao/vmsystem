<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

include("../config/db.php");

$page_title = "Organization Profile";

if(!isset($_GET['org_id'])){
    die("Organization not specified.");
}

$org_id = (int) $_GET['org_id'];

/* ================= FETCH ORG INFO ================= */
$stmt = $conn->prepare("SELECT * FROM organizations WHERE id=?");
$stmt->bind_param("i",$org_id);
$stmt->execute();
$org = $stmt->get_result()->fetch_assoc();

if(!$org){
    die("Organization not found.");
}

/* ================= COUNTS ================= */
$total_events = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) t FROM events WHERE org_id=$org_id
"))['t'];

$total_applicants = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) t
    FROM event_applications ea
    JOIN events e ON ea.event_id=e.id
    WHERE e.org_id=$org_id
"))['t'];

$total_accepted = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) t
    FROM event_applications ea
    JOIN events e ON ea.event_id=e.id
    WHERE e.org_id=$org_id AND ea.status='accepted'
"))['t'];

/* ================= FETCH EVENTS ================= */
$events = mysqli_query($conn,"
    SELECT
        e.*,
        (SELECT COUNT(*) FROM event_applications ea WHERE ea.event_id=e.id) AS applicants
    FROM events e
    WHERE e.org_id=$org_id
    ORDER BY e.event_date DESC
");

include("../includes/layout.php");
?>

<div class="page-top-back">
    <a href="organizations.php" class="btn btn-primary btn-sm">
        <i class="fas fa-arrow-left"></i>← Back to Organizations
    </a>
</div>

<!-- ORG SUMMARY -->
<div class="card">
    <div class="card-header">
        <h3><?= htmlspecialchars($org['org_name']); ?></h3>
        <p>Registered organization profile, volunteer event postings, and applicant monitoring summary.</p>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label>Organization Name</label>
            <input type="text" value="<?= htmlspecialchars($org['org_name']); ?>" readonly>
        </div>

        <div class="form-group">
            <label>Email Address</label>
            <input type="text" value="<?= htmlspecialchars($org['email']); ?>" readonly>
        </div>
    </div>

    <div class="form-group">
        <label>Organization Description</label>
        <textarea rows="4" readonly><?= htmlspecialchars($org['description'] ?: 'No description provided.'); ?></textarea>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label>Registered On</label>
            <input type="text" value="<?= !empty($org['created_at']) ? date('M d, Y', strtotime($org['created_at'])) : 'N/A'; ?>" readonly>
        </div>

        <div class="form-group">
            <label>Total Posted Events</label>
            <input type="text" value="<?= $total_events; ?>" readonly>
        </div>
    </div>
</div>

<!-- STATISTICS -->
<div class="stats stats-3">
    <div class="stat-box">
        <h2><?= $total_events ?></h2>
        <p>Volunteer Events Posted</p>
    </div>

    <div class="stat-box">
        <h2><?= $total_applicants ?></h2>
        <p>Total Volunteer Applicants</p>
    </div>

    <div class="stat-box">
        <h2><?= $total_accepted ?></h2>
        <p>Accepted Volunteers</p>
    </div>
</div>

<!-- EVENT HISTORY -->
<div class="card">
    <div class="card-header">
        <h3>Organization Posted Event Records</h3>
        <p>Volunteer opportunities created under this organization account.</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Event Title</th>
                <th>Location</th>
                <th>Date</th>
                <th>Shift Schedule</th>
                <th>Needed</th>
                <th>Applicants</th>
            </tr>
        </thead>

        <tbody>

        <?php if(mysqli_num_rows($events)>0): ?>
            <?php while($row=mysqli_fetch_assoc($events)): ?>
            <tr>
                <td><?= htmlspecialchars($row['title']); ?></td>
                <td><?= htmlspecialchars($row['location']); ?></td>
                <td><?= date('M d, Y', strtotime($row['event_date'])); ?></td>
                <td>
                    <?= date('g:i A', strtotime($row['shift_start'])); ?> -
                    <?= date('g:i A', strtotime($row['shift_end'])); ?>
                </td>
                <td><?= $row['volunteers_needed']; ?></td>
                <td>
                    <span class="badge badge-pending"><?= $row['applicants']; ?></span>
                </td>
            </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="6" style="text-align:center;" class="text-muted">
                    This organization has not posted any events yet.
                </td>
            </tr>
        <?php endif; ?>

        </tbody>
    </table>
</div>

<?php include("../includes/footer.php"); ?>