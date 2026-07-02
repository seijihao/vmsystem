<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

include("../config/db.php");
$page_title = "System Reports";

/* ================= HELPERS ================= */
function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function getCount($conn, $query) {
    $res = mysqli_query($conn, $query);
    if ($res && $row = mysqli_fetch_assoc($res)) {
        return (int) $row['t'];
    }
    return 0;
}

/* ================= SUMMARY COUNTS ================= */
$total_approved  = getCount($conn, "SELECT COUNT(*) t FROM volunteer WHERE role='volunteer' AND status='approved'");
$total_pending   = getCount($conn, "SELECT COUNT(*) t FROM volunteer WHERE role='volunteer' AND status='pending'");
$total_events    = getCount($conn, "SELECT COUNT(*) t FROM events");
$total_completed = getCount($conn, "SELECT COUNT(*) t FROM event_applications WHERE attendance_status='done'");

/* ================= VOLUNTEER REPORT ================= */
$volunteer_report = mysqli_query($conn, "
    SELECT
        u.full_name,
        u.gender,
        u.clock_status,
        COUNT(ea.id) AS joined_events,
        ROUND(SUM(
            CASE
                WHEN ea.clock_in IS NOT NULL AND ea.clock_out IS NOT NULL
                THEN TIME_TO_SEC(TIMEDIFF(ea.clock_out, ea.clock_in)) / 3600
                ELSE 0
            END
        ), 2) AS total_hours
    FROM volunteer u
    LEFT JOIN event_applications ea ON u.id = ea.volunteer_id
    WHERE u.role = 'volunteer' AND u.status = 'approved'
    GROUP BY u.id
    ORDER BY u.full_name
");

/* ================= EVENT REPORT ================= */
$event_report = mysqli_query($conn, "
    SELECT
        e.title,
        e.event_date,
        e.shift_start,
        e.shift_end,
        e.volunteers_needed,
        o.org_name,
        COUNT(ea.id) AS applied_total,
        SUM(CASE WHEN ea.status='accepted'             THEN 1 ELSE 0 END) AS accepted_total,
        SUM(CASE WHEN ea.attendance_status='done'      THEN 1 ELSE 0 END) AS completed_total
    FROM events e
    LEFT JOIN event_applications ea ON e.id = ea.event_id
    JOIN organizations o ON e.org_id = o.id
    GROUP BY e.id
    ORDER BY e.event_date DESC
");

/* ================= ATTENDANCE REPORT ================= */
$attendance_report = mysqli_query($conn, "
    SELECT
        u.full_name,
        u.gender,
        e.title,
        ea.attendance_status,
        ROUND(
            CASE
                WHEN ea.clock_in IS NOT NULL AND ea.clock_out IS NOT NULL
                THEN TIME_TO_SEC(TIMEDIFF(ea.clock_out, ea.clock_in)) / 3600
                ELSE 0
            END, 2
        ) AS hours_rendered
    FROM event_applications ea
    JOIN volunteer u ON ea.volunteer_id = u.id
    JOIN events e ON ea.event_id = e.id
    WHERE ea.status = 'accepted'
    ORDER BY e.event_date DESC
");

include("../includes/layout.php");
?>

<!-- MASTER HEADER -->
<div class="card report-master-header">
    <div>
        <h2>Admin Reports Center</h2>
        <p>Volunteer analytics, event manpower statistics, and attendance performance monitoring.</p>
    </div>
    <button onclick="window.print()" class="btn btn-primary no-print">
        Print Report
    </button>
</div>

<!-- SUMMARY STATS -->
<div class="stats">
    <div class="stat-box"><h2><?= $total_approved ?></h2><p>Approved Volunteers</p></div>
    <div class="stat-box"><h2><?= $total_pending  ?></h2><p>Pending Applicants</p></div>
    <div class="stat-box"><h2><?= $total_events   ?></h2><p>Total Events</p></div>
    <div class="stat-box"><h2><?= $total_completed?></h2><p>Completed Attendance</p></div>
</div>

<!-- TABS — same structure as org report -->
<div class="report-tabs no-print">
    <button class="tab-btn active" onclick="showTab('volunteerTab', this)">Volunteer Summary</button>
    <button class="tab-btn"        onclick="showTab('eventTab',     this)">Event Analytics</button>
    <button class="tab-btn"        onclick="showTab('attendanceTab',this)">Attendance Analytics</button>
</div>

<!-- ══════════════════════════════════
     TAB 1: VOLUNTEER SUMMARY
══════════════════════════════════ -->
<div id="volunteerTab" class="report-section active">
    <div class="card report-card">

        <div class="report-section-header">
            <h3>Volunteer Performance Summary</h3>
            <p>Approved volunteer participation records and rendered service hours.</p>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Volunteer Name</th>
                    <th>Gender</th>
                    <th>Availability</th>
                    <th>Events Joined</th>
                    <th>Total Hours</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($volunteer_report && mysqli_num_rows($volunteer_report) > 0): ?>
                <?php $i = 1; while ($row = mysqli_fetch_assoc($volunteer_report)): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= e($row['full_name']) ?></td>
                    <td><?= e($row['gender']) ?></td>
                    <td>
                        <?php
                        $cs = strtolower($row['clock_status'] ?? 'available');
                        echo $cs == 'ongoing'
                            ? '<span class="badge badge-pending">Ongoing</span>'
                            : '<span class="badge badge-approved">Available</span>';
                        ?>
                    </td>
                    <td><?= $row['joined_events'] ?></td>
                    <td><?= $row['total_hours'] ? $row['total_hours'] . ' hrs' : '0 hr' ?></td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align:center;" class="text-muted">
                        No volunteer records found.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ══════════════════════════════════
     TAB 2: EVENT ANALYTICS
══════════════════════════════════ -->
<div id="eventTab" class="report-section">
    <div class="card report-card">

        <div class="report-section-header">
            <h3>Event Participation Analytics</h3>
            <p>Overall event manpower requirements, volunteer applications, and completions.</p>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Event Title</th>
                    <th>Organization</th>
                    <th>Date</th>
                    <th>Shift Schedule</th>
                    <th>Volunteers Needed</th>
                    <th>Applied</th>
                    <th>Accepted</th>
                    <th>Completed</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($event_report && mysqli_num_rows($event_report) > 0): ?>
                <?php $i = 1; while ($row = mysqli_fetch_assoc($event_report)): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= e($row['title']) ?></td>
                    <td><?= e($row['org_name']) ?></td>
                    <td><?= date('M d, Y', strtotime($row['event_date'])) ?></td>
                    <td>
                        <?= date('g:i A', strtotime($row['shift_start'])) ?> -
                        <?= date('g:i A', strtotime($row['shift_end'])) ?>
                    </td>
                    <td><?= $row['volunteers_needed'] ?></td>
                    <td><?= $row['applied_total'] ?></td>
                    <td><?= $row['accepted_total'] ?></td>
                    <td><?= $row['completed_total'] ?></td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="9" style="text-align:center;" class="text-muted">
                        No event records found.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ══════════════════════════════════
     TAB 3: ATTENDANCE ANALYTICS
══════════════════════════════════ -->
<div id="attendanceTab" class="report-section">
    <div class="card report-card">

        <div class="report-section-header">
            <h3>Attendance Completion Analytics</h3>
            <p>Accepted volunteer attendance completion and rendered service hours per event.</p>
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
            <?php if ($attendance_report && mysqli_num_rows($attendance_report) > 0): ?>
                <?php $i = 1; while ($row = mysqli_fetch_assoc($attendance_report)): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= e($row['full_name']) ?></td>
                    <td><?= e($row['gender']) ?></td>
                    <td><?= e($row['title']) ?></td>
                    <td><?= $row['hours_rendered'] ? $row['hours_rendered'] . ' hrs' : '0 hr' ?></td>
                    <td>
                        <?php
                        $st = strtolower(trim($row['attendance_status'] ?? ''));
                        if ($st == 'done') {
                            echo '<span class="badge badge-approved">Done</span>';
                        } elseif ($st == 'ongoing') {
                            echo '<span class="badge badge-pending">Ongoing</span>';
                        } elseif ($st == 'not started' || $st == '') {
                            echo '<span class="badge badge-vacant">Not Started</span>';
                        } else {
                            echo '<span class="badge badge-rejected">Incomplete</span>';
                        }
                        ?>
                    </td>
                    <td>
                        <?php
                        if ($st == 'done') {
                            echo '<span class="badge badge-approved">Qualified</span>';
                        } else {
                            echo '<span class="badge badge-pending">Not Qualified</span>';
                        }
                        ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" style="text-align:center;" class="text-muted">
                        No attendance records found.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- same showTab function as org report -->
<script>
function showTab(id, btn) {
    document.querySelectorAll('.report-section').forEach(function(el) {
        el.classList.remove('active');
    });
    document.querySelectorAll('.tab-btn').forEach(function(el) {
        el.classList.remove('active');
    });
    document.getElementById(id).classList.add('active');
    btn.classList.add('active');
}
</script>

<?php include("../includes/footer.php"); ?>