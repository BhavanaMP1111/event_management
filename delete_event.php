<?php
include 'db.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Delete file if exists
    $res = $conn->query("SELECT file_path FROM events WHERE id=$id");
    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        if (!empty($row['file_path']) && file_exists($row['file_path'])) {
            unlink($row['file_path']);
        }
    }

    // Delete event
    if ($conn->query("DELETE FROM events WHERE id=$id") === TRUE) {
        $msg = "<div class='alert alert-success text-center'>🗑️ Event deleted successfully!</div>";
    } else {
        $msg = "<div class='alert alert-danger text-center'>❌ Error deleting event: " . $conn->error . "</div>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Delete Event</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { 
            background: #f8f9fa; 
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            max-width: 500px;
            width: 100%;
        }
        
        .alert {
            font-size: 1rem;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .btn {
            padding: 12px 24px;
            font-size: 1rem;
            border-radius: 8px;
            width: 100%;
            max-width: 280px;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .text-center {
            text-align: center;
        }
        
        /* Mobile-specific styles */
        @media (max-width: 576px) {
            body {
                padding: 15px;
            }
            
            .container {
                padding: 0;
            }
            
            .alert {
                font-size: 0.9rem;
                padding: 12px;
                margin-bottom: 15px;
            }
            
            .btn {
                padding: 10px 20px;
                font-size: 0.9rem;
                max-width: 100%;
            }
            
            h1 {
                font-size: 1.5rem;
            }
        }
        
        @media (max-width: 360px) {
            body {
                padding: 10px;
            }
            
            .alert {
                font-size: 0.85rem;
                padding: 10px;
            }
            
            .btn {
                padding: 8px 16px;
                font-size: 0.85rem;
            }
        }
        
        /* Animation for alert */
        .alert {
            animation: slideIn 0.5s ease-out;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Loading state for button */
        .btn-loading {
            position: relative;
            color: transparent;
        }
        
        .btn-loading::after {
            content: '';
            position: absolute;
            width: 20px;
            height: 20px;
            top: 50%;
            left: 50%;
            margin-left: -10px;
            margin-top: -10px;
            border: 2px solid #ffffff;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="text-center">
            <?= isset($msg) ? $msg : "" ?>
            
            <a href="admin_dashboard.php" class="btn btn-primary">
                <i class="bi bi-arrow-left-circle"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <script>
        // Add loading state to button if needed
        document.addEventListener('DOMContentLoaded', function() {
            const backButton = document.querySelector('.btn');
            
            backButton.addEventListener('click', function() {
                // Optional: Add loading state for slower devices
                this.classList.add('btn-loading');
                this.disabled = true;
                
                // Remove loading state after navigation (fallback)
                setTimeout(() => {
                    this.classList.remove('btn-loading');
                    this.disabled = false;
                }, 3000);
            });
            
            // Auto-redirect after 3 seconds if delete was successful
            const successAlert = document.querySelector('.alert-success');
            if (successAlert) {
                setTimeout(() => {
                    window.location.href = 'admin_dashboard.php';
                }, 3000);
            }
        });
    </script>
</body>
</html>