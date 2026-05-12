<?php
/**
 * =====================================================
 * DRIVER LOCATION UPDATE - REAL-TIME GPS TRACKING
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
$page_title = 'Update Location';
$success_message = '';
$error_message = '';

// Handle location update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $latitude = $_POST['latitude'] ?? '';
    $longitude = $_POST['longitude'] ?? '';
    $accuracy = $_POST['accuracy'] ?? '';
    $speed = $_POST['speed'] ?? '';
    $heading = $_POST['heading'] ?? '';
    
    if ($latitude && $longitude) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO driver_locations (driver_id, latitude, longitude, accuracy, speed, heading, recorded_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$driver_id, $latitude, $longitude, $accuracy, $speed, $heading]);
            
            // Update vehicle last ping
            $update_vehicle = $pdo->prepare("
                UPDATE vehicles SET last_ping = NOW() WHERE current_driver_id = ?
            ");
            $update_vehicle->execute([$driver_id]);
            
            $success_message = 'Location updated successfully!';
        } catch (PDOException $e) {
            $error_message = 'Failed to update location: ' . $e->getMessage();
        }
    } else {
        $error_message = 'Invalid location data';
    }
}

// Get last 10 locations for history
$history_stmt = $pdo->prepare("
    SELECT latitude, longitude, recorded_at, speed
    FROM driver_locations
    WHERE driver_id = ?
    ORDER BY recorded_at DESC
    LIMIT 10
");
$history_stmt->execute([$driver_id]);
$location_history = $history_stmt->fetchAll();

include 'includes/header_main.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Location - TrackMaster</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        #locationMap {
            height: 400px;
            border-radius: 12px;
            z-index: 1;
        }
        .location-card {
            transition: all 0.3s;
        }
        .location-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .gps-status {
            animation: pulse 1.5s infinite;
        }
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        .info-panel {
            background: white;
            padding: 15px;
            border-radius: 12px;
            margin-top: 10px;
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
                <a href="driver_update_location.php" class="nav-link text-white active" style="padding: 12px 15px; border-radius: 8px; background-color: var(--secondary);">
                    <i class="fas fa-map-marker-alt me-3"></i> Update Location
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="driver_scan_qr.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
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
                <i class="fas fa-map-marker-alt text-primary me-2"></i>
                Real-Time Location Tracking
            </h3>
            <p class="text-muted">Share your current location for better route optimization</p>
        </div>
    </div>
    
    <!-- Alert Messages -->
    <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?php echo $success_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <!-- Map Section -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-map me-2"></i>
                    Current Location Map
                    <span class="badge bg-success ms-2" id="gpsStatus">Waiting for GPS</span>
                </div>
                <div class="card-body">
                    <div id="locationMap"></div>
                    
                    <div class="info-panel mt-3">
                        <div class="row">
                            <div class="col-md-4">
                                <small class="text-muted d-block">Latitude</small>
                                <strong id="latValue">--</strong>
                            </div>
                            <div class="col-md-4">
                                <small class="text-muted d-block">Longitude</small>
                                <strong id="lngValue">--</strong>
                            </div>
                            <div class="col-md-4">
                                <small class="text-muted d-block">Accuracy</small>
                                <strong id="accuracyValue">--</strong>
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-md-4">
                                <small class="text-muted d-block">Speed</small>
                                <strong id="speedValue">-- km/h</strong>
                            </div>
                            <div class="col-md-4">
                                <small class="text-muted d-block">Last Update</small>
                                <strong id="lastUpdate">--</strong>
                            </div>
                            <div class="col-md-4">
                                <small class="text-muted d-block">Status</small>
                                <strong id="statusValue">--</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Controls Section -->
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-sliders-h me-2"></i>
                    Location Controls
                </div>
                <div class="card-body">
                    <div class="d-grid gap-3">
                        <button class="btn btn-primary btn-lg" onclick="getCurrentLocation()">
                            <i class="fas fa-location-arrow me-2"></i>
                            Get Current Location
                        </button>
                        
                        <button class="btn btn-success btn-lg" onclick="startAutoTracking()" id="autoTrackBtn">
                            <i class="fas fa-play me-2"></i>
                            Start Auto-Tracking
                        </button>
                        
                        <button class="btn btn-danger btn-lg" onclick="stopAutoTracking()" id="stopTrackBtn" style="display: none;">
                            <i class="fas fa-stop me-2"></i>
                            Stop Auto-Tracking
                        </button>
                        
                        <hr>
                        
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="shareLocation" checked>
                            <label class="form-check-label" for="shareLocation">
                                Share location with dispatchers
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Location History -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-history me-2"></i>
                    Recent Location History
                </div>
                <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                    <?php if (empty($location_history)): ?>
                        <p class="text-muted text-center">No location history yet</p>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($location_history as $loc): ?>
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <i class="fas fa-map-pin text-danger me-2"></i>
                                            <?php echo number_format($loc['latitude'], 6); ?>, <?php echo number_format($loc['longitude'], 6); ?>
                                        </div>
                                        <small class="text-muted">
                                            <?php echo date('H:i:s', strtotime($loc['recorded_at'])); ?>
                                        </small>
                                    </div>
                                    <?php if ($loc['speed']): ?>
                                        <div class="small text-muted mt-1">
                                            <i class="fas fa-tachometer-alt me-1"></i> <?php echo round($loc['speed'], 1); ?> km/h
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

</main>

<script>
let map;
let marker;
let watchId = null;
let autoTrackInterval = null;
let currentPosition = null;

// Initialize map
function initMap(lat, lng) {
    if (map) {
        map.setView([lat, lng], 15);
        if (marker) {
            marker.setLatLng([lat, lng]);
        } else {
            marker = L.marker([lat, lng]).addTo(map);
            marker.bindPopup("<b>Your Location</b><br>Current position").openPopup();
        }
    } else {
        map = L.map('locationMap').setView([lat, lng], 15);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);
        marker = L.marker([lat, lng]).addTo(map);
        marker.bindPopup("<b>Your Location</b><br>Current position").openPopup();
    }
}

// Get current location
function getCurrentLocation() {
    if (!navigator.geolocation) {
        Swal.fire('Error', 'Geolocation is not supported by your browser', 'error');
        return;
    }
    
    document.getElementById('gpsStatus').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Getting location...';
    document.getElementById('gpsStatus').className = 'badge bg-warning ms-2';
    
    navigator.geolocation.getCurrentPosition(
        function(position) {
            currentPosition = position;
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;
            
            initMap(lat, lng);
            updateLocationDisplay(position);
            sendLocationToServer(lat, lng, position.coords.accuracy, position.coords.speed, position.coords.heading);
            
            document.getElementById('gpsStatus').innerHTML = '<i class="fas fa-check-circle"></i> GPS Active';
            document.getElementById('gpsStatus').className = 'badge bg-success ms-2';
        },
        function(error) {
            let errorMsg = '';
            switch(error.code) {
                case error.PERMISSION_DENIED:
                    errorMsg = 'Location permission denied';
                    break;
                case error.POSITION_UNAVAILABLE:
                    errorMsg = 'Location information unavailable';
                    break;
                case error.TIMEOUT:
                    errorMsg = 'Location request timed out';
                    break;
            }
            document.getElementById('gpsStatus').innerHTML = '<i class="fas fa-exclamation-triangle"></i> GPS Error';
            document.getElementById('gpsStatus').className = 'badge bg-danger ms-2';
            Swal.fire('GPS Error', errorMsg, 'error');
        },
        {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 0
        }
    );
}

// Update display with location data
function updateLocationDisplay(position) {
    document.getElementById('latValue').innerHTML = position.coords.latitude.toFixed(6);
    document.getElementById('lngValue').innerHTML = position.coords.longitude.toFixed(6);
    document.getElementById('accuracyValue').innerHTML = position.coords.accuracy.toFixed(1) + ' m';
    document.getElementById('speedValue').innerHTML = (position.coords.speed ? (position.coords.speed * 3.6).toFixed(1) : '0') + ' km/h';
    document.getElementById('lastUpdate').innerHTML = new Date().toLocaleTimeString();
    document.getElementById('statusValue').innerHTML = 'Active';
}

// Send location to server
async function sendLocationToServer(lat, lng, accuracy, speed, heading) {
    if (!document.getElementById('shareLocation').checked) return;
    
    const formData = new FormData();
    formData.append('latitude', lat);
    formData.append('longitude', lng);
    formData.append('accuracy', accuracy);
    formData.append('speed', speed ? speed * 3.6 : 0);
    formData.append('heading', heading || 0);
    
    try {
        const response = await fetch('driver_update_location.php', {
            method: 'POST',
            body: formData
        });
        
        if (response.ok) {
            console.log('Location sent to server');
        }
    } catch (error) {
        console.error('Failed to send location:', error);
    }
}

// Start auto tracking
function startAutoTracking() {
    if (autoTrackInterval) clearInterval(autoTrackInterval);
    
    autoTrackInterval = setInterval(function() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    currentPosition = position;
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    
                    if (marker) {
                        marker.setLatLng([lat, lng]);
                        map.setView([lat, lng], 15);
                    }
                    
                    updateLocationDisplay(position);
                    sendLocationToServer(lat, lng, position.coords.accuracy, position.coords.speed, position.coords.heading);
                },
                function(error) {
                    console.error('Auto-track error:', error);
                },
                { enableHighAccuracy: true, timeout: 5000 }
            );
        }
    }, 10000); // Update every 10 seconds
    
    document.getElementById('autoTrackBtn').style.display = 'none';
    document.getElementById('stopTrackBtn').style.display = 'block';
    
    Swal.fire('Tracking Started', 'Your location will be updated automatically every 10 seconds', 'success');
}

// Stop auto tracking
function stopAutoTracking() {
    if (autoTrackInterval) {
        clearInterval(autoTrackInterval);
        autoTrackInterval = null;
    }
    
    document.getElementById('autoTrackBtn').style.display = 'block';
    document.getElementById('stopTrackBtn').style.display = 'none';
    
    Swal.fire('Tracking Stopped', 'Auto-tracking has been disabled', 'info');
}

// Toggle sidebar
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

// Auto request location on page load
document.addEventListener('DOMContentLoaded', function() {
    getCurrentLocation();
});

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    if (autoTrackInterval) {
        clearInterval(autoTrackInterval);
    }
});
</script>

<?php include 'includes/footer_main.php'; ?>