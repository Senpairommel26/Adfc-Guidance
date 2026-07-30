<?php
require_once '../../config.php';

// Check if user is logged in and is admin (case-insensitive, accepts any session key)
$role = strtolower($_SESSION['role'] ?? $_SESSION['user_role'] ?? $_SESSION['Role'] ?? '');
if (!isLoggedIn() || $role !== 'admin') {
    header('Location: ../../login_section.php');
    exit();
}

$current_user = [
    'UserID' => $_SESSION['user_id'] ?? $_SESSION['UserID'] ?? null,
    'Username' => $_SESSION['username'] ?? '',
    'Role' => $_SESSION['role'] ?? $_SESSION['user_role'] ?? $_SESSION['Role'] ?? ''
];

$avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($current_user['Username']) . '&background=004aad&color=fff';
try {
    $stmtAvatar = $pdo->prepare("SELECT profile_picture FROM staff_profiles WHERE UserID = ?");
    $stmtAvatar->execute([$current_user['UserID']]);
    $staffProfile = $stmtAvatar->fetch();
    if ($staffProfile && !empty($staffProfile['profile_picture'])) {
        $avatarUrl = '../../' . $staffProfile['profile_picture'] . '?v=' . time();
    }
} catch (PDOException $e) {}

require_once __DIR__ . '/../appointments/includes/appointment_functions.php';
require_once 'includes/user_functions.php';

$db_test_error = null;
    try {
        $stmtTest = $pdo->query("SELECT COUNT(*) as c FROM guidance_users");
        $usersCountTest = (int)$stmtTest->fetchColumn();
    } catch (Exception $e) {
        $db_test_error = $e->getMessage();
    }

$todayAppointments = getTodaysAppointments($pdo);
$todayCount        = is_array($todayAppointments) ? count($todayAppointments) : 0;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$roleFilter = isset($_GET['role']) ? trim($_GET['role']) : 'all';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;

$pagination = getUsersPaginated($search, $page, $perPage, $roleFilter);

