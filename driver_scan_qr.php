<?php
/**
 * =====================================================
 * QR CODE SCANNER - DELIVERY VERIFICATION SYSTEM
 * =====================================================
 */

require_once 'includes/config.php';

if (!isDriver()) {
    $_SESSION['user_id'] = 3;
    $_SESSION['user_name'] = 'Jean Kamga';
    $_SESSION['user_role'] = 'driver';
    $_SESSION['user_email'] = 'driver@example.com';
}

$driver_id = $_SESSION['user_id'];
$page_title = 'QR Scanner';
$scan_result = '';
$shipment_data = null;

// Handle QR scan submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['qr_data'])) {
    $qr_data = $_POST['qr_data'];
    
    // Check if QR data contains tracking number or shipment ID
    $stmt = $pdo->prepare("
        SELECT s.*, 
               c.name as customer_name, c.phone as customer_phone, c.address as customer_address
        FROM shipments s
        LEFT JOIN customers c ON s.customer_id = c.id
        WHERE (s.tracking_number = ? OR s.id = ?) 
        AND s.assigned_driver_id = ?
    ");
    $stmt->execute([$qr_data, $qr_data, $driver_id]);
    $shipment_data = $stmt->fetch();
    
    if ($shipment_data) {
        $scan_result = 'success';
    } else {
        $scan_result = 'error';
    }
}

