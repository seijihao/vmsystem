<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'organization') {
    header("Location: ../index.php");
    exit();
}

include("../config/db.php");

$org_id      = (int) $_SESSION['org_id'];
$page_title  = "Post Event";
$message     = "";
$error       = "";

/* ===============================
   HANDLE FORM SUBMISSION
=================================*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title             = trim($_POST['title']);
    $description       = trim($_POST['description']);
    $location          = trim($_POST['location']);
    $event_date        = $_POST['event_date'];
    $shift_start       = $_POST['shift_start'];
    $shift_end         = $_POST['shift_end'];
    $volunteers_needed = (int) $_POST['volunteers_needed'];

    // Basic Validation
    if (
        empty($title) ||
        empty($location) ||
        empty($event_date) ||
        empty($shift_start) ||
        empty($shift_end) ||
        $volunteers_needed <= 0
    ) {
        $error = "Please complete all required fields correctly.";
    }
    elseif ($shift_end <= $shift_start) {
        $error = "Shift end time must be later than shift start time.";
    }
    else {

        $stmt = $conn->prepare("
            INSERT INTO events (
                org_id,
                title,
                description,
                location,
                event_date,
                shift_start,
                shift_end,
                volunteers_needed
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "issssssi",
            $org_id,
            $title,
            $description,
            $location,
            $event_date,
            $shift_start,
            $shift_end,
            $volunteers_needed
        );

        if ($stmt->execute()) {
            $message = "Event posted successfully.";
            $_POST = array(); // clear form after submit
        } else {
            $error = "Unable to post event. Please try again.";
        }
    }
}

/* ===============================
   LOAD MAIN LAYOUT
=================================*/
include("../includes/layout.php");
?>

<!-- ===============================
     ALERT MESSAGES
================================= -->
<?php if (!empty($message)): ?>
    <div class="alert alert-success">
        <?= htmlspecialchars($message); ?>
        <a href="events.php">View Posted Events</a>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($error); ?>
    </div>
<?php endif; ?>


<!-- ===============================
     POST EVENT FORM
================================= -->
<div class="card">

    <!-- ================= HEADER ================= -->
    <div class="card-header event-header">

        <div class="header-text">
            <h3>Post a New Volunteer Event</h3>
            <p>Fill in the event information below to invite volunteers.</p>
        </div>

    </div>

    <form method="POST" class="event-form">

        <!-- EVENT TITLE -->
        <div class="form-group">
            <label>Event Title *</label>
            <input type="text" name="title"
                   value="<?= htmlspecialchars($_POST['title'] ?? '') ?>"
                   placeholder="Enter event title" required>
        </div>

        <!-- DESCRIPTION -->
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" rows="4"
                placeholder="Describe the event, volunteer responsibilities, and objectives..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
        </div>

        <!-- LOCATION -->
        <div class="form-group">
            <label>Location *</label>
            <input type="text" name="location"
                   value="<?= htmlspecialchars($_POST['location'] ?? '') ?>"
                   placeholder="Enter venue or address" required>
        </div>

        <!-- DATE AND VOLUNTEERS -->
        <div class="form-row">
            <div class="form-group">
                <label>Event Date *</label>
                <input type="date" name="event_date"
                       value="<?= htmlspecialchars($_POST['event_date'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label>Volunteers Needed *</label>
                <input type="number" name="volunteers_needed" min="1"
                       value="<?= htmlspecialchars($_POST['volunteers_needed'] ?? '5') ?>" required>
                <small>Specify the number of volunteers to accept.</small>
            </div>
        </div>

        <!-- SHIFT HOURS -->
        <div class="form-row">
            <div class="form-group">
                <label>Shift Start *</label>
                <input type="time" name="shift_start"
                       value="<?= htmlspecialchars($_POST['shift_start'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label>Shift End *</label>
                <input type="time" name="shift_end"
                       value="<?= htmlspecialchars($_POST['shift_end'] ?? '') ?>" required>
            </div>
        </div>

        <!-- BUTTON -->
        <div class="apply-actions">
            <button type="submit" class="btn btn-primary">Post Event</button>
        </div>

    </form>
</div>

<?php include("../includes/footer.php"); ?>