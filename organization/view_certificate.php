<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'organization') {
    header("Location: ../index.php");
    exit();
}

$page_title = "Volunteer Certificate";

include("../includes/layout.php");

if(!isset($_GET['file']) || !isset($_GET['vol_id'])){
    die("Certificate not found.");
}

$file = basename($_GET['file']);
$vol_id = (int) $_GET['vol_id'];

$file_path = "../uploads/certificates/" . $file;

if(!file_exists($file_path)){
    die("Certificate file missing.");
}

$ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
?>

<div class="page-top-back">
    <a href="view_profile.php?vol_id=<?= $vol_id; ?>" class="btn btn-primary btn-sm">
        <i class="fas fa-arrow-left"></i>← Back to Volunteer Profile
    </a>
</div>

<div class="card">

    <div class="card-header">
        <h3>Volunteer Uploaded Certificate</h3>
        <p>Supporting certificate submitted by volunteer applicant for qualification review.</p>
    </div>

    <div style="padding:20px; text-align:center;">

        <?php if(in_array($ext,['jpg','jpeg','png','gif','webp'])): ?>

            <img src="<?= $file_path; ?>"
                 style="max-width:100%; border-radius:12px; box-shadow:0 0 10px rgba(0,0,0,0.08);">

        <?php elseif($ext=='pdf'): ?>

            <iframe src="<?= $file_path; ?>"
                    width="100%"
                    height="700px"
                    style="border:1px solid #ddd; border-radius:10px;">
            </iframe>

        <?php else: ?>

            <p class="text-muted">Preview not supported for this file type.</p>
            <a href="<?= $file_path; ?>" target="_blank" class="btn btn-primary">
                Open File
            </a>

        <?php endif; ?>

    </div>

</div>

<?php include("../includes/footer.php"); ?>