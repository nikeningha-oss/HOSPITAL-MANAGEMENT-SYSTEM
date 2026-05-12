<?php
/**
 * =====================================================
 * SETTINGS PAGE - Admin Only
 * System configuration and preferences with consistent styling
 * =====================================================
 */

require_once 'includes/config.php';

// Only admin can access
if (!isAdmin()) {
    redirect('/login.php');
}

$page_title = 'System Settings';
$message = '';
$error = '';

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_general'])) {
        // Save general settings
        $site_name = sanitize($_POST['site_name']);
        $timezone = sanitize($_POST['timezone']);
        $date_format = sanitize($_POST['date_format']);
        
        // In production, save to database or config file
        $_SESSION['settings_saved'] = true;
        $message = "General settings saved successfully";
    }
    
    if (isset($_POST['save_notifications'])) {
        $email_alerts = isset($_POST['email_alerts']);
        $sms_alerts = isset($_POST['sms_alerts']);
        $push_alerts = isset($_POST['push_alerts']);
        
        $message = "Notification settings saved successfully";
    }
}

include 'includes/header_main.php';
include 'includes/header_admin.php';
?>

<!-- Page Header with consistent styling -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">
            <i class="fas fa-cog me-2" style="color: var(--secondary);"></i>
            System Settings
        </h2>
        <p class="text-muted mb-0">Configure and customize your logistics platform</p>
    </div>
    <div>
        <span class="badge bg-info text-white p-2">
            <i class="fas fa-clock me-1"></i>
            <?php echo date('H:i'); ?>
        </span>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4">
        <i class="fas fa-check-circle me-2"></i>
        <?php echo $message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <!-- Settings Navigation Sidebar -->
    <div class="col-md-3 mb-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="fas fa-cog me-2" style="color: var(--secondary);"></i>Settings Menu</h6>
            </div>
            <div class="list-group list-group-flush" id="settingsTabs" role="tablist">
                <a class="list-group-item list-group-item-action active d-flex align-items-center py-3" 
                   id="general-tab" data-bs-toggle="list" href="#general" role="tab">
                    <div class="settings-icon me-3">
                        <i class="fas fa-sliders-h text-primary"></i>
                    </div>
                    <div>
                        <strong>General Settings</strong>
                        <br>
                        <small class="text-muted">Site name, timezone, language</small>
                    </div>
                </a>
                
                <a class="list-group-item list-group-item-action d-flex align-items-center py-3" 
                   id="notifications-tab" data-bs-toggle="list" href="#notifications" role="tab">
                    <div class="settings-icon me-3">
                        <i class="fas fa-bell text-warning"></i>
                    </div>
                    <div>
                        <strong>Notifications</strong>
                        <br>
                        <small class="text-muted">Email, SMS, push alerts</small>
                    </div>
                </a>
                
                <a class="list-group-item list-group-item-action d-flex align-items-center py-3" 
                   id="security-tab" data-bs-toggle="list" href="#security" role="tab">
                    <div class="settings-icon me-3">
                        <i class="fas fa-shield-alt text-danger"></i>
                    </div>
                    <div>
                        <strong>Security</strong>
                        <br>
                        <small class="text-muted">Authentication, passwords, IP</small>
                    </div>
                </a>
                
                <a class="list-group-item list-group-item-action d-flex align-items-center py-3" 
                   id="email-tab" data-bs-toggle="list" href="#email" role="tab">
                    <div class="settings-icon me-3">
                        <i class="fas fa-envelope text-info"></i>
                    </div>
                    <div>
                        <strong>Email Configuration</strong>
                        <br>
                        <small class="text-muted">SMTP, sender details</small>
                    </div>
                </a>
                
                <a class="list-group-item list-group-item-action d-flex align-items-center py-3" 
                   id="backup-tab" data-bs-toggle="list" href="#backup" role="tab">
                    <div class="settings-icon me-3">
                        <i class="fas fa-database text-success"></i>
                    </div>
                    <div>
                        <strong>Backup & Restore</strong>
                        <br>
                        <small class="text-muted">Database backups</small>
                    </div>
                </a>
                
                <a class="list-group-item list-group-item-action d-flex align-items-center py-3" 
                   id="api-tab" data-bs-toggle="list" href="#api" role="tab">
                    <div class="settings-icon me-3">
                        <i class="fas fa-code text-secondary"></i>
                    </div>
                    <div>
                        <strong>API Settings</strong>
                        <br>
                        <small class="text-muted">API keys, permissions</small>
                    </div>
                </a>
            </div>
        </div>
    </div>
    
    <!-- Settings Content Area -->
    <div class="col-md-9">
        <div class="tab-content">
            <!-- General Settings -->
            <div class="tab-pane fade show active" id="general" role="tabpanel">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white py-3 d-flex align-items-center">
                        <i class="fas fa-sliders-h me-2 fs-5" style="color: var(--primary);"></i>
                        <h5 class="fw-bold mb-0">General Settings</h5>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST">
                            <div class="mb-4">
                                <label class="form-label fw-semibold">Site Name</label>
                                <input type="text" name="site_name" class="form-control" 
                                       value="TrackMaster Logistics" placeholder="Enter site name">
                                <small class="text-muted">The name displayed throughout the system</small>
                            </div>
                            
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Timezone</label>
                                    <select name="timezone" class="form-select">
                                        <option value="Africa/Douala" selected>Africa/Douala (Cameroon)</option>
                                        <option value="Africa/Lagos">Africa/Lagos</option>
                                        <option value="Africa/Nairobi">Africa/Nairobi</option>
                                        <option value="UTC">UTC</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Date Format</label>
                                    <select name="date_format" class="form-select">
                                        <option value="Y-m-d" selected>2024-03-20 (ISO)</option>
                                        <option value="d/m/Y">20/03/2024 (EU)</option>
                                        <option value="m/d/Y">03/20/2024 (US)</option>
                                        <option value="F j, Y">March 20, 2024 (Text)</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label fw-semibold">Default Language</label>
                                <select name="language" class="form-select">
                                    <option value="en" selected>English</option>
                                    <option value="fr">Français (French)</option>
                                </select>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label fw-semibold">Items Per Page</label>
                                <select name="items_per_page" class="form-select">
                                    <option value="10" selected>10 items</option>
                                    <option value="25">25 items</option>
                                    <option value="50">50 items</option>
                                    <option value="100">100 items</option>
                                </select>
                                <small class="text-muted">Number of items to display in tables</small>
                            </div>
                            
                            <hr class="my-4">
                            
                            <div class="d-flex justify-content-end">
                                <button type="submit" name="save_general" class="btn btn-primary px-5 py-2">
                                    <i class="fas fa-save me-2"></i>Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Notifications Settings -->
            <div class="tab-pane fade" id="notifications" role="tabpanel">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white py-3 d-flex align-items-center">
                        <i class="fas fa-bell me-2 fs-5" style="color: var(--warning);"></i>
                        <h5 class="fw-bold mb-0">Notification Settings</h5>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST">
                            <div class="mb-4">
                                <h6 class="fw-bold mb-3">Notification Channels</h6>
                                
                                <div class="card bg-light border-0 mb-3">
                                    <div class="card-body">
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" name="email_alerts" id="emailAlerts" checked>
                                            <label class="form-check-label fw-semibold" for="emailAlerts">
                                                Email Notifications
                                            </label>
                                            <div class="small text-muted ms-4 ps-2">Send email alerts for shipment updates</div>
                                        </div>
                                        
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" name="sms_alerts" id="smsAlerts">
                                            <label class="form-check-label fw-semibold" for="smsAlerts">
                                                SMS Notifications
                                            </label>
                                            <div class="small text-muted ms-4 ps-2">Send text messages for critical updates (extra charges may apply)</div>
                                        </div>
                                        
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="push_alerts" id="pushAlerts" checked>
                                            <label class="form-check-label fw-semibold" for="pushAlerts">
                                                Push Notifications
                                            </label>
                                            <div class="small text-muted ms-4 ps-2">Browser push notifications</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <h6 class="fw-bold mb-3">Alert Triggers</h6>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="triggerStatus" checked>
                                            <label class="form-check-label">Status changes</label>
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="triggerDelay" checked>
                                            <label class="form-check-label">Delays</label>
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="triggerDelivery" checked>
                                            <label class="form-check-label">Delivery confirmation</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="triggerGeofence">
                                            <label class="form-check-label">Geofence entry/exit</label>
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="triggerException">
                                            <label class="form-check-label">Exceptions</label>
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="triggerAssignment">
                                            <label class="form-check-label">Driver assignment</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <hr class="my-4">
                            
                            <div class="d-flex justify-content-end">
                                <button type="submit" name="save_notifications" class="btn btn-primary px-5 py-2">
                                    <i class="fas fa-save me-2"></i>Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Security Settings -->
            <div class="tab-pane fade" id="security" role="tabpanel">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white py-3 d-flex align-items-center">
                        <i class="fas fa-shield-alt me-2 fs-5" style="color: var(--danger);"></i>
                        <h5 class="fw-bold mb-0">Security Settings</h5>
                    </div>
                    <div class="card-body p-4">
                        <form>
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Session Timeout (minutes)</label>
                                    <input type="number" class="form-control" value="30" min="5" max="120">
                                    <small class="text-muted">Auto logout after inactivity</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Max Login Attempts</label>
                                    <input type="number" class="form-control" value="5" min="3" max="10">
                                    <small class="text-muted">Before temporary lockout</small>
                                </div>
                            </div>
                            
                            <div class="card bg-light border-0 mb-4 p-3">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="twoFactor" checked>
                                    <label class="form-check-label fw-semibold" for="twoFactor">
                                        Enable Two-Factor Authentication for Admin
                                    </label>
                                    <div class="small text-muted mt-1">Admins will need to verify via email/code</div>
                                </div>
                                
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="passwordExpiry">
                                    <label class="form-check-label fw-semibold" for="passwordExpiry">
                                        Force password change every 90 days
                                    </label>
                                </div>
                                
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="captcha">
                                    <label class="form-check-label fw-semibold" for="captcha">
                                        Enable CAPTCHA on login
                                    </label>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label fw-semibold">Password Strength Policy</label>
                                <select class="form-select">
                                    <option value="low">Low (6+ characters)</option>
                                    <option value="medium" selected>Medium (8+ chars, letters & numbers)</option>
                                    <option value="high">High (10+ chars, uppercase, lowercase, numbers, special)</option>
                                </select>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label fw-semibold">IP Whitelist (Optional)</label>
                                <textarea class="form-control" rows="3" placeholder="192.168.1.1&#10;10.0.0.0/24"></textarea>
                                <small class="text-muted">One IP or CIDR per line. Leave empty to allow all IPs.</small>
                            </div>
                            
                            <hr class="my-4">
                            
                            <div class="d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary px-5 py-2">
                                    <i class="fas fa-save me-2"></i>Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Email Settings -->
            <div class="tab-pane fade" id="email" role="tabpanel">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white py-3 d-flex align-items-center">
                        <i class="fas fa-envelope me-2 fs-5" style="color: var(--info);"></i>
                        <h5 class="fw-bold mb-0">Email Configuration</h5>
                    </div>
                    <div class="card-body p-4">
                        <form>
                            <div class="mb-4">
                                <label class="form-label fw-semibold">Mail Driver</label>
                                <select class="form-select">
                                    <option value="smtp" selected>SMTP</option>
                                    <option value="sendmail">Sendmail</option>
                                    <option value="mail">PHP Mail</option>
                                </select>
                            </div>
                            
                            <div class="row mb-4">
                                <div class="col-md-8">
                                    <label class="form-label fw-semibold">SMTP Host</label>
                                    <input type="text" class="form-control" value="smtp.gmail.com">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Port</label>
                                    <input type="number" class="form-control" value="587">
                                </div>
                            </div>
                            
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Encryption</label>
                                    <select class="form-select">
                                        <option value="tls" selected>TLS</option>
                                        <option value="ssl">SSL</option>
                                        <option value="none">None</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Authentication</label>
                                    <select class="form-select">
                                        <option value="login" selected>Login</option>
                                        <option value="plain">Plain</option>
                                        <option value="cram-md5">CRAM-MD5</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Username</label>
                                    <input type="email" class="form-control" value="notifications@logistics.com">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Password</label>
                                    <input type="password" class="form-control" value="********">
                                </div>
                            </div>
                            
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">From Email</label>
                                    <input type="email" class="form-control" value="noreply@logistics.com">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">From Name</label>
                                    <input type="text" class="form-control" value="TrackMaster Logistics">
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <button type="button" class="btn btn-success">
                                    <i class="fas fa-paper-plane me-2"></i>Test Connection
                                </button>
                                <small class="text-muted">Send a test email to verify settings</small>
                            </div>
                            
                            <hr class="my-4">
                            
                            <div class="d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary px-5 py-2">
                                    <i class="fas fa-save me-2"></i>Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Backup Settings -->
            <div class="tab-pane fade" id="backup" role="tabpanel">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white py-3 d-flex align-items-center">
                        <i class="fas fa-database me-2 fs-5" style="color: var(--success);"></i>
                        <h5 class="fw-bold mb-0">Backup & Restore</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="alert alert-info d-flex align-items-center">
                            <i class="fas fa-info-circle fa-2x me-3"></i>
                            <div>
                                <strong>Last backup:</strong> <?php echo date('F j, Y H:i'); ?><br>
                                <small>Automatic backups are running daily</small>
                            </div>
                        </div>
                        
                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <div class="card bg-light border-0 text-center p-4">
                                    <i class="fas fa-download fa-3x text-primary mb-3"></i>
                                    <h5 class="fw-bold">Download Backup</h5>
                                    <p class="small text-muted mb-3">Download complete database backup (SQL format)</p>
                                    <button class="btn btn-primary">
                                        <i class="fas fa-download me-2"></i>Download Now
                                    </button>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="card bg-light border-0 text-center p-4">
                                    <i class="fas fa-upload fa-3x text-success mb-3"></i>
                                    <h5 class="fw-bold">Restore Backup</h5>
                                    <p class="small text-muted mb-3">Upload a previous backup file to restore</p>
                                    <input type="file" class="form-control mb-2">
                                    <button class="btn btn-success w-100">
                                        <i class="fas fa-upload me-2"></i>Restore
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card border-0 bg-light p-3 mb-4">
                            <h6 class="fw-bold mb-3">Scheduled Backups</h6>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="backupFrequency" id="daily" checked>
                                        <label class="form-check-label fw-semibold" for="daily">Daily</label>
                                        <div class="small text-muted">Every day at 02:00</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="backupFrequency" id="weekly">
                                        <label class="form-check-label fw-semibold" for="weekly">Weekly</label>
                                        <div class="small text-muted">Every Sunday at 02:00</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="backupFrequency" id="monthly">
                                        <label class="form-check-label fw-semibold" for="monthly">Monthly</label>
                                        <div class="small text-muted">1st of month at 02:00</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Backup Retention</label>
                            <select class="form-select">
                                <option value="7">Keep last 7 days</option>
                                <option value="30" selected>Keep last 30 days</option>
                                <option value="90">Keep last 90 days</option>
                                <option value="365">Keep last 365 days</option>
                            </select>
                        </div>
                        
                        <hr class="my-4">
                        
                        <div class="d-flex justify-content-end">
                            <button class="btn btn-primary px-5 py-2">
                                <i class="fas fa-save me-2"></i>Save Settings
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- API Settings -->
            <div class="tab-pane fade" id="api" role="tabpanel">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white py-3 d-flex align-items-center">
                        <i class="fas fa-code me-2 fs-5" style="color: var(--secondary);"></i>
                        <h5 class="fw-bold mb-0">API Settings</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="alert alert-warning d-flex align-items-center">
                            <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                            <div>
                                <strong>Security Notice:</strong> Keep your API keys secure! Never share them publicly or commit to version control.
                            </div>
                        </div>
                        
                        <h6 class="fw-bold mb-3">API Keys</h6>
                        
                        <div class="card bg-light border-0 mb-4 p-3">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Production API Key</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" value="tk_live_<?php echo bin2hex(random_bytes(16)); ?>" readonly>
                                    <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard(this)">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                    <button class="btn btn-outline-danger" type="button">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                </div>
                                <small class="text-muted">Use for production environment</small>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Test API Key</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" value="tk_test_<?php echo bin2hex(random_bytes(16)); ?>" readonly>
                                    <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard(this)">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                </div>
                                <small class="text-muted">Use for development and testing</small>
                            </div>
                        </div>
                        
                        <h6 class="fw-bold mb-3">API Permissions</h6>
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="apiRead" checked>
                                    <label class="form-check-label fw-semibold" for="apiRead">Read shipments</label>
                                    <div class="small text-muted ms-4">GET endpoints for shipments</div>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="apiWrite" checked>
                                    <label class="form-check-label fw-semibold" for="apiWrite">Create/update shipments</label>
                                    <div class="small text-muted ms-4">POST/PUT endpoints</div>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="apiDelete">
                                    <label class="form-check-label fw-semibold" for="apiDelete">Delete shipments</label>
                                    <div class="small text-muted ms-4">DELETE endpoints</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="apiTracking" checked>
                                    <label class="form-check-label fw-semibold" for="apiTracking">Update tracking</label>
                                    <div class="small text-muted ms-4">Location updates</div>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="apiDrivers">
                                    <label class="form-check-label fw-semibold" for="apiDrivers">Manage drivers</label>
                                    <div class="small text-muted ms-4">Driver assignments</div>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="apiReports">
                                    <label class="form-check-label fw-semibold" for="apiReports">Access reports</label>
                                    <div class="small text-muted ms-4">Analytics endpoints</div>
                                </div>
                            </div>
                        </div>
                        
                        <h6 class="fw-bold mb-3">Rate Limiting</h6>
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Requests per minute</label>
                                <input type="number" class="form-control" value="60" min="10" max="1000">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Requests per hour</label>
                                <input type="number" class="form-control" value="1000" min="100" max="10000">
                            </div>
                        </div>
                        
                        <hr class="my-4">
                        
                        <div class="d-flex justify-content-end">
                            <button class="btn btn-primary px-5 py-2">
                                <i class="fas fa-save me-2"></i>Save Changes
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Settings page specific styling */
.settings-icon {
    width: 35px;
    height: 35px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
}

