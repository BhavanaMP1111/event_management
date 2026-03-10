<?php
include 'db.php';

// Helper to format dates safely
function formatDateForDisplay($d) {
    if (empty($d) || $d === '0000-00-00') return 'N/A';
    $ts = strtotime($d);
    return $ts ? date('M d, Y', $ts) : htmlspecialchars($d);
}

// Today’s date
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- DataTables CSS (Bootstrap 5 integration) -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.5/css/dataTables.bootstrap5.min.css">

    <style>
        .card-header { letter-spacing: 0.3px; }
        td.description { max-width: 360px; white-space: pre-wrap; word-break: break-word; }
    </style>
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="card shadow-lg">
        <div class="card-header bg-primary text-white text-center">
            <h2 class="mb-0">Student Dashboard</h2>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table id="eventsTable" class="table table-striped table-bordered align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>Event Type</th>
                            <th>Event Name</th>
                            <th>Description</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Status</th>
                            <th>Resource Person</th>
                            <th>Resource Link</th>
                            <th>File</th>
                            <th>Photo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Fetch events ordered by start date (newest first)
                        $sql = "SELECT * FROM events ORDER BY event_start_date DESC, created_at DESC";
                        $result = $conn->query($sql);

                        if ($result) {
                            while ($row = $result->fetch_assoc()) {
                                // safely extract fields
                                $etype   = htmlspecialchars($row['event_type'] ?? '');
                                $ename   = htmlspecialchars($row['event_name'] ?? '');
                                $desc    = htmlspecialchars($row['event_description'] ?? '');
                                $start   = $row['event_start_date'] ?? '';
                                $end     = $row['event_end_date'] ?? '';
                                $rperson = htmlspecialchars($row['resource_person'] ?? '');
                                $rlink   = $row['resource_link'] ?? '';
                                $fpath   = $row['file_path'] ?? '';
                                $ppath   = $row['photo_path'] ?? '';

                                // Format for display
                                $startDisp = formatDateForDisplay($start);
                                $endDisp   = formatDateForDisplay($end);

                                // Status Badge
                                $badge = "<span class='badge bg-secondary'>Unknown</span>";
                                if (!empty($start) && !empty($end)) {
                                    if ($today >= $start && $today <= $end) {
                                        $badge = "<span class='badge bg-success'>Ongoing</span>";
                                    } elseif ($today < $start) {
                                        $badge = "<span class='badge bg-primary'>Upcoming</span>";
                                    } elseif ($today > $end) {
                                        $badge = "<span class='badge bg-danger'>Completed</span>";
                                    }
                                }

                                echo "<tr>";
                                echo "<td>{$etype}</td>";
                                echo "<td>{$ename}</td>";
                                echo "<td class='description'>{$desc}</td>";
                                echo "<td>{$startDisp}</td>";
                                echo "<td>{$endDisp}</td>";
                                echo "<td>{$badge}</td>";
                                echo "<td>{$rperson}</td>";

                                // Resource Link
                                echo "<td>";
                                if (!empty($rlink)) {
                                    $safeUrl = htmlspecialchars($rlink);
                                    echo "<a href='{$safeUrl}' target='_blank' rel='noopener noreferrer' class='btn btn-sm btn-primary'>View Link</a>";
                                } else {
                                    echo "<span class='badge bg-secondary'>No link</span>";
                                }
                                echo "</td>";

                                // File
                                echo "<td>";
                                if (!empty($fpath)) {
                                    $safeFile = htmlspecialchars($fpath);
                                    echo "<a href='{$safeFile}' target='_blank' rel='noopener noreferrer' class='btn btn-sm btn-info'>View File</a>";
                                } else {
                                    echo "<span class='badge bg-secondary'>No file</span>";
                                }
                                echo "</td>";

                                // Photo
                                echo "<td>";
                                if (!empty($ppath)) {
                                    $safePhoto = htmlspecialchars($ppath);
                                    echo "<a href='{$safePhoto}' target='_blank' rel='noopener noreferrer' class='btn btn-sm btn-success'>View Photo</a>";
                                } else {
                                    echo "<span class='badge bg-secondary'>No photo</span>";
                                }
                                echo "</td>";

                                echo "</tr>";
                            }
                        } else {
                            $err = htmlspecialchars($conn->error);
                            echo "<tr><td colspan='10' class='text-danger text-center'>DB Error: {$err}</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>

<script>
    $(document).ready(function() {
        $('#eventsTable').DataTable({
            pageLength: 5,
            lengthMenu: [5, 10, 25, 50],
            order: [[ 3, "desc" ]],
            columnDefs: [
                { orderable: false, targets: [2,5,7,8,9] }
            ]
        });
    });
</script>

</body>
</html>


