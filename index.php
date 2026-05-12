<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediCare Hospital</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- AOS CSS -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <style>
        :root {
            --primary-blue: #1a8cff;
            --primary-teal: #20c997;
            --dark-bg: #343a40;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-image: url('background.avif');
            background-size: cover;
            background-attachment: fixed;
            background-position: center;
            color: #333;
            margin: 0;
            padding-top: 56px;
        }
        
        .navbar {
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            background-color: rgba(52, 58, 64, 0.95) !important;
            backdrop-filter: blur(5px);
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }
        
        .section {
            padding: 80px 0;
        }
        
        .section-title {
            position: relative;
            margin-bottom: 50px;
            padding-bottom: 15px;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            left: 50%;
            bottom: 0;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: var(--primary-teal);
        }
        
        .card {
            border: none;
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            height: 100%;
        }
        
        .card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.12);
        }
        
        .card-img-top {
            height: 200px;
            object-fit: cover;
        }
        
        .icon {
            font-size: 2.5rem;
            color: var(--primary-blue);
            margin-bottom: 15px;
        }
        
        .about-container {
            background-color: rgba(255, 255, 255, 0.9);
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .btn-primary {
            background-color: var(--primary-blue);
            border-color: var(--primary-blue);
        }
        
        .btn-secondary {
            background-color: var(--primary-teal);
            border-color: var(--primary-teal);
        }
        
        footer {
            background-color: var(--dark-bg);
            color: white;
            padding: 50px 0 20px;
        }
        
        .footer-icons a {
            color: white;
            font-size: 1.5rem;
            margin: 0 15px;
            transition: all 0.3s;
        }
        
        .footer-icons a:hover {
            color: var(--primary-teal);
            transform: translateY(-5px);
        }
        
        .footer-links a {
            color: white;
            text-decoration: none;
            margin: 0 10px;
        }
        
        .footer-links a:hover {
            color: var(--primary-teal);
        }
        
        .invoice-btn {
            background-color: #ff6b6b;
            border-color: #ff6b6b;
            margin-left: 10px;
        }
        
        .invoice-btn:hover {
            background-color: #ff5252;
            border-color: #ff5252;
        }
    </style>
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-hospital me-2"></i>MediCare
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link active" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="#about">About Us</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
                    <li class="nav-item">
                        <a class="btn btn-sm invoice-btn" href="invoice.php">
                            <i class="fas fa-file-invoice me-1"></i>Generate Invoice
                        </a>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                    <li class="nav-item">
                        <a class="btn btn-sm btn-primary" href="Admin_login.php">
                            <i class="fas fa-user-md me-1"></i>Admin
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Welcome Section -->
    <section class="section bg-light" id="welcome">
        <div class="container">
            <h2 class="text-center section-title" data-aos="fade-up">Welcome to MediCare Hospital</h2>
            <div class="row g-4 justify-content-center">
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card">
                        <img src="care1.avif" class="card-img-top" alt="Healthcare">
                        <div class="card-body text-center">
                            <i class="fas fa-heartbeat icon"></i>
                            <h5 class="card-title">Your Health is Our Priority</h5>
                            <p class="card-text">We are dedicated to providing the best healthcare services with compassion and excellence.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="card">
                        <img src="care2.avif" class="card-img-top" alt="Compassionate Care">
                        <div class="card-body text-center">
                            <i class="fas fa-hands-helping icon"></i>
                            <h5 class="card-title">Compassionate Care</h5>
                            <p class="card-text">Our staff is committed to treating you with the utmost care and respect.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="card">
                        <img src="care5.webp" class="card-img-top" alt="Excellence">
                        <div class="card-body text-center">
                            <i class="fas fa-award icon"></i>
                            <h5 class="card-title">Excellence in Service</h5>
                            <p class="card-text">Providing comprehensive healthcare solutions tailored to your unique needs.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Quality Care Section -->
    <section class="section" id="quality">
        <div class="container">
            <h2 class="text-center section-title" data-aos="fade-up">Quality Care</h2>
            <div class="row g-4 justify-content-center">
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card">
                        <img src="care4.webp" class="card-img-top" alt="Quality Staff">
                        <div class="card-body text-center">
                            <i class="fas fa-user-md icon"></i>
                            <h5 class="card-title">Qualified Staff</h5>
                            <p class="card-text">Our team of board-certified physicians and nurses are leaders in their fields.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="card">
                        <img src="care5.webp" class="card-img-top" alt="Patient Care">
                        <div class="card-body text-center">
                            <i class="fas fa-procedures icon"></i>
                            <h5 class="card-title">Patient-Centered Care</h5>
                            <p class="card-text">Your comfort and well-being are our top priorities at all times.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="card">
                        <img src="care2.avif" class="card-img-top" alt="Trust">
                        <div class="card-body text-center">
                            <i class="fas fa-hand-holding-heart icon"></i>
                            <h5 class="card-title">Building Trust</h5>
                            <p class="card-text">We believe in building lasting relationships based on trust and transparency.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Technology Section -->
    <section class="section bg-light" id="technology">
        <div class="container">
            <h2 class="text-center section-title" data-aos="fade-up">Advanced Technology</h2>
            <div class="row g-4 justify-content-center">
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card">
                        <img src="care5.webp" class="card-img-top" alt="Technology">
                        <div class="card-body text-center">
                            <i class="fas fa-microscope icon"></i>
                            <h5 class="card-title">Cutting-Edge Equipment</h5>
                            <p class="card-text">We use the latest medical technology for accurate diagnosis and treatment.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="card">
                        <img src="care4.webp" class="card-img-top" alt="Innovation">
                        <div class="card-body text-center">
                            <i class="fas fa-brain icon"></i>
                            <h5 class="card-title">Innovative Solutions</h5>
                            <p class="card-text">Leveraging technology to enhance patient outcomes and experiences.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="card">
                        <img src="care.webp" class="card-img-top" alt="Research">
                        <div class="card-body text-center">
                            <i class="fas fa-flask icon"></i>
                            <h5 class="card-title">Research & Development</h5>
                            <p class="card-text">Pioneering new treatments through continuous research and innovation.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Registration Section -->
    <section class="section" id="registration">
        <div class="container">
            <h2 class="text-center section-title" data-aos="fade-up">Join Our Team</h2>
            <div class="row g-4 justify-content-center">
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card">
                        <img src="care2.avif" class="card-img-top" alt="Doctor">
                        <div class="card-body text-center">
                            <i class="fas fa-user-md icon"></i>
                            <h5 class="card-title">Medical Professionals</h5>
                            <p class="card-text">Join our team of dedicated doctors and specialists.</p>
                            <div class="d-grid gap-2">
                                <a href="doctor_register.php" class="btn btn-primary">Register</a>
                                <a href="doctor_login.php" class="btn btn-secondary">Login</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="card">
                        <img src="care1.avif" class="card-img-top" alt="Staff">
                        <div class="card-body text-center">
                            <i class="fas fa-user-nurse icon"></i>
                            <h5 class="card-title">Hospital Staff</h5>
                            <p class="card-text">Become part of our supportive healthcare team.</p>
                            <div class="d-grid gap-2">
                                <a href="receptionist_register.php" class="btn btn-primary">Register</a>
                                <a href="receptionist_login.php" class="btn btn-secondary">Login</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="card">
                        <img src="care.webp" class="card-img-top" alt="Pharmacist">
                        <div class="card-body text-center">
                            <i class="fas fa-pills icon"></i>
                            <h5 class="card-title">Pharmacy Team</h5>
                            <p class="card-text">Join our pharmaceutical care specialists.</p>
                            <div class="d-grid gap-2">
                                <a href="pharmacist_register.php" class="btn btn-primary">Register</a>
                                <a href="pharmacist_login.php" class="btn btn-secondary">Login</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="section bg-light">
        <div class="container">
            <div class="about-container" data-aos="fade-up">
                <h2 class="text-center section-title">About MediCare Hospital</h2>
                <p class="lead text-center mb-4">
                    Excellence in healthcare with compassion at our core.
                </p>
                <div class="row">
                    <div class="col-md-6">
                        <h4><i class="fas fa-history me-2"></i>Our History</h4>
                        <p>created in 2025, MediCare Hospital has grown from a small community clinic to a leading regional healthcare provider, serving over 100,000 patients annually.</p>
                    </div>
                    <div class="col-md-6">
                        <h4><i class="fas fa-bullseye me-2"></i>Our Mission</h4>
                        <p>To provide exceptional, patient-centered care through clinical excellence, innovative technology, and compassionate service to all members of our community.</p>
                    </div>
                </div>
                <div class="row mt-4">
                    <div class="col-md-6">
                        <h4><i class="fas fa-eye me-2"></i>Our Vision</h4>
                        <p>To be recognized as the premier healthcare institution in the region, setting the standard for quality, safety, and patient satisfaction.</p>
                    </div>
                    <div class="col-md-6">
                        <h4><i class="fas fa-heart me-2"></i>Our Values</h4>
                        <p>Compassion, Integrity, Excellence, Teamwork, and Innovation guide every decision we make and every interaction we have.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="section">
        <div class="container">
            <div class="about-container" data-aos="fade-up">
                <h2 class="text-center section-title">Contact Us</h2>
                <div class="row">
                    <div class="col-md-6">
                        <h4><i class="fas fa-map-marker-alt me-2"></i>Location</h4>
                        <p>123 Health Avenue<br>Medical District, City 10001</p>
                        
                        <h4 class="mt-4"><i class="fas fa-phone me-2"></i>Phone</h4>
                        <p>Main: (123) 456-7890<br>Emergency: (123) 456-7891</p>
                        
                        <h4 class="mt-4"><i class="fas fa-envelope me-2"></i>Email</h4>
                        <p>info@medicarehospital.com<br>support@medicarehospital.com</p>
                    </div>
                    <div class="col-md-6">
                        <h4><i class="fas fa-clock me-2"></i>Hours</h4>
                        <p>Monday-Friday: 8:00 AM - 8:00 PM<br>
                        Saturday: 9:00 AM - 5:00 PM<br>
                        Emergency: 24/7</p>
                        
                        <h4 class="mt-4">Send Us a Message</h4>
                        <form action="process_contact.php" method="POST">
                            <div class="mb-3">
                                <input type="text" class="form-control" placeholder="Your Name" required>
                            </div>
                            <div class="mb-3">
                                <input type="email" class="form-control" placeholder="Your Email" required>
                            </div>
                            <div class="mb-3">
                                <textarea class="form-control" rows="4" placeholder="Your Message" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Send Message</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="row">
                <div class="col-md-4 text-center text-md-start">
                    <h5><i class="fas fa-hospital me-2"></i>MediCare Hospital</h5>
                    <p>Quality healthcare with compassion since 1995.</p>
                </div>
                <div class="col-md-4 text-center">
                    <div class="footer-icons mb-3">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                    </div>
                    <div class="footer-links">
                        <a href="privacy.php">Privacy Policy</a> | 
                        <a href="terms.php">Terms of Service</a>
                    </div>
                </div>
                <div class="col-md-4 text-center text-md-end">
                    <h5>Quick Links</h5>
                    <a href="index.php" class="d-block">Home</a>
                    <a href="#about" class="d-block">About Us</a>
                    <a href="#contact" class="d-block">Contact</a>
                </div>
            </div>
            <hr class="mt-4 bg-light">
            <div class="text-center">
                <p>&copy; 2025 MediCare Hospital. All Rights Reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Initialize AOS animation
        AOS.init({
            duration: 800,
            once: true
        });
        
        // Example SweetAlert for contact form submission
        document.querySelector('form')?.addEventListener('submit', function(e) {
            e.preventDefault();
            Swal.fire({
                title: 'Message Sent!',
                text: 'Thank you for contacting us. We will get back to you soon.',
                icon: 'success',
                confirmButtonColor: '#1a8cff'
            });
            this.reset();
        });
    </script>
</body>
</html>