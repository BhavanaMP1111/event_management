<?php include 'db.php'; ?>

<?php
// ---------- Helpers ----------
function ensure_dir($dir) {
    if (!is_dir($dir)) mkdir($dir, 0777, true);
}

function handle_upload($field, $subdir, $allowed_exts) {
    if (empty($_FILES[$field]['name'])) return "";
    $base = __DIR__ . "/uploads/$subdir/";
    ensure_dir($base);

    $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_exts)) return ""; 

    $safeName = time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
    $targetFs = $base . $safeName;
    $targetWeb = "uploads/$subdir/" . $safeName;

    if (move_uploaded_file($_FILES[$field]['tmp_name'], $targetFs)) {
        return $targetWeb;
    }
    return "";
}

// ---------- Handle submit ----------
$msg = "";
if (isset($_POST['submit'])) {
    $event_type        = $_POST['event_type'] ?? "";
    $sem               = $_POST['sem'] ?? "";
    $event_name        = $_POST['event_name'] ?? "";
    $event_description = $_POST['event_description'] ?? "";
    $event_start_date  = $_POST['event_start_date'] ?? "";
    $event_end_date    = $_POST['event_end_date'] ?? "";
    $resource_person   = $_POST['resource_person'] ?? "";
    $remuneration      = $_POST['remuneration'] ?? 0;

    $file_path  = handle_upload('file',  'files',  ['pdf','doc','docx','ppt','pptx','xls','xlsx','txt','zip','jpg','jpeg','png']);
    $photo_path = handle_upload('photo', 'photos', ['jpg','jpeg','png','pdf','zip']);

    $sql = "INSERT INTO events
              (event_type, sem, event_name, event_description, event_start_date, event_end_date, resource_person, file_path, photo_path, remuneration)
            VALUES (?,?,?,?,?,?,?,?,?,?)";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param(
            "sssssssssd",
            $event_type, $sem, $event_name, $event_description, $event_start_date, $event_end_date,
            $resource_person, $file_path, $photo_path, $remuneration
        );
        if ($stmt->execute()) {
            $msg = "<div class='alert alert-success text-center'>Event added successfully!</div>";
            
            // After successful event insertion, add resource person to resource_info if provided
            if (!empty($resource_person)) {
                // Check if resource person already exists
                $check_resource = $conn->prepare("SELECT id FROM resource_info WHERE name = ?");
                $check_resource->bind_param("s", $resource_person);
                $check_resource->execute();
                $check_resource->store_result();
                
                if ($check_resource->num_rows == 0) {
                    // Insert new resource person
                    $insert_resource = $conn->prepare("INSERT INTO resource_info (name, payment) VALUES (?, ?)");
                    $insert_resource->bind_param("sd", $resource_person, $remuneration);
                    $insert_resource->execute();
                    $insert_resource->close();
                }
                $check_resource->close();
            }
        } else {
            $msg = "<div class='alert alert-danger text-center'>Error saving event: ".$stmt->error."</div>";
        }
        $stmt->close();
    }
}

