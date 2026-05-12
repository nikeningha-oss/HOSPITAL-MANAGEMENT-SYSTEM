<?php
/**
 * =====================================================
 * ADMIN USERS MANAGEMENT
 * Complete user management for admins
 * =====================================================
 */

require_once 'includes/config.php';

// Check if user is admin
if (!isAdmin()) {
    redirect('/admin_login.php');
}

$page_title = 'Manage Users';

// Handle bulk actions
if (isset($_POST['bulk_action']) && isset($_POST['selected_users'])) {
    $action = $_POST['bulk_action'];
    $selected_users = $_POST['selected_users'];
    $ids = implode(',', array_map('intval', $selected_users));
    
    try {
        if ($action === 'approve') {
            $pdo->exec("UPDATE users SET is_active = 1, approval_status = 'approved' WHERE id IN ($ids) AND role != 'admin'");
            $_SESSION['flash_success'] = "Selected users approved successfully!";
        } elseif ($action === 'reject') {
            $pdo->exec("UPDATE users SET is_active = 0, approval_status = 'rejected' WHERE id IN ($ids) AND role != 'admin'");
            $_SESSION['flash_success'] = "Selected users rejected successfully!";
        } elseif ($action === 'delete') {
            $pdo->exec("DELETE FROM users WHERE id IN ($ids) AND role != 'admin'");
            $_SESSION['flash_success'] = "Selected users deleted successfully!";
        } elseif ($action === 'make_driver') {
            $pdo->exec("UPDATE users SET role = 'driver' WHERE id IN ($ids) AND role = 'customer'");
            $_SESSION['flash_success'] = "Selected users changed to driver role!";
        } elseif ($action === 'make_customer') {
            $pdo->exec("UPDATE users SET role = 'customer' WHERE id IN ($ids) AND role = 'driver'");
            $_SESSION['flash_success'] = "Selected users changed to customer role!";
        }
    } catch (Exception $e) {
        $_SESSION['flash_error'] = "Error processing bulk action: " . $e->getMessage();
    }
    
    redirect('/admin_users.php');
}

// Handle single user actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $user_id = (int)$_GET['id'];
    $action = $_GET['action'];
    
    try {
        if ($action === 'approve') {
            $pdo->prepare("UPDATE users SET is_active = 1, approval_status = 'approved' WHERE id = ?")->execute([$user_id]);
            $_SESSION['flash_success'] = "User approved successfully!";
        } elseif ($action === 'reject') {
            $reason = $_GET['reason'] ?? 'No reason provided';
            $pdo->prepare("UPDATE users SET is_active = 0, approval_status = 'rejected', rejection_reason = ? WHERE id = ?")->execute([$reason, $user_id]);
            $_SESSION['flash_success'] = "User rejected successfully!";
        } elseif ($action === 'activate') {
            $pdo->prepare("UPDATE users SET is_active = 1 WHERE id = ?")->execute([$user_id]);
            $_SESSION['flash_success'] = "User activated successfully!";
        } elseif ($action === 'deactivate') {
            $pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ?")->execute([$user_id]);
            $_SESSION['flash_success'] = "User deactivated successfully!";
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'")->execute([$user_id]);
            $_SESSION['flash_success'] = "User deleted successfully!";
        } elseif ($action === 'make_driver') {
            $pdo->prepare("UPDATE users SET role = 'driver' WHERE id = ? AND role = 'customer'")->execute([$user_id]);
            $_SESSION['flash_success'] = "User role changed to driver!";
        } elseif ($action === 'make_customer') {
            $pdo->prepare("UPDATE users SET role = 'customer' WHERE id = ? AND role = 'driver'")->execute([$user_id]);
            $_SESSION['flash_success'] = "User role changed to customer!";
        }
    } catch (Exception $e) {
        $_SESSION['flash_error'] = "Error: " . $e->getMessage();
    }
    
    redirect('/admin_users.php');
}

// Get filter parameters
$role_filter = $_GET['role'] ?? '';
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'created_at_desc';

// Build query
$sql = "SELECT u.*, 
        (SELECT COUNT(*) FROM shipments WHERE customer_id = u.id) as total_shipments,
        (SELECT COUNT(*) FROM shipments WHERE assigned_driver_id = u.id) as assigned_shipments
        FROM users u
        WHERE 1=1";
$params = [];

// Exclude current admin from list
$sql .= " AND u.id != ?";
$params[] = $_SESSION['user_id'];

// Apply filters
if ($role_filter) {
    $sql .= " AND u.role = ?";
    $params[] = $role_filter;
}

