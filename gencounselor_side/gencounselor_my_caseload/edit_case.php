<?php
require_once '../../config.php';

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'General Counselor')) {
    header('Location: ../../login_section.php');
    exit();
}

$currentUser = $_SESSION['user_id'] ?? ($_SESSION['UserID'] ?? null);
$username    = $_SESSION['username'] ?? 'Counselor';

$profilePicPath = 'https://ui-avatars.com/api/?name=' . urlencode($username) . '&background=004aad&color=fff';

if ($currentUser) {
    try {
        $stmt = $pdo->prepare('SELECT sp.FName, sp.LName, sp.profile_picture FROM staff_profiles sp WHERE sp.UserID = ?');
        $stmt->execute([$currentUser]);
        $staffProfile = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($staffProfile) {
            $fullName = trim(($staffProfile['FName'] ?? '') . ' ' . ($staffProfile['LName'] ?? ''));
            if ($fullName !== '') {
                $username = $fullName;
            }
            if (!empty($staffProfile['profile_picture'])) {
                $profilePicPath = '../../' . htmlspecialchars($staffProfile['profile_picture']);
            }
        }
    } catch (PDOException $e) {
        // Fallback avatar
    }
}

require_once __DIR__ . '/../gencounselor_appointments/includes/gc_appointments_functions.php';
$gcAppointmentsHelper = new GeneralCounselorAppointmentsFunctions($currentUser);
$todayAppointments    = $gcAppointmentsHelper->getTodayAppointments();

$caseNumber  = isset($_GET['case']) ? trim($_GET['case']) : '';
$case        = null;

if ($currentUser && $caseNumber !== '') {
    try {
        $sql = "
            SELECT c.*
            FROM cases c
            WHERE c.case_number = ? AND c.assigned_to = ?
            LIMIT 1
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$caseNumber, $currentUser]);
        $case = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('GC edit_case load error: ' . $e->getMessage());
    }
}

