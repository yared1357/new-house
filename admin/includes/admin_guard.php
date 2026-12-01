<?php
function require_admin(PDO $pdo, bool $superAdminOnly = false): array
{
    if (!isset($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit();
    }

    if (isset($_SESSION['LAST_ACTIVITY']) && time() - $_SESSION['LAST_ACTIVITY'] > 1800) {
        session_unset();
        session_destroy();
        header('Location: login.php?msg=timeout');
        exit();
    }
    $_SESSION['LAST_ACTIVITY'] = time();

    $stmt = $pdo->prepare('SELECT id, role, is_active, must_change_password FROM admins WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();

    if (!$admin || !(int) $admin['is_active']) {
        unset($_SESSION['admin_id'], $_SESSION['admin_username'], $_SESSION['admin_role']);
        header('Location: login.php?msg=inactive');
        exit();
    }

    $_SESSION['admin_role'] = $admin['role'];

    if ((int) $admin['must_change_password'] && basename($_SERVER['PHP_SELF']) !== 'change_password.php') {
        header('Location: change_password.php?msg=temporary_password');
        exit();
    }

    if ($superAdminOnly && $admin['role'] !== 'super_admin') {
        http_response_code(403);
        exit('Only the super admin can manage admin accounts.');
    }

    return $admin;
}
