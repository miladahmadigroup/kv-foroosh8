<?php
if (!defined('SITE_PATH')) {
    die('Direct access not allowed');
}

if (!is_logged_in() || get_user_role() != 'customer') {
    redirect(SITE_URL . 'login.php');
}

$page_title = $page_title ?? 'پنل مشتری';
$settings = $settings ?? new Settings($db);

// دریافت اطلاعات کاربر
$wallet = new Wallet($db);
$wallet_balance = $wallet->getBalance($_SESSION['user_id']);
$customer_type_fa = translate_customer_type(get_customer_type());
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
    
    <style>
        /* Navbar Styles */
        .navbar-nav .dropdown-menu {
            border: none;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            border-radius: 8px;
            padding: 0.5rem 0;
            z-index: 1050;
        }
        
        .dropdown-item {
            padding: 0.75rem 1.5rem;
            transition: all 0.3s ease;
        }
        
        .dropdown-item:hover {
            background-color: #f8f9fa;
            transform: translateX(5px);
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }
        
        .wallet-badge {
            background: linear-gradient(45deg, #ffc107, #ff9800);
            color: #333;
            font-weight: 600;
            border-radius: 20px;
            padding: 0.5rem 1rem;
            margin-left: 1rem;
        }
        
        .customer-type-badge {
            background: linear-gradient(45deg, #17a2b8, #20c997);
            color: white;
            font-weight: 500;
            border-radius: 15px;
            padding: 0.25rem 0.75rem;
            font-size: 0.8rem;
        }
        
        .navbar-nav .nav-link {
            padding: 0.75rem 1rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .navbar-nav .nav-link:hover {
            color: #fff !important;
            background-color: rgba(255,255,255,0.1);
            border-radius: 5px;
        }
        
        .main-wrapper {
            margin-top: 76px;
            min-height: calc(100vh - 76px);
        }

        .dropdown-header {
            padding: 0.5rem 1.5rem;
            color: #6c757d;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm fixed-top">
        <div class="container-fluid">
            <!-- Brand -->
            <a class="navbar-brand" href="<?php echo SITE_URL; ?>customer/">
                <i class="fas fa-store me-2"></i>
                <?php echo htmlspecialchars($settings->get('company_name')); ?>
            </a>

            <!-- Mobile Toggle -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Navigation Menu -->
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <!-- داشبورد -->
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>" 
                           href="<?php echo SITE_URL; ?>customer/">
                            <i class="fas fa-home me-1"></i>داشبورد
                        </a>
                    </li>

                    <!-- محصولات -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="productsDropdown" role="button" 
                           data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-box me-1"></i>محصولات
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="productsDropdown">
                            <li>
                                <a class="dropdown-item" href="<?php echo SITE_URL; ?>customer/products.php">
                                    <i class="fas fa-list me-2"></i>مشاهده محصولات
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <?php
                            $category = new Category($db);
                            $main_categories = $category->getMainCategories();
                            foreach (array_slice($main_categories, 0, 5) as $cat):
                            ?>
                                <li>
                                    <a class="dropdown-item" href="<?php echo SITE_URL; ?>customer/products.php?category=<?php echo $cat['id']; ?>">
                                        <i class="fas fa-tag me-2"></i><?php echo htmlspecialchars($cat['name']); ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                            <?php if (count($main_categories) > 5): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item text-primary" href="<?php echo SITE_URL; ?>customer/products.php">
                                        <i class="fas fa-plus me-2"></i>مشاهده همه دسته‌ها
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>

                    <!-- سفارشات -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="ordersDropdown" role="button" 
                           data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-shopping-cart me-1"></i>سفارشات
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="ordersDropdown">
                            <li>
                                <a class="dropdown-item" href="<?php echo SITE_URL; ?>customer/order.php">
                                    <i class="fas fa-plus me-2"></i>سفارش جدید
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?php echo SITE_URL; ?>customer/my_orders.php">
                                    <i class="fas fa-list-alt me-2"></i>سفارش‌های من
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- کیف پول -->
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'wallet.php' ? 'active' : ''; ?>" 
                           href="<?php echo SITE_URL; ?>customer/wallet.php">
                            <i class="fas fa-wallet me-1"></i>کیف پول
                        </a>
                    </li>
                </ul>

                <!-- User Info & Actions -->
                <ul class="navbar-nav">
                    <!-- Wallet Balance -->
                    <li class="nav-item d-none d-lg-block">
                        <span class="wallet-badge">
                            <i class="fas fa-wallet me-1"></i>
                            <?php echo number_format($wallet_balance); ?> ریال
                        </span>
                    </li>

                    <!-- User Menu -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" 
                           data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-circle me-1"></i>
                            <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                            <span class="customer-type-badge ms-2"><?php echo $customer_type_fa; ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <li class="dropdown-header">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-user me-2"></i>
                                    <div>
                                        <div class="fw-bold"><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
                                        <small class="text-muted">@<?php echo htmlspecialchars($_SESSION['username']); ?></small>
                                    </div>
                                </div>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="<?php echo SITE_URL; ?>customer/profile.php">
                                    <i class="fas fa-user-edit me-2"></i>ویرایش پروفایل
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?php echo SITE_URL; ?>customer/wallet.php">
                                    <i class="fas fa-wallet me-2"></i>کیف پول من
                                    <span class="badge bg-warning text-dark ms-2"><?php echo number_format($wallet_balance); ?></span>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?php echo SITE_URL; ?>customer/my_orders.php">
                                    <i class="fas fa-list-alt me-2"></i>سفارش‌های من
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item text-danger" href="<?php echo SITE_URL; ?>logout.php" 
                                   onclick="return confirm('آیا از خروج اطمینان دارید؟')">
                                    <i class="fas fa-sign-out-alt me-2"></i>خروج
                                </a>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content Wrapper -->
    <div class="main-wrapper">
        
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // اطمینان از عملکرد dropdown ها
        document.addEventListener('DOMContentLoaded', function() {
            var dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'));
            var dropdownList = dropdownElementList.map(function (dropdownToggleEl) {
                return new bootstrap.Dropdown(dropdownToggleEl);
            });
        });
    </script>