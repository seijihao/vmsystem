<?php
session_start();
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

include("../config/db.php");

$page_title = "Dashboard";

function getCount($conn, $query){
    $result = mysqli_query($conn,$query);
    return (int) mysqli_fetch_assoc($result)['t'];
}

/* ================= COUNTS ================= */
$total_volunteers = getCount($conn,"SELECT COUNT(*) as t FROM volunteer WHERE role='volunteer' AND status='approved'");
$total_pending    = getCount($conn,"SELECT COUNT(*) as t FROM volunteer WHERE role='volunteer' AND status='pending'");
$total_rejected   = getCount($conn,"SELECT COUNT(*) as t FROM volunteer WHERE role='volunteer' AND status='rejected'");
$total_orgs       = getCount($conn,"SELECT COUNT(*) as t FROM organizations");
$total_events     = getCount($conn,"SELECT COUNT(*) as t FROM events");
$total_available  = getCount($conn,"SELECT COUNT(*) as t FROM volunteer WHERE role='volunteer' AND status='approved' AND clock_status='available'");
$total_ongoing    = getCount($conn,"SELECT COUNT(*) as t FROM volunteer WHERE role='volunteer' AND status='approved' AND clock_status='ongoing'");
$total_certs      = getCount($conn,"SELECT COUNT(*) as t FROM event_applications WHERE attendance_status='done'");

