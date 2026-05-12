<?php
session_start();
require 'db.php';

// Initialize all variables at the top
$alert = ['type' => '', 'message' => ''];
$patient_code = '';
$invoice_data = [];
$patient_info = [];
$total_price = 0;
$email_sent = false;

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: staff_login.php");
    exit();
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("CSRF token validation failed");
    }

    if (isset($_POST['generate_invoice'])) {
        $patient_code = trim($_POST['patient_code']);
        
        if (!preg_match('/^[A-Z0-9]{6,10}$/', $patient_code)) {
            $alert = ['type' => 'danger', 'message' => 'Invalid patient code format'];
        } else {
            try {
                // Fetch patient information
                $stmt = $pdo->prepare("
                    SELECT id as patient_id, full_name, email, telephone as phone 
                    FROM patients WHERE patient_code = ?
                ");
                $stmt->execute([$patient_code]);
                $patient_info = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($patient_info) {
                    // Fetch services for the patient
                    $stmt = $pdo->prepare("
                        SELECT s.service_id, s.service_name, s.price, s.description, 
                               ps.date_recorded, ps.notes as service_notes
                        FROM services s 
                        JOIN patient_services ps ON s.service_id = ps.service_id 
                        WHERE ps.patient_id = ?
                        ORDER BY ps.date_recorded DESC
                    ");
                    $stmt->execute([$patient_info['patient_id']]);
                    
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $invoice_data[] = $row;
                        $total_price += $row['price'];
                    }
                    
                    if (empty($invoice_data)) {
                        $alert = ['type' => 'warning', 'message' => 'No services found for this patient'];
                    }
                } else {
                    $alert = ['type' => 'danger', 'message' => 'Patient not found'];
                }
            } catch (PDOException $e) {
                $alert = ['type' => 'danger', 'message' => 'Database error: ' . $e->getMessage()];
            }
        }
    }
    elseif (isset($_POST['send_email'])) {
        $patient_code = $_POST['patient_code'];
        $patient_email = filter_var($_POST['patient_email'], FILTER_VALIDATE_EMAIL);
        $patient_name = $_POST['patient_name'];
        $invoice_html = $_POST['invoice_html'];
        
        if (!$patient_email) {
            $alert = ['type' => 'danger', 'message' => 'Invalid email address'];
        } else {
            try {
                require 'vendor/autoload.php';
                $mail = new PHPMailer(true);
                
                // Email configuration
                $mail->isSMTP();
                $mail->Host = 'smtp.example.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'billing@medicare.com';
                $mail->Password = 'your_password';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;
                
                // Email content
                $mail->setFrom('billing@medicare.com', 'MediCare Billing');
                $mail->addAddress($patient_email, $patient_name);
                $mail->isHTML(true);
                
                // Generate invoice number
                $invoice_number = 'INV-' . date('Ymd') . '-' . str_pad($patient_info['patient_id'], 6, '0', STR_PAD_LEFT);
                $mail->Subject = "Invoice from MediCare - #$invoice_number";
                $mail->Body = $invoice_html;
                
                if ($mail->send()) {
                    $alert = ['type' => 'success', 'message' => 'Invoice sent to ' . htmlspecialchars($patient_email)];
                    $email_sent = true;
                    
                    // Record invoice in database
                    $stmt = $pdo->prepare("
                        INSERT INTO invoices (invoice_number, patient_id, total_amount, sent_date, sent_via) 
                        VALUES (?, ?, ?, NOW(), 'email')
                    ");
                    $stmt->execute([$invoice_number, $patient_info['patient_id'], $total_price]);
                    $invoice_id = $pdo->lastInsertId();
                    
                    // Record invoice items
                    foreach ($invoice_data as $item) {
                        $stmt = $pdo->prepare("
                            INSERT INTO invoice_items (invoice_id, service_id, price) 
                            VALUES (?, ?, ?)
                        ");
                        $stmt->execute([$invoice_id, $item['service_id'], $item['price']]);
                    }
                }
            } catch (Exception $e) {
                $alert = ['type' => 'danger', 'message' => 'Failed to send email: ' . $e->getMessage()];
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Management - MediCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-print-css/css/bootstrap-print.min.css" media="print">
    
    <style>
        :root {
            --hospital-blue: #1a8cff;
            --hospital-teal: #20c997;
        }
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .invoice-container {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .invoice-header {
            border-bottom: 2px solid var(--hospital-blue);
            padding-bottom: 1rem;
            margin-bottom: 2rem;
        }
        .hospital-logo {
            max-height: 80px;
        }
        .patient-info-card {
            background-color: #f0f9ff;
            border-left: 4px solid var(--hospital-blue);
            border-radius: 5px;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }
        .table th {
            background-color: #f8f9fa;
        }
        .total-row {
            font-weight: bold;
            background-color: #f8f9fa;
        }
        .action-buttons {
            margin-top: 2rem;
        }
        .btn-print {
            background-color: var(--hospital-teal);
            border-color: var(--hospital-teal);
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background-color: white !important;
                font-size: 12pt;
            }
            .invoice-container {
                box-shadow: none;
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-hospital me-2 text-primary"></i>MediCare
            </a>
            <div class="d-flex align-items-center">
                <span class="me-3"><?= htmlspecialchars($_SESSION['user_name'] ?? 'User') ?></span>
                <a href="logout.php" class="btn btn-outline-danger btn-sm">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </div>
    </nav>

    <div class="container">
        <?php if (!empty($alert['message'])): ?>
            <div class="alert alert-<?= $alert['type'] ?> alert-dismissible fade show">
                <?= $alert['message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-12">
                <div class="card no-print">
                    <div class="card-body">
                        <h2 class="card-title"><i class="fas fa-file-invoice me-2"></i>Invoice Generator</h2>
                        <form method="POST" class="row g-3 mt-3">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <div class="col-md-8">
                                <label for="patient_code" class="form-label">Patient Code</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="patient_code" name="patient_code" 
                                           value="<?= htmlspecialchars($patient_code) ?>" required
                                           pattern="[A-Z0-9]{6,10}" title="6-10 uppercase letters/numbers">
                                    <button class="btn btn-primary" type="submit" name="generate_invoice">
                                        <i class="fas fa-search me-1"></i> Search
                                    </button>
                                </div>
                                <small class="form-text text-muted">Format: 6-10 uppercase letters/numbers</small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Quick Actions</label>
                                <a href="patient_search.php" class="btn btn-outline-secondary w-100">
                                    <i class="fas fa-search me-1"></i> Find Patient
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <?php if (!empty($invoice_data)): ?>
                <div class="invoice-container mt-4" id="invoiceContent">
                    <!-- Invoice Header -->
                    <div class="invoice-header">
                        <div class="row">
                            <div class="col-md-6">
                                <img src="assets/hospital-logo.png" alt="MediCare Logo" class="hospital-logo mb-3">
                                <h3>Invoice</h3>
                                <p class="text-muted">Invoice #<?= 'INV-' . date('Ymd') . '-' . str_pad($patient_info['patient_id'], 6, '0', STR_PAD_LEFT) ?></p>
                            </div>
                            <div class="col-md-6 text-end">
                                <p><strong>Date:</strong> <?= date('F j, Y') ?></p>
                                <p><strong>Due Date:</strong> <?= date('F j, Y', strtotime('+15 days')) ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Patient Information -->
                    <div class="patient-info-card">
                        <div class="row">
                            <div class="col-md-6">
                                <h5>Bill To:</h5>
                                <p class="mb-1"><strong><?= htmlspecialchars($patient_info['full_name']) ?></strong></p>
                                <p class="mb-1">Patient Code: <?= htmlspecialchars($patient_code) ?></p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Email:</strong> <?= htmlspecialchars($patient_info['email']) ?></p>
                                <p class="mb-1"><strong>Phone:</strong> <?= htmlspecialchars($patient_info['phone']) ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Invoice Table -->
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Service</th>
                                    <th>Description</th>
                                    <th>Date</th>
                                    <th class="text-end">Price (FCFA)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($invoice_data as $index => $item): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= htmlspecialchars($item['service_name']) ?></td>
                                    <td><?= htmlspecialchars($item['description']) ?></td>
                                    <td><?= date('M j, Y', strtotime($item['date_recorded'])) ?></td>
                                    <td class="text-end"><?= number_format($item['price'], 2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <tr class="total-row">
                                    <td colspan="4" class="text-end"><strong>Total:</strong></td>
                                    <td class="text-end"><strong><?= number_format($total_price, 2) ?></strong></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Payment Information -->
                    <div class="mt-4">
                        <h5>Payment Information</h5>
                        <p>Please make payment to the following account:</p>
                        <div class="row">
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Bank:</strong> United Bank for Africa</p>
                                <p class="mb-1"><strong>Account Name:</strong> MediCare Hospital</p>
                                <p class="mb-1"><strong>Account Number:</strong> 1234567890</p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Payment Due:</strong> <?= date('F j, Y', strtotime('+15 days')) ?></p>
                                <p class="mb-1"><strong>Late Fee:</strong> 5% after due date</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Thank You Note -->
                    <div class="mt-4 text-center">
                        <p>Thank you for choosing MediCare. Please contact us if you have any questions.</p>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="action-buttons no-print">
                    <div class="d-flex justify-content-between">
                        <div>
                            <button onclick="window.print()" class="btn btn-print me-2">
                                <i class="fas fa-print me-1"></i> Print Invoice
                            </button>
                            <button class="btn btn-outline-secondary me-2" id="downloadPdf">
                                <i class="fas fa-file-pdf me-1"></i> Download PDF
                            </button>
                        </div>
                        <div>
                            <?php if (!$email_sent && !empty($patient_info['email'])): ?>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <input type="hidden" name="patient_code" value="<?= htmlspecialchars($patient_code) ?>">
                                <input type="hidden" name="patient_email" value="<?= htmlspecialchars($patient_info['email']) ?>">
                                <input type="hidden" name="patient_name" value="<?= htmlspecialchars($patient_info['full_name']) ?>">
                                <input type="hidden" name="invoice_html" value="<?= htmlspecialchars('
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                                <tr>
                                                    <th>Service</th>
                                                    <th>Description</th>
                                                    <th>Date</th>
                                                    <th>Price (FCFA)</th>
                                                </tr>
                                            </thead>
                                            <tbody>'.
                                                implode('', array_map(function($item) {
                                                    return '
                                                    <tr>
                                                        <td>'.htmlspecialchars($item['service_name']).'</td>
                                                        <td>'.htmlspecialchars($item['description']).'</td>
                                                        <td>'.date('M j, Y', strtotime($item['date_recorded'])).'</td>
                                                        <td>'.number_format($item['price'], 2).'</td>
                                                    </tr>';
                                                }, $invoice_data))
                                            .'</tbody>
                                        </table>
                                    </div>
                                    <div class="total-row">
                                        <p><strong>Total: FCFA '.number_format($total_price, 2).'</strong></p>
                                    </div>'
                                ) ?>">
                                <button type="submit" name="send_email" class="btn btn-primary">
                                    <i class="fas fa-paper-plane me-1"></i> Send via Email
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Download as PDF
        document.getElementById('downloadPdf').addEventListener('click', function() {
            const element = document.getElementById('invoiceContent');
            const opt = {
                margin: 10,
                filename: 'invoice_<?= $patient_code ?>_<?= date('Y-m-d') ?>.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2 },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };
            
            html2pdf().set(opt).from(element).save();
            
            Swal.fire({
                position: 'top-end',
                icon: 'success',
                title: 'PDF download started',
                showConfirmButton: false,
                timer: 1500
            });
        });
        
        // Print button
        document.querySelector('button[onclick="window.print()"]').addEventListener('click', function() {
            setTimeout(() => { window.print(); }, 200);
        });
        
        // Show success message after email sent
        <?php if ($email_sent): ?>
        Swal.fire({
            position: 'top-end',
            icon: 'success',
            title: 'Email sent successfully',
            showConfirmButton: false,
            timer: 1500
        });
        <?php endif; ?>

        // Client-side form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const patientCode = document.getElementById('patient_code').value;
            if (!/^[A-Z0-9]{6,10}$/.test(patientCode)) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid Patient Code',
                    text: 'Please enter a valid 6-10 character code (uppercase letters/numbers only)'
                });
            }
        });
    </script>
</body>
</html>