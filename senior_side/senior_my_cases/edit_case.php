<?php
require_once '../../config.php';

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'Senior Counselor')) {
    header('Location: ../../login_section.php');
    exit();
}

$currentUser = $_SESSION['user_id'];
$caseNumber = isset($_GET['case']) ? trim($_GET['case']) : '';
$case = null;

if ($caseNumber !== '') {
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
        error_log('senior edit_case load error: ' . $e->getMessage());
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
    <link rel="stylesheet" href="../senior_dashboard/senior_counselor_dashboard.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php require_once('../sidebar.php'); ?>

        <main class="main-content">
            <header class="topbar">
                <div class="page-title">Edit Case</div>
                <div class="topbar-actions">
                    <a href="index.php" class="action-btn secondary-btn"><i class="fas fa-arrow-left"></i> Back to My Cases</a>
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
                            <form id="edit-case-form">
                                <input type="hidden" name="case_id" value="<?php echo (int)$case['case_id']; ?>">
                                <div class="input-group full-width">
                                    <label for="description">Description</label>
                                    <textarea id="description" name="description" rows="4"><?php echo htmlspecialchars($case['description'] ?? ''); ?></textarea>
                                </div>
                                <div class="input-group full-width">
                                    <label for="presenting_issue">Presenting Issue</label>
                                    <textarea id="presenting_issue" name="presenting_issue" rows="4"><?php echo htmlspecialchars($case['presenting_issue'] ?? ''); ?></textarea>
                                </div>
                                <button type="submit" class="action-btn"><i class="fas fa-save"></i> Save Changes</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var form = document.getElementById('edit-case-form');
            if (!form) return;

            form.addEventListener('submit', function (e) {
                e.preventDefault();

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
    </script>
</body>
</html>