/* ================= ORG EVENTS ================= */
$org_events = mysqli_query($conn,"
    SELECT o.org_name, COUNT(e.id) as total
    FROM organizations o
    LEFT JOIN events e ON o.id = e.org_id
    GROUP BY o.id
");

$org_labels = [];
$org_data = [];
while($row = mysqli_fetch_assoc($org_events)){
    $org_labels[] = $row['org_name'];
    $org_data[] = (int)$row['total'];
}

/* ================= ATTENDANCE ================= */
$att_done       = getCount($conn,"SELECT COUNT(*) as t FROM event_applications WHERE attendance_status='done'");
$att_incomplete = getCount($conn,"SELECT COUNT(*) as t FROM event_applications WHERE attendance_status='incomplete'");
$att_ongoing    = getCount($conn,"SELECT COUNT(*) as t FROM event_applications WHERE attendance_status='ongoing'");
$att_notstarted = getCount($conn,"SELECT COUNT(*) as t FROM event_applications WHERE attendance_status='not started'");

/* ================= MONTHLY ================= */
$monthly = mysqli_query($conn,"
    SELECT DATE_FORMAT(created_at,'%b %Y') as month,
           COUNT(*) as total,
           SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) as approved
    FROM volunteer
    WHERE role='volunteer'
    GROUP BY DATE_FORMAT(created_at,'%Y-%m')
    ORDER BY MIN(created_at)
    LIMIT 12
");

$month_labels = [];
$month_total = [];
$month_approved = [];
while($row = mysqli_fetch_assoc($monthly)){
    $month_labels[] = $row['month'];
    $month_total[] = (int)$row['total'];
    $month_approved[] = (int)$row['approved'];
}

/* ================= TOP EVENTS ================= */
$top_events = mysqli_query($conn,"
    SELECT e.title, COUNT(ea.id) as total
    FROM events e
    LEFT JOIN event_applications ea ON e.id = ea.event_id
    GROUP BY e.id
    ORDER BY total DESC
    LIMIT 5
");

$top_ev_labels = [];
$top_ev_data = [];
while($row = mysqli_fetch_assoc($top_events)){
    $top_ev_labels[] = $row['title'];
    $top_ev_data[] = (int)$row['total'];
}

/* ================= GENDER ================= */
$male   = getCount($conn,"SELECT COUNT(*) as t FROM volunteer WHERE role='volunteer' AND status='approved' AND gender='Male'");
$female = getCount($conn,"SELECT COUNT(*) as t FROM volunteer WHERE role='volunteer' AND status='approved' AND gender='Female'");
$other  = getCount($conn,"SELECT COUNT(*) as t FROM volunteer WHERE role='volunteer' AND status='approved' AND gender='Other'");

/* ================= RECENT ================= */
$recent = mysqli_query($conn,"
    SELECT * FROM volunteer
    WHERE role='volunteer'
    ORDER BY created_at DESC
    LIMIT 5
");

include("../includes/layout.php");
?>

<!-- WELCOME HEADER -->
<div class="card">
    <div class="card-header">
        <h3>Administrator Dashboard</h3>
        <p>System-wide monitoring of volunteer registrations, organization activities, event participation, and attendance performance.</p>
    </div>
</div>

<!-- DATE STRIP -->
<div class="card" style="margin-bottom:15px;">
    <strong><?= date('l, F d, Y'); ?></strong>
</div>

<!-- STATS -->
<div class="stats-4">
    <div class="stat-box"><h2><?= $total_volunteers; ?></h2><p>Approved Volunteers</p></div>
    <div class="stat-box"><h2><?= $total_pending; ?></h2><p>Pending Applicants</p></div>
    <div class="stat-box"><h2><?= $total_orgs; ?></h2><p>Organizations</p></div>
    <div class="stat-box"><h2><?= $total_events; ?></h2><p>Total Events</p></div>
</div>

<div class="stats-4">
    <div class="stat-box"><h2><?= $total_available; ?></h2><p>Available Volunteers</p></div>
    <div class="stat-box"><h2><?= $total_ongoing; ?></h2><p>Ongoing Attendance</p></div>
    <div class="stat-box"><h2><?= $total_rejected; ?></h2><p>Rejected Applicants</p></div>
    <div class="stat-box"><h2><?= $total_certs; ?></h2><p>Certificates Issued</p></div>
</div>

<!-- CHARTS -->
<div class="charts-grid">
    <div class="chart-card"><h4>Volunteer Approval Status</h4><canvas id="donutVolunteer"></canvas></div>
    <div class="chart-card"><h4>Events Posted per Organization</h4><canvas id="barOrg"></canvas></div>
    <div class="chart-card"><h4>Volunteer Gender Distribution</h4><canvas id="donutGender"></canvas></div>
    <div class="chart-card"><h4>Monthly Volunteer Registrations</h4><canvas id="lineMonthly"></canvas></div>
    <div class="chart-card"><h4>Attendance Completion Overview</h4><canvas id="barAttendance"></canvas></div>
    <div class="chart-card"><h4>Top Applied Events</h4><canvas id="barTopEvents"></canvas></div>
</div>

<!-- RECENT APPLICANTS -->
<div class="card">
    <div class="event-header">
        <div class="header-text">
            <h3>Recent Volunteer Applicants</h3>
            <p>Latest volunteer registration submissions awaiting or undergoing review.</p>
        </div>

        <a href="applicants.php" class="applicant-btn">View All Applicants</a>
    </div>
    <table>
        <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Gender</th>
            <th>Status</th>
        </tr>

        <?php if(mysqli_num_rows($recent)>0): ?>
            <?php while($row = mysqli_fetch_assoc($recent)): ?>
            <tr>
                <td><?= htmlspecialchars($row['full_name']); ?></td>
                <td><?= htmlspecialchars($row['email']); ?></td>
                <td><?= htmlspecialchars($row['gender']); ?></td>
                <td><span class="badge badge-<?= strtolower($row['status']); ?>"><?= ucfirst($row['status']); ?></span></td>
            </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="4" style="text-align:center;">No recent applicants found.</td>
            </tr>
        <?php endif; ?>
    </table>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
const simpleOptions = { responsive:true, maintainAspectRatio:false };
const barOptions = {
    responsive:true,
    maintainAspectRatio:false,
    scales:{ y:{ beginAtZero:true } }
};

new Chart(document.getElementById('donutVolunteer'), {
    type:'doughnut',
    data:{
        labels:['Approved','Pending','Rejected'],
        datasets:[{data:[<?= $total_volunteers ?>,<?= $total_pending ?>,<?= $total_rejected ?>]}]
    },
    options:simpleOptions
});

new Chart(document.getElementById('barOrg'), {
    type:'bar',
    data:{ labels:<?= json_encode($org_labels) ?>, datasets:[{data:<?= json_encode($org_data) ?>}] },
    options:barOptions
});

new Chart(document.getElementById('donutGender'), {
    type:'doughnut',
    data:{ labels:['Male','Female','Other'], datasets:[{data:[<?= $male ?>,<?= $female ?>,<?= $other ?>]}] },
    options:simpleOptions
});

new Chart(document.getElementById('lineMonthly'), {
    type:'line',
    data:{
        labels:<?= json_encode($month_labels) ?>,
        datasets:[
            {label:'Registered', data:<?= json_encode($month_total) ?>},
            {label:'Approved', data:<?= json_encode($month_approved) ?>}
        ]
    },
    options:barOptions
});

new Chart(document.getElementById('barAttendance'), {
    type:'bar',
    data:{
        labels:['Done','Incomplete','Ongoing','Not Started'],
        datasets:[{data:[<?= $att_done ?>,<?= $att_incomplete ?>,<?= $att_ongoing ?>,<?= $att_notstarted ?>]}]
    },
    options:barOptions
});

new Chart(document.getElementById('barTopEvents'), {
    type:'bar',
    data:{
        labels:<?= json_encode($top_ev_labels) ?>,
        datasets:[{data:<?= json_encode($top_ev_data) ?>}]
    },
    options:barOptions
});
</script>

<?php include("../includes/footer.php"); ?>