// Handle Excel Export
if (isset($_POST['export_excel'])) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="events_export_' . date('Y-m-d') . '.xls"');
    
    $result = $conn->query("SELECT * FROM events ORDER BY created_at DESC");
    
    echo "Event Type\tSemester\tEvent Name\tDescription\tStart Date\tEnd Date\tResource Person\tRemuneration\tFile Path\tPhoto Path\tCreated At\n";
    
    while ($row = $result->fetch_assoc()) {
        $event_type = str_replace("\t", " ", $row['event_type'] ?? "");
        $sem = str_replace("\t", " ", $row['sem'] ?? "");
        $event_name = str_replace("\t", " ", $row['event_name'] ?? "");
        $event_description = str_replace(["\t", "\n", "\r"], " ", $row['event_description'] ?? "");
        $event_start_date = $row['event_start_date'] ?? "";
        $event_end_date = $row['event_end_date'] ?? "";
        $resource_person = str_replace("\t", " ", $row['resource_person'] ?? "");
        $remuneration = $row['remuneration'] ?? 0;
        $file_path = $row['file_path'] ?? "";
        $photo_path = $row['photo_path'] ?? "";
        $created_at = $row['created_at'] ?? "";
        
        echo "$event_type\t$sem\t$event_name\t$event_description\t$event_start_date\t$event_end_date\t$resource_person\t$remuneration\t$file_path\t$photo_path\t$created_at\n";
    }
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

    <!-- DataTables CSS -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.5/css/jquery.dataTables.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">
    <!-- Buttons extension for Excel -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <!-- DataTables Buttons -->
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        :root {
            --sidebar-width: 250px;
            --mobile-breakpoint: 768px;
        }
        
        body { 
            display: flex; 
            flex-direction: column;
            min-height: 100vh;
        }
        
        .sidebar {
            width: var(--sidebar-width);
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            background: #343a40;
            padding-top: 20px;
            z-index: 1000;
            transition: transform 0.3s ease;
            overflow-y: auto;
        }
        
        .sidebar a {
            color: white;
            padding: 12px 20px;
            text-decoration: none;
            display: block;
            border-bottom: 1px solid #495057;
            transition: background 0.3s;
        }
        
        .sidebar a:hover { 
            background: #495057; 
            color: white;
        }
        
        .sidebar a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .content {
            margin-left: var(--sidebar-width);
            padding: 20px;
            width: calc(100% - var(--sidebar-width));
            transition: margin-left 0.3s ease;
        }
        
        .section { 
            display: none; 
            animation: fadeIn 0.5s ease;
        }
        
        .section.active { 
            display: block; 
        }
        
        .mobile-header {
            display: none;
            background: #343a40;
            color: white;
            padding: 15px 20px;
            position: sticky;
            top: 0;
            z-index: 999;
        }
        
        .mobile-menu-btn {
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
        }
        
        .table-icons a { 
            margin: 2px;
            padding: 5px 8px;
        }
        
        .export-btn { 
            margin-bottom: 15px; 
        }
        
        .card {
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .form-label {
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        /* Mobile Styles */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
            }
            
            .sidebar.mobile-open {
                transform: translateX(0);
            }
            
            .content {
                margin-left: 0;
                width: 100%;
                padding: 15px;
            }
            
            .mobile-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            
            .table-responsive {
                font-size: 14px;
            }
            
            .btn {
                padding: 8px 12px;
                font-size: 14px;
            }
            
            .form-control, .form-select {
                font-size: 16px; /* Prevents zoom on iOS */
            }
            
            .card {
                margin: 10px 0;
            }
            
            .dataTables_wrapper .dt-buttons {
                text-align: center;
                margin-bottom: 10px;
            }
            
            .dataTables_wrapper .dt-buttons .btn {
                margin: 2px;
                padding: 6px 10px;
                font-size: 12px;
            }
            
            /* Mobile-specific table styling */
            .mobile-table-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .mobile-table {
                min-width: 600px; /* Minimum width for the table */
            }
            
            .mobile-table th,
            .mobile-table td {
                white-space: nowrap;
                padding: 8px 4px;
            }
            
            .mobile-table .btn-sm {
                padding: 4px 6px;
                font-size: 12px;
            }
            
            /* Hide less important columns on mobile */
            .mobile-table .mobile-hidden {
                display: none;
            }
            
            /* Mobile card view for events */
            .mobile-event-card {
                border: 1px solid #ddd;
                border-radius: 8px;
                padding: 12px;
                margin-bottom: 12px;
                background: white;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            
            .mobile-event-card .event-field {
                margin-bottom: 8px;
                display: flex;
                justify-content: space-between;
            }
            
            .mobile-event-card .event-label {
                font-weight: 600;
                color: #555;
            }
            
            .mobile-event-card .event-value {
                text-align: right;
                max-width: 60%;
                word-break: break-word;
            }
            
            .mobile-event-card .event-actions {
                display: flex;
                justify-content: center;
                gap: 8px;
                margin-top: 10px;
                border-top: 1px solid #eee;
                padding-top: 10px;
            }
        }
        
        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* DataTables mobile optimization */
        .dt-button {
            margin: 2px;
        }
        
        /* Ensure table is readable on mobile */
        @media (max-width: 480px) {
            .table th, .table td {
                padding: 8px 4px;
            }
            
            .btn-sm {
                padding: 4px 6px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body class="bg-light">

<!-- Mobile Header -->
<div class="mobile-header">
    <button class="mobile-menu-btn" onclick="toggleMobileMenu()">
        <i class="bi bi-list"></i>
    </button>
    <h5 class="mb-0">Admin Dashboard</h5>
    <div style="width: 24px;"></div> <!-- Spacer for balance -->
</div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <h4 class="text-white text-center mb-4">📌 Menu</h4>
    <a href="#" onclick="showSection('dashboard'); closeMobileMenu();">
        <i class="bi bi-speedometer2"></i> Dashboard
    </a>
    <a href="#" onclick="showSection('addEvent'); closeMobileMenu();">
        <i class="bi bi-plus-circle"></i> Add Event
    </a>
    <a href="#" onclick="showSection('allEvents'); closeMobileMenu();">
        <i class="bi bi-calendar-event"></i> All Events
    </a>
    <a href="resource_info.php" onclick="closeMobileMenu();">
        <i class="bi bi-people"></i> Resource Information
    </a>
    <a href="calendar.php" onclick="closeMobileMenu();">
        <i class="bi bi-calendar-date"></i> Calendar
    </a>
    <a href="settings.php" onclick="closeMobileMenu();">
        <i class="bi bi-gear"></i> Settings
    </a>
    <a href="#" onclick="closeMobileMenu();">
        <i class="bi bi-box-arrow-right"></i> Logout
    </a>
</div>

<div class="content">
    <div class="container-fluid mt-4">

        <!-- Dashboard -->
        <div id="dashboard" class="section active">
            <h2 class="text-center mb-4">🎓 Welcome to Admin Coordinator Dashboard</h2>
            <p class="text-center">Use the menu on the left to navigate.</p>
        </div>

        <!-- Add Event -->
        <div id="addEvent" class="section">
            <h2 class="text-center mb-4">Add New Event</h2>
            <?= $msg ?>
            <div class="card shadow-lg p-3 p-md-4 mb-4">
                <form method="POST" enctype="multipart/form-data">

                    <!-- Row 1: Event Type + Semester -->
                    <div class="row mb-3">
                        <div class="col-md-6 col-12 mb-3">
                            <label class="form-label">Event Type:</label>
                            <select name="event_type" class="form-select" required>
                                <option value="">--Select Event Type--</option>
                                <?php
                                $result = $conn->query("SELECT id, type_name FROM event_types ORDER BY type_name ASC");
                                while ($row = $result->fetch_assoc()) {
                                    $t = htmlspecialchars($row['type_name']);
                                    echo "<option value='{$t}'>{$t}</option>";
                                }
                                ?>
                            </select>
                            <small class="text-muted">
                                <a href="settings.php">Manage event types in Settings</a>
                            </small>
                        </div>
                        <div class="col-md-6 col-12 mb-3">
                            <label class="form-label">Semester:</label>
                            <select name="sem" class="form-select" required>
                                <option value="">--Select Semester--</option>
                                <option value="Semester 1">Semester 1</option>
                                <option value="Semester 2">Semester 2</option>
                                <option value="Semester 3">Semester 3</option>
                                <option value="Semester 4">Semester 4</option>
                                <option value="Semester 5">Semester 5</option>
                                <option value="Semester 6">Semester 6</option>
                                <option value="Semester 7">Semester 7</option>
                                <option value="Semester 8">Semester 8</option>
                                <option value="All Semesters">All Semesters</option>
                            </select>
                        </div>
                    </div>

                    <!-- Row 2: Event Name -->
                    <div class="row mb-3">
                        <div class="col-12">
                            <label class="form-label">Event Name:</label>
                            <input type="text" name="event_name" class="form-control" required>
                        </div>
                    </div>

                    <!-- Row 3: Event Description -->
                    <div class="row mb-3">
                        <div class="col-12">
                            <label class="form-label">Event Description:</label>
                            <textarea name="event_description" class="form-control" rows="4"></textarea>
                        </div>
                    </div>

                    <!-- Row 4: Event Start Date + Event End Date -->
                    <div class="row mb-3">
                        <div class="col-md-6 col-12 mb-3">
                            <label class="form-label">Event Start Date:</label>
                            <input type="date" name="event_start_date" class="form-control" required>
                        </div>
                        <div class="col-md-6 col-12 mb-3">
                            <label class="form-label">Event End Date:</label>
                            <input type="date" name="event_end_date" class="form-control" required>
                        </div>
                    </div>

                    <!-- Row 5: Resource Person + Remuneration -->
                    <div class="row mb-3">
                        <div class="col-md-6 col-12 mb-3">
                            <label class="form-label">Resource Person:</label>
                            <input type="text" name="resource_person" class="form-control">
                        </div>
                        <div class="col-md-6 col-12 mb-3">
                            <label class="form-label">Remuneration (₹):</label>
                            <input type="number" name="remuneration" class="form-control" step="0.01" min="0" value="0">
                        </div>
                    </div>

                    <!-- Row 6: File Upload + Photo Upload -->
                    <div class="row mb-4">
                        <div class="col-md-6 col-12 mb-3">
                            <label class="form-label">Upload File:</label>
                            <input type="file" name="file" class="form-control">
                        </div>
                        <div class="col-md-6 col-12 mb-3">
                            <label class="form-label">Upload Photo:</label>
                            <input type="file" name="photo" class="form-control" accept=".jpg,.jpeg,.png,.pdf,.zip">
                        </div>
                    </div>

                    <button type="submit" name="submit" class="btn btn-primary w-100 py-2">
                        <i class="bi bi-plus-circle"></i> Add Event
                    </button>
                </form>
            </div>
        </div>

        <!-- All Events -->
        <div id="allEvents" class="section">
            <h2 class="text-center mb-4">All Events</h2>
            
            <!-- Excel Export Button -->
            <div class="text-end export-btn">
                <form method="POST" style="display: inline;">
                    <button type="submit" name="export_excel" class="btn btn-success">
                        <i class="bi bi-file-earmark-excel"></i> Export to Excel
                    </button>
                </form>
            </div>

            <div class="card shadow-lg p-3">
                <!-- Desktop Table View -->
                <div class="d-none d-md-block">
                    <div class="table-responsive">
                        <table id="eventsTable" class="table table-bordered table-striped align-middle text-center display nowrap" style="width:100%">
                            <thead class="table-dark">
                            <tr>
                                <th>Type</th>
                                <th>Semester</th>
                                <th>Name</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Resource Person</th>
                                <th>Remuneration</th>
                                <th>File</th>
                                <th>Photo</th>
                                <th>Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php
                            $result = $conn->query("SELECT * FROM events ORDER BY created_at DESC");
                            while ($row = $result->fetch_assoc()) {
                                $etype  = htmlspecialchars($row['event_type'] ?? "");
                                $sem    = htmlspecialchars($row['sem'] ?? "");
                                $ename  = htmlspecialchars($row['event_name'] ?? "");
                                $start  = htmlspecialchars($row['event_start_date'] ?? "");
                                $end    = htmlspecialchars($row['event_end_date'] ?? "");
                                $rperson = htmlspecialchars($row['resource_person'] ?? "");
                                $remuneration = $row['remuneration'] ?? 0;
                                $fpath  = $row['file_path'] ?? "";
                                $ppath  = $row['photo_path'] ?? "";
                                $id     = (int)$row['id'];

                                echo "<tr>";
                                echo "<td>{$etype}</td>";
                                echo "<td>{$sem}</td>";
                                echo "<td>{$ename}</td>";
                                echo "<td>{$start}</td>";
                                echo "<td>{$end}</td>";
                                echo "<td>{$rperson}</td>";
                                echo "<td>₹" . number_format($remuneration, 2) . "</td>";

                                echo "<td class='table-icons'>";
                                if ($fpath) echo "<a href='".htmlspecialchars($fpath)."' target='_blank' class='btn btn-sm btn-primary'><i class='bi bi-file-earmark'></i></a>";
                                else echo "<span class='badge bg-secondary'>No file</span>";
                                echo "</td>";

                                echo "<td class='table-icons'>";
                                if ($ppath) echo "<a href='".htmlspecialchars($ppath)."' target='_blank' class='btn btn-sm btn-success'><i class='bi bi-image'></i></a>";
                                else echo "<span class='badge bg-secondary'>No photo</span>";
                                echo "</td>";

                                echo "<td class='table-icons'>
                                    <a href='edit_event.php?id={$id}' class='btn btn-sm btn-warning'><i class='bi bi-pencil'></i></a>
                                    <a href='delete_event.php?id={$id}' class='btn btn-sm btn-danger' onclick='return confirm(\"Are you sure you want to delete this event?\")'><i class='bi bi-trash'></i></a>
                                </td>";

                                echo "</tr>";
                            }
                            ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Mobile Card View -->
                <div class="d-md-none" id="mobileEventsView">
                    <?php
                    $result = $conn->query("SELECT * FROM events ORDER BY created_at DESC");
                    while ($row = $result->fetch_assoc()) {
                        $etype  = htmlspecialchars($row['event_type'] ?? "");
                        $sem    = htmlspecialchars($row['sem'] ?? "");
                        $ename  = htmlspecialchars($row['event_name'] ?? "");
                        $start  = htmlspecialchars($row['event_start_date'] ?? "");
                        $end    = htmlspecialchars($row['event_end_date'] ?? "");
                        $rperson = htmlspecialchars($row['resource_person'] ?? "");
                        $remuneration = $row['remuneration'] ?? 0;
                        $fpath  = $row['file_path'] ?? "";
                        $ppath  = $row['photo_path'] ?? "";
                        $id     = (int)$row['id'];
                        
                        echo "<div class='mobile-event-card'>";
                        echo "<div class='event-field'><span class='event-label'>Type:</span><span class='event-value'>{$etype}</span></div>";
                        echo "<div class='event-field'><span class='event-label'>Semester:</span><span class='event-value'>{$sem}</span></div>";
                        echo "<div class='event-field'><span class='event-label'>Name:</span><span class='event-value'>{$ename}</span></div>";
                        echo "<div class='event-field'><span class='event-label'>Start Date:</span><span class='event-value'>{$start}</span></div>";
                        echo "<div class='event-field'><span class='event-label'>End Date:</span><span class='event-value'>{$end}</span></div>";
                        echo "<div class='event-field'><span class='event-label'>Resource Person:</span><span class='event-value'>{$rperson}</span></div>";
                        echo "<div class='event-field'><span class='event-label'>Remuneration:</span><span class='event-value'>₹" . number_format($remuneration, 2) . "</span></div>";
                        
                        echo "<div class='event-actions'>";
                        if ($fpath) echo "<a href='".htmlspecialchars($fpath)."' target='_blank' class='btn btn-sm btn-primary'><i class='bi bi-file-earmark'></i> File</a>";
                        if ($ppath) echo "<a href='".htmlspecialchars($ppath)."' target='_blank' class='btn btn-sm btn-success'><i class='bi bi-image'></i> Photo</a>";
                        echo "<a href='edit_event.php?id={$id}' class='btn btn-sm btn-warning'><i class='bi bi-pencil'></i> Edit</a>";
                        echo "<a href='delete_event.php?id={$id}' class='btn btn-sm btn-danger' onclick='return confirm(\"Are you sure you want to delete this event?\")'><i class='bi bi-trash'></i> Delete</a>";
                        echo "</div>";
                        
                        echo "</div>";
                    }
                    ?>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
function showSection(sectionId) {
    document.querySelectorAll('.section').forEach(sec => sec.classList.remove('active'));
    document.getElementById(sectionId).classList.add('active');
}

function toggleMobileMenu() {
    document.getElementById('sidebar').classList.toggle('mobile-open');
}

function closeMobileMenu() {
    if (window.innerWidth <= 768) {
        document.getElementById('sidebar').classList.remove('mobile-open');
    }
}

// Close sidebar when clicking outside on mobile
document.addEventListener('click', function(event) {
    const sidebar = document.getElementById('sidebar');
    const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
    
    if (window.innerWidth <= 768 && 
        sidebar.classList.contains('mobile-open') && 
        !sidebar.contains(event.target) && 
        !mobileMenuBtn.contains(event.target)) {
        sidebar.classList.remove('mobile-open');
    }
});

// Handle window resize
window.addEventListener('resize', function() {
    if (window.innerWidth > 768) {
        document.getElementById('sidebar').classList.remove('mobile-open');
    }
});

$(function () {
    // Initialize DataTable for desktop view
    $('#eventsTable').DataTable({
        dom: 'Bfrtip',
        buttons: [
            'copy', 'csv', 'excel', 'pdf', 'print'
        ],
        pageLength: 10,
        lengthMenu: [[5, 10, 25, 50, -1], [5, 10, 25, 50, "All"]],
        order: [[ 3, "desc" ]],
        responsive: true,
        scrollX: true,
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search events..."
        }
    });
});

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    if (window.innerWidth <= 768) {
        document.getElementById('sidebar').classList.remove('mobile-open');
    }
});
</script>
</body>
</html>