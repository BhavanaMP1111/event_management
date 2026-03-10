<?php
include 'db.php';

// Handle new event type addition
$msg = "";
if (isset($_POST['add_event_type'])) {
    $type_name = trim($_POST['type_name'] ?? "");
    
    if (!empty($type_name)) {
        // Check if already exists
        $check = $conn->query("SELECT id FROM event_types WHERE type_name = '$type_name'");
        if ($check->num_rows == 0) {
            if ($conn->query("INSERT INTO event_types (type_name) VALUES ('$type_name')")) {
                $msg = "<div class='alert alert-success'>Event type added successfully!</div>";
            } else {
                $msg = "<div class='alert alert-danger'>Error adding event type: " . $conn->error . "</div>";
            }
        } else {
            $msg = "<div class='alert alert-warning'>Event type already exists!</div>";
        }
    }
}

// Handle event type deletion
if (isset($_GET['delete_type'])) {
    $type_id = (int)$_GET['delete_type'];
    if ($conn->query("DELETE FROM event_types WHERE id = $type_id")) {
        $msg = "<div class='alert alert-success'>Event type deleted successfully!</div>";
    } else {
        $msg = "<div class='alert alert-danger'>Error deleting event type: " . $conn->error . "</div>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Settings - Event Types</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        :root {
            --sidebar-width: 250px;
            --mobile-breakpoint: 768px;
        }
        
        body { 
            display: flex; 
            flex-direction: column;
            min-height: 100vh;
            margin: 0;
            padding: 0;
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
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .delete-btn { color: #dc3545; }
        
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
                padding: 10px 15px;
                font-size: 14px;
            }
            
            .form-control {
                font-size: 16px;
            }
            
            .card {
                margin: 10px 0;
                padding: 15px;
            }
            
            h2 {
                font-size: 1.5rem;
            }
            
            h4 {
                font-size: 1.2rem;
            }
        }
        
        @media (max-width: 576px) {
            .content {
                padding: 10px;
            }
            
            .card {
                padding: 12px;
                margin: 5px 0;
            }
            
            .table th, .table td {
                padding: 10px 8px;
                font-size: 0.85rem;
            }
            
            .btn-sm {
                padding: 6px 10px;
                font-size: 12px;
            }
            
            .form-control {
                padding: 12px;
                font-size: 16px;
            }
            
            h2 {
                font-size: 1.3rem;
                margin-bottom: 15px;
            }
            
            h4 {
                font-size: 1.1rem;
                margin-bottom: 15px;
            }
            
            .row {
                margin-left: -5px;
                margin-right: -5px;
            }
            
            .row > [class*="col-"] {
                padding-left: 5px;
                padding-right: 5px;
                margin-bottom: 10px;
            }
        }
        
        @media (max-width: 360px) {
            .content {
                padding: 8px;
            }
            
            .card {
                padding: 10px;
            }
            
            .table th, .table td {
                padding: 8px 6px;
                font-size: 0.8rem;
            }
            
            .btn-sm {
                padding: 5px 8px;
                font-size: 11px;
            }
            
            h2 {
                font-size: 1.2rem;
            }
            
            h4 {
                font-size: 1rem;
            }
        }
        
        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .card {
            animation: fadeIn 0.5s ease;
        }
        
        /* Alert styling */
        .alert {
            border-radius: 10px;
            border: none;
            margin-bottom: 20px;
            font-size: 1rem;
            padding: 15px;
        }
        
        @media (max-width: 576px) {
            .alert {
                font-size: 0.9rem;
                padding: 12px;
                margin-bottom: 15px;
            }
        }
        
        /* Form styling */
        .form-control {
            border-radius: 8px;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
        }
        
        /* Button styling */
        .btn {
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
            border: none;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            border: none;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        /* Table styling */
        .table-striped tbody tr:nth-of-type(odd) {
            background-color: rgba(0,0,0,.02);
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(0,0,0,.04);
        }
    </style>
</head>
<body class="bg-light">

<!-- Mobile Header -->
<div class="mobile-header">
    <button class="mobile-menu-btn" onclick="toggleMobileMenu()">
        <i class="bi bi-list"></i>
    </button>
    <h5 class="mb-0">Settings</h5>
    <div style="width: 24px;"></div>
</div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <h4 class="text-white text-center mb-4">📌 Menu</h4>
    <a href="admin_dashboard.php" onclick="closeMobileMenu();">
        <i class="bi bi-speedometer2"></i> Dashboard
    </a>
    <a href="admin_dashboard.php#addEvent" onclick="closeMobileMenu();">
        <i class="bi bi-plus-circle"></i> Add Event
    </a>
    <a href="admin_dashboard.php#allEvents" onclick="closeMobileMenu();">
        <i class="bi bi-calendar-event"></i> All Events
    </a>
    <a href="resource_info.php" onclick="closeMobileMenu();">
        <i class="bi bi-people"></i> Resource Information
    </a>
    <a href="calendar.php" onclick="closeMobileMenu();">
        <i class="bi bi-calendar-date"></i> Calendar
    </a>
    <a href="#" style="background: #495057;" onclick="closeMobileMenu();">
        <i class="bi bi-gear"></i> Settings
    </a>
    <a href="#" onclick="closeMobileMenu();">
        <i class="bi bi-box-arrow-right"></i> Logout
    </a>
</div>

<div class="content">
    <div class="container mt-4">
        <h2 class="text-center mb-4">⚙️ Event Type Settings</h2>
        
        <?= $msg ?>
        
        <!-- Add Event Type Form -->
        <div class="card shadow-lg p-3 p-md-4 mb-4">
            <h4 class="mb-3">Add New Event Type</h4>
            <form method="POST">
                <div class="row">
                    <div class="col-12 col-md-8 mb-3 mb-md-0">
                        <input type="text" name="type_name" class="form-control" placeholder="Enter event type name" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <button type="submit" name="add_event_type" class="btn btn-primary w-100 py-2">
                            <i class="bi bi-plus-circle"></i> Add Event Type
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Existing Event Types -->
        <div class="card shadow-lg p-3 p-md-4">
            <h4 class="mb-3">Existing Event Types</h4>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Event Type Name</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $result = $conn->query("SELECT * FROM event_types ORDER BY type_name ASC");
                        if ($result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>{$row['id']}</td>";
                                echo "<td>{$row['type_name']}</td>";
                                echo "<td>
                                    <a href='?delete_type={$row['id']}' class='btn btn-sm btn-danger' 
                                       onclick='return confirm(\"Are you sure you want to delete this event type?\")'>
                                        <i class='bi bi-trash'></i> Delete
                                    </a>
                                </td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='3' class='text-center text-muted py-4'>No event types found. Add your first event type above.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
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

// Improve touch experience
document.addEventListener('DOMContentLoaded', function() {
    const buttons = document.querySelectorAll('.btn');
    buttons.forEach(button => {
        button.addEventListener('touchstart', function() {
            this.style.transform = 'scale(0.98)';
        });
        
        button.addEventListener('touchend', function() {
            this.style.transform = 'scale(1)';
        });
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