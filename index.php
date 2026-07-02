<?php
session_start();
include("config/db.php");

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $role = $_POST["role"];

    if ($role == "admin" || $role == "volunteer") {

        $stmt = $conn->prepare("SELECT * FROM volunteer WHERE email = ? AND role = ?");
        $stmt->bind_param("ss", $email, $role);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user) {

            if (password_verify($password, $user["password"])) {

                if ($role == "volunteer" && $user["status"] != "approved") {
                    $error = "Your account is not approved yet. Please wait for admin approval.";
                } else {

                    $_SESSION["user_id"]   = $user["id"];
                    $_SESSION["user_name"] = $user["full_name"];
                    $_SESSION["role"]      = $user["role"];

                    if ($role == "admin") {
                        header("Location: admin/dashboard.php");
                    } else {
                        header("Location: volunteer/dashboard.php");
                    }
                    exit();
                }

            } else {
                $error = "Invalid email or password.";
            }

        } else {
            $error = "Invalid email or password.";
        }

    } elseif ($role == "organization") {

        $stmt = $conn->prepare("SELECT * FROM organizations WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $org = $result->fetch_assoc();

        if ($org) {

            if (password_verify($password, $org["password"])) {

                $_SESSION["org_id"]   = $org["id"];
                $_SESSION["org_name"] = $org["org_name"];
                $_SESSION["role"]     = "organization";

                header("Location: organization/dashboard.php");
                exit();

            } else {
                $error = "Invalid organization email or password.";
            }

        } else {
            $error = "Invalid organization email or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Volunteer Management System - Login</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="login-wrapper">
    <div class="login-box">

        <h2>VolunteerMS</h2>
        <p class="login-subtitle">Volunteer Management System Portal</p>

        <?php if($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>Login As</label>
                <select name="role" required>
                    <option value="volunteer">Volunteer</option>
                    <option value="organization">Organization</option>
                    <option value="admin">Admin</option>
                </select>
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" required placeholder="Enter your email">
            </div>

            <div class="form-group password-group">
                <label>Password</label>
                <input type="password" id="password" name="password" required placeholder="Enter your password">
                <span onclick="togglePassword()" id="toggleText" class="toggle-pass">Show</span>
            </div>

            <button class="btn btn-primary" style="width:100%;" type="submit">Login Account</button>

        </form>

        <div class="login-links">
            New volunteer applicant? <a href="apply.php">Apply here</a>
        </div>

    </div>
</div>

<script>
function togglePassword(){
    const pass = document.getElementById("password");
    const text = document.getElementById("toggleText");

    if(pass.type === "password"){
        pass.type = "text";
        text.textContent = "Hide";
    }else{
        pass.type = "password";
        text.textContent = "Show";
    }
}
</script>

</body>
</html>