.list-group-item {
    border-left: 3px solid transparent;
    transition: all 0.3s ease;
}

.list-group-item.active {
    border-left-color: var(--secondary);
    background-color: rgba(196, 155, 63, 0.05);
    color: var(--primary);
}

.list-group-item:hover {
    background-color: rgba(10, 42, 68, 0.02);
}

.tab-pane .card {
    border-radius: 10px;
}

.form-label {
    color: var(--primary);
    margin-bottom: 0.5rem;
}

.form-control:focus, .form-select:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 0.25rem rgba(10, 42, 68, 0.1);
}

.btn-primary {
    background-color: var(--primary);
    border: none;
    padding: 0.6rem 2rem;
    transition: all 0.3s ease;
}

.btn-primary:hover {
    background-color: var(--primary-light);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(10, 42, 68, 0.2);
}

/* Custom switch styling */
.form-switch .form-check-input {
    width: 3em;
    height: 1.5em;
    margin-top: 0.25em;
}

.form-switch .form-check-input:checked {
    background-color: var(--primary);
    border-color: var(--primary);
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .list-group-item {
        padding: 0.75rem !important;
    }
    
    .settings-icon {
        width: 25px;
        font-size: 1rem;
    }
}
</style>

<script>
// Copy to clipboard function
function copyToClipboard(button) {
    const input = button.parentElement.querySelector('input');
    input.select();
    document.execCommand('copy');
    
    // Show feedback
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="fas fa-check"></i>';
    setTimeout(() => {
        button.innerHTML = originalText;
    }, 2000);
}

// Auto-dismiss alerts after 5 seconds
setTimeout(function() {
    document.querySelectorAll('.alert').forEach(function(alert) {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);

// Save active tab to localStorage
document.querySelectorAll('[data-bs-toggle="list"]').forEach(function(tab) {
    tab.addEventListener('shown.bs.tab', function(event) {
        localStorage.setItem('activeSettingsTab', event.target.getAttribute('href'));
    });
});

// Restore active tab on page load
document.addEventListener('DOMContentLoaded', function() {
    const activeTab = localStorage.getItem('activeSettingsTab');
    if (activeTab) {
        const tab = document.querySelector(`[href="${activeTab}"]`);
        if (tab) {
            const tabInstance = new bootstrap.Tab(tab);
            tabInstance.show();
        }
    }
});
</script>

<?php include 'includes/footer_main.php'; ?>