$page_title = 'Edit Case (Basic Fields)';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - ADFC Guidance</title>
    <link rel="stylesheet" href="../../admin_side/admin_base.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../sidebar.css">
    <link rel="stylesheet" href="../gencounselor_dashboard/general_counselor_dashboard.css">
    <link rel="stylesheet" href="general_counselor_my_caseload.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php require_once('../sidebar.php'); ?>

        <main class="main-content">
            <header class="topbar">
                <div class="page-title">Edit Case</div>
                <div class="topbar-actions">
                    <div class="notification-icon">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge"><?php echo (int)(is_array($todayAppointments) ? count($todayAppointments) : 0); ?></span>
                    </div>
                    <div class="user-profile" data-user-id="<?php echo (int)$currentUser; ?>">
                        <div class="user-avatar">
                            <img src="<?php echo $profilePicPath; ?>" alt="<?php echo htmlspecialchars($username); ?>">
                            <div class="user-avatar-overlay">
                                <i class="fas fa-camera"></i>
                            </div>
                            <input type="file" class="user-avatar-input" accept="image/*">
                        </div>
                        <span><?php echo htmlspecialchars($username); ?></span>
                    </div>
                    <a href="../../login/logout.php" class="action-btn logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                    <a href="index.php" class="action-btn secondary-btn"><i class="fas fa-arrow-left"></i> Back to My Caseload</a>
                </div>
            </header>

            <section class="content-area">
                <?php if (!$case): ?>
                    <p>Case not found or not assigned to you.</p>
                <?php else: ?>
                    <div class="chart-section">
                        <div class="chart-header">
                            <h3><?php echo htmlspecialchars($case['title'] ?: $case['case_number']); ?></h3>
                        </div>
                        <div class="chart-content">
                            <form id="gc-edit-case-form">
                                <div class="form-section">
                                    <input type="hidden" name="case_id" value="<?php echo (int)$case['case_id']; ?>">
                                    <div class="form-row">
                                        <div class="input-group full-width">
                                            <label for="description">Description</label>
                                            <textarea id="description" name="description" rows="4"><?php echo htmlspecialchars($case['description'] ?? ''); ?></textarea>
                                        </div>
                                        <div class="input-group full-width">
                                            <label for="presenting_issue">Presenting Issue</label>
                                            <textarea id="presenting_issue" name="presenting_issue" rows="4"><?php echo htmlspecialchars($case['presenting_issue'] ?? ''); ?></textarea>
                                        </div>
                                    </div>
                                    <div class="form-actions" style="display: flex; justify-content: flex-end; margin-top: 20px;">
                                        <button type="submit" class="action-btn"><i class="fas fa-save"></i> Save Changes</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <!-- Confirmation Modal -->
    <div id="confirmation-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="confirmation-title">Confirm Action</h3>
                <span class="modal-close">&times;</span>
            </div>
            <div class="modal-body">
                <p id="confirmation-message">Are you sure you want to proceed?</p>
            </div>
            <div class="modal-actions">
                <button id="confirm-cancel-btn" class="action-btn secondary">Cancel</button>
                <button id="confirm-yes-btn" class="action-btn primary">Yes, Proceed</button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Modal Logic
            const confirmModal = document.getElementById('confirmation-modal');
            const confirmTitle = document.getElementById('confirmation-title');
            const confirmMessage = document.getElementById('confirmation-message');
            const confirmYesBtn = document.getElementById('confirm-yes-btn');
            const confirmCancelBtn = document.getElementById('confirm-cancel-btn');
            const confirmCloseBtn = confirmModal ? confirmModal.querySelector('.modal-close') : null;
            
            let onConfirmAction = null;

            function showConfirmationModal(title, message, onConfirm, isDanger = false) {
                if (!confirmModal) {
                    if (window.confirm(message)) {
                        onConfirm();
                    }
                    return;
                }
                
                confirmTitle.textContent = title || 'Confirm Action';
                confirmMessage.textContent = message || 'Are you sure?';
                onConfirmAction = onConfirm;
                
                if (confirmYesBtn) {
                    confirmYesBtn.className = isDanger ? 'action-btn danger' : 'action-btn primary';
                }

                confirmModal.style.display = 'flex';
            }

            function closeConfirmationModal() {
                if (confirmModal) confirmModal.style.display = 'none';
                onConfirmAction = null;
            }

            if (confirmModal) {
                if (confirmYesBtn) {
                    confirmYesBtn.addEventListener('click', function() {
                        if (onConfirmAction) onConfirmAction();
                        closeConfirmationModal();
                    });
                }
                
                if (confirmCancelBtn) {
                    confirmCancelBtn.addEventListener('click', closeConfirmationModal);
                }
                
                if (confirmCloseBtn) {
                    confirmCloseBtn.addEventListener('click', closeConfirmationModal);
                }
                
                window.addEventListener('click', function(e) {
                    if (e.target === confirmModal) {
                        closeConfirmationModal();
                    }
                });
            }

            var form = document.getElementById('gc-edit-case-form');
            if (!form) return;

            form.addEventListener('submit', function (e) {
                e.preventDefault();

                showConfirmationModal('Save Changes', 'Are you sure you want to save changes to this case?', function() {
                    var formData = new FormData(form);

                    fetch('operators/update_case.php', {
                        method: 'POST',
                        body: formData
                    })
                        .then(function (res) { return res.json(); })
                        .then(function (data) {
                            if (data && data.success) {
                                alert(data.message || 'Case updated successfully.');
                                var caseNumber = <?php echo json_encode($caseNumber); ?>;
                                if (caseNumber) {
                                    window.location.href = 'case_details.php?case=' + encodeURIComponent(caseNumber);
                                } else {
                                    window.location.href = 'index.php';
                                }
                            } else {
                                alert((data && data.message) || 'Failed to update case.');
                            }
                        })
                        .catch(function () {
                            alert('An error occurred while updating the case.');
                        });
                });
            });
        });
    </script>
</body>
</html>