$users = $pagination['users'];
$totalUsers = $pagination['total'];
$currentPage = $pagination['page'];
$perPage = $pagination['per_page'];
$totalPages = $perPage > 0 ? (int)ceil($totalUsers / $perPage) : 1;
if ($totalPages < 1) {
    $totalPages = 1;
}
$start = $totalUsers > 0 ? ($perPage * ($currentPage - 1) + 1) : 0;
$end = $totalUsers > 0 ? min($totalUsers, $perPage * $currentPage) : 0;
// Build common query string for pagination links (preserve search and role filters)
$extraParams = [];
if ($search !== '') { $extraParams[] = 'search=' . urlencode($search); }
if ($roleFilter !== '' && strtolower($roleFilter) !== 'all') { $extraParams[] = 'role=' . urlencode($roleFilter); }
$commonQuery = $extraParams ? '&' . implode('&', $extraParams) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - ADFC Guidance System</title>
    <link rel="stylesheet" href="../admin_base.css">
    <link rel="stylesheet" href="user_management.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../sidebar.php'; ?>

        <main class="main-content">
            <header class="topbar">
                <div class="page-title">User Management</div>
                <div class="topbar-actions">
                    <div class="notification-icon">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge"><?= (int)$todayCount ?></span>
                    </div>
                    <div class="user-profile" data-user-id="<?= (int)$current_user['UserID'] ?>">
                        <div class="user-avatar">
                            <img src="<?= htmlspecialchars($adminAvatarUrl) ?>" alt="<?= htmlspecialchars($current_user['Username']) ?>">
                        </div>
                        <span><?= htmlspecialchars($current_user['Username']) ?></span>
                    </div>
                    <a href="../../login/logout.php" class="action-btn logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </header>

            <section class="content-area">
                <div class="users-container">
                    <div class="users-header">
                        <h1>User Management</h1>
                        <p>Manage system users and their roles</p>
                    </div>
                    
                    <div class="users-actions">
                        <div class="search-group">
                            <form id="user-search-form" method="get" class="search-input">
                                <i class="fas fa-search"></i>
                                <input
                                    type="text"
                                    id="user-search"
                                    name="search"
                                    placeholder="Search users..."
                                    value="<?= htmlspecialchars($search) ?>">
                                <select name="role" id="role-filter" class="filter-select" onchange="this.form.submit()">
                                    <option value="all" <?= strtolower($roleFilter) === 'all' ? 'selected' : '' ?>>All Roles</option>
                                    <option value="Admin" <?= $roleFilter === 'Admin' ? 'selected' : '' ?>>Admin</option>
                                    <option value="Senior Counselor" <?= $roleFilter === 'Senior Counselor' ? 'selected' : '' ?>>Senior Counselor</option>
                                    <option value="General Counselor" <?= $roleFilter === 'General Counselor' ? 'selected' : '' ?>>Junior Counselor</option>
                                    <option value="Student" <?= $roleFilter === 'Student' ? 'selected' : '' ?>>Student</option>
                                </select>
                            </form>
                        </div>
                        <div class="action-buttons">
                            <button class="action-btn secondary-btn" onclick="exportUsers()">
                                <i class="fas fa-download"></i> Export Users
                            </button>
                            <button class="action-btn" onclick="showCreateModal()">
                                <i class="fas fa-plus"></i> Add New User
                            </button>
                        </div>
                    </div>

                    <div class="users-grid">
                        <!-- Users will be loaded via AJAX -->
                    </div>

                    <div class="table-container">
                        <table id="users-table">
                            <thead>
                                <tr>
                                    <th>User ID</th>
                                    <th>Username</th>
                                    <th>Role</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="users-table-body">
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?= htmlspecialchars($user['UserID']) ?></td>
                                    <td><?= htmlspecialchars($user['Username']) ?></td>
                                    <td>
                                        <span class="role-tag role-<?= strtolower($user['Role']) ?>">
                                            <?= htmlspecialchars($user['Role'] === 'General Counselor' ? 'Junior Counselor' : $user['Role']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="action-btn small-btn" onclick="editUser(<?= $user['UserID'] ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="action-btn small-btn danger" onclick="deleteUser(<?= $user['UserID'] ?>, '<?= htmlspecialchars($user['Username']) ?>')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($totalUsers > 0): ?>
                    <div class="pagination-container">
                        <div class="pagination-info">
                            Showing <?= $start ?>–<?= $end ?> of <?= $totalUsers ?> users
                        </div>
                        <?php if ($totalPages > 1): ?>
                        <div class="pagination-links">
                            <?php if ($currentPage > 1): ?>
                                <a href="?page=<?= ($currentPage - 1) ?><?= $commonQuery ?>" class="page-link">&laquo; Prev</a>
                            <?php endif; ?>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <?php if ($i === $currentPage): ?>
                                    <span class="page-link active"><?= $i ?></span>
                                <?php else: ?>
                                    <a href="?page=<?= $i ?><?= $commonQuery ?>" class="page-link"><?= $i ?></a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <?php if ($currentPage < $totalPages): ?>
                                <a href="?page=<?= ($currentPage + 1) ?><?= $commonQuery ?>" class="page-link">Next &raquo;</a>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>

    <!-- Create User Modal -->
    <div id="create-user-modal" class="modal-overlay">
        <div class="modal-container large-modal">
            <div class="modal-header">
                <h2><i class="fas fa-user-plus"></i> Add New User</h2>
                <button class="close-modal">&times;</button>
            </div>
            
            <div class="modal-body">
                <form id="create-user-form">
                    <div class="form-section">
                        <h3>Basic Information</h3>
                        <div class="form-row">
                            <div class="input-group">
                                <label for="create-role">User Role *</label>
                                <select id="create-role" name="role" required onchange="toggleRoleFields()">
                                    <option value="">Select Role</option>
                                    <option value="Admin">Administrator</option>
                                    <option value="Senior Counselor">Senior Counselor</option>
                                    <option value="General Counselor">Junior Counselor</option>
                                    <option value="Student">Student</option>
                                </select>
                            </div>
                            <div class="input-group">
                                <label for="create-username">Username *</label>
                                <input type="text" id="create-username" name="username" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="input-group">
                                <label for="create-email">Email Address *</label>
                                <input type="email" id="create-email" name="email" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="input-group">
                                <label for="create-password">Password *</label>
                                <input
                                    type="password"
                                    id="create-password"
                                    name="password"
                                    required
                                    placeholder="At least 8 chars, 1 uppercase, 1 number, 1 special"
                                >
                            </div>
                            <div class="input-group">
                                <label for="create-confirm-password">Confirm Password *</label>
                                <input
                                    type="password"
                                    id="create-confirm-password"
                                    name="confirm_password"
                                    required
                                    placeholder="Re-enter the password"
                                >
                            </div>
                        </div>
                        <div class="input-group">
                            <label for="create-profile-picture">Profile Picture</label>
                            <input type="file" id="create-profile-picture" name="profile_picture" accept="image/jpeg,image/png,image/gif">
                            <div class="input-hint">Optional. Max file size: 2MB</div>
                        </div>
                    </div>

                    <!-- Student Specific Fields -->
                    <div id="student-fields" class="form-section hidden">
                        <h3>Student Information</h3>
                        <div class="form-row">
                            <div class="input-group">
                                <label for="create-school-id">School ID *</label>
                                <input type="text" id="create-school-id" name="school_id">
                            </div>
                            <div class="input-group">
                                <label for="create-stud-type">Student Type</label>
                                <select id="create-stud-type" name="stud_type">
                                    <option value="Regular">Regular</option>
                                    <option value="Irregular">Irregular</option>
                                    <option value="Transferee">Transferee</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="input-group">
                                <label for="create-fname">First Name *</label>
                                <input type="text" id="create-fname" name="fname">
                            </div>
                            <div class="input-group">
                                <label for="create-lname">Last Name *</label>
                                <input type="text" id="create-lname" name="lname">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="input-group">
                                <label for="create-mname">Middle Name</label>
                                <input type="text" id="create-mname" name="mname">
                            </div>
                            <div class="input-group">
                                <label for="create-ext-name">Extension Name</label>
                                <select id="create-ext-name" name="ext_name">
                                    <option value="">None</option>
                                    <option value="Jr.">Jr.</option>
                                    <option value="Sr.">Sr.</option>
                                    <option value="II">II</option>
                                    <option value="III">III</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="input-group">
                                <label for="create-dob">Date of Birth</label>
                                <input type="date" id="create-dob" name="date_of_birth">
                            </div>
                            <div class="input-group">
                                <label for="create-age">Age</label>
                                <input type="number" id="create-age" name="age" min="1" max="100">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="input-group">
                                <label for="create-sex">Sex</label>
                                <select id="create-sex" name="sex">
                                    <option value="">Select</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                            </div>
                            <div class="input-group">
                                <label for="create-civil-status">Civil Status</label>
                                <select id="create-civil-status" name="civil_status">
                                    <option value="">Select</option>
                                    <option value="Single">Single</option>
                                    <option value="Married">Married</option>
                                    <option value="Divorced">Divorced</option>
                                    <option value="Widowed">Widowed</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="input-group">
                                <label for="create-place-birth">Place of Birth</label>
                                <input type="text" id="create-place-birth" name="place_of_birth">
                            </div>
                            <div class="input-group">
                                <label for="create-province">Province</label>
                                <input type="text" id="create-province" name="province">
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label for="create-religion">Religion</label>
                            <input type="text" id="create-religion" name="religion">
                        </div>
                    </div>

                    <!-- Staff (Admin / Counselor) Specific Fields -->
                    <div id="counselor-fields" class="form-section hidden">
                        <h3>Staff Information (Admin / Counselor)</h3>
                        <div class="form-row">
                            <div class="input-group">
                                <label for="create-staff-fname">First Name *</label>
                                <input type="text" id="create-staff-fname" name="staff_fname">
                            </div>
                            <div class="input-group">
                                <label for="create-staff-lname">Last Name *</label>
                                <input type="text" id="create-staff-lname" name="staff_lname">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="input-group">
                                <label for="create-staff-mname">Middle Name</label>
                                <input type="text" id="create-staff-mname" name="staff_mname">
                            </div>
                            <div class="input-group">
                                <label for="create-staff-age">Age</label>
                                <input type="number" id="create-staff-age" name="staff_age" min="18" max="100">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="input-group">
                                <label for="create-staff-contact">Contact Number</label>
                                <input type="text" id="create-staff-contact" name="staff_contact">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="input-group">
                                <label for="create-counselor-id">Staff ID / Counselor ID</label>
                                <input type="text" id="create-counselor-id" name="counselor_id">
                            </div>
                            <div class="input-group">
                                <label for="create-specialization">Specialization</label>
                                <input type="text" id="create-specialization" name="specialization">
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="action-btn secondary-btn" onclick="hideCreateModal()">Cancel</button>
                <button type="button" class="action-btn secondary-btn" onclick="clearCreateUserForm()">Clear All</button>
                <button type="button" class="action-btn" onclick="createUser()">
                    <i class="fas fa-save"></i> Create User
                </button>
            </div>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div id="edit-user-modal" class="modal-overlay">
        <div class="modal-container large-modal">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Edit User</h2>
                <button class="close-modal">&times;</button>
            </div>
            
            <div class="modal-body">
                <form id="edit-user-form">
                    <input type="hidden" id="edit-user-id" name="user_id">

                    <div class="form-section">
                        <h3>Basic Information</h3>
                        <div class="form-row">
                            <div class="input-group">
                                <label for="edit-role">User Role *</label>
                                <select id="edit-role" name="role" required onchange="toggleEditRoleFields()">
                                    <option value="Admin">Administrator</option>
                                    <option value="Senior Counselor">Senior Counselor</option>
                                    <option value="General Counselor">Junior Counselor</option>
                                    <option value="Student">Student</option>
                                </select>
                            </div>
                            <div class="input-group">
                                <label for="edit-username">Username *</label>
                                <input type="text" id="edit-username" name="username" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="input-group">
                                <label for="edit-email">Email Address *</label>
                                <input type="email" id="edit-email" name="email" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="input-group">
                                <label for="edit-password">New Password</label>
                                <input
                                    type="password"
                                    id="edit-password"
                                    name="password"
                                    placeholder="Leave blank to keep current (min 8 chars, 1 uppercase, 1 number, 1 special)"
                                >
                            </div>
                            <div class="input-group">
                                <label for="edit-confirm-password">Confirm New Password</label>
                                <input
                                    type="password"
                                    id="edit-confirm-password"
                                    name="confirm_password"
                                    placeholder="Re-enter new password"
                                >
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="input-group">
                                <label for="edit-profile-picture">Update Profile Picture</label>
                                <input type="file" id="edit-profile-picture" name="profile_picture" accept="image/jpeg,image/png,image/gif">
                                <div class="input-hint">Optional. Select a new file to replace the current picture.</div>
                            </div>
                            <div class="input-group">
                                <label>Current Picture</label>
                                <img id="edit-current-picture" src="" alt="Current Profile Picture" style="width: 60px; height: 60px; border-radius: 50%; object-fit: cover;">
                            </div>
                        </div>
                    </div>

                    <div id="edit-student-fields" class="form-section hidden">
                        <h3>Student Information</h3>
                        <div class="form-row">
                            <div class="input-group">
                                <label for="edit-school-id">School ID *</label>
                                <input type="text" id="edit-school-id" name="school_id">
                            </div>
                            <div class="input-group">
                                <label for="edit-stud-type">Student Type</label>
                                <select id="edit-stud-type" name="stud_type">
                                    <option value="Regular">Regular</option>
                                    <option value="Irregular">Irregular</option>
                                    <option value="Transferee">Transferee</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="input-group">
                                <label for="edit-fname">First Name *</label>
                                <input type="text" id="edit-fname" name="fname">
                            </div>
                            <div class="input-group">
                                <label for="edit-lname">Last Name *</label>
                                <input type="text" id="edit-lname" name="lname">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="input-group">
                                <label for="edit-mname">Middle Name</label>
                                <input type="text" id="edit-mname" name="mname">
                            </div>
                            <div class="input-group">
                                <label for="edit-ext-name">Extension Name</label>
                                <select id="edit-ext-name" name="ext_name">
                                    <option value="">None</option>
                                    <option value="Jr.">Jr.</option>
                                    <option value="Sr.">Sr.</option>
                                    <option value="II">II</option>
                                    <option value="III">III</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="input-group">
                                <label for="edit-dob">Date of Birth</label>
                                <input type="date" id="edit-dob" name="date_of_birth">
                            </div>
                            <div class="input-group">
                                <label for="edit-age">Age</label>
                                <input type="number" id="edit-age" name="age" min="1" max="100">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="input-group">
                                <label for="edit-sex">Sex</label>
                                <select id="edit-sex" name="sex">
                                    <option value="">Select</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                            </div>
                            <div class="input-group">
                                <label for="edit-civil-status">Civil Status</label>
                                <select id="edit-civil-status" name="civil_status">
                                    <option value="">Select</option>
                                    <option value="Single">Single</option>
                                    <option value="Married">Married</option>
                                    <option value="Divorced">Divorced</option>
                                    <option value="Widowed">Widowed</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="input-group">
                                <label for="edit-place-birth">Place of Birth</label>
                                <input type="text" id="edit-place-birth" name="place_of_birth">
                            </div>
                            <div class="input-group">
                                <label for="edit-province">Province</label>
                                <input type="text" id="edit-province" name="province">
                            </div>
                        </div>

                        <div class="input-group">
                            <label for="edit-religion">Religion</label>
                            <input type="text" id="edit-religion" name="religion">
                        </div>
                    </div>

                    <div id="edit-counselor-fields" class="form-section hidden">
                        <h3>Staff Information (Admin / Counselor)</h3>
                        <div class="form-row">
                            <div class="input-group">
                                <label for="edit-staff-fname">First Name *</label>
                                <input type="text" id="edit-staff-fname" name="staff_fname">
                            </div>
                            <div class="input-group">
                                <label for="edit-staff-lname">Last Name *</label>
                                <input type="text" id="edit-staff-lname" name="staff_lname">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="input-group">
                                <label for="edit-staff-mname">Middle Name</label>
                                <input type="text" id="edit-staff-mname" name="staff_mname">
                            </div>
                            <div class="input-group">
                                <label for="edit-staff-age">Age</label>
                                <input type="number" id="edit-staff-age" name="staff_age" min="18" max="100">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="input-group">
                                <label for="edit-staff-contact">Contact Number</label>
                                <input type="text" id="edit-staff-contact" name="staff_contact">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="input-group">
                                <label for="edit-counselor-id">Staff ID / Counselor ID</label>
                                <input type="text" id="edit-counselor-id" name="counselor_id">
                            </div>
                            <div class="input-group">
                                <label for="edit-specialization">Specialization</label>
                                <input type="text" id="edit-specialization" name="specialization">
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="action-btn secondary-btn" onclick="hideEditModal()">Cancel</button>
                <button type="button" class="action-btn" id="update-user-btn" onclick="updateUser()">
                    <span class="btn-text"><i class="fas fa-save"></i> Update User</span>
                    <span class="btn-spinner" style="display: none;"><i class="fas fa-spinner fa-spin"></i></span>
                </button>
            </div>
        </div>
    </div>

    <script src="../admin_script.js"></script>
    <script src="user_management.js"></script>
</body>
</html>

<!-- debug output removed -->