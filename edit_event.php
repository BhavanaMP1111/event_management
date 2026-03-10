<?php
include 'db.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Invalid Request!");
}

$id = (int)$_GET['id'];
$result = $conn->query("SELECT * FROM events WHERE id = $id");

if ($result->num_rows == 0) {
    die("Event not found!");
}

$row = $result->fetch_assoc();

/* ---------------- Helper Functions ---------------- */

function ensure_dir($dir) {
    if (!is_dir($dir)) mkdir($dir, 0777, true);
}

function handle_upload($field, $subdir, $allowed_exts, $old_path) {
    if (empty($_FILES[$field]['name'])) {
        return $old_path; 
    }

    $base = __DIR__ . "/uploads/$subdir/";
    ensure_dir($base);

    $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed_exts)) return $old_path;

    $safeName = time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
    $targetFs  = $base . $safeName;
    $targetWeb = "uploads/$subdir/" . $safeName;

    if (move_uploaded_file($_FILES[$field]['tmp_name'], $targetFs)) {
        return $targetWeb;
    }
    return $old_path;
}

/* ---------------- Update Logic ---------------- */

if (isset($_POST['update'])) {

    $event_type        = $_POST['event_type'];
    $event_name        = $_POST['event_name'];
    $event_description = $_POST['event_description'];
    $event_start_date  = $_POST['event_start_date'];
    $event_end_date    = $_POST['event_end_date'];
    $resource_person   = $_POST['resource_person'];
    $sem               = $_POST['sem'];
    $remuneration      = floatval($_POST['remuneration']);

    // Uploads
    $file_path  = handle_upload('file',  'files',  ['pdf','doc','docx','ppt','pptx','xls','xlsx','txt','zip','jpg','jpeg','png'], $row['file_path']);
    $photo_path = handle_upload('photo', 'photos', ['jpg','jpeg','png','pdf'], $row['photo_path']);

    // Fully correct SQL update query
    $sql = "UPDATE events SET 
                event_type=?, 
                event_name=?, 
                event_description=?, 
                event_start_date=?,
                event_end_date=?,
                resource_person=?, 
                sem=?, 
                remuneration=?, 
                file_path=?, 
                photo_path=?
            WHERE id=?";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("SQL ERROR: " . $conn->error);
    }

    /* 
        s = string
        i = integer
        d = double

        event_type (s)
        event_name (s)
        event_description (s)
        event_start_date (s)
        event_end_date (s)
        resource_person (s)
        sem (s)
        remuneration (d)
        file_path (s)
        photo_path (s)
        id (i)
    */

    $stmt->bind_param(
        "ssssssssssi",
        $event_type,
        $event_name,
        $event_description,
        $event_start_date,
        $event_end_date,
        $resource_person,
        $sem,
        $remuneration,
        $file_path,
        $photo_path,
        $id
    );

    if ($stmt->execute()) {
        echo "<script>
                alert('Event Updated Successfully!');
                window.location.href='admin_dashboard.php';
              </script>";
        exit;
    } else {
        echo "<div class='alert alert-danger'>Update Failed: " . $stmt->error . "</div>";
    }

    $stmt->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Event</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'>
</head>
<body class="bg-light p-3">

<div class="container mt-4">
    <div class="card p-4 shadow">
        <h3 class="text-center mb-4">✏️ Edit Event</h3>

        <form method="POST" enctype="multipart/form-data">

            <!-- Event Type -->
            <label class="form-label">Event Type</label>
            <select name="event_type" class="form-select mb-3" required>
                <option value="">-- Select Event Type --</option>
                <?php
                $types = $conn->query("SELECT * FROM event_types ORDER BY type_name ASC");
                while ($t = $types->fetch_assoc()) {
                    $sel = ($t['type_name'] == $row['event_type']) ? "selected" : "";
                    echo "<option value='{$t['type_name']}' $sel>{$t['type_name']}</option>";
                }
                ?>
            </select>

            <!-- Event Name -->
            <label class="form-label">Event Name</label>
            <input type="text" name="event_name" class="form-control mb-3"
                value="<?php echo htmlspecialchars($row['event_name']); ?>" required>

            <!-- Description -->
            <label class="form-label">Event Description</label>
            <textarea name="event_description" class="form-control mb-3" rows="4"><?php echo htmlspecialchars($row['event_description']); ?></textarea>

            <!-- Dates -->
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="event_start_date" class="form-control"
                        value="<?php echo $row['event_start_date']; ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">End Date</label>
                    <input type="date" name="event_end_date" class="form-control"
                        value="<?php echo $row['event_end_date']; ?>" required>
                </div>
            </div>

            <!-- Resource -->
            <label class="form-label">Resource Person</label>
            <input type="text" name="resource_person" class="form-control mb-3"
                value="<?php echo htmlspecialchars($row['resource_person']); ?>">

            <!-- Semester -->
            <label class="form-label">Semester</label>
            <select name="sem" class="form-select mb-3">
                <?php
                $sems = ["Semester 1","Semester 2","Semester 3","Semester 4","Semester 5","Semester 6","Semester 7","Semester 8","All Semesters"];
                foreach ($sems as $s) {
                    $sel = ($row['sem'] == $s) ? "selected" : "";
                    echo "<option $sel>$s</option>";
                }
                ?>
            </select>

            <!-- Remuneration -->
            <label class="form-label">Remuneration (₹)</label>
            <input type="number" step="0.01" name="remuneration" class="form-control mb-3"
                value="<?php echo $row['remuneration']; ?>">

            <!-- Files -->
            <label class="form-label">Upload File</label>
            <input type="file" name="file" class="form-control mb-1">
            <?php if ($row['file_path']) { ?>
                <a href="<?php echo $row['file_path']; ?>" target="_blank">View Current File</a>
            <?php } ?>
            <br><br>

            <label class="form-label">Upload Photo</label>
            <input type="file" name="photo" class="form-control mb-1">
            <?php if ($row['photo_path']) { ?>
                <a href="<?php echo $row['photo_path']; ?>" target="_blank">View Current Photo</a>
            <?php } ?>

            <br><br>
            <button type="submit" name="update" class="btn btn-primary w-100">Update Event</button>
        </form>
    </div>
</div>

</body>
</html>
