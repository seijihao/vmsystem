<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

include("../config/db.php");
include("../config/email.php");

$page_title = "Applicants";
$message = "";

/* ================= HANDLE APPROVE / REJECT ================= */
if (isset($_GET['action']) && isset($_GET['id'])) {

    $id = (int) $_GET['id'];
    $action = $_GET['action'];

    $stmt = $conn->prepare("SELECT email, full_name FROM volunteer WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $vol = $stmt->get_result()->fetch_assoc();

    if ($vol) {

        if ($action === 'approve') {
            $stmt2 = $conn->prepare("UPDATE volunteer SET status='approved' WHERE id=?");
            $stmt2->bind_param("i", $id);
            $stmt2->execute();

            emailApproved($vol['email'], $vol['full_name']);
            $message = "Volunteer approved successfully.";
        }

        if ($action === 'reject') {
            $stmt2 = $conn->prepare("UPDATE volunteer SET status='rejected' WHERE id=?");
            $stmt2->bind_param("i", $id);
            $stmt2->execute();

            emailRejected($vol['email'], $vol['full_name']);
            $message = "Volunteer rejected successfully.";
        }
    }
}

/* ================= COUNTS ================= */
$total_all = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) t FROM volunteer WHERE role='volunteer'"))['t'];
$total_pending = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) t FROM volunteer WHERE role='volunteer' AND status='pending'"))['t'];
$total_approved = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) t FROM volunteer WHERE role='volunteer' AND status='approved'"))['t'];

/* ================= FETCH APPLICANTS ================= */
$result = $conn->query("
    SELECT * FROM volunteer
    WHERE role='volunteer'
    ORDER BY created_at DESC
");

include("../includes/layout.php");
?>

<?php if ($message): ?>
    <div class="alert alert-success"><?= htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- SUMMARY -->
<div class="stats stats-3">
    <div class="stat-box">
        <h2><?= $total_all ?></h2>
        <p>Total Applicants</p>
    </div>

    <div class="stat-box">
        <h2><?= $total_pending ?></h2>
        <p>Pending Review</p>
    </div>

    <div class="stat-box">
        <h2><?= $total_approved ?></h2>
        <p>Approved Volunteers</p>
    </div>
</div>

<!-- MAIN TABLE -->
<div class="card">

    <div class="card-header">
        <h3>Volunteer Applicants Management</h3>
        <p>Review submitted volunteer registrations, qualifications, and account approval requests.</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Applicant Information</th>
                <th>Contact Details</th>
                <th>Education</th>
                <th>Skills</th>
                <th>Status</th>
                <th style="width:210px;">Applicant Processing</th>
            </tr>
        </thead>

        <tbody>

        <?php if($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>

            <tr>

                <!-- APPLICANT -->
                <td>
                    <strong><?= htmlspecialchars($row['full_name']); ?></strong><br>
                    <small class="text-muted">
                        <?= date('M d, Y', strtotime($row['date_of_birth'])); ?> |
                        <?= htmlspecialchars($row['gender']); ?>
                    </small>
                </td>

                <!-- CONTACT -->
                <td>
                    <?= htmlspecialchars($row['email']); ?><br>
                    <small class="text-muted"><?= htmlspecialchars($row['phone'] ?: 'No phone'); ?></small>
                </td>

                <!-- EDUC -->
                <td><?= htmlspecialchars($row['educational_attainment']); ?></td>

                <!-- SKILLS -->
                <td>
                    <?= htmlspecialchars(strlen($row['skills']) > 40 ? substr($row['skills'],0,40).'...' : ($row['skills'] ?: 'None')); ?>
                </td>

                <!-- STATUS -->
                <td>
                    <span class="badge badge-<?= strtolower($row['status']); ?>">
                        <?= ucfirst($row['status']); ?>
                    </span>
                </td>

                <!-- ACTIONS -->
                <td>
                    <div class="action-stack">

                        <a href="view_profile.php?vol_id=<?= $row['id']; ?>" class="btn btn-primary btn-sm full-btn">
                            View Profile
                        </a>

                        <?php if($row['status'] === 'pending'): ?>

                            <a href="?action=approve&id=<?= $row['id']; ?>"
                               class="btn btn-success btn-sm full-btn"
                               onclick="return confirm('Approve this applicant?')">
                               Approve Applicant
                            </a>

                            <a href="?action=reject&id=<?= $row['id']; ?>"
                               class="btn btn-danger btn-sm full-btn"
                               onclick="return confirm('Reject this applicant?')">
                               Reject Applicant
                            </a>

                        <?php else: ?>

                            <span class="badge badge-approved processed-badge">Application Processed</span>

                        <?php endif; ?>

                    </div>
                </td>

            </tr>

            <?php endwhile; ?>
        <?php else: ?>

            <tr>
                <td colspan="6" style="text-align:center;" class="text-muted">
                    No volunteer applicants found.
                </td>
            </tr>

        <?php endif; ?>

        </tbody>
    </table>
</div>

<?php include("../includes/footer.php"); ?>