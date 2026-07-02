<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'organization') {
    header("Location: ../index.php");
    exit();
}

include("../config/db.php");

$page_title = "Volunteer Profile";

if (!isset($_GET['vol_id'])) {
    die("Volunteer not specified.");
}

$vol_id = (int) $_GET['vol_id'];

/* FETCH VOLUNTEER */
$stmt = $conn->prepare("SELECT * FROM volunteer WHERE id=? AND role='volunteer'");
$stmt->bind_param("i", $vol_id);
$stmt->execute();
$vol = $stmt->get_result()->fetch_assoc();

if (!$vol) {
    die("Volunteer not found.");
}

/* FETCH PARTICIPATION HISTORY */
$events_joined = $conn->prepare("
    SELECT 
        ea.clock_in,
        ea.clock_out,
        ea.attendance_status,
        e.title,
        e.event_date,
        o.org_name
    FROM event_applications ea
    INNER JOIN events e ON ea.event_id = e.id
    INNER JOIN organizations o ON e.org_id = o.id
    WHERE ea.volunteer_id = ?
    AND ea.status = 'accepted'
    ORDER BY e.event_date DESC
");
$events_joined->bind_param("i", $vol_id);
$events_joined->execute();
$result = $events_joined->get_result();
$total_events = $result->num_rows;

include("../includes/layout.php");
?>

<div class="page-top-back">
    <a href="applications.php" class="btn btn-primary btn-sm">
        <i class="fas fa-arrow-left"></i>← Back to Applications
    </a>
</div>

<!-- PROFILE SUMMARY -->
<div class="card">
    <div class="card-header">
        <h3><?= htmlspecialchars($vol['full_name']); ?></h3>
        <p>Volunteer applicant personal information, qualifications, and participation overview.</p>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label>Email Address</label>
            <input type="text" value="<?= htmlspecialchars($vol['email']); ?>" readonly>
        </div>

        <div class="form-group">
            <label>Phone Number</label>
            <input type="text" value="<?= htmlspecialchars($vol['phone'] ?: 'N/A'); ?>" readonly>
        </div>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label>Gender</label>
            <input type="text" value="<?= htmlspecialchars($vol['gender']); ?>" readonly>
        </div>

        <div class="form-group">
            <label>Date of Birth</label>
            <input type="text" value="<?= date('M d, Y', strtotime($vol['date_of_birth'])); ?>" readonly>
        </div>
    </div>

    <div class="form-group">
        <label>Address</label>
        <input type="text" value="<?= htmlspecialchars($vol['address'] ?: 'N/A'); ?>" readonly>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label>Educational Attainment</label>
            <input type="text" value="<?= htmlspecialchars($vol['educational_attainment']); ?>" readonly>
        </div>

        <div class="form-group">
            <label>Total Accepted Events Joined</label>
            <input type="text" value="<?= $total_events; ?>" readonly>
        </div>
    </div>

    <div class="form-group">
        <label>Skills</label>
        <textarea rows="2" readonly><?= htmlspecialchars($vol['skills'] ?: 'No skills provided.'); ?></textarea>
    </div>

    <div class="form-group">
        <label>Volunteer History</label>
        <textarea rows="4" readonly><?= htmlspecialchars($vol['volunteer_history'] ?: 'No volunteer history provided.'); ?></textarea>
    </div>
</div>

<!-- CERTIFICATES -->
<div class="card">
    <div class="card-header">
        <h3>Volunteer Certificates</h3>
        <p>Uploaded supporting certificates from previous volunteer experience.</p>
    </div>

    <div class="certificate-list">
        <?php if (!empty($vol['certificate'])): ?>
            <?php
            $certs = explode(',', $vol['certificate']);
            foreach ($certs as $i => $file):
                $file = trim($file);
            ?>
                <a href="view_certificate.php?file=<?= urlencode($file); ?>&vol_id=<?= $vol_id; ?>" class="certificate-btn">
    View Certificate <?= $i + 1; ?>
</a>
            <?php endforeach; ?>
        <?php else: ?>
            <span class="text-muted">No certificates uploaded.</span>
        <?php endif; ?>
    </div>
</div>

<!-- PARTICIPATION HISTORY -->
<div class="card">
    <div class="card-header">
        <h3>Volunteer Participation Record</h3>
        <p>Previously accepted events joined by this volunteer applicant.</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Event Title</th>
                <th>Organization</th>
                <th>Event Date</th>
                <th>Clock In</th>
                <th>Clock Out</th>
                <th>Attendance</th>
            </tr>
        </thead>

        <tbody>
        <?php if ($total_events > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['title']); ?></td>
                <td><?= htmlspecialchars($row['org_name']); ?></td>
                <td><?= date('M d, Y', strtotime($row['event_date'])); ?></td>
                <td><?= $row['clock_in'] ? date('g:i A', strtotime($row['clock_in'])) : '—'; ?></td>
                <td><?= $row['clock_out'] ? date('g:i A', strtotime($row['clock_out'])) : '—'; ?></td>
                <td>
                    <?php
                    $st = strtolower($row['attendance_status']);
                    if($st=='done'){
                        echo '<span class="badge badge-approved">Completed</span>';
                    }elseif($st=='ongoing'){
                        echo '<span class="badge badge-pending">Ongoing</span>';
                    }elseif($st=='incomplete'){
                        echo '<span class="badge badge-rejected">Incomplete</span>';
                    }else{
                        echo '<span class="badge badge-pending">Not Started</span>';
                    }
                    ?>
                </td>
            </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="6" style="text-align:center;">No accepted volunteer participation yet.</td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include("../includes/footer.php"); ?>