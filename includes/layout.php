<?php
if (!isset($_SESSION)) {
    session_start();
}

date_default_timezone_set('Asia/Manila');

$current = basename($_SERVER['PHP_SELF']);

function getInitials($name){
    $parts = explode(' ', trim($name));
    $initials = strtoupper(substr($parts[0],0,1));

    if(isset($parts[1])){
        $initials .= strtoupper(substr($parts[1],0,1));
    }

    return $initials;
}

$role = $_SESSION['role'] ?? '';

if($role == 'organization'){
    $display_name = $_SESSION['org_name'] ?? 'Organization';
}
elseif($role == 'volunteer'){
    $display_name = $_SESSION['user_name'] ?? 'Volunteer';
}
elseif($role == 'admin'){
    $display_name = $_SESSION['user_name'] ?? 'Administrator';
}
else{
    $display_name = 'User';
}

$initials = getInitials($display_name);

$menus = [

    'admin' => [
        ['link'=>'../admin/dashboard.php','label'=>'Dashboard','file'=>'dashboard.php'],
        ['link'=>'../admin/applicants.php','label'=>'Applicants','file'=>'applicants.php'],
        ['link'=>'../admin/volunteers.php','label'=>'Volunteers','file'=>'volunteers.php'],
        ['link'=>'../admin/organizations.php','label'=>'Organizations','file'=>'organizations.php'],
        ['link'=>'../admin/events.php','label'=>'Events','file'=>'events.php'],
        ['link'=>'../admin/attendance.php','label'=>'Attendance','file'=>'attendance.php'],
        ['link'=>'../admin/reports.php','label'=>'Reports','file'=>'reports.php']
    ],

    'organization' => [
        ['link'=>'../organization/dashboard.php','label'=>'Dashboard','file'=>'dashboard.php'],
        ['link'=>'../organization/post_event.php','label'=>'Post Event','file'=>'post_event.php'],
        ['link'=>'../organization/my_events.php','label'=>'My Events','file'=>'my_events.php'],
        ['link'=>'../organization/applications.php','label'=>'Applications','file'=>'applications.php'],
        ['link'=>'../organization/reports.php','label'=>'Reports','file'=>'reports.php']
    ],

    'volunteer' => [
        ['link'=>'../volunteer/dashboard.php','label'=>'Dashboard','file'=>'dashboard.php'],
        ['link'=>'../volunteer/events.php','label'=>'Browse Events','file'=>'events.php'],
        ['link'=>'../volunteer/my_applications.php','label'=>'My Applications','file'=>'my_applications.php'],
        ['link'=>'../volunteer/profile.php','label'=>'My Profile','file'=>'profile.php']
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($page_title ?? 'Dashboard'); ?> | VMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="layout">

    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h2>VMS</h2>
            <button id="toggleBtn">☰</button>
        </div>

        <ul class="sidebar-menu">
            <?php if(isset($menus[$role])): ?>
                <?php foreach($menus[$role] as $item): ?>
                    <li>
                        <a href="<?= $item['link']; ?>"
                           class="<?= ($current == $item['file']) ? 'active' : ''; ?>">
                            <?= $item['label']; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            <?php endif; ?>

            <li class="logout-item">
                <a href="../logout.php">Logout</a>
            </li>
        </ul>
    </div>

    <div class="main">
        <div class="topbar">
            <h3><?= htmlspecialchars($page_title ?? 'Dashboard'); ?></h3>

            <div class="topbar-user">
                <div class="topbar-avatar"><?= $initials; ?></div>
                <div>
                    <div class="topbar-name"><?= htmlspecialchars($display_name); ?></div>
                    <div class="role-badge"><?= ucfirst($role); ?></div>
                </div>
            </div>
        </div>

        <div class="container">