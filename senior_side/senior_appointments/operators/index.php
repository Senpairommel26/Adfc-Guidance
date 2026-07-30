<?php
require_once '../../../config.php';

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'Senior Counselor')) {
    header('Location: ../../../login_section.php');
    exit();
}

header('Location: ../index.php');
exit;
