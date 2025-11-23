<?php
if (!defined('SITE_PATH')) {
    die('Direct access not allowed');
}

// تشخیص نوع کاربر و فراخوانی header مناسب
if (is_logged_in()) {
    $user_role = get_user_role();
    $admin_roles = ['system_admin', 'warehouse_manager', 'financial_manager', 'sales_manager'];
    
    if (in_array($user_role, $admin_roles)) {
        // کاربر مدیر است - فراخوانی header مدیران
        include __DIR__ . '/header-admin.php';
        return;
    } elseif ($user_role == 'customer') {
        // کاربر مشتری است - فراخوانی header مشتریان
        include __DIR__ . '/header-customer.php';
        return;
    }
}

// اگر کاربر وارد نشده یا نوع کاربر مشخص نیست - header پیش‌فرض
$page_title = $page_title ?? 'سیستم فروش کیان ورنا';
$settings = $settings ?? new Settings($db);
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title . ' - ' . $settings->get('site_title')); ?></title>
    
    <!-- Bootstrap RTL CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link href="<?php echo SITE_URL; ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Header پیش‌فرض برای صفحات عمومی (login و ...) -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="<?php echo SITE_URL; ?>">
                <i class="fas fa-store me-2"></i>
                <?php echo htmlspecialchars($settings->get('company_name') ?: 'کیان ورنا'); ?>
            </a>
            
            <div class="navbar-nav ms-auto">
                <?php if (!is_logged_in()): ?>
                    <a class="nav-link" href="<?php echo SITE_URL; ?>login.php">
                        <i class="fas fa-sign-in-alt me-1"></i>ورود
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="main-wrapper" style="margin-top: 76px;">