if ($status_filter) {
    if ($status_filter === 'active') {
        $sql .= " AND u.is_active = 1";
    } elseif ($status_filter === 'inactive') {
        $sql .= " AND u.is_active = 0";
    } elseif ($status_filter === 'pending') {
        $sql .= " AND u.approval_status = 'pending'";
    } elseif ($status_filter === 'approved') {
        $sql .= " AND u.approval_status = 'approved'";
    } elseif ($status_filter === 'rejected') {
        $sql .= " AND u.approval_status = 'rejected'";
    }
}

if ($search) {
    $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

// Apply sorting
switch ($sort) {
    case 'name_asc':
        $sql .= " ORDER BY u.first_name ASC, u.last_name ASC";
        break;
    case 'name_desc':
        $sql .= " ORDER BY u.first_name DESC, u.last_name DESC";
        break;
    case 'email_asc':
        $sql .= " ORDER BY u.email ASC";
        break;
    case 'email_desc':
        $sql .= " ORDER BY u.email DESC";
        break;
    case 'role_asc':
        $sql .= " ORDER BY u.role ASC";
        break;
    case 'role_desc':
        $sql .= " ORDER BY u.role DESC";
        break;
    case 'created_at_asc':
        $sql .= " ORDER BY u.created_at ASC";
        break;
    case 'created_at_desc':
    default:
        $sql .= " ORDER BY u.created_at DESC";
        break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Get statistics
$total_users = count($users);
$total_customers = count(array_filter($users, fn($u) => $u['role'] === 'customer'));
$total_drivers = count(array_filter($users, fn($u) => $u['role'] === 'driver'));
$pending_approvals = count(array_filter($users, fn($u) => ($u['approval_status'] ?? '') === 'pending' || $u['is_active'] == 0));

include 'includes/header_main.php';
include 'includes/header_admin.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">
            <i class="fas fa-users-cog me-2" style="color: var(--secondary);"></i>
            User Management
        </h2>
        <p class="text-muted mb-0">Manage all system users, approvals, and roles</p>
    </div>
    <div class="btn-group">
        <button class="btn btn-success" onclick="exportUsers()">
            <i class="fas fa-download me-2"></i>Export
        </button>
        <a href="admin_create_user.php" class="btn btn-primary">
            <i class="fas fa-plus-circle me-2"></i>Add New User
        </a>
    </div>
</div>

<!-- Stats Cards -->
<div class="stats-grid mb-4">
    <div class="stat-card">
        <div class="stat-title">Total Users</div>
        <div class="stat-value"><?php echo $total_users; ?></div>
    </div>
    <div class="stat-card" style="border-left-color: var(--primary);">
        <div class="stat-title">Customers</div>
        <div class="stat-value"><?php echo $total_customers; ?></div>
    </div>
    <div class="stat-card" style="border-left-color: var(--success);">
        <div class="stat-title">Drivers</div>
        <div class="stat-value"><?php echo $total_drivers; ?></div>
    </div>
    <div class="stat-card" style="border-left-color: var(--warning);">
        <div class="stat-title">Pending</div>
        <div class="stat-value"><?php echo $pending_approvals; ?></div>
    </div>
</div>

<!-- Filter Bar -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <div class="input-group">
                    <span class="input-group-text bg-primary text-white">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text" 
                           name="search" 
                           class="form-control" 
                           placeholder="Search users..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
            </div>
            <div class="col-md-2">
                <select name="role" class="form-select">
                    <option value="">All Roles</option>
                    <option value="customer" <?php echo $role_filter === 'customer' ? 'selected' : ''; ?>>Customer</option>
                    <option value="driver" <?php echo $role_filter === 'driver' ? 'selected' : ''; ?>>Driver</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="sort" class="form-select">
                    <option value="created_at_desc" <?php echo $sort === 'created_at_desc' ? 'selected' : ''; ?>>Newest First</option>
                    <option value="created_at_asc" <?php echo $sort === 'created_at_asc' ? 'selected' : ''; ?>>Oldest First</option>
                    <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>Name A-Z</option>
                    <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>Name Z-A</option>
                    <option value="email_asc" <?php echo $sort === 'email_asc' ? 'selected' : ''; ?>>Email A-Z</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter me-2"></i>Apply Filters
                </button>
                <a href="admin_users.php" class="btn btn-outline-secondary">
                    <i class="fas fa-redo me-2"></i>Reset
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Bulk Actions Bar -->
<div class="card mb-4">
    <div class="card-body py-2">
        <form method="POST" id="bulkForm" onsubmit="return confirmBulkAction()">
            <div class="row align-items-center">
                <div class="col-auto">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="selectAll" onclick="toggleAll(this)">
                        <label class="form-check-label" for="selectAll">Select All</label>
                    </div>
                </div>
                <div class="col-auto">
                    <select name="bulk_action" class="form-select form-select-sm" required>
                        <option value="">Bulk Actions</option>
                        <option value="approve">Approve Selected</option>
                        <option value="reject">Reject Selected</option>
                        <option value="activate">Activate Selected</option>
                        <option value="deactivate">Deactivate Selected</option>
                        <option value="make_driver">Make Driver</option>
                        <option value="make_customer">Make Customer</option>
                        <option value="delete">Delete Selected</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-primary">Apply</button>
                </div>
            </div>
            <div id="selectedCount" class="small text-muted mt-1"></div>
        </form>
    </div>
</div>

<!-- Users Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <i class="fas fa-list"></i>
            All Users (<?php echo count($users); ?>)
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th width="40">
                            <input type="checkbox" class="form-check-input" id="selectAllHeader" onclick="toggleAll(this)">
                        </th>
                        <th>User</th>
                        <th>Contact</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Stats</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <i class="fas fa-users-slash fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No users found</h5>
                                <a href="admin_create_user.php" class="btn btn-primary mt-2">
                                    <i class="fas fa-plus me-2"></i>Add New User
                                </a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <input type="checkbox" name="selected_users[]" value="<?php echo $user['id']; ?>" 
                                       class="form-check-input user-checkbox" form="bulkForm"
                                       <?php echo $user['role'] === 'admin' ? 'disabled' : ''; ?>>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar-circle bg-<?php 
                                        echo $user['role'] === 'driver' ? 'success' : 
                                            ($user['role'] === 'admin' ? 'danger' : 'primary'); 
                                    ?> text-white me-3">
                                        <?php echo strtoupper(substr($user['first_name'] ?? 'U', 0, 1) . substr($user['last_name'] ?? 'S', 0, 1)); ?>
                                    </div>
                                    <div>
                                        <strong><?php echo htmlspecialchars(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')); ?></strong>
                                        <br>
                                        <small class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <i class="fas fa-envelope me-1 text-muted"></i> <?php echo htmlspecialchars($user['email']); ?><br>
                                <i class="fas fa-phone me-1 text-muted"></i> <?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?>
                            </td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $user['role'] === 'driver' ? 'success' : 
                                        ($user['role'] === 'admin' ? 'danger' : 'primary'); 
                                ?> p-2">
                                    <i class="fas fa-<?php 
                                        echo $user['role'] === 'driver' ? 'truck' : 
                                            ($user['role'] === 'admin' ? 'crown' : 'user'); 
                                    ?> me-1"></i>
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $status_class = '';
                                $status_text = '';
                                
                                if ($user['is_active'] == 1) {
                                    if (isset($user['approval_status']) && $user['approval_status'] === 'approved') {
                                        $status_class = 'success';
                                        $status_text = 'Active';
                                    } else {
                                        $status_class = 'success';
                                        $status_text = 'Active';
                                    }
                                } else {
                                    if (isset($user['approval_status']) && $user['approval_status'] === 'pending') {
                                        $status_class = 'warning';
                                        $status_text = 'Pending';
                                    } elseif (isset($user['approval_status']) && $user['approval_status'] === 'rejected') {
                                        $status_class = 'danger';
                                        $status_text = 'Rejected';
                                    } else {
                                        $status_class = 'secondary';
                                        $status_text = 'Inactive';
                                    }
                                }
                                ?>
                                <span class="badge bg-<?php echo $status_class; ?> p-2">
                                    <i class="fas fa-circle me-1" style="font-size: 8px;"></i>
                                    <?php echo $status_text; ?>
                                </span>
                                <?php if (isset($user['rejection_reason']) && $user['rejection_reason']): ?>
                                    <br>
                                    <small class="text-muted" title="<?php echo htmlspecialchars($user['rejection_reason']); ?>">
                                        <i class="fas fa-info-circle"></i> Reason
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small>
                                    <?php if ($user['role'] === 'customer'): ?>
                                        <i class="fas fa-box me-1"></i> <?php echo $user['total_shipments']; ?> shipments<br>
                                    <?php elseif ($user['role'] === 'driver'): ?>
                                        <i class="fas fa-tasks me-1"></i> <?php echo $user['assigned_shipments']; ?> assigned
                                    <?php endif; ?>
                                </small>
                            </td>
                            <td>
                                <small class="text-muted">
                                    <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                                </small>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="admin_view_user.php?id=<?php echo $user['id']; ?>" 
                                       class="btn btn-outline-primary" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    
                                    <div class="btn-group dropup">
                                        <button type="button" 
                                                class="btn btn-outline-secondary dropdown-toggle" 
                                                data-bs-toggle="dropdown">
                                            <i class="fas fa-cog"></i>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <?php if ($user['role'] !== 'admin'): ?>
                                                <?php if ($user['is_active'] == 1): ?>
                                                    <li><a class="dropdown-item" href="?action=deactivate&id=<?php echo $user['id']; ?>" 
                                                           onclick="return confirm('Deactivate this user?')">
                                                        <i class="fas fa-ban me-2 text-warning"></i>Deactivate
                                                    </a></li>
                                                <?php else: ?>
                                                    <li><a class="dropdown-item" href="?action=activate&id=<?php echo $user['id']; ?>" 
                                                           onclick="return confirm('Activate this user?')">
                                                        <i class="fas fa-check-circle me-2 text-success"></i>Activate
                                                    </a></li>
                                                <?php endif; ?>
                                                
                                                <?php if ($user['role'] === 'customer'): ?>
                                                    <li><a class="dropdown-item" href="?action=make_driver&id=<?php echo $user['id']; ?>" 
                                                           onclick="return confirm('Change this customer to driver?')">
                                                        <i class="fas fa-truck me-2 text-success"></i>Make Driver
                                                    </a></li>
                                                <?php elseif ($user['role'] === 'driver'): ?>
                                                    <li><a class="dropdown-item" href="?action=make_customer&id=<?php echo $user['id']; ?>" 
                                                           onclick="return confirm('Change this driver to customer?')">
                                                        <i class="fas fa-user me-2 text-primary"></i>Make Customer
                                                    </a></li>
                                                <?php endif; ?>
                                                
                                                <li><hr class="dropdown-divider"></li>
                                                <li><a class="dropdown-item text-danger" href="?action=delete&id=<?php echo $user['id']; ?>" 
                                                       onclick="return confirm('Delete this user permanently? This action cannot be undone.')">
                                                    <i class="fas fa-trash me-2"></i>Delete
                                                </a></li>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-times-circle me-2"></i>Reject User</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="GET" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="reject">
                    <input type="hidden" name="id" id="rejectUserId">
                    
                    <p>Are you sure you want to reject <strong id="rejectUserName"></strong>?</p>
                    
                    <div class="mb-3">
                        <label class="form-label">Reason for rejection</label>
                        <textarea name="reason" class="form-control" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Reject User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.avatar-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 16px;
}
.table td {
    vertical-align: middle;
}
.btn-group-sm .btn {
    padding: 0.25rem 0.5rem;
}
.dropdown-menu {
    min-width: 200px;
}
</style>

<script>
// Toggle all checkboxes
function toggleAll(source) {
    const checkboxes = document.querySelectorAll('.user-checkbox');
    checkboxes.forEach(checkbox => {
        if (!checkbox.disabled) {
            checkbox.checked = source.checked;
        }
    });
    updateSelectedCount();
}

// Update selected count display
function updateSelectedCount() {
    const checkboxes = document.querySelectorAll('.user-checkbox:checked');
    const count = checkboxes.length;
    const display = document.getElementById('selectedCount');
    if (display) {
        display.textContent = count + ' user(s) selected';
    }
}

// Initialize event listeners for checkboxes
document.addEventListener('DOMContentLoaded', function() {
    const checkboxes = document.querySelectorAll('.user-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateSelectedCount);
    });
    updateSelectedCount();
    
    // Sync header checkbox with all checkboxes
    const headerCheckbox = document.getElementById('selectAllHeader');
    if (headerCheckbox) {
        headerCheckbox.addEventListener('change', function() {
            toggleAll(this);
        });
    }
});

// Confirm bulk action
function confirmBulkAction() {
    const action = document.querySelector('select[name="bulk_action"]').value;
    const selected = document.querySelectorAll('.user-checkbox:checked').length;
    
    if (selected === 0) {
        alert('Please select at least one user');
        return false;
    }
    
    if (action === 'delete') {
        return confirm('Delete ' + selected + ' user(s)? This action cannot be undone.');
    } else if (action === 'reject') {
        return confirm('Reject ' + selected + ' user(s)?');
    } else if (action === 'approve') {
        return confirm('Approve ' + selected + ' user(s)?');
    }
    
    return true;
}

// Export users to CSV
function exportUsers() {
    const filters = new URLSearchParams(window.location.search).toString();
    window.location.href = 'admin_export_users.php?' + filters;
}

// Reject modal handler
document.getElementById('rejectModal')?.addEventListener('show.bs.modal', function(event) {
    const button = event.relatedTarget;
    const userId = button.getAttribute('data-user-id');
    const userName = button.getAttribute('data-user-name');
    
    document.getElementById('rejectUserId').value = userId;
    document.getElementById('rejectUserName').textContent = userName;
});
</script>

<?php include 'includes/footer_main.php'; ?>