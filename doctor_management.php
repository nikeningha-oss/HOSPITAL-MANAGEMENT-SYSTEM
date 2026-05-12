<?php
session_start();
require 'db.php';

// Authentication - Only admins can access this page
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Search and filter functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Base query with COALESCE to ensure status always has a value
$sql = "SELECT *, COALESCE(status, 'active') AS status FROM doctors WHERE 1=1";
$params = [];

// Add search conditions
if (!empty($search)) {
    $sql .= " AND (name LIKE ? OR email LIKE ? OR specialization LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

// Add status filter
if (!empty($status_filter)) {
    $sql .= " AND status = ?";
    $params[] = $status_filter;
}

// Order by
$sql .= " ORDER BY name ASC";

// Prepare and execute
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Doctors - MediCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .doctor-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }
        .status-active {
            background-color: #d4edda;
            color: #155724;
        }
        .status-inactive {
            background-color: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>
    <?php include 'admin_navbar.php'; ?>
    
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-user-md me-2"></i>Manage Doctors</h2>
            <a href="edit_doctor.php?action=add" class="btn btn-success">
                <i class="fas fa-plus me-2"></i>Add New Doctor
            </a>
        </div>

        <!-- Search and Filter Form -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="get" class="row g-3">
                    <div class="col-md-6">
                        <div class="input-group">
                            <input type="text" class="form-control" name="search" placeholder="Search by name, email or specialization" value="<?= htmlspecialchars($search) ?>">
                            <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <select class="form-select" name="status">
                            <option value="">All Statuses</option>
                            <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $status_filter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Doctors Table -->
        <div class="card">
            <div class="card-body">
                <?php if (!empty($doctors)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Photo</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Specialization</th>
                                    <th>Phone</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($doctors as $doctor): ?>
                                    <tr>
                                        <td>
                                            <?php if (!empty($doctor['photo'])): ?>
                                                <img src="../uploads/doctors/<?= htmlspecialchars($doctor['photo']) ?>" class="doctor-avatar" alt="Doctor Photo">
                                            <?php else: ?>
                                                <div class="doctor-avatar bg-light d-flex align-items-center justify-content-center">
                                                    <i class="fas fa-user-md text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($doctor['name']) ?></td>
                                        <td><?= htmlspecialchars($doctor['email']) ?></td>
                                        <td><?= htmlspecialchars($doctor['specialization']) ?></td>
                                        <td><?= htmlspecialchars($doctor['phone'] ?? 'N/A') ?></td>
                                        <td>
                                            <span class="badge rounded-pill status-<?= $doctor['status'] ?? 'active' ?>">
                                                <?= ucfirst($doctor['status'] ?? 'Active') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="edit_doctor.php?id=<?= $doctor['id'] ?>" class="btn btn-sm btn-primary me-1">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button class="btn btn-sm btn-danger" onclick="confirmDelete(<?= $doctor['id'] ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center py-4">No doctors found</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function confirmDelete(doctorId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `delete_doctor.php?id=${doctorId}`;
                }
            });
        }
    </script>
</body>
</html>