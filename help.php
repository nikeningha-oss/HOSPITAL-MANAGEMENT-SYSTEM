<?php
/**
 * =====================================================
 * HELP & SUPPORT - Shared by ALL users
 * =====================================================
 */

require_once 'includes/config.php';

$page_title = 'Help & Support';

// Determine which header to use
if (isAdmin()) {
    include 'includes/header_admin.php';
} elseif (isDriver()) {
    include 'includes/header_driver.php';
} elseif (isCustomer()) {
    include 'includes/header_customer.php';
} else {
    include 'includes/header_main.php';
}
?>

<div class="container-fluid">
    <h2 class="mb-4">
        <i class="fas fa-question-circle me-2" style="color: var(--secondary);"></i>
        Help & Support
    </h2>
    
    <div class="row">
        <div class="col-md-8">
            <!-- FAQ Section -->
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-question me-2"></i>
                    Frequently Asked Questions
                </div>
                <div class="card-body">
                    <div class="accordion" id="faqAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                    How do I track my shipment?
                                </button>
                            </h2>
                            <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Go to the <a href="track.php">Track Shipment</a> page and enter your tracking number. You'll see real-time updates of your shipment's location and status.
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                    What do the different statuses mean?
                                </button>
                            </h2>
                            <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    <ul class="mb-0">
                                        <li><span class="badge bg-warning">Pending</span> - Shipment registered but not yet picked up</li>
                                        <li><span class="badge bg-info">In Transit</span> - Shipment is on the way</li>
                                        <li><span class="badge bg-success">Delivered</span> - Shipment has been delivered</li>
                                        <li><span class="badge bg-danger">Delayed</span> - Shipment is experiencing delays</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                    How can I contact support?
                                </button>
                            </h2>
                            <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    You can reach our support team via:
                                    <ul class="mt-2 mb-0">
                                        <li>Email: support@trackmaster.com</li>
                                        <li>Phone: +237 123 456 789</li>
                                        <li>WhatsApp: +237 123 456 789</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                                    How do I update my profile information?
                                </button>
                            </h2>
                            <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Go to your <a href="profile.php">Profile</a> page where you can update your personal information and change your password.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Video Tutorials -->
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-video me-2"></i>
                    Video Tutorials
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <i class="fas fa-play-circle fa-3x text-primary mb-3"></i>
                                    <h6>How to Track a Shipment</h6>
                                    <button class="btn btn-sm btn-outline-primary">Watch Video</button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <i class="fas fa-play-circle fa-3x text-primary mb-3"></i>
                                    <h6>Understanding Status Updates</h6>
                                    <button class="btn btn-sm btn-outline-primary">Watch Video</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <!-- Contact Card -->
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-headset me-2"></i>
                    Contact Support
                </div>
                <div class="card-body text-center">
                    <i class="fas fa-user-headset fa-4x text-primary mb-3"></i>
                    <h5>24/7 Customer Support</h5>
                    <p class="text-muted small">We're here to help you anytime</p>
                    
                    <div class="list-group list-group-flush text-start mb-3">
                        <div class="list-group-item">
                            <i class="fas fa-phone me-2 text-primary"></i>
                            <strong>Phone:</strong> +237 123 456 789
                        </div>
                        <div class="list-group-item">
                            <i class="fas fa-envelope me-2 text-primary"></i>
                            <strong>Email:</strong> support@trackmaster.com
                        </div>
                        <div class="list-group-item">
                            <i class="fab fa-whatsapp me-2 text-success"></i>
                            <strong>WhatsApp:</strong> +237 123 456 789
                        </div>
                    </div>
                    
                    <a href="contact.php" class="btn btn-primary w-100">
                        <i class="fas fa-paper-plane me-2"></i>Send Message
                    </a>
                </div>
            </div>
            
            <!-- Quick Links -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-link me-2"></i>
                    Quick Links
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <a href="track.php" class="list-group-item list-group-item-action">
                            <i class="fas fa-search me-2"></i>Track Shipment
                        </a>
                        <a href="faq.php" class="list-group-item list-group-item-action">
                            <i class="fas fa-question-circle me-2"></i>FAQ
                        </a>
                        <a href="guide.php" class="list-group-item list-group-item-action">
                            <i class="fas fa-book me-2"></i>User Guide
                        </a>
                        <a href="contact.php" class="list-group-item list-group-item-action">
                            <i class="fas fa-envelope me-2"></i>Contact Us
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer_main.php'; ?>