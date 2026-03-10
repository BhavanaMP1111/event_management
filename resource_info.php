<?php
include 'db.php';

// Handle form submission
$msg = "";
if (isset($_POST['submit'])) {
    $name = $_POST['name'] ?? "";
    $phone_number = $_POST['phone_number'] ?? "";
    $company = $_POST['company'] ?? "";
    $designation = $_POST['designation'] ?? "";
    $email_id = $_POST['email_id'] ?? "";
    $profile_link = trim($_POST['profile_link'] ?? "");
    $payment = $_POST['payment'] ?? 0;

    // Validate and format profile link
    if ($profile_link !== "" && !preg_match('~^https?://~i', $profile_link)) {
        $profile_link = "https://" . $profile_link;
    }

    $sql = "INSERT INTO resource_info (name, phone_number, company, designation, email_id, profile_link, payment) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("ssssssd", $name, $phone_number, $company, $designation, $email_id, $profile_link, $payment);
        if ($stmt->execute()) {
            $msg = "<div class='alert alert-success text-center'>Resource added successfully!</div>";
        } else {
            $msg = "<div class='alert alert-danger text-center'>Error saving resource: ".$stmt->error."</div>";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Resource Information</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

    <!-- DataTables CSS with Responsive -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.5/css/jquery.dataTables.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>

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
                font-size: 16px;
            }
            
            .card {
                margin: 10px 0;
                padding: 15px;
            }
            
            .dataTables_wrapper .dataTables_length,
            .dataTables_wrapper .dataTables_filter {
                margin-bottom: 10px;
            }
            
            h2 {
                font-size: 1.5rem;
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
                padding: 8px 4px;
                font-size: 0.8rem;
            }
            
            .btn-sm {
                padding: 4px 6px;
                font-size: 12px;
            }
            
            .form-control, .form-select {
                padding: 10px 12px;
            }
            
            h2 {
                font-size: 1.3rem;
                margin-bottom: 15px;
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
                padding: 6px 3px;
                font-size: 0.75rem;
            }
            
            .btn-sm {
                padding: 3px 5px;
                font-size: 11px;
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
        table.dataTable td {
            word-break: break-word;
        }
        
        /* Improve form layout on mobile */
        @media (max-width: 768px) {
            .row {
                margin-left: -5px;
                margin-right: -5px;
            }
            
            .row > [class*="col-"] {
                padding-left: 5px;
                padding-right: 5px;
            }
            
            .mb-2 {
                margin-bottom: 0.5rem !important;
            }
        }
        
        /* Badge styling */
        .badge {
            font-size: 0.75rem;
            padding: 4px 8px;
        }
    </style>
</head>
<body class="bg-light">

<!-- Mobile Header -->
<div class="mobile-header">
    <button class="mobile-menu-btn" onclick="toggleMobileMenu()">
        <i class="bi bi-list"></i>
    </button>
    <h5 class="mb-0">Resource Management</h5>
    <div style="width: 24px;"></div>
</div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <h4 class="text-white text-center mb-4">📌 Menu</h4>
    <a href="#" onclick="showSection('dashboard'); closeMobileMenu();">
        <i class="bi bi-speedometer2"></i> Dashboard
    </a>
    <a href="#" onclick="showSection('addResource'); closeMobileMenu();">
        <i class="bi bi-person-plus"></i> Add Resource
    </a>
    <a href="#" onclick="showSection('allResources'); closeMobileMenu();">
        <i class="bi bi-people"></i> All Resources
    </a>
    <a href="admin_dashboard.php" onclick="closeMobileMenu();">
        <i class="bi bi-calendar-event"></i> Back to Events
    </a>
    <a href="#" onclick="closeMobileMenu();">
        <i class="bi bi-box-arrow-right"></i> Logout
    </a>
</div>

<div class="content">
    <div class="container-fluid mt-4">

        <!-- Dashboard -->
        <div id="dashboard" class="section active">
            <h2 class="text-center mb-4">👥 Resource Information Management</h2>
            <p class="text-center">Use the menu to manage resource information.</p>
        </div>

        <!-- Add Resource -->
        <div id="addResource" class="section">
            <h2 class="text-center mb-4">Add New Resource</h2>
            <?= $msg ?>
            <div class="card shadow-lg p-3 p-md-4 mb-4">
                <form method="POST">
                    <!-- Row 1: Name + Phone Number -->
                    <div class="row mb-3">
                        <div class="col-12 col-md-6 mb-3">
                            <label class="form-label">Full Name:</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="col-12 col-md-6 mb-3">
                            <label class="form-label">Phone Number:</label>
                            <input type="tel" name="phone_number" class="form-control">
                        </div>
                    </div>

                    <!-- Row 2: Company + Designation -->
                    <div class="row mb-3">
                        <div class="col-12 col-md-6 mb-3">
                            <label class="form-label">Company:</label>
                            <input type="text" name="company" class="form-control">
                        </div>
                        <div class="col-12 col-md-6 mb-3">
                            <label class="form-label">Designation:</label>
                            <input type="text" name="designation" class="form-control">
                        </div>
                    </div>

                    <!-- Row 3: Email + Profile Link -->
                    <div class="row mb-3">
                        <div class="col-12 col-md-6 mb-3">
                            <label class="form-label">Email ID:</label>
                            <input type="email" name="email_id" class="form-control">
                        </div>
                        <div class="col-12 col-md-6 mb-3">
                            <label class="form-label">Profile Link (LinkedIn/Git):</label>
                            <input type="url" name="profile_link" class="form-control" placeholder="https://">
                        </div>
                    </div>

                    <!-- Row 4: Payment -->
                    <div class="row mb-3">
                        <div class="col-12">
                            <label class="form-label">Payment (₹):</label>
                            <input type="number" name="payment" class="form-control" step="0.01" min="0" value="0">
                        </div>
                    </div>

                    <button type="submit" name="submit" class="btn btn-primary w-100 py-2">
                        <i class="bi bi-person-plus"></i> Add Resource
                    </button>
                </form>
            </div>
        </div>

        <!-- All Resources -->
        <div id="allResources" class="section">
            <h2 class="text-center mb-4">All Resources</h2>
            <div class="card shadow-lg p-3">
                <div class="table-responsive">
                    <table id="resourcesTable" class="table table-bordered table-striped align-middle text-center display nowrap" style="width:100%">
                        <thead class="table-dark">
                        <tr>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Company</th>
                            <th>Designation</th>
                            <th>Email</th>
                            <th>Profile</th>
                            <th>Payment</th>
                            <th>Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $result = $conn->query("SELECT * FROM resource_info ORDER BY created_at DESC");
                        while ($row = $result->fetch_assoc()) {
                            $id = (int)$row['id'];
                            $name = htmlspecialchars($row['name'] ?? "");
                            $phone = htmlspecialchars($row['phone_number'] ?? "");
                            $company = htmlspecialchars($row['company'] ?? "");
                            $designation = htmlspecialchars($row['designation'] ?? "");
                            $email = htmlspecialchars($row['email_id'] ?? "");
                            $profile_link = $row['profile_link'] ?? "";
                            $payment = number_format($row['payment'] ?? 0, 2);

                            echo "<tr>";
                            echo "<td>{$name}</td>";
                            echo "<td>{$phone}</td>";
                            echo "<td>{$company}</td>";
                            echo "<td>{$designation}</td>";
                            echo "<td>{$email}</td>";

                            echo "<td class='table-icons'>";
                            if ($profile_link) {
                                echo "<a href='".htmlspecialchars($profile_link)."' target='_blank' class='btn btn-sm btn-info'><i class='bi bi-link-45deg'></i></a>";
                            } else {
                                echo "<span class='badge bg-secondary'>No link</span>";
                            }
                            echo "</td>";

                            echo "<td>₹{$payment}</td>";

                            echo "<td class='table-icons'>
                                <a href='edit_resource.php?id={$id}' class='btn btn-sm btn-warning'><i class='bi bi-pencil'></i></a>
                                <a href='delete_resource.php?id={$id}' class='btn btn-sm btn-danger' onclick='return confirm(\"Are you sure you want to delete this resource?\")'><i class='bi bi-trash'></i></a>
                            </td>";

                            echo "</tr>";
                        }
                        ?>
                        </tbody>
                    </table>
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
    $('#resourcesTable').DataTable({
        responsive: true,
        pageLength: 10,
        lengthMenu: [[5, 10, 25, 50, -1], [5, 10, 25, 50, "All"]],
        order: [[ 0, "asc" ]],
        scrollX: true,
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search resources..."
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