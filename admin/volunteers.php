<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

include("../config/db.php");

$page_title = "Volunteers";

/* ===== SUMMARY COUNTS ===== */
$total_volunteers = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) AS t
    FROM volunteer
    WHERE role='volunteer' AND status='approved'
"))['t'] ?? 0;

$total_available = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) AS t
    FROM volunteer
    WHERE role='volunteer' AND status='approved' AND clock_status='available'
"))['t'] ?? 0;

$total_ongoing = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) AS t
    FROM volunteer
    WHERE role='volunteer' AND status='approved' AND clock_status='ongoing'
"))['t'] ?? 0;

/* ===== FETCH VOLUNTEERS ===== */
$result = mysqli_query($conn,"
    SELECT *
    FROM volunteer
    WHERE role='volunteer' AND status='approved'
    ORDER BY full_name ASC
");

include("../includes/layout.php");
?>

<div class="card">
    <div class="card-header">
        <h3>Volunteer Monitoring Center</h3>
        <p>Approved volunteer profiles, qualifications, and current participation availability.</p>
    </div>
</div>

<div class="stats stats-3">
    <div class="stat-box">
        <h2><?= $total_volunteers ?></h2>
        <p>Approved Volunteers</p>
    </div>

    <div class="stat-box">
        <h2><?= $total_available ?></h2>
        <p>Currently Available</p>
    </div>

    <div class="stat-box">
        <h2><?= $total_ongoing ?></h2>
        <p>Currently Ongoing</p>
    </div>
</div>

<div class="card">

    <table>
        <thead>
            <tr>
                <th>Volunteer Name</th>
                <th>Email Address</th>
                <th>Phone</th>
                <th>Skills</th>
                <th>Education</th>
                <th>Availability</th>
            </tr>
        </thead>

        <tbody>
        <?php if(mysqli_num_rows($result)>0): ?>
            <?php while($row=mysqli_fetch_assoc($result)): ?>
            <tr>

                <td><strong><?= htmlspecialchars($row['full_name']); ?></strong></td>

                <td><?= htmlspecialchars($row['email']); ?></td>

                <td>
                    <?= !empty($row['phone']) ? htmlspecialchars($row['phone']) : 'N/A'; ?>
                </td>

                <td>
                    <?= !empty($row['skills']) ? htmlspecialchars($row['skills']) : 'None'; ?>
                </td>

                <td>
                    <?= !empty($row['educational_attainment']) ? htmlspecialchars($row['educational_attainment']) : 'N/A'; ?>
                </td>

                <td>
                    <?php
                    $status = strtolower($row['clock_status'] ?? 'available');

                    if($status=='available'){
                        echo '<span class="badge badge-approved">Available</span>';
                    }elseif($status=='ongoing'){
                        echo '<span class="badge badge-pending">Ongoing</span>';
                    }else{
                        echo '<span class="badge badge-rejected">Offline</span>';
                    }
                    ?>
                </td>

            </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="6" style="text-align:center;">No approved volunteers found.</td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>

</div>

<?php include("../includes/footer.php"); ?>