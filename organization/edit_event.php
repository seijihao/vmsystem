<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'organization') {
    header("Location: ../index.php");
    exit();
}

include("../config/db.php");

$org_id = (int) $_SESSION['org_id'];
$page_title = "Edit Event";
$success = "";
$error = "";

/* ===============================
   VALIDATE EVENT ID
================================= */
if(!isset($_GET['id'])){
    die("Event not specified.");
}

$event_id = (int) $_GET['id'];

/* ===============================
   FETCH EVENT
================================= */
$stmt = $conn->prepare("SELECT * FROM events WHERE id=? AND org_id=?");
$stmt->bind_param("ii",$event_id,$org_id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();

if(!$event){
    die("Event not found.");
}

/* ===============================
   UPDATE EVENT
================================= */
if($_SERVER["REQUEST_METHOD"]=="POST"){

    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $location = trim($_POST['location']);
    $event_date = $_POST['event_date'];
    $shift_start = $_POST['shift_start'];
    $shift_end = $_POST['shift_end'];
    $volunteers_needed = (int)$_POST['volunteers_needed'];

    if(empty($title) || empty($description) || empty($location) || empty($event_date)){
        $error = "Please complete all required fields.";
    }else{

        $up = $conn->prepare("
            UPDATE events 
            SET title=?, description=?, location=?, event_date=?, shift_start=?, shift_end=?, volunteers_needed=?
            WHERE id=? AND org_id=?
        ");
        $up->bind_param("ssssssiii",
            $title,
            $description,
            $location,
            $event_date,
            $shift_start,
            $shift_end,
            $volunteers_needed,
            $event_id,
            $org_id
        );

        if($up->execute()){
            $success = "Event updated successfully.";

            $stmt = $conn->prepare("SELECT * FROM events WHERE id=? AND org_id=?");
            $stmt->bind_param("ii",$event_id,$org_id);
            $stmt->execute();
            $event = $stmt->get_result()->fetch_assoc();
        }else{
            $error = "Failed to update event.";
        }
    }
}

include("../includes/layout.php");
?>

<div class="page-top-back">
    <a href="my_events.php" class="btn btn-primary">← Back to My Events</a>
</div>

<div class="card">

    <div class="card-header">
        <h3>Edit Volunteer Event</h3>
        <p>Modify volunteer opportunity information, schedule, and manpower requirement.</p>
    </div>

    <?php if($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST">

        <div class="form-group">
            <label>Event Title *</label>
            <input type="text" name="title" required value="<?= htmlspecialchars($event['title']); ?>">
        </div>

        <div class="form-group">
            <label>Event Description *</label>
            <textarea name="description" rows="5" required><?= htmlspecialchars($event['description']); ?></textarea>
        </div>

        <div class="form-group">
            <label>Location *</label>
            <input type="text" name="location" required value="<?= htmlspecialchars($event['location']); ?>">
        </div>

        <div class="form-row">

            <div class="form-group">
                <label>Event Date *</label>
                <input type="date" name="event_date" required value="<?= $event['event_date']; ?>">
            </div>

            <div class="form-group">
                <label>Volunteers Needed *</label>
                <input type="number" name="volunteers_needed" min="1" required value="<?= $event['volunteers_needed']; ?>">
            </div>

        </div>

        <div class="form-row">

            <div class="form-group">
                <label>Shift Start *</label>
                <input type="time" name="shift_start" required value="<?= $event['shift_start']; ?>">
            </div>

            <div class="form-group">
                <label>Shift End *</label>
                <input type="time" name="shift_end" required value="<?= $event['shift_end']; ?>">
            </div>

        </div>

        <button type="submit" class="btn btn-success" style="margin-top:10px;">
            Update Event
        </button>

    </form>

</div>

<?php include("../includes/footer.php"); ?>