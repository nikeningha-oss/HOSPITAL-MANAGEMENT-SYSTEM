<?php
/**
 * =====================================================
 * TRACKMASTER LOGISTICS - HOMEPAGE
 * Professional landing page for Cameroon Logistics
 * =====================================================
 */

require_once 'includes/config.php';

$page_title = 'TrackMaster Logistics - Cameroon\'s Premier Tracking Solution';

// Get some stats for the homepage
try {
    $total_shipments = $pdo->query("SELECT COUNT(*) FROM shipments")->fetchColumn();
    $total_delivered = $pdo->query("SELECT COUNT(*) FROM shipments WHERE status = 'delivered'")->fetchColumn();
    $total_customers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
    $total_drivers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'driver'")->fetchColumn();
} catch (PDOException $e) {
    $total_shipments = 0;
    $total_delivered = 0;
    $total_customers = 0;
    $total_drivers = 0;
}

include 'includes/header_main.php';
?>

<!-- Navigation Bar - ADDED ADMIN LOGIN BUTTON -->
<nav class="navbar navbar-expand-lg navbar-dark fixed-top" style="background-color: var(--primary);">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            <i class="fas fa-truck me-2"></i>Track<span style="color: var(--secondary);">Master</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarMain">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link active" href="index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#features">Features</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#how-it-works">How It Works</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="track.php">Track</a>
                </li>
            </ul>
            
            <div class="d-flex gap-2">
                <?php if (isLoggedIn()): ?>
                    <!-- User is logged in - show dashboard link -->
                    <?php if (isAdmin()): ?>
                        <a href="admin_dashboard.php" class="btn btn-warning">
                            <i class="fas fa-crown me-1"></i>Admin Dashboard
                        </a>
                    <?php elseif (isDriver()): ?>
                        <a href="driver_dashboard.php" class="btn btn-success">
                            <i class="fas fa-truck me-1"></i>Driver Dashboard
                        </a>
                    <?php else: ?>
                        <a href="customer_dashboard.php" class="btn btn-primary">
                            <i class="fas fa-user me-1"></i>My Dashboard
                        </a>
                    <?php endif; ?>
                    <a href="logout.php" class="btn btn-outline-light">
                        <i class="fas fa-sign-out-alt me-1"></i>Logout
                    </a>
                <?php else: ?>
                    <!-- Not logged in - show login/register options -->
                    <a href="login.php" class="btn btn-outline-light">
                        <i class="fas fa-sign-in-alt me-1"></i>Login
                    </a>
                    <a href="register.php" class="btn btn-warning">
                        <i class="fas fa-user-plus me-1"></i>Register
                    </a>
                    <!-- ADDED ADMIN LOGIN BUTTON -->
                    <a href="admin_login.php" class="btn btn-danger">
                        <i class="fas fa-crown me-1"></i>Admin
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- Hero Section with Cameroon Focus -->
<section class="hero-section position-relative overflow-hidden" style="margin-top: 56px;">
    <div class="container">
        <div class="row min-vh-100 align-items-center">
            <div class="col-lg-6 text-white" data-aos="fade-right">
                <h1 class="display-3 fw-bold mb-4">
                    Track Your Shipments Across 
                    <span class="text-warning">Cameroon</span> & Beyond
                </h1>
                <p class="lead mb-4 text-white-50">
                    Real-time logistics tracking system for businesses and individuals. 
                    Monitor your packages from Douala to Yaoundé, Garoua to Kribi.
                </p>
                <div class="d-flex gap-3 mb-4">
                    <a href="register.php" class="btn btn-warning btn-lg px-5 py-3 fw-bold">
                        <i class="fas fa-user-plus me-2"></i>Get Started
                    </a>
                    <a href="track.php" class="btn btn-outline-light btn-lg px-5 py-3 fw-bold">
                        <i class="fas fa-search me-2"></i>Track Package
                    </a>
                </div>
                
                <!-- Stats Row -->
                <div class="row g-4 mt-5">
                    <div class="col-4">
                        <div class="stat-box">
                            <h3 class="text-warning fw-bold mb-0"><?php echo number_format($total_shipments); ?>+</h3>
                            <p class="text-white-50 mb-0">Shipments</p>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="stat-box">
                            <h3 class="text-warning fw-bold mb-0"><?php echo number_format($total_customers); ?>+</h3>
                            <p class="text-white-50 mb-0">Happy Clients</p>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="stat-box">
                            <h3 class="text-warning fw-bold mb-0"><?php echo number_format($total_drivers); ?>+</h3>
                            <p class="text-white-50 mb-0">Active Drivers</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6" data-aos="fade-left">
                <!-- Animated Map Preview -->
                <div class="map-preview-card bg-white rounded-4 p-3 shadow-lg">
                    <div class="d-flex align-items-center mb-3">
                        <div class="live-indicator me-2"></div>
                        <span class="text-success fw-bold">LIVE TRACKING</span>
                        <span class="ms-auto text-muted small">
                            <i class="fas fa-map-marker-alt text-danger"></i> Cameroon
                        </span>
                    </div>
                    <div class="map-placeholder" id="heroMap" style="height: 300px; border-radius: 10px;"></div>
                    <div class="d-flex justify-content-between mt-3">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-circle text-success me-2" style="font-size: 10px;"></i>
                            <small class="text-muted">Active Vehicles</small>
                        </div>
                        <div class="d-flex align-items-center">
                            <i class="fas fa-circle text-warning me-2" style="font-size: 10px;"></i>
                            <small class="text-muted">In Transit</small>
                        </div>
                        <div class="d-flex align-items-center">
                            <i class="fas fa-circle text-danger me-2" style="font-size: 10px;"></i>
                            <small class="text-muted">Delayed</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Wave Divider -->
    <div class="wave-divider">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320">
            <path fill="#ffffff" fill-opacity="1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,154.7C960,171,1056,181,1152,170.7C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
        </svg>
    </div>
