<?php
include("config/db.php");

$success = "";
$error   = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $full_name   = trim($_POST["full_name"]);
    $date_of_birth = $_POST["date_of_birth"];
    $address     = trim($_POST["address"]);
    $email       = trim($_POST["email"]);
    $phone       = trim($_POST["phone"]);
    $gender      = $_POST["gender"];
    $education   = $_POST["educational_attainment"];
    $skills      = trim($_POST["skills"]);
    $history     = trim($_POST["volunteer_history"]);
    $plain_pass  = $_POST["password"];

    $password = password_hash($plain_pass, PASSWORD_DEFAULT);

    /* AGE VALIDATION */
    $age = date_diff(date_create($date_of_birth), date_create('today'))->y;
    if ($age < 15) {
        $error = "Applicant must be at least 15 years old.";
    }

    /* CERTIFICATE UPLOAD */
    $certificate = "";
    $upload_dir = "uploads/certificates/";
    $allowed_types = ["pdf", "jpg", "jpeg", "png"];
    $files_saved = [];

    if (!$error && !empty($_FILES["certificates"]["name"][0])) {

        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        foreach ($_FILES["certificates"]["tmp_name"] as $i => $tmp_name) {

            $file_name  = $_FILES["certificates"]["name"][$i];
            $file_size  = $_FILES["certificates"]["size"][$i];
            $file_error = $_FILES["certificates"]["error"][$i];

            if ($file_error === 0) {

                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                if (!in_array($file_ext, $allowed_types)) {
                    $error = "Only PDF, JPG, JPEG, PNG certificate files are allowed.";
                    break;
                }

                if ($file_size > 5 * 1024 * 1024) {
                    $error = "Each certificate file must not exceed 5MB.";
                    break;
                }

                $new_name = time() . "_" . $i . "_" . preg_replace('/\s+/', '_', basename($file_name));
                $upload_path = $upload_dir . $new_name;

                if (move_uploaded_file($tmp_name, $upload_path)) {
                    $files_saved[] = $new_name;
                }
            }
        }

        if (!empty($files_saved)) {
            $certificate = implode(",", $files_saved);
        }
    }

    /* EMAIL CHECK + INSERT */
    if (!$error) {

        $stmt = $conn->prepare("SELECT id FROM volunteer WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $check = $stmt->get_result();

        if ($check->num_rows > 0) {

            $error = "Email is already registered.";

        } else {

            $stmt = $conn->prepare("
                INSERT INTO volunteer
                (full_name, date_of_birth, address, email, phone, gender, educational_attainment, skills, volunteer_history, certificate, password, role, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'volunteer', 'pending')
            ");

            $stmt->bind_param(
                "sssssssssss",
                $full_name,
                $date_of_birth,
                $address,
                $email,
                $phone,
                $gender,
                $education,
                $skills,
                $history,
                $certificate,
                $password
            );

            if ($stmt->execute()) {
                $success = "Application submitted successfully. Please wait for admin approval.";
                $_POST = [];
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Volunteer Application</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="login-wrapper">

    <div class="apply-wrapper">

        <div class="card-header" style="text-align:center;">
            <h3>Volunteer Registration Form</h3>
            <p>Complete the application form below to become part of the volunteer management system.</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success; ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error; ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <div class="form-row">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="full_name" required value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Date of Birth *</label>
                    <input type="date" name="date_of_birth" required value="<?= htmlspecialchars($_POST['date_of_birth'] ?? '') ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Gender *</label>
                    <select name="gender" required>
                        <option value="">Select Gender</option>
                        <option <?= (($_POST['gender'] ?? '')=='Male')?'selected':''; ?>>Male</option>
                        <option <?= (($_POST['gender'] ?? '')=='Female')?'selected':''; ?>>Female</option>
                        <option <?= (($_POST['gender'] ?? '')=='Other')?'selected':''; ?>>Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Phone Number *</label>
                    <input type="number" name="phone" required value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Address *</label>
                <input type="text" name="address" required value="<?= htmlspecialchars($_POST['address'] ?? '') ?>">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>

                <div class="form-group" style="position:relative;">
                    <label>Password *</label>
                    <input type="password" id="password" name="password" required>
                    <span onclick="togglePassword()" id="togglePass"
                        style="position:absolute; right:12px; top:37px; cursor:pointer; font-size:12px; color:#014BAA;">
                        Show
                    </span>
                </div>
            </div>

            <div class="form-group">
                <label>Educational Attainment *</label>
                <select name="educational_attainment" required>
                    <option value="">Select Educational Attainment</option>
                    <option value="Elementary" <?= (($_POST['educational_attainment'] ?? '')=='Elementary')?'selected':''; ?>>Elementary</option>
                    <option value="High School" <?= (($_POST['educational_attainment'] ?? '')=='High School')?'selected':''; ?>>High School</option>
                    <option value="Senior High School" <?= (($_POST['educational_attainment'] ?? '')=='Senior High School')?'selected':''; ?>>Senior High School</option>
                    <option value="College Level" <?= (($_POST['educational_attainment'] ?? '')=='College Level')?'selected':''; ?>>College Level</option>
                    <option value="College Graduate" <?= (($_POST['educational_attainment'] ?? '')=='College Graduate')?'selected':''; ?>>College Graduate</option>
                    <option value="Vocational" <?= (($_POST['educational_attainment'] ?? '')=='Vocational')?'selected':''; ?>>Vocational</option>
                    <option value="Post Graduate" <?= (($_POST['educational_attainment'] ?? '')=='Post Graduate')?'selected':''; ?>>Post Graduate</option>
                </select>
            </div>

            <div class="form-group">
                <label>Skills / Specialization</label>
                <input type="text" name="skills" value="<?= htmlspecialchars($_POST['skills'] ?? '') ?>" placeholder="Example: First Aid, Teaching, Cooking, Documentation">
            </div>

            <div class="form-group">
                <label>Volunteer History / Experience</label>
                <textarea name="volunteer_history" rows="4"><?= htmlspecialchars($_POST['volunteer_history'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label>Certificates of Past Volunteer Work</label>
                <input type="file" name="certificates[]" multiple accept=".pdf,.jpg,.jpeg,.png">
                <small style="color:#777;">
                    Upload previous volunteer certificates if available (PDF/JPG/PNG, max 5MB each).
                </small>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%; margin-top:10px;">
                Submit Volunteer Application
            </button>

            <div style="text-align:center; margin-top:15px;">
                Already have an account? <a href="index.php">Back to Login</a>
            </div>

        </form>
    </div>
</div>

<script>
function togglePassword(){
    const pass = document.getElementById("password");
    const txt  = document.getElementById("togglePass");

    if(pass.type === "password"){
        pass.type = "text";
        txt.innerHTML = "Hide";
    }else{
        pass.type = "password";
        txt.innerHTML = "Show";
    }
}
</script>

</body>
</html>