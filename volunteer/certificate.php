<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'volunteer') {
    header("Location: ../index.php");
    exit();
}
include("../config/db.php");

$vol_id = (int) $_SESSION['user_id'];
$app_id = (int) ($_GET['app_id'] ?? 0);

/* ===============================
   FETCH ONLY QUALIFIED CERTIFICATE
================================= */
$stmt = $conn->prepare("
    SELECT
        ea.clock_in,
        ea.clock_out,
        ea.attendance_status,
        e.title,
        e.event_date,
        e.shift_start,
        e.shift_end,
        e.location,
        o.org_name,
        u.full_name
    FROM event_applications ea
    JOIN events e ON ea.event_id = e.id
    JOIN organizations o ON e.org_id = o.id
    JOIN users u ON ea.volunteer_id = u.id
    WHERE ea.id = ?
    AND ea.volunteer_id = ?
    AND ea.status = 'accepted'
    AND ea.attendance_status = 'done'
");
$stmt->bind_param("ii",$app_id,$vol_id);
$stmt->execute();
$app = $stmt->get_result()->fetch_assoc();

/* ===============================
   BLOCK IF NOT QUALIFIED
================================= */
if(!$app){
    die("<div style='padding:50px;font-family:Segoe UI;text-align:center;color:#c62828'>
            <h2>Certificate Unavailable</h2>
            <p>You are only granted a certificate after successfully completing the full volunteer service hours.</p>
            <br>
            <a href='my_applications.php' style='background:#014BAA;color:#fff;padding:10px 20px;text-decoration:none;border-radius:4px;'>Back to My Applications</a>
        </div>");
}

/* ===============================
   COMPUTE DISPLAY DATA ONLY
================================= */
$hours       = round((strtotime($app['clock_out']) - strtotime($app['clock_in'])) / 3600,1);
$event_date  = date('F d, Y', strtotime($app['event_date']));
$issue_date  = date('jS \\d\\a\\y \\o\\f F, Y', strtotime($app['event_date']));

$vol_name    = htmlspecialchars($app['full_name']);
$event_title = htmlspecialchars($app['title']);
$org_name    = htmlspecialchars($app['org_name']);
$location    = htmlspecialchars($app['location']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Volunteer Certificate</title>

<style>

@page{
    size:11in 8.5in landscape;
    margin:0;
}

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    background:#e9edf3;
    font-family:'Segoe UI',sans-serif;
    display:flex;
    flex-direction:column;
    align-items:center;
    padding:25px;
}

/* ACTION BAR */
.action-bar{
    display:flex;
    gap:12px;
    margin-bottom:20px;
}
.btn{
    padding:10px 22px;
    text-decoration:none;
    border:none;
    cursor:pointer;
    border-radius:5px;
    font-size:13px;
    font-weight:600;
}
.btn-back{ background:#dcdcdc; color:#222; }
.btn-print{ background:#014BAA; color:#fff; }

/* CERTIFICATE PAPER */
.certificate{
    width:11in;
    height:8.5in;
    background:#fff;
    position:relative;
    box-shadow:0 8px 35px rgba(0,0,0,0.20);
    overflow:hidden;
}

/* FRAMES */
.frame1{
    position:absolute;
    top:15px; left:15px; right:15px; bottom:15px;
    border:4px solid #014BAA;
}
.frame2{
    position:absolute;
    top:25px; left:25px; right:25px; bottom:25px;
    border:1px solid #9eb8df;
}

/* CORNERS */
.corner{
    position:absolute;
    width:120px;
    height:120px;
    background:#014BAA;
    opacity:.06;
}
.tl{top:0;left:0;}
.tr{top:0;right:0;}
.bl{bottom:0;left:0;}
.br{bottom:0;right:0;}

/* WATERMARK */
.watermark{
    position:absolute;
    top:50%;
    left:50%;
    transform:translate(-50%,-50%);
    font-size:190px;
    color:rgba(1,75,170,0.04);
    font-weight:bold;
}

/* CONTENT */
.content{
    position:absolute;
    top:45px;
    left:60px;
    right:60px;
    bottom:45px;
    text-align:center;
    display:flex;
    flex-direction:column;
    justify-content:space-between;
}

.top-small{
    font-size:11px;
    letter-spacing:4px;
    text-transform:uppercase;
    color:#014BAA;
    font-weight:700;
}

.top-title{
    margin-top:12px;
    font-size:48px;
    font-family:Georgia, serif;
    color:#014BAA;
    letter-spacing:7px;
    text-transform:uppercase;
}

.top-sub{
    font-size:18px;
    letter-spacing:5px;
    text-transform:uppercase;
    color:#666;
    margin-top:3px;
}

.rule{
    width:78%;
    height:3px;
    background:#014BAA;
    margin:16px auto;
}

.presented{
    font-size:13px;
    text-transform:uppercase;
    letter-spacing:3px;
    color:#666;
    margin-bottom:10px;
}

.vol-name{
    font-size:46px;
    font-family:Georgia, serif;
    font-style:italic;
    font-weight:bold;
    color:#111;
    margin-bottom:6px;
}

.name-line{
    width:60%;
    margin:0 auto 18px;
    border-bottom:1px solid #014BAA;
}

.description{
    width:78%;
    margin:0 auto;
    font-size:14px;
    line-height:1.8;
    color:#333;
}

.event-highlight{
    display:block;
    font-size:17px;
    font-weight:bold;
    color:#014BAA;
    margin:10px 0;
}

.details{
    display:flex;
    justify-content:center;
    gap:50px;
    margin-top:18px;
}

.detail-box label{
    display:block;
    font-size:10px;
    color:#014BAA;
    font-weight:700;
    letter-spacing:2px;
    text-transform:uppercase;
    margin-bottom:4px;
}
.detail-box span{
    font-size:13px;
    color:#222;
}

.service-badge{
    margin-top:18px;
    display:inline-block;
    background:#014BAA;
    color:#fff;
    padding:6px 25px;
    font-size:11px;
    font-weight:700;
    letter-spacing:2px;
    text-transform:uppercase;
}

.footer{
    display:flex;
    justify-content:space-between;
    align-items:flex-end;
    margin-top:25px;
}

.sign{
    width:220px;
    text-align:center;
}
.sign-line{
    border-top:1px solid #014BAA;
    margin-bottom:6px;
}
.sign-name{
    font-size:12px;
    font-weight:700;
    color:#014BAA;
}
.sign-role{
    font-size:10px;
    color:#777;
}

.seal{
    text-align:center;
}
.seal-circle{
    width:75px;
    height:75px;
    border-radius:50%;
    border:2px solid #014BAA;
    display:flex;
    justify-content:center;
    align-items:center;
    margin:auto;
    font-size:28px;
    color:#014BAA;
}
.issue{
    font-size:10px;
    margin-top:5px;
    color:#888;
}

@media print{
    body{
        background:white;
        padding:0;
        margin:0;
    }
    .action-bar{
        display:none;
    }
    .certificate{
        box-shadow:none;
    }
}

</style>
</head>
<body>

<div class="action-bar">
    <a href="my_applications.php" class="btn btn-back">← Back</a>
    <button onclick="window.print()" class="btn btn-print">Print / Save PDF</button>
</div>

<div class="certificate">

    <div class="frame1"></div>
    <div class="frame2"></div>

    <div class="corner tl"></div>
    <div class="corner tr"></div>
    <div class="corner bl"></div>
    <div class="corner br"></div>

    <div class="watermark">★</div>

    <div class="content">

        <div>
            <div class="top-small">Community Volunteer Service Recognition Program</div>
            <div class="top-title">Certificate</div>
            <div class="top-sub">of Participation</div>
            <div class="rule"></div>
        </div>

        <div>
            <div class="presented">This Certificate is Proudly Presented To</div>

            <div class="vol-name"><?= $vol_name ?></div>
            <div class="name-line"></div>

            <div class="description">
                in recognition of the successful completion of volunteer service duty
                and active participation in the community outreach event
                <span class="event-highlight"><?= $event_title ?></span>
                conducted and organized by <strong><?= $org_name ?></strong>.
                The volunteer has demonstrated commitment, responsibility,
                and dedicated service toward community development.
            </div>

            <div class="details">
                <div class="detail-box">
                    <label>Event Date</label>
                    <span><?= $event_date ?></span>
                </div>

                <div class="detail-box">
                    <label>Location</label>
                    <span><?= $location ?></span>
                </div>

                <div class="detail-box">
                    <label>Hours Rendered</label>
                    <span><?= $hours ?> Hours</span>
                </div>
            </div>

            <div class="service-badge">✔ Volunteer Service Successfully Completed</div>
        </div>

        <div class="footer">

            <div class="sign">
                <div class="sign-line"></div>
                <div class="sign-name"><?= $org_name ?></div>
                <div class="sign-role">Event Organizer / Authorized Representative</div>
            </div>

            <div class="seal">
                <div class="seal-circle">🏅</div>
                <div class="issue">Certified this <?= $issue_date ?></div>
            </div>

            <div class="sign">
                <div class="sign-line"></div>
                <div class="sign-name">Volunteer Management Administrator</div>
                <div class="sign-role">System Certification Validation</div>
            </div>

        </div>

    </div>
</div>

</body>
</html>