</section>

<!-- Features Section -->
<section id="features" class="features-section py-5">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <h2 class="display-5 fw-bold text-primary">Why Choose TrackMaster?</h2>
            <p class="lead text-secondary">Comprehensive logistics solutions tailored for Cameroon</p>
        </div>
        
        <div class="row g-4">
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                <div class="feature-card card border-0 shadow-sm h-100">
                    <div class="card-body text-center p-4">
                        <div class="feature-icon bg-primary bg-opacity-10 rounded-circle mx-auto mb-4">
                            <i class="fas fa-map-marked-alt fa-3x text-primary"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Real-Time GPS Tracking</h4>
                        <p class="text-secondary">Track your shipments in real-time with precise GPS location updates across all major Cameroonian cities.</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                <div class="feature-card card border-0 shadow-sm h-100">
                    <div class="card-body text-center p-4">
                        <div class="feature-icon bg-success bg-opacity-10 rounded-circle mx-auto mb-4">
                            <i class="fas fa-bell fa-3x text-success"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Instant Notifications</h4>
                        <p class="text-secondary">Get immediate alerts when your package status changes, arrives at hubs, or faces delays.</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                <div class="feature-card card border-0 shadow-sm h-100">
                    <div class="card-body text-center p-4">
                        <div class="feature-icon bg-warning bg-opacity-10 rounded-circle mx-auto mb-4">
                            <i class="fas fa-chart-line fa-3x text-warning"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Delivery Analytics</h4>
                        <p class="text-secondary">Comprehensive reports and analytics to optimize your shipping operations and reduce delays.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Cameroon Coverage Map Section -->
<section class="coverage-section py-5 bg-light">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6" data-aos="fade-right">
                <h2 class="display-6 fw-bold text-primary mb-4">
                    <i class="fas fa-map-marked-alt me-2 text-warning"></i>
                    Full Cameroon Coverage
                </h2>
                <p class="lead mb-4">We cover all major cities and regions across Cameroon</p>
                
                <div class="row g-3">
                    <div class="col-6">
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Douala</li>
                            <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Yaoundé</li>
                            <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Garoua</li>
                            <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Bamenda</li>
                            <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Maroua</li>
                        </ul>
                    </div>
                    <div class="col-6">
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Ngaoundéré</li>
                            <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Bafoussam</li>
                            <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Bertoua</li>
                            <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Kribi</li>
                            <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Ebolowa</li>
                        </ul>
                    </div>
                </div>
                
                <div class="mt-4">
                    <div class="d-flex align-items-center mb-3">
                        <i class="fas fa-truck fa-2x text-primary me-3"></i>
                        <div>
                            <h6 class="fw-bold mb-1">Express Delivery</h6>
                            <p class="text-secondary small mb-0">2-3 days between major cities</p>
                        </div>
                    </div>
                    <div class="d-flex align-items-center">
                        <i class="fas fa-clock fa-2x text-primary me-3"></i>
                        <div>
                            <h6 class="fw-bold mb-1">Standard Delivery</h6>
                            <p class="text-secondary small mb-0">3-5 days nationwide</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6" data-aos="fade-left">
                <div class="coverage-map card border-0 shadow-lg">
                    <div class="card-body p-3">
                        <div id="coverageMap" style="height: 400px; border-radius: 10px;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- How It Works -->