include 'includes/header_main.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Scanner - TrackMaster</title>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <style>
        #qr-reader {
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
            border-radius: 12px;
            overflow: hidden;
        }
        #qr-reader__scan_region {
            background: #f0f0f0;
        }
        .scan-success {
            animation: pulse 0.5s ease-in-out;
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        .delivery-details {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
    </style>
</head>
<body>

<!-- Navigation (same as dashboard) -->
<nav class="navbar navbar-expand-lg navbar-dark fixed-top" style="background-color: var(--primary); z-index: 1030;">
    <div class="container-fluid">
        <button class="btn btn-outline-light d-lg-none me-2" type="button" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
        <a class="navbar-brand" href="driver_dashboard.php">
            <i class="fas fa-truck me-2"></i>Track<span style="color: var(--secondary);">Master</span>
            <small class="text-white-50 ms-2">Driver Portal</small>
        </a>
        <div class="ms-auto">
            <span class="text-white me-3">
                <i class="fas fa-user-circle me-1"></i> <?php echo htmlspecialchars($_SESSION['user_name']); ?>
            </span>
            <a href="logout.php" class="btn btn-outline-light btn-sm">
                <i class="fas fa-sign-out-alt me-1"></i> Logout
            </a>
        </div>
    </div>
</nav>

<!-- Sidebar -->
<div class="sidebar-fixed" id="driverSidebar" style="position: fixed; top: 60px; left: 0; width: 260px; height: calc(100vh - 60px); background-color: var(--primary); color: white; overflow-y: auto; z-index: 1020; transition: all 0.3s ease;">
    <div class="p-3">
        <div class="text-center text-white py-4">
            <i class="fas fa-user-circle fa-4x mb-2" style="color: var(--secondary);"></i>
            <h5 class="text-white"><?php echo htmlspecialchars($_SESSION['user_name']); ?></h5>
            <hr style="border-color: rgba(255,255,255,0.1);">
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item mb-2">
                <a href="driver_dashboard.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
                    <i class="fas fa-chart-pie me-3"></i> Dashboard
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="driver_deliveries.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
                    <i class="fas fa-tasks me-3"></i> My Deliveries
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="driver_update_location.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
                    <i class="fas fa-map-marker-alt me-3"></i> Update Location
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="driver_scan_qr.php" class="nav-link text-white active" style="padding: 12px 15px; border-radius: 8px; background-color: var(--secondary);">
                    <i class="fas fa-qrcode me-3"></i> Scan QR Code
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="driver_history.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
                    <i class="fas fa-history me-3"></i> Delivery History
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="driver_profile.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
                    <i class="fas fa-id-card me-3"></i> Profile
                </a>
            </li>
        </ul>
    </div>
</div>

<!-- Main Content -->
<main style="margin-left: 260px; margin-top: 60px; padding: 20px; min-height: calc(100vh - 60px); background-color: var(--bg-light);" id="mainContent">

<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h3>
                <i class="fas fa-qrcode text-primary me-2"></i>
                QR Code Scanner
            </h3>
            <p class="text-muted">Scan package QR codes to verify and update delivery status</p>
        </div>
    </div>
    
    <div class="row">
        <!-- Scanner Section -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-camera me-2"></i>
                    Scan QR Code
                    <div class="float-end">
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-primary" onclick="startScanner()">
                                <i class="fas fa-play me-1"></i> Start
                            </button>
                            <button class="btn btn-danger" onclick="stopScanner()">
                                <i class="fas fa-stop me-1"></i> Stop
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body text-center">
                    <div id="qr-reader"></div>
                    <div id="qr-reader-results" class="mt-3"></div>
                    
                    <!-- Manual Input Option -->
                    <hr class="my-4">
                    <h6>Or enter tracking number manually:</h6>
                    <form method="POST" class="mt-3">
                        <div class="input-group">
                            <input type="text" name="qr_data" class="form-control" placeholder="Enter tracking number" required>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-1"></i> Verify
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Results Section -->
        <div class="col-lg-6">
            <?php if ($scan_result === 'success' && $shipment_data): ?>
                <div class="card scan-success delivery-details">
                    <div class="card-header bg-transparent border-light">
                        <i class="fas fa-check-circle me-2"></i>
                        Delivery Verified!
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            <i class="fas fa-check-circle fa-4x text-white"></i>
                            <h4 class="text-white mt-2">Package Found</h4>
                        </div>
                        
                        <div class="info-row mb-3">
                            <strong>Tracking Number:</strong><br>
                            <span class="text-white-50"><?php echo htmlspecialchars($shipment_data['tracking_number']); ?></span>
                        </div>
                        
                        <div class="info-row mb-3">
                            <strong>Item Name:</strong><br>
                            <span class="text-white-50"><?php echo htmlspecialchars($shipment_data['item_name']); ?></span>
                        </div>
                        
                        <div class="info-row mb-3">
                            <strong>Customer:</strong><br>
                            <span class="text-white-50"><?php echo htmlspecialchars($shipment_data['customer_name'] ?? 'N/A'); ?></span>
                        </div>
                        
                        <div class="info-row mb-3">
                            <strong>Destination:</strong><br>
                            <span class="text-white-50"><?php echo htmlspecialchars($shipment_data['destination_address'] ?? $shipment_data['destination_city']); ?></span>
                        </div>
                        
                        <div class="info-row mb-3">
                            <strong>Current Status:</strong><br>
                            <span class="badge bg-light text-dark mt-1">
                                <?php echo ucwords(str_replace('_', ' ', $shipment_data['status'])); ?>
                            </span>
                        </div>
                        
                        <div class="d-grid gap-2 mt-4">
                            <a href="driver_update_status.php?id=<?php echo $shipment_data['id']; ?>" class="btn btn-light">
                                <i class="fas fa-sync-alt me-2"></i> Update Status
                            </a>
                            <a href="driver_view_delivery.php?id=<?php echo $shipment_data['id']; ?>" class="btn btn-outline-light">
                                <i class="fas fa-eye me-2"></i> View Full Details
                            </a>
                        </div>
                    </div>
                </div>
            <?php elseif ($scan_result === 'error'): ?>
                <div class="card border-danger">
                    <div class="card-header bg-danger text-white">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Scan Failed
                    </div>
                    <div class="card-body text-center">
                        <i class="fas fa-times-circle fa-4x text-danger mb-3"></i>
                        <h5>Invalid QR Code</h5>
                        <p class="text-muted">The scanned QR code does not match any of your assigned deliveries.</p>
                        <button class="btn btn-primary" onclick="startScanner()">
                            <i class="fas fa-redo me-2"></i> Try Again
                        </button>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-info-circle me-2"></i>
                        How to Use
                    </div>
                    <div class="card-body">
                        <div class="text-center">
                            <i class="fas fa-qrcode fa-4x text-primary mb-3"></i>
                            <h5>Scan Package QR Code</h5>
                            <p class="text-muted">
                                1. Click "Start Scanner" to activate your camera<br>
                                2. Position the QR code within the frame<br>
                                3. Auto-scan will verify the delivery<br>
                                4. Update the delivery status after verification
                            </p>
                            <div class="alert alert-info mt-3">
                                <i class="fas fa-shield-alt me-2"></i>
                                QR verification ensures secure delivery confirmation and prevents fraud.
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</main>

<script>
let html5QrCode;

function startScanner() {
    const qrReaderElement = document.getElementById('qr-reader');
    
    if (html5QrCode) {
        html5QrCode.stop().then(() => {
            initializeScanner();
        }).catch(err => {
            console.error('Error stopping scanner:', err);
            initializeScanner();
        });
    } else {
        initializeScanner();
    }
    
    function initializeScanner() {
        html5QrCode = new Html5Qrcode("qr-reader");
        
        const config = {
            fps: 10,
            qrbox: { width: 250, height: 250 },
            aspectRatio: 1.0
        };
        
        html5QrCode.start(
            { facingMode: "environment" },
            config,
            onScanSuccess,
            onScanError
        ).catch(err => {
            console.error('Unable to start scanner:', err);
            Swal.fire('Camera Error', 'Unable to access camera. Please check permissions.', 'error');
        });
    }
}

function onScanSuccess(decodedText, decodedResult) {
    // Stop scanner after successful scan
    stopScanner();
    
    // Submit the scanned data
    submitQRData(decodedText);
}

function onScanError(errorMessage) {
    // Silent error handling for scanning failures
    console.log(errorMessage);
}

function stopScanner() {
    if (html5QrCode && html5QrCode.isScanning) {
        html5QrCode.stop().then(() => {
            console.log('Scanner stopped');
        }).catch(err => {
            console.error('Error stopping scanner:', err);
        });
    }
}

function submitQRData(qrData) {
    // Show loading
    Swal.fire({
        title: 'Verifying...',
        text: 'Please wait while we verify the QR code',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    // Create form and submit
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '';
    
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'qr_data';
    input.value = qrData;
    
    form.appendChild(input);
    document.body.appendChild(form);
    form.submit();
}

// Clean up on page unload
window.addEventListener('beforeunload', function() {
    if (html5QrCode && html5QrCode.isScanning) {
        html5QrCode.stop();
    }
});

function toggleSidebar() {
    const sidebar = document.getElementById('driverSidebar');
    const mainContent = document.getElementById('mainContent');
    
    if (window.innerWidth <= 768) {
        if (sidebar.style.left === '0px' || sidebar.style.left === '') {
            sidebar.style.left = '-260px';
        } else {
            sidebar.style.left = '0px';
        }
    } else {
        if (sidebar.style.width === '80px') {
            sidebar.style.width = '260px';
            mainContent.style.marginLeft = '260px';
        } else {
            sidebar.style.width = '80px';
            mainContent.style.marginLeft = '80px';
        }
    }
}
</script>

<?php include 'includes/footer_main.php'; ?>