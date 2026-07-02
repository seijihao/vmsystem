<?php
session_start();
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'volunteer') {
    header("Location: ../index.php");
    exit();
}

include("../config/db.php");

$vol_id = (int) $_SESSION['user_id'];
$message = "";
$password_message = "";
$password_error = "";
$page_title = "My Profile";

/* ===============================
   GET VOLUNTEER INFO
================================= */
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $vol_id);
$stmt->execute();
$vol = $stmt->get_result()->fetch_assoc();

/* ===============================
   GET ACCEPTED EVENTS HISTORY
================================= */
$stmt2 = $conn->prepare("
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
$stmt2->bind_param("i", $vol_id);
$stmt2->execute();
$events = $stmt2->get_result();

/* ===============================
   VOLUNTEER STATS
================================= */
$temp = $conn->prepare("
    SELECT 
        COUNT(*) as joined_count,
        SUM(CASE WHEN attendance_status='done' THEN 1 ELSE 0 END) as completed_count,
        SUM(CASE WHEN attendance_status='incomplete' THEN 1 ELSE 0 END) as incomplete_count
    FROM event_applications
    WHERE volunteer_id = ?
    AND status='accepted'
");
$temp->bind_param("i",$vol_id);
$temp->execute();
$stats = $temp->get_result()->fetch_assoc();

$total_joined = $stats['joined_count'] ?? 0;
$total_completed = $stats['completed_count'] ?? 0;
$total_incomplete = $stats['incomplete_count'] ?? 0;

/* ===============================
   UPDATE PROFILE
================================= */
if (isset($_POST['update_profile'])) {

    $phone   = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $skills  = trim($_POST['skills']);
    $history = trim($_POST['volunteer_history']);

    $certificate = $vol['certificate'];

    if (!empty($_FILES['certificates']['name'][0])) {

        $files = $certificate ? explode(',', $certificate) : [];

        foreach ($_FILES['certificates']['tmp_name'] as $i => $tmp) {
            if ($_FILES['certificates']['error'][$i] === 0) {

                $ext = strtolower(pathinfo($_FILES['certificates']['name'][$i], PATHINFO_EXTENSION));
                $allowed = ['pdf','jpg','jpeg','png'];

                if (in_array($ext, $allowed)) {
                    $name = time().'_'.$i.'_'.basename($_FILES['certificates']['name'][$i]);
                    move_uploaded_file($tmp, "../uploads/certificates/" . $name);
                    $files[] = $name;
                }
            }
        }

        $certificate = implode(',', $files);
    }

    $update = $conn->prepare("
        UPDATE users SET
            phone = ?,
            address = ?,
            skills = ?,
            volunteer_history = ?,
            certificate = ?
        WHERE id = ?
    ");
    $update->bind_param("sssssi", $phone, $address, $skills, $history, $certificate, $vol_id);
    $update->execute();

    $message = "Profile updated successfully.";

    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $vol_id);
    $stmt->execute();
    $vol = $stmt->get_result()->fetch_assoc();
}

/* ===============================
   CHANGE PASSWORD
================================= */
if (isset($_POST['change_password'])) {

    $current_password = trim($_POST['current_password']);
    $new_password     = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $password_error = "Please fill in all password fields.";
    }
    elseif (!password_verify($current_password, $vol['password'])) {
        $password_error = "Current password is incorrect.";
    }
    elseif ($new_password !== $confirm_password) {
        $password_error = "New passwords do not match.";
    }
    elseif (strlen($new_password) < 6) {
        $password_error = "New password must be at least 6 characters.";
    }
    else {
        $hashed_new = password_hash($new_password, PASSWORD_DEFAULT);
        $pass_update = $conn->prepare("UPDATE users SET password=? WHERE id=?");
        $pass_update->bind_param("si", $hashed_new, $vol_id);
        $pass_update->execute();
        $password_message = "Password changed successfully.";
    }
}

include("../includes/layout.php");
?>

<?php if (!empty($message)): ?><div class="alert alert-success"><?= $message; ?></div><?php endif; ?>
<?php if (!empty($password_message)): ?><div class="alert alert-success"><?= $password_message; ?></div><?php endif; ?>
<?php if (!empty($password_error)): ?><div class="alert alert-danger"><?= $password_error; ?></div><?php endif; ?>

<div class="stats stats-3">
    <div class="stat-box"><h2><?= $total_joined; ?></h2><p>Accepted Volunteer Duties</p></div>
    <div class="stat-box"><h2><?= $total_completed; ?></h2><p>Completed Attendances</p></div>
    <div class="stat-box"><h2><?= $total_incomplete; ?></h2><p>Incomplete Attendances</p></div>
</div>

<!-- PROFILE UPDATE CARD -->
<div class="card">
    <div class="card-header">
        <h3>Personal Information</h3>
        <p>Manage your volunteer personal details and service qualifications.</p>
    </div>

    <form method="POST" enctype="multipart/form-data">
        <div class="form-row">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" value="<?= htmlspecialchars($vol['full_name']); ?>" disabled>
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="text" value="<?= htmlspecialchars($vol['email']); ?>" disabled>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Date of Birth</label>
                <input type="text" value="<?= htmlspecialchars($vol['date_of_birth']); ?>" disabled>
            </div>
            <div class="form-group">
                <label>Gender</label>
                <input type="text" value="<?= htmlspecialchars($vol['gender']); ?>" disabled>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Phone Number</label>
                <input type="text" name="phone" value="<?= htmlspecialchars($vol['phone']); ?>">
            </div>
            <div class="form-group">
                <label>Address</label>
                <input type="text" name="address" value="<?= htmlspecialchars($vol['address']); ?>">
            </div>
        </div>

        <div class="form-group">
            <label>Skills</label>
            <input type="text" name="skills" value="<?= htmlspecialchars($vol['skills']); ?>">
        </div>

        <div class="form-group">
            <label>Volunteer History</label>
            <textarea name="volunteer_history" rows="4"><?= htmlspecialchars($vol['volunteer_history']); ?></textarea>
        </div>

        <div class="form-group">
            <label>Upload Additional Certificates</label>
            <input type="file" name="certificates[]" multiple accept=".pdf,.jpg,.jpeg,.png">
        </div>

        <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
    </form>
</div>

<!-- SEPARATE CERTIFICATE CARD -->
<div class="card">
    <div class="card-header">
        <h3>Uploaded Certificates</h3>
        <p>Review all volunteer certificates submitted to your account.</p>
    </div>

    <div class="certificate-list" style="display:flex;gap:10px;flex-wrap:wrap;">
        <?php if (!empty(trim($vol['certificate']))):
            $files = explode(',', trim($vol['certificate']));
            foreach($files as $i => $file):
                $file = trim($file);
                if($file=='') continue;
        ?>
            <a href="view_certificate.php?file=<?= urlencode($file); ?>" class="certificate-btn">
                View Certificate <?= $i+1; ?>
            </a>
        <?php endforeach; else: ?>
            <span class="text-muted">No certificates uploaded yet.</span>
        <?php endif; ?>
    </div>
</div>

<!-- CHANGE PASSWORD -->
<div class="card">
    <div class="card-header">
        <h3>Change Password</h3>
        <p>Keep your volunteer account secure.</p>
    </div>

    <form method="POST">
        <div class="form-group">
            <label>Current Password</label>
            <input type="password" name="current_password">
        </div>
        <div class="form-group">
            <label>New Password</label>
            <input type="password" name="new_password">
        </div>
        <div class="form-group">
            <label>Confirm New Password</label>
            <input type="password" name="confirm_password">
        </div>
        <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
    </form>
</div>

<!-- PARTICIPATION HISTORY -->
<div class="card">
        <div class="card-header">
        <h3>Volunteer Participation History</h3>
        <p>Review your volunteer duty attendance, completion standing, and service remarks.</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Event Title</th>
                <th>Organization</th>
                <th>Event Date</th>
                <th>Clock In</th>
                <th>Clock Out</th>
                <th>Attendance Status</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
        <?php if($events->num_rows > 0): ?>
            <?php while($row = $events->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['title']); ?></td>
                <td><?= htmlspecialchars($row['org_name']); ?></td>
                <td><?= date('M d, Y', strtotime($row['event_date'])); ?></td>
                <td><?= $row['clock_in'] ? date('g:i A', strtotime($row['clock_in'])) : '—'; ?></td>
                <td><?= $row['clock_out'] ? date('g:i A', strtotime($row['clock_out'])) : '—'; ?></td>
                <td>
                    <?php
                    if($row['attendance_status']=='done'){
                        echo '<span class="badge badge-approved">Completed</span>';
                    }elseif($row['attendance_status']=='ongoing'){
                        echo '<span class="badge badge-vacant">On Duty</span>';
                    }elseif($row['attendance_status']=='incomplete'){
                        echo '<span class="badge badge-rejected">Incomplete</span>';
                    }else{
                        echo '<span class="badge badge-pending">Awaiting</span>';
                    }
                    ?>
                </td>
                <td>
                    <?php
                    if($row['attendance_status']=='done'){
                        echo '<span class="text-muted">Qualified for certificate issuance</span>';
                    }elseif($row['attendance_status']=='incomplete'){
                        echo '<span class="text-muted">Left duty before required end time</span>';
                    }elseif($row['attendance_status']=='ongoing'){
                        echo '<span class="text-muted">Volunteer currently rendering service</span>';
                    }else{
                        echo '<span class="text-muted">Duty schedule not started yet</span>';
                    }
                    ?>
                </td>
            </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="7" style="text-align:center;">No accepted volunteer events yet.</td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include("../includes/footer.php"); ?>