<section id="how-it-works" class="how-it-works py-5">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <h2 class="display-5 fw-bold text-primary">How It Works</h2>
            <p class="lead text-secondary">Three simple steps to start tracking</p>
        </div>
        
        <div class="row">
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                <div class="step-card text-center">
                    <div class="step-number mx-auto mb-4">1</div>
                    <h4 class="fw-bold mb-3">Create Account</h4>
                    <p class="text-secondary">Sign up for free and set up your profile in less than 2 minutes</p>
                </div>
            </div>
            
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                <div class="step-card text-center">
                    <div class="step-number mx-auto mb-4">2</div>
                    <h4 class="fw-bold mb-3">Create Shipment</h4>
                    <p class="text-secondary">Enter package details and get a unique tracking number</p>
                </div>
            </div>
            
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                <div class="step-card text-center">
                    <div class="step-number mx-auto mb-4">3</div>
                    <h4 class="fw-bold mb-3">Track in Real-Time</h4>
                    <p class="text-secondary">Monitor your package journey from pickup to delivery</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials -->
<section class="testimonials-section py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <h2 class="display-5 fw-bold text-primary">What Our Clients Say</h2>
            <p class="lead text-secondary">Trusted by businesses across Cameroon</p>
        </div>
        
        <div class="row">
            <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="100">
                <div class="testimonial-card card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="stars mb-3">
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                        </div>
                        <p class="mb-4">"TrackMaster has revolutionized how we ship products across Cameroon. Real-time tracking gives our customers peace of mind."</p>
                        <div class="d-flex align-items-center">
                            <div class="avatar bg-primary text-white rounded-circle me-3">JD</div>
                            <div>
                                <h6 class="fw-bold mb-0">Jean D.</h6>
                                <small class="text-secondary">Business Owner, Douala</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="200">
                <div class="testimonial-card card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="stars mb-3">
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                        </div>
                        <p class="mb-4">"Excellent service! The SMS notifications keep me updated on my packages from Yaoundé to Garoua. Very reliable."</p>
                        <div class="d-flex align-items-center">
                            <div class="avatar bg-success text-white rounded-circle me-3">FM</div>
                            <div>
                                <h6 class="fw-bold mb-0">Fatima M.</h6>
                                <small class="text-secondary">Shop Owner, Maroua</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="300">
                <div class="testimonial-card card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="stars mb-3">
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star-half-alt text-warning"></i>
                        </div>
                        <p class="mb-4">"The dashboard is intuitive and the support team is very responsive. Best logistics solution we've used in Cameroon."</p>
                        <div class="d-flex align-items-center">
                            <div class="avatar bg-info text-white rounded-circle me-3">PT</div>
                            <div>
                                <h6 class="fw-bold mb-0">Paul T.</h6>
                                <small class="text-secondary">Logistics Manager, Douala</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="cta-section py-5" style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);">
    <div class="container">
        <div class="row justify-content-center text-center text-white" data-aos="zoom-in">
            <div class="col-lg-8">
                <h2 class="display-5 fw-bold text-white mb-4">Ready to Start Tracking?</h2>
                <p class="lead text-white-50 mb-4">Join thousands of satisfied customers and streamline your logistics today</p>
                <div class="d-flex justify-content-center gap-3">
                    <a href="register.php" class="btn btn-warning btn-lg px-5 py-3 fw-bold">
                        <i class="fas fa-user-plus me-2"></i>Create Account
                    </a>
                    <a href="contact_sales.php" class="btn btn-outline-light btn-lg px-5 py-3 fw-bold">
                        <i class="fas fa-headset me-2"></i>Contact Sales
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="footer bg-dark text-white py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-4 mb-4">
                <h5 class="fw-bold mb-3">Track<span class="text-warning">Master</span></h5>
                <p class="text-white-50">Cameroon's premier logistics tracking solution. Real-time tracking, instant notifications, and complete visibility for your shipments.</p>
                <div class="social-links">
                    <a href="#" class="text-white me-3"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="text-white me-3"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="text-white me-3"><i class="fab fa-linkedin-in"></i></a>
                    <a href="#" class="text-white"><i class="fab fa-instagram"></i></a>
                </div>
            </div>
            
            <div class="col-lg-2 col-md-6 mb-4">
                <h6 class="fw-bold mb-3">Quick Links</h6>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="index.php" class="text-white-50 text-decoration-none">Home</a></li>
                    <li class="mb-2"><a href="track.php" class="text-white-50 text-decoration-none">Track</a></li>
                    <li class="mb-2"><a href="about.php" class="text-white-50 text-decoration-none">About Us</a></li>
                    <li class="mb-2"><a href="contact.php" class="text-white-50 text-decoration-none">Contact</a></li>
                </ul>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4">
                <h6 class="fw-bold mb-3">Services</h6>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none">Express Delivery</a></li>
                    <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none">Freight Shipping</a></li>
                    <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none">Warehousing</a></li>
                    <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none">Supply Chain</a></li>
                </ul>
            </div>
            
            <div class="col-lg-3">
                <h6 class="fw-bold mb-3">Contact Info</h6>
                <ul class="list-unstyled">
                    <li class="mb-2">
                        <i class="fas fa-map-marker-alt text-warning me-2"></i>
                        <span class="text-white-50">Bonanjo, Douala, Cameroon</span>
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-phone text-warning me-2"></i>
                        <span class="text-white-50">+237 123 456 789</span>
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-envelope text-warning me-2"></i>
                        <span class="text-white-50">info@trackmaster.cm</span>
                    </li>
                </ul>
            </div>
        </div>
        
        <hr class="border-secondary">
        
        <div class="row">
            <div class="col-12 text-center">
                <p class="text-white-50 small mb-0">
                    &copy; <?php echo date('Y'); ?> TrackMaster Logistics. All rights reserved. 
                    | <a href="#" class="text-white-50">Privacy Policy</a> 
                    | <a href="#" class="text-white-50">Terms of Service</a>
                </p>
            </div>
        </div>
    </div>
