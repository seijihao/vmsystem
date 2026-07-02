<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

include("../config/db.php");

$page_title = "Events Management";
$message = "";

/* ===== DELETE EVENT ===== */
if (isset($_GET['delete'])) {

    $event_id = (int) $_GET['delete'];

    mysqli_query($conn, "DELETE FROM event_applications WHERE event_id=$event_id");
    mysqli_query($conn, "DELETE FROM events WHERE id=$event_id");

    $message = "Event removed successfully.";
}

/* ===== COUNTS ===== */
$total_events = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) t FROM events"))['t'];
$upcoming = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) t FROM events WHERE event_date >= CURDATE()"))['t'];
$past = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) t FROM events WHERE event_date < CURDATE()"))['t'];

include("../includes/layout.php");
?>

<?php if($message): ?>
    <div class="alert alert-success"><?= htmlspecialchars($message); ?></div>
<?php endif; ?>

<div class="stats stats-3">
    <div class="stat-box"><h2><?= $total_events ?></h2><p>Total Posted Events</p></div>
    <div class="stat-box"><h2><?= $upcoming ?></h2><p>Upcoming Events</p></div>
    <div class="stat-box"><h2><?= $past ?></h2><p>Past Events</p></div>
</div>

<div class="card">

    <div class="card-header">
        <div>
            <h3>All Organizational Events</h3>
            <p>Administrative monitoring of posted volunteer events from registered organizations.</p>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Event Information</th>
                <th>Organization</th>
                <th>Date</th>
                <th>Shift Schedule</th>
                <th>Needed</th>
                <th>Applicants</th>
                <th>Status</th>
                <th style="width:120px;">Action</th>
            </tr>
        </thead>

        <tbody>
        <?php
        $query = "
            SELECT 
                e.*,
                o.org_name,
                (SELECT COUNT(*) FROM event_applications ea WHERE ea.event_id = e.id) AS applicants
            FROM events e
            INNER JOIN organizations o ON e.org_id = o.id
            ORDER BY e.event_date DESC
        ";

        $result = mysqli_query($conn, $query);

        if ($result && mysqli_num_rows($result) > 0):
            while ($row = mysqli_fetch_assoc($result)):
        ?>
            <tr>

                <td>
                    <strong><?= htmlspecialchars($row['title']); ?></strong><br>
                    <small class="text-muted"><?= htmlspecialchars($row['location']); ?></small>
                </td>

                <td><?= htmlspecialchars($row['org_name']); ?></td>

                <td><?= date('M d, Y', strtotime($row['event_date'])); ?></td>

                <td>
                    <?= date('g:i A', strtotime($row['shift_start'])); ?> -
                    <?= date('g:i A', strtotime($row['shift_end'])); ?>
                </td>

                <td><?= (int)$row['volunteers_needed']; ?></td>

                <td><?= (int)$row['applicants']; ?></td>

                <td>
                    <?php if ($row['event_date'] >= date('Y-m-d')): ?>
                        <span class="badge badge-approved">Upcoming</span>
                    <?php else: ?>
                        <span class="badge badge-rejected">Completed</span>
                    <?php endif; ?>
                </td>

                <td>
                    <a href="?delete=<?= $row['id']; ?>"
                       class="btn btn-danger btn-sm"
                       onclick="return confirm('Remove this event permanently?')">
                       Remove
                    </a>
                </td>

            </tr>
        <?php
            endwhile;
        else:
        ?>
            <tr>
                <td colspan="8" style="text-align:center;" class="text-muted">
                    No events found.
                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>

</div>

<?php include("../includes/footer.php"); ?>