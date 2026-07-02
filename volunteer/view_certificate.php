<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'volunteer') {
    header("Location: ../index.php");
    exit();
}

$page_title = "View Certificate";
$file = isset($_GET['file']) ? basename($_GET['file']) : '';

$allowed_path = "../uploads/certificates/" . $file;

if (!$file || !file_exists($allowed_path)) {
    die("Certificate file not found.");
}

$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

include("../includes/layout.php");
?>

<div class="page-top-back">
    <a href="profile.php" class="btn btn-primary">← Back to My Profile</a>
</div>

<div class="card">
    <div class="card-header">
        <h3>Volunteer Uploaded Certificate</h3>
        <p>Preview of your uploaded volunteer supporting document.</p>
    </div>

    <?php if($ext == 'pdf'): ?>

        <iframe 
            src="../uploads/certificates/<?= urlencode($file); ?>" 
            width="100%" 
            height="700px"
            style="border:1px solid #dcdfe6; border-radius:8px;">
        </iframe>

    <?php elseif(in_array($ext, ['jpg','jpeg','png'])): ?>

        <div style="text-align:center;">
            <img src="../uploads/certificates/<?= urlencode($file); ?>" 
                 style="max-width:100%; border:1px solid #dcdfe6; border-radius:8px;">
        </div>

    <?php else: ?>

        <div class="alert alert-danger">Unsupported file type.</div>

    <?php endif; ?>
</div>

<?php include("../includes/footer.php"); ?>