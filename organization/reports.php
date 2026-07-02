<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'organization') {
    header("Location: ../index.php");
    exit();
}

include("../config/db.php");

$page_title = "Reports";
$org_id = (int) $_SESSION['org_id'];

/* ================= HELPERS ================= */
function e($str){
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function getCount($conn,$query){
    $res = mysqli_query($conn,$query);
    if($res && $row=mysqli_fetch_assoc($res)){
        return (int)$row['t'];
    }
    return 0;
}

/* ================= SUMMARY COUNTS ================= */
$total_events     = getCount($conn,"SELECT COUNT(*) t FROM events WHERE org_id=$org_id");
$total_applicants = getCount($conn,"SELECT COUNT(*) t FROM event_applications ea JOIN events e ON ea.event_id=e.id WHERE e.org_id=$org_id");
$total_accepted   = getCount($conn,"SELECT COUNT(*) t FROM event_applications ea JOIN events e ON ea.event_id=e.id WHERE e.org_id=$org_id AND ea.status='accepted'");
$total_completed  = getCount($conn,"SELECT COUNT(*) t FROM event_applications ea JOIN events e ON ea.event_id=e.id WHERE e.org_id=$org_id AND ea.attendance_status='done'");

/* ================= EVENT REPORT ================= */
$event_report = mysqli_query($conn,"
    SELECT
        e.id,
        e.title,
        e.event_date,
        e.shift_start,
        e.shift_end,
        e.volunteers_needed,
        COUNT(ea.id) AS applied_total,
        SUM(CASE WHEN ea.status='accepted' THEN 1 ELSE 0 END) AS accepted_total,
        SUM(CASE WHEN ea.attendance_status='done' THEN 1 ELSE 0 END) AS completed_total
    FROM events e
    LEFT JOIN event_applications ea ON e.id = ea.event_id
    WHERE e.org_id = $org_id
    GROUP BY e.id
    ORDER BY e.event_date DESC
");

/* ================= ATTENDANCE REPORT ================= */
$attendance_report = mysqli_query($conn,"
    SELECT
        u.full_name,
        u.gender,
        e.title,
        ea.attendance_status,
        ROUND(
            CASE
                WHEN ea.clock_in IS NOT NULL AND ea.clock_out IS NOT NULL
                THEN TIME_TO_SEC(TIMEDIFF(ea.clock_out, ea.clock_in))/3600
                ELSE 0
            END,2
        ) AS hours_rendered
    FROM event_applications ea
    JOIN volunteer u ON ea.volunteer_id=u.id
    JOIN events e ON ea.event_id=e.id
    WHERE e.org_id=$org_id AND ea.status='accepted'
    ORDER BY e.event_date DESC
");

include("../includes/layout.php");
?>

<!-- MASTER HEADER -->
<div class="card report-master-header">
    <div>
        <h2>Organization Reports Center</h2>
        <p>Volunteer manpower analytics, attendance monitoring, and completion performance records.</p>
    </div>

    <button onclick="window.print()" class="btn btn-primary no-print">
        <i class="fas fa-print"></i> Print Report
    </button>
</div>

<!-- SUMMARY STATS -->
<div class="report-stats">
    <div class="stat-box">
        <h2><?= $total_events ?></h2>
        <p>Events Posted</p>
    </div>

    <div class="stat-box">
        <h2><?= $total_applicants ?></h2>
        <p>Total Applicants</p>
    </div>

    <div class="stat-box">
        <h2><?= $total_accepted ?></h2>
        <p>Accepted Volunteers</p>
    </div>

    <div class="stat-box">
        <h2><?= $total_completed ?></h2>
        <p>Completed Attendance</p>
    </div>
</div>

<!-- REPORT TABS -->
<div class="report-tabs no-print">
    <button class="tab-btn active" onclick="showTab('eventTab',this)">Event Analytics</button>
    <button class="tab-btn" onclick="showTab('attendanceTab',this)">Attendance Monitoring</button>
</div>

<!-- EVENT ANALYTICS -->
<div id="eventTab" class="report-section active">
    <div class="card report-card">

        <div class="report-section-header">
            <h3>Event Participation Summary</h3>
            <p>Posted volunteer events, manpower demand, and accepted volunteer completion overview.</p>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Event Title</th>
                    <th>Date</th>
                    <th>Shift Schedule</th>
                    <th>Slots Needed</th>
                    <th>Applied</th>
                    <th>Accepted</th>
                    <th>Completed</th>
                </tr>
            </thead>

            <tbody>
            <?php if($event_report && mysqli_num_rows($event_report)>0): ?>
                <?php $i=1; while($row=mysqli_fetch_assoc($event_report)): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= e($row['title']) ?></td>
                    <td><?= date('M d, Y', strtotime($row['event_date'])) ?></td>
                    <td><?= date('g:i A', strtotime($row['shift_start'])) ?> - <?= date('g:i A', strtotime($row['shift_end'])) ?></td>
                    <td><?= $row['volunteers_needed'] ?></td>
                    <td><?= $row['applied_total'] ?></td>
                    <td><?= $row['accepted_total'] ?></td>
                    <td><?= $row['completed_total'] ?></td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" style="text-align:center;" class="text-muted">
                        No event report available.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>

    </div>
</div>

<!-- ATTENDANCE ANALYTICS -->
<div id="attendanceTab" class="report-section">
    <div class="card report-card">

        <div class="report-section-header">
            <h3>Volunteer Attendance Monitoring</h3>
            <p>Accepted volunteers, rendered service hours, and certificate qualification tracking.</p>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Volunteer Name</th>
                    <th>Gender</th>
                    <th>Assigned Event</th>
                    <th>Hours Rendered</th>
                    <th>Attendance Status</th>
                    <th>Certificate</th>
                </tr>
            </thead>

            <tbody>
            <?php if($attendance_report && mysqli_num_rows($attendance_report)>0): ?>
                <?php $i=1; while($row=mysqli_fetch_assoc($attendance_report)): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= e($row['full_name']) ?></td>
                    <td><?= e($row['gender']) ?></td>
                    <td><?= e($row['title']) ?></td>
                    <td><?= $row['hours_rendered'] ? $row['hours_rendered'].' hrs' : '0 hr' ?></td>

                    <td>
                        <?php
                        $st = strtolower(trim($row['attendance_status'] ?? ''));

                        if($st=='done'){
                            echo '<span class="badge badge-approved">Done</span>';
                        }elseif($st=='ongoing'){
                            echo '<span class="badge badge-pending">Ongoing</span>';
                        }elseif($st=='not started' || $st==''){
                            echo '<span class="badge badge-vacant">Not Started</span>';
                        }else{
                            echo '<span class="badge badge-rejected">Incomplete</span>';
                        }
                        ?>
                    </td>

                    <td>
                        <?php
                        if($st=='done'){
                            echo '<span class="badge badge-approved">Qualified</span>';
                        }else{
                            echo '<span class="badge badge-pending">Not Qualified</span>';
                        }
                        ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" style="text-align:center;" class="text-muted">
                        No attendance records available.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>

    </div>
</div>

<script>
function showTab(id,btn){
    document.querySelectorAll('.report-section').forEach(function(el){
        el.classList.remove('active');
    });

    document.querySelectorAll('.tab-btn').forEach(function(el){
        el.classList.remove('active');
    });

    document.getElementById(id).classList.add('active');
    btn.classList.add('active');
}
</script>

<?php include("../includes/footer.php"); ?>