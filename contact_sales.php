<?php
/**
 * =====================================================
 * CONTACT SALES - TrackMaster Logistics
 * Professional sales inquiry page for businesses
 * =====================================================
 */

require_once 'includes/config.php';

$page_title = 'Contact Sales - TrackMaster Logistics';

// Handle form submission
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company_name = sanitize($_POST['company_name']);
    $contact_name = sanitize($_POST['contact_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $employee_count = sanitize($_POST['employee_count']);
    $monthly_shipments = sanitize($_POST['monthly_shipments']);
    $interest = $_POST['interest'] ?? [];
    $message = sanitize($_POST['message']);
    $newsletter = isset($_POST['newsletter']) ? 1 : 0;
    
    // Validation
    if (empty($company_name) || empty($contact_name) || empty($email) || empty($phone)) {
        $error = "Please fill in all required fields";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } else {
        // In production, you would:
        // 1. Save to database
        // 2. Send email to sales team
        // 3. Add to CRM
        
        $success = "Thank you for your interest! Our sales team will contact you within 24 hours.";
        
        // Optional: Send email
        // mail("sales@trackmaster.com", "New Sales Inquiry", $message, "From: $email");
    }
}

include 'includes/header_main.php';
?>

<!-- Hero Section -->
<section class="sales-hero py-5" style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8 text-white">
                <h1 class="display-4 fw-bold mb-4">
                    <i class="fas fa-chart-line me-3"></i>
                    Scale Your Logistics With TrackMaster
                </h1>
                <p class="lead text-white-50 mb-4">
                    Join hundreds of businesses across Cameroon that trust TrackMaster for their logistics needs.
                    Get custom solutions tailored to your business size and requirements.
                </p>
                <div class="d-flex gap-3">
                    <div class="bg-white bg-opacity-10 rounded-3 p-3">
                        <h3 class="text-warning fw-bold mb-0">500+</h3>
                        <small class="text-white-50">Business Clients</small>
                    </div>
                    <div class="bg-white bg-opacity-10 rounded-3 p-3">
                        <h3 class="text-warning fw-bold mb-0">50K+</h3>
                        <small class="text-white-50">Shipments/Year</small>
                    </div>
                    <div class="bg-white bg-opacity-10 rounded-3 p-3">
                        <h3 class="text-warning fw-bold mb-0">98%</h3>
                        <small class="text-white-50">Delivery Success</small>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 text-center">
                <img src="https://via.placeholder.com/300x300/ffffff/0a2a44?text=Sales" alt="Sales" class="img-fluid rounded-circle bg-white p-2" style="max-width: 250px;">
            </div>
        </div>
    </div>
</section>

<!-- Main Content -->
<div class="container py-5">
    <div class="row">
        <!-- Contact Form -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-lg">
                <div class="card-header bg-white py-4">
                    <h3 class="fw-bold mb-0">
                        <i class="fas fa-handshake me-2" style="color: var(--secondary);"></i>
                        Request Sales Consultation
                    </h3>
                </div>
                <div class="card-body p-4">
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo $success; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" id="salesForm">
                        <!-- Company Information -->
                        <h5 class="text-primary mb-3">Company Information</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label">Company Name *</label>
                                <input type="text" name="company_name" class="form-control form-control-lg" 
                                       value="<?php echo $_POST['company_name'] ?? ''; ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Contact Person *</label>
                                <input type="text" name="contact_name" class="form-control form-control-lg" 
                                       value="<?php echo $_POST['contact_name'] ?? ''; ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Business Email *</label>
                                <input type="email" name="email" class="form-control form-control-lg" 
                                       value="<?php echo $_POST['email'] ?? ''; ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone Number *</label>
                                <input type="tel" name="phone" class="form-control form-control-lg" 
                                       value="<?php echo $_POST['phone'] ?? ''; ?>" required>
                            </div>
                        </div>
                        
                        <!-- Business Size -->
                        <h5 class="text-primary mb-3">Business Details</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label">Company Size</label>
                                <select name="employee_count" class="form-select form-select-lg">
                                    <option value="1-10">1-10 employees</option>
                                    <option value="11-50">11-50 employees</option>
                                    <option value="51-200">51-200 employees</option>
                                    <option value="201-500">201-500 employees</option>
                                    <option value="500+">500+ employees</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Monthly Shipments</label>
                                <select name="monthly_shipments" class="form-select form-select-lg">
                                    <option value="<100">Less than 100</option>
                                    <option value="100-500">100-500</option>
                                    <option value="501-1000">501-1000</option>
                                    <option value="1001-5000">1001-5000</option>
                                    <option value="5000+">5000+</option>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Interests -->
                        <h5 class="text-primary mb-3">I'm interested in:</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="interest[]" value="tracking" id="tracking">
                                    <label class="form-check-label" for="tracking">
                                        Real-time tracking
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="interest[]" value="fleet" id="fleet">
                                    <label class="form-check-label" for="fleet">
                                        Fleet management
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="interest[]" value="api" id="api">
                                    <label class="form-check-label" for="api">
                                        API integration
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="interest[]" value="reports" id="reports">
                                    <label class="form-check-label" for="reports">
                                        Analytics & reports
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="interest[]" value="driver" id="driver">
                                    <label class="form-check-label" for="driver">
                                        Driver management
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="interest[]" value="custom" id="custom">
                                    <label class="form-check-label" for="custom">
                                        Custom solution
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Message -->
                        <div class="mb-4">
                            <label class="form-label">Tell us about your logistics needs</label>
                            <textarea name="message" class="form-control" rows="5" 
                                      placeholder="Describe your business requirements, challenges, and goals..."><?php echo $_POST['message'] ?? ''; ?></textarea>
                        </div>
                        
                        <!-- Newsletter -->
                        <div class="mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="newsletter" id="newsletter" checked>
                                <label class="form-check-label" for="newsletter">
                                    Subscribe to our newsletter for logistics insights and updates
                                </label>
                            </div>
                        </div>
                        
                        <!-- Submit -->
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg py-3">
                                <i class="fas fa-paper-plane me-2"></i>
                                Request Sales Consultation
                            </button>
                        </div>
                        
                        <p class="text-muted small text-center mt-3">
                            <i class="fas fa-lock me-1"></i>
                            Your information is secure. We'll respond within 24 hours.
                        </p>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Why Choose Us -->
            <div class="card border-0 shadow-lg mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-4">
                        <i class="fas fa-medal me-2" style="color: var(--secondary);"></i>
                        Why TrackMaster?
                    </h5>
                    
                    <div class="d-flex mb-3">
                        <div class="me-3">
                            <i class="fas fa-check-circle fa-2x text-success"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-1">Enterprise Grade</h6>
                            <p class="text-muted small">Scalable solutions for businesses of all sizes</p>
                        </div>
                    </div>
                    
                    <div class="d-flex mb-3">
                        <div class="me-3">
                            <i class="fas fa-check-circle fa-2x text-success"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-1">24/7 Support</h6>
                            <p class="text-muted small">Dedicated account managers for business clients</p>
                        </div>
                    </div>
                    
                    <div class="d-flex mb-3">
                        <div class="me-3">
                            <i class="fas fa-check-circle fa-2x text-success"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-1">Custom Integration</h6>
                            <p class="text-muted small">API access and custom features available</p>
                        </div>
                    </div>
                    
                    <div class="d-flex">
                        <div class="me-3">
                            <i class="fas fa-check-circle fa-2x text-success"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-1">Data Security</h6>
                            <p class="text-muted small">Enterprise-grade encryption and security</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Contact Info -->
            <div class="card border-0 shadow-lg mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-4">
                        <i class="fas fa-phone-alt me-2" style="color: var(--secondary);"></i>
                        Direct Contact
                    </h5>
                    
                    <div class="mb-3">
                        <div class="d-flex align-items-center mb-2">
                            <i class="fas fa-phone me-3 text-primary"></i>
                            <div>
                                <small class="text-muted">Sales Hotline</small>
                                <h6 class="mb-0">+237 123 456 789</h6>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex align-items-center mb-2">
                            <i class="fas fa-envelope me-3 text-primary"></i>
                            <div>
                                <small class="text-muted">Email</small>
                                <h6 class="mb-0">nikeflexy@trackmaster.cm</h6>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex align-items-center mb-2">
                            <i class="fas fa-clock me-3 text-primary"></i>
                            <div>
                                <small class="text-muted">Business Hours</small>
                                <h6 class="mb-0">Mon-Fri: 8:00 - 18:00</h6>
                                <h6 class="mb-0">Sat: 9:00 - 15:00</h6>
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="d-flex justify-content-around">
                        <a href="#" class="text-primary"><i class="fab fa-whatsapp fa-2x"></i></a>
                        <a href="#" class="text-primary"><i class="fab fa-linkedin fa-2x"></i></a>
                        <a href="#" class="text-primary"><i class="fab fa-twitter fa-2x"></i></a>
                        <a href="#" class="text-primary"><i class="fab fa-facebook fa-2x"></i></a>
                    </div>
                </div>
            </div>
            
            <!-- Testimonial -->
            <div class="card border-0 shadow-lg bg-primary text-white">
                <div class="card-body p-4">
                    <i class="fas fa-quote-left fa-3x text-white-50 mb-3"></i>
                    <p class="mb-3">"TrackMaster transformed our logistics operations. Real-time tracking and detailed analytics helped us reduce delivery times by 40%."</p>
                    <div class="d-flex align-items-center">
                        <div class="bg-white text-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                            <span class="fw-bold">JD</span>
                        </div>
                        <div>
                            <h6 class="text-white mb-0">Jean Dupont</h6>
                            <small class="text-white-50">Logistics Director, ExpressCam</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Trust Badges -->
    <div class="row mt-5">
        <div class="col-12">
            <div class="card border-0 bg-light">
                <div class="card-body py-4">
                    <div class="row align-items-center">
                        <div class="col-md-2 text-center mb-3 mb-md-0">
                            <img src="https://via.placeholder.com/120x50/e9ecef/0a2a44?text=Trust+Badge" alt="Trust" class="img-fluid">
                        </div>
                        <div class="col-md-2 text-center mb-3 mb-md-0">
                            <img src="https://via.placeholder.com/120x50/e9ecef/0a2a44?text=Secure" alt="Secure" class="img-fluid">
                        </div>
                        <div class="col-md-2 text-center mb-3 mb-md-0">
                            <img src="https://via.placeholder.com/120x50/e9ecef/0a2a44?text=Cameroon" alt="Cameroon" class="img-fluid">
                        </div>
                        <div class="col-md-2 text-center mb-3 mb-md-0">
                            <img src="https://via.placeholder.com/120x50/e9ecef/0a2a44?text=ISO" alt="ISO" class="img-fluid">
                        </div>
                        <div class="col-md-2 text-center mb-3 mb-md-0">
                            <img src="https://via.placeholder.com/120x50/e9ecef/0a2a44?text=GDPR" alt="GDPR" class="img-fluid">
                        </div>
                        <div class="col-md-2 text-center">
                            <img src="https://via.placeholder.com/120x50/e9ecef/0a2a44?text=Partner" alt="Partner" class="img-fluid">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- FAQ Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-6 fw-bold text-primary">Frequently Asked Questions</h2>
            <p class="lead text-secondary">Common questions from business clients</p>
        </div>
        
        <div class="row">
            <div class="col-md-6 mb-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3">
                            <i class="fas fa-question-circle text-warning me-2"></i>
                            What are your pricing plans?
                        </h5>
                        <p class="text-secondary">We offer customized pricing based on your shipment volume and requirements. Contact our sales team for a personalized quote.</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6 mb-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3">
                            <i class="fas fa-question-circle text-warning me-2"></i>
                            Do you offer API access?
                        </h5>
                        <p class="text-secondary">Yes! Enterprise clients get full API access to integrate our tracking system with your existing software.</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6 mb-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3">
                            <i class="fas fa-question-circle text-warning me-2"></i>
                            What's your coverage area?
                        </h5>
                        <p class="text-secondary">We cover all major cities in Cameroon with plans to expand to Central Africa. See our coverage map for details.</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6 mb-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3">
                            <i class="fas fa-question-circle text-warning me-2"></i>
                            Do you offer training?
                        </h5>
                        <p class="text-secondary">All business plans include comprehensive training for your team, either on-site or via video conference.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Scripts -->
<script>
// Form validation and enhancement
document.getElementById('salesForm')?.addEventListener('submit', function(e) {
    const interests = document.querySelectorAll('input[name="interest[]"]:checked');
    if (interests.length === 0) {
        e.preventDefault();
        alert('Please select at least one interest area');
    }
});

// Phone number formatting
document.querySelector('input[name="phone"]')?.addEventListener('input', function(e) {
    let x = e.target.value.replace(/\D/g, '').match(/(\d{0,3})(\d{0,3})(\d{0,4})/);
    e.target.value = !x[2] ? x[1] : '(' + x[1] + ') ' + x[2] + (x[3] ? '-' + x[3] : '');
});

// Smooth scroll to form
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        document.querySelector(this.getAttribute('href'))?.scrollIntoView({
            behavior: 'smooth'
        });
    });
});
</script>

<style>
/* Custom styles for contact sales */
.sales-hero {
    position: relative;
    overflow: hidden;
}

.sales-hero::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
    animation: rotate 30s linear infinite;
}

@keyframes rotate {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.form-control:focus, .form-select:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 0.25rem rgba(10, 42, 68, 0.25);
}

.btn-primary {
    transition: all 0.3s ease;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(10, 42, 68, 0.3);
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .sales-hero h1 {
        font-size: 2rem;
    }
}
</style>

<?php include 'includes/footer_main.php'; ?>