</footer>

<!-- Map Scripts -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
    // Initialize AOS
    AOS.init({
        duration: 1000,
        once: true
    });
    
    // Hero Map
    var heroMap = L.map('heroMap').setView([4.0511, 9.7679], 6);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap'
    }).addTo(heroMap);
    
    // Sample vehicle markers
    var vehicles = [
        { lat: 4.0511, lng: 9.7679, status: 'active' },
        { lat: 3.8480, lng: 11.5021, status: 'active' },
        { lat: 9.3000, lng: 13.3833, status: 'warning' },
        { lat: 5.9597, lng: 10.1458, status: 'active' }
    ];
    
    vehicles.forEach(function(v) {
        var color = v.status === 'active' ? '#2e7d32' : 
                   (v.status === 'warning' ? '#b85e00' : '#b71c1c');
        
        L.circleMarker([v.lat, v.lng], {
            radius: 6,
            color: color,
            weight: 2,
            fillColor: color,
            fillOpacity: 0.7
        }).addTo(heroMap);
    });
    
    // Coverage Map
    var coverageMap = L.map('coverageMap').setView([4.5, 11.5], 6);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(coverageMap);
    
    // Cameroon boundary
    L.rectangle([[2.0, 8.5], [13.0, 16.0]], {
        color: "#c49b3f",
        weight: 2,
        fill: false,
        dashArray: "5, 5"
    }).addTo(coverageMap);
    
    // City markers
    var cities = [
        { name: "Douala", lat: 4.0511, lng: 9.7679 },
        { name: "Yaoundé", lat: 3.8480, lng: 11.5021 },
        { name: "Garoua", lat: 9.3000, lng: 13.3833 },
        { name: "Bamenda", lat: 5.9597, lng: 10.1458 },
        { name: "Maroua", lat: 10.5833, lng: 14.3167 }
    ];
    
    cities.forEach(function(city) {
        L.marker([city.lat, city.lng])
            .addTo(coverageMap)
            .bindPopup(city.name);
    });
</script>

<style>
    /* Hero Section */
    .hero-section {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
        min-height: 100vh;
        position: relative;
    }
    
    .wave-divider {
        position: absolute;
        bottom: 0;
        left: 0;
        width: 100%;
        line-height: 0;
    }
    
    .stat-box h3 {
        font-size: 2.5rem;
    }
    
    /* Feature Cards */
    .feature-card {
        transition: all 0.3s ease;
    }
    
    .feature-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 20px 40px rgba(10, 42, 68, 0.15) !important;
    }
    
    .feature-icon {
        width: 100px;
        height: 100px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    /* Step Cards */
    .step-number {
        width: 60px;
        height: 60px;
        background: var(--primary);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        font-weight: 700;
    }
    
    /* Testimonials */
    .avatar {
        width: 50px;
        height: 50px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
    }
    
    /* Live Indicator */
    .live-indicator {
        width: 12px;
        height: 12px;
        background: #2e7d32;
        border-radius: 50%;
        animation: pulse-green 2s infinite;
    }
    
    @keyframes pulse-green {
        0% { box-shadow: 0 0 0 0 rgba(46, 125, 50, 0.7); }
        70% { box-shadow: 0 0 0 10px rgba(46, 125, 50, 0); }
        100% { box-shadow: 0 0 0 0 rgba(46, 125, 50, 0); }
    }
    
    /* Map Preview Card */
    .map-preview-card {
        backdrop-filter: blur(10px);
        background: rgba(255, 255, 255, 0.95) !important;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .hero-section {
            text-align: center;
        }
        
        .stat-box h3 {
            font-size: 1.8rem;
        }
    }
    
    /* Navbar brand spacing */
    .navbar {
        padding: 1rem 0;
    }
    
    .btn-danger {
        background-color: #dc3545;
        border-color: #dc3545;
    }
    
    .btn-danger:hover {
        background-color: #bb2d3b;
        border-color: #b02a37;
        transform: translateY(-2px);
    }
</style>

<?php include 'includes/footer_main.php'; ?>