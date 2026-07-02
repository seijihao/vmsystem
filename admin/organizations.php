<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

include("../config/db.php");

$page_title = "Organizations";

/* ================= SUMMARY COUNTS ================= */
$total_orgs = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) t FROM organizations
"))['t'];

$total_events = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) t FROM events
"))['t'];

$total_apps = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) t FROM event_applications
"))['t'];

/* ================= FETCH ORGS WITH EVENT COUNTS ================= */
$result = mysqli_query($conn,"
    SELECT 
        o.*,

        (SELECT COUNT(*) FROM events e WHERE e.org_id=o.id) AS total_posted,

        (SELECT COUNT(*)
         FROM event_applications ea
         JOIN events ev ON ea.event_id=ev.id
         WHERE ev.org_id=o.id) AS total_applicants

    FROM organizations o
    ORDER BY o.org_name ASC
");

include("../includes/layout.php");
?>

<!-- SUMMARY -->
<div class="stats stats-3">
    <div class="stat-box">
        <h2><?= $total_orgs ?></h2>
        <p>Registered Organizations</p>
    </div>

    <div class="stat-box">
        <h2><?= $total_events ?></h2>
        <p>Total Volunteer Events</p>
    </div>

    <div class="stat-box">
        <h2><?= $total_apps ?></h2>
        <p>Total Volunteer Applications</p>
    </div>
</div>

<!-- MAIN CARD -->
<div class="card">

    <div class="card-header">
        <h3>Organization Registry Management</h3>
        <p>Monitor all registered partner organizations, posted volunteer activities, and applicant engagement.</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Organization Information</th>
                <th>Email Address</th>
                <th>Description</th>
                <th>Events Posted</th>
                <th>Applicants Received</th>
                <th>Joined On</th>
                <th style="width:130px;">Action</th>
            </tr>
        </thead>

        <tbody>

        <?php if(mysqli_num_rows($result) > 0): ?>
            <?php $i=1; while($row = mysqli_fetch_assoc($result)): ?>

            <tr>

                <td><?= $i++ ?></td>

                <td>
                    <strong><?= htmlspecialchars($row['org_name']); ?></strong>
                </td>

                <td><?= htmlspecialchars($row['email']); ?></td>

                <td>
                    <?= htmlspecialchars(
                        strlen($row['description']) > 50
                        ? substr($row['description'],0,50).'...'
                        : ($row['description'] ?: 'No description')
                    ); ?>
                </td>

                <td>
                    <span class="badge badge-approved"><?= $row['total_posted']; ?></span>
                </td>

                <td>
                    <span class="badge badge-pending"><?= $row['total_applicants']; ?></span>
                </td>

                <td>
                    <?= !empty($row['created_at']) ? date('M d, Y', strtotime($row['created_at'])) : 'N/A'; ?>
                </td>

                <td>
                    <a href="view_org.php?org_id=<?= $row['id']; ?>" class="btn btn-primary btn-sm full-btn">
                        View Profile
                    </a>
                </td>

            </tr>

            <?php endwhile; ?>
        <?php else: ?>

            <tr>
                <td colspan="8" style="text-align:center;" class="text-muted">
                    No organizations found.
                </td>
            </tr>

        <?php endif; ?>

        </tbody>
    </table>
</div>

<?php include("../includes/footer.php"); ?>