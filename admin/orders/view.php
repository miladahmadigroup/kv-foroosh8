<?php
// admin/orders/view.php
require_once '../../config/config.php';

// بررسی دسترسی
check_permission('admin');

$order = new Order($db);
$user = new User($db);

$message = '';
$error = '';

// دریافت ID سفارش
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$order_id) {
    redirect('index.php');
}

// دریافت اطلاعات سفارش
$order_data = $order->getById($order_id);
if (!$order_data) {
    redirect('index.php');
}

// دریافت آیتم‌های سفارش
$order_items = $order->getOrderItems($order_id);

// دریافت اطلاعات مشتری
$customer_data = $user->getById($order_data['user_id']);

// دریافت تاریخچه تغییرات سفارش
$order_history = $order->getOrderHistory($order_id);

$page_title = 'جزئیات سفارش #' . $order_data['order_number'];
include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-shopping-cart me-2"></i>جزئیات سفارش #<?php echo htmlspecialchars($order_data['order_number']); ?>
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <a href="index.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-right me-2"></i>بازگشت به لیست
                        </a>
                        <button onclick="window.print()" class="btn btn-outline-info">
                            <i class="fas fa-print me-2"></i>چاپ
                        </button>
                    </div>
                </div>
            </div>

            <!-- نمایش پیغام‌ها -->
            <?php if (!empty($message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <!-- اطلاعات اصلی سفارش -->
                <div class="col-lg-8">
                    <!-- وضعیت و عملیات سفارش -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-info-circle me-2"></i>وضعیت سفارش
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="d-flex align-items-center mb-3">
                                        <span class="me-3">وضعیت فعلی:</span>
                                        <?php
                                        $status_badges = [
                                            'pending' => 'bg-warning text-dark',
                                            'approved' => 'bg-success',
                                            'cancelled' => 'bg-danger',
                                            'preparing' => 'bg-info',
                                            'ready' => 'bg-secondary',
                                            'shipped' => 'bg-dark',
                                            'delivered' => 'bg-success'
                                        ];
                                        $badge_class = $status_badges[$order_data['status']] ?? 'bg-secondary';
                                        ?>
                                        <span class="badge <?php echo $badge_class; ?> fs-6">
                                            <?php echo Order::translateStatus($order_data['status']); ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <?php if ($order_data['is_first_order']): ?>
                                        <div class="d-flex align-items-center mb-3">
                                            <span class="badge bg-info fs-6">
                                                <i class="fas fa-star me-1"></i>اولین سفارش
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- تاییدات مدیران -->
                            <div class="row">
                                <div class="col-12">
                                    <h6 class="mb-3">وضعیت تاییدات:</h6>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="d-flex align-items-center mb-2">
                                                <?php if ($order_data['warehouse_approved']): ?>
                                                    <i class="fas fa-check-circle text-success me-2"></i>
                                                    <span class="text-success">انبار تایید شده</span>
                                                    <?php if ($order_data['warehouse_approved_at']): ?>
                                                        <br><small class="text-muted">
                                                            <?php echo date('Y/m/d H:i', strtotime($order_data['warehouse_approved_at'])); ?>
                                                        </small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <i class="fas fa-clock text-warning me-2"></i>
                                                    <span class="text-warning">در انتظار تایید انبار</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="d-flex align-items-center mb-2">
                                                <?php if ($order_data['sales_approved']): ?>
                                                    <i class="fas fa-check-circle text-success me-2"></i>
                                                    <span class="text-success">فروش تایید شده</span>
                                                    <?php if ($order_data['sales_approved_at']): ?>
                                                        <br><small class="text-muted">
                                                            <?php echo date('Y/m/d H:i', strtotime($order_data['sales_approved_at'])); ?>
                                                        </small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <i class="fas fa-clock text-warning me-2"></i>
                                                    <span class="text-warning">در انتظار تایید فروش</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="d-flex align-items-center mb-2">
                                                <?php if ($order_data['financial_approved']): ?>
                                                    <i class="fas fa-check-circle text-success me-2"></i>
                                                    <span class="text-success">مالی تایید شده</span>
                                                    <?php if ($order_data['financial_approved_at']): ?>
                                                        <br><small class="text-muted">
                                                            <?php echo date('Y/m/d H:i', strtotime($order_data['financial_approved_at'])); ?>
                                                        </small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <i class="fas fa-clock text-warning me-2"></i>
                                                    <span class="text-warning">در انتظار تایید مالی</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- دکمه‌های عملیات -->
                            <?php 
                            $user_role = get_user_role();
                            $can_approve_warehouse = in_array($user_role, ['warehouse_manager', 'system_admin']);
                            $can_approve_sales = in_array($user_role, ['sales_manager', 'system_admin']);
                            $can_approve_financial = in_array($user_role, ['financial_manager', 'system_admin']);
                            ?>

                            <?php if ($order_data['status'] == 'pending'): ?>
                                <hr>
                                <div class="row">
                                    <div class="col-12">
                                        <h6 class="mb-3">عملیات مجاز:</h6>
                                        <div class="btn-group" role="group">
                                            <?php if (!$order_data['warehouse_approved'] && $can_approve_warehouse): ?>
                                                <a href="../orders/?action=approve&id=<?php echo $order_data['id']; ?>&type=warehouse" 
                                                   class="btn btn-success"
                                                   onclick="return confirm('آیا این سفارش را از نظر انبار تایید می‌کنید؟')">
                                                    <i class="fas fa-warehouse me-2"></i>تایید انبار
                                                </a>
                                            <?php endif; ?>
                                            
                                            <?php if (!$order_data['sales_approved'] && $can_approve_sales): ?>
                                                <a href="../orders/?action=approve&id=<?php echo $order_data['id']; ?>&type=sales" 
                                                   class="btn btn-success"
                                                   onclick="return confirm('آیا این سفارش را از نظر فروش تایید می‌کنید؟')">
                                                    <i class="fas fa-chart-line me-2"></i>تایید فروش
                                                </a>
                                            <?php endif; ?>
                                            
                                            <?php if (!$order_data['financial_approved'] && $can_approve_financial): ?>
                                                <a href="../orders/?action=approve&id=<?php echo $order_data['id']; ?>&type=financial" 
                                                   class="btn btn-success"
                                                   onclick="return confirm('آیا این سفارش را از نظر مالی تایید می‌کنید؟')">
                                                    <i class="fas fa-dollar-sign me-2"></i>تایید مالی
                                                </a>
                                            <?php endif; ?>
                                            
                                            <?php if (in_array($user_role, ['sales_manager', 'system_admin'])): ?>
                                                <a href="../orders/?action=change_status&id=<?php echo $order_data['id']; ?>&status=cancelled" 
                                                   class="btn btn-danger"
                                                   onclick="return confirm('آیا از لغو این سفارش اطمینان دارید؟')">
                                                    <i class="fas fa-times me-2"></i>لغو سفارش
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($order_data['status'] == 'approved' && in_array($user_role, ['warehouse_manager', 'system_admin'])): ?>
                                <hr>
                                <div class="row">
                                    <div class="col-12">
                                        <h6 class="mb-3">تغییر وضعیت:</h6>
                                        <div class="btn-group" role="group">
                                            <a href="../orders/?action=change_status&id=<?php echo $order_data['id']; ?>&status=preparing" 
                                               class="btn btn-info">
                                                <i class="fas fa-cog me-2"></i>در حال آماده‌سازی
                                            </a>
                                            <a href="../orders/?action=change_status&id=<?php echo $order_data['id']; ?>&status=ready" 
                                               class="btn btn-secondary">
                                                <i class="fas fa-box me-2"></i>آماده ارسال
                                            </a>
                                            <a href="../orders/?action=change_status&id=<?php echo $order_data['id']; ?>&status=shipped" 
                                               class="btn btn-dark">
                                                <i class="fas fa-shipping-fast me-2"></i>ارسال شده
                                            </a>
                                            <a href="../orders/?action=change_status&id=<?php echo $order_data['id']; ?>&status=delivered" 
                                               class="btn btn-success">
                                                <i class="fas fa-check me-2"></i>تحویل شده
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- آیتم‌های سفارش -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-list me-2"></i>آیتم‌های سفارش
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($order_items)): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>محصول</th>
                                                <th>کد</th>
                                                <th>قیمت واحد</th>
                                                <th>تعداد</th>
                                                <th>قیمت کل</th>
                                                <th>نوع</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            $total_quantity = 0;
                                            foreach ($order_items as $item): 
                                                $total_quantity += $item['quantity'];
                                            ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($item['product_name']); ?></strong>
                                                    </td>
                                                    <td>
                                                        <code><?php echo htmlspecialchars($item['product_code']); ?></code>
                                                    </td>
                                                    <td>
                                                        <?php echo number_format($item['unit_price']); ?> ریال
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-secondary">
                                                            <?php echo $item['quantity']; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <strong><?php echo number_format($item['total_price']); ?></strong> ریال
                                                    </td>
                                                    <td>
                                                        <?php if ($item['is_accessory']): ?>
                                                            <span class="badge bg-warning">اکسسوری رایگان</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-primary">محصول اصلی</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr class="table-light">
                                                <th colspan="3">جمع کل:</th>
                                                <th>
                                                    <span class="badge bg-info"><?php echo $total_quantity; ?> عدد</span>
                                                </th>
                                                <th>
                                                    <strong><?php echo number_format($order_data['total_amount']); ?></strong> ریال
                                                </th>
                                                <th></th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">هیچ آیتمی در این سفارش یافت نشد.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- محاسبات مالی -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-calculator me-2"></i>محاسبات مالی
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-borderless">
                                        <tr>
                                            <td>مبلغ کل:</td>
                                            <td class="text-end">
                                                <strong><?php echo number_format($order_data['total_amount']); ?></strong> ریال
                                            </td>
                                        </tr>
                                        <?php if ($order_data['discount_amount'] > 0): ?>
                                        <tr>
                                            <td>تخفیف:</td>
                                            <td class="text-end text-success">
                                                <strong>-<?php echo number_format($order_data['discount_amount']); ?></strong> ریال
                                            </td>
                                        </tr>
                                        <?php endif; ?>
                                        <?php if ($order_data['wallet_used'] > 0): ?>
                                        <tr>
                                            <td>استفاده از کیف پول:</td>
                                            <td class="text-end text-info">
                                                <strong>-<?php echo number_format($order_data['wallet_used']); ?></strong> ریال
                                            </td>
                                        </tr>
                                        <?php endif; ?>
                                        <?php if ($order_data['accessories_value'] > 0): ?>
                                        <tr>
                                            <td>ارزش اکسسوری‌های رایگان:</td>
                                            <td class="text-end text-warning">
                                                <strong><?php echo number_format($order_data['accessories_value']); ?></strong> ریال
                                            </td>
                                        </tr>
                                        <?php endif; ?>
                                        <tr class="border-top">
                                            <td><strong>مبلغ نهایی:</strong></td>
                                            <td class="text-end">
                                                <h5 class="text-primary mb-0">
                                                    <?php echo number_format($order_data['final_amount']); ?> ریال
                                                </h5>
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <h6 class="card-title">روش پرداخت</h6>
                                            <?php
                                            $payment_badges = [
                                                'cash' => 'bg-success',
                                                'check' => 'bg-warning text-dark',
                                                'wallet' => 'bg-info'
                                            ];
                                            $badge_class = $payment_badges[$order_data['payment_method']] ?? 'bg-secondary';
                                            ?>
                                            <span class="badge <?php echo $badge_class; ?> fs-6">
                                                <?php echo Order::translatePaymentMethod($order_data['payment_method']); ?>
                                            </span>
                                            
                                            <?php if ($order_data['payment_method'] == 'check' && $order_data['check_days'] > 0): ?>
                                                <p class="mt-2 mb-0">
                                                    <small class="text-muted">
                                                        تسویه: <?php echo $order_data['check_days']; ?> روزه
                                                    </small>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- قانون اعمال شده -->
                    <?php if ($order_data['applied_rule_id']): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-gift me-2"></i>قانون اعمال شده
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php
                            $orderRule = new OrderRule($db);
                            $applied_rule = $orderRule->getById($order_data['applied_rule_id']);
                            if ($applied_rule):
                            ?>
                                <div class="bg-light p-3 rounded">
                                    <h6 class="text-primary"><?php echo htmlspecialchars($applied_rule['name']); ?></h6>
                                    <p class="mb-2">
                                        <strong>شرط:</strong> سفارش بین <?php echo number_format($applied_rule['min_amount']); ?> 
                                        تا <?php echo number_format($applied_rule['max_amount']); ?> ریال
                                    </p>
                                    <p class="mb-2">
                                        <strong>امتیاز انتخاب شده:</strong> 
                                        <?php echo htmlspecialchars($order_data['selected_benefit'] ?? 'نامشخص'); ?>
                                    </p>
                                    <?php if ($applied_rule['benefit_description']): ?>
                                        <p class="mb-0">
                                            <strong>توضیحات:</strong> 
                                            <?php echo htmlspecialchars($applied_rule['benefit_description']); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted mb-0">اطلاعات قانون اعمال شده یافت نشد.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- یادداشت‌ها -->
                    <?php if (!empty($order_data['notes'])): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-sticky-note me-2"></i>یادداشت‌ها
                            </h5>
                        </div>
                        <div class="card-body">
                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($order_data['notes'])); ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- اطلاعات جانبی -->
                <div class="col-lg-4">
                    <!-- اطلاعات مشتری -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-user me-2"></i>اطلاعات مشتری
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if ($customer_data): ?>
                                <div class="list-group list-group-flush">
                                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                        <span>نام:</span>
                                        <strong><?php echo htmlspecialchars($customer_data['full_name']); ?></strong>
                                    </div>
                                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                        <span>نام کاربری:</span>
                                        <code><?php echo htmlspecialchars($customer_data['username']); ?></code>
                                    </div>
                                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                        <span>موبایل:</span>
                                        <a href="tel:<?php echo $customer_data['mobile']; ?>" class="text-decoration-none">
                                            <?php echo htmlspecialchars($customer_data['mobile']); ?>
                                        </a>
                                    </div>
                                    <?php if ($customer_data['email']): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                        <span>ایمیل:</span>
                                        <a href="mailto:<?php echo $customer_data['email']; ?>" class="text-decoration-none">
                                            <?php echo htmlspecialchars($customer_data['email']); ?>
                                        </a>
                                    </div>
                                    <?php endif; ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                        <span>نوع مشتری:</span>
                                        <span class="badge bg-info">
                                            <?php echo translate_customer_type($customer_data['customer_type']); ?>
                                        </span>
                                    </div>
                                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                        <span>استان:</span>
                                        <span><?php echo htmlspecialchars($customer_data['province']); ?></span>
                                    </div>
                                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                        <span>موجودی کیف پول:</span>
                                        <strong class="text-success">
                                            <?php echo number_format($customer_data['wallet_balance']); ?> ریال
                                        </strong>
                                    </div>
                                </div>
                            <?php else: ?>
                                <p class="text-muted mb-0">اطلاعات مشتری یافت نشد.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- اطلاعات سفارش -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-info-circle me-2"></i>اطلاعات سفارش
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="list-group list-group-flush">
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span>شماره سفارش:</span>
                                    <strong><?php echo htmlspecialchars($order_data['order_number']); ?></strong>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span>تاریخ ثبت:</span>
                                    <span><?php echo date('Y/m/d H:i', strtotime($order_data['created_at'])); ?></span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span>آخرین بروزرسانی:</span>
                                    <span><?php echo date('Y/m/d H:i', strtotime($order_data['updated_at'])); ?></span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span>تعداد آیتم:</span>
                                    <span class="badge bg-secondary"><?php echo count($order_items); ?> نوع</span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span>تعداد کل:</span>
                                    <span class="badge bg-info"><?php echo $total_quantity; ?> عدد</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- تاریخچه تغییرات -->
                    <?php if (!empty($order_history)): ?>
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-history me-2"></i>تاریخچه تغییرات
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="timeline">
                                <?php foreach ($order_history as $history): ?>
                                    <div class="timeline-item mb-3">
                                        <div class="d-flex">
                                            <div class="flex-shrink-0">
                                                <?php
                                                $icon_classes = [
                                                    'created' => 'fas fa-plus text-success',
                                                    'approved' => 'fas fa-check text-success',
                                                    'cancelled' => 'fas fa-times text-danger',
                                                    'status_changed' => 'fas fa-edit text-info'
                                                ];
                                                $icon_class = $icon_classes[$history['action']] ?? 'fas fa-circle text-muted';
                                                ?>
                                                <i class="<?php echo $icon_class; ?>"></i>
                                            </div>
                                            <div class="flex-grow-1 ms-3">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($history['description']); ?></h6>
                                                <small class="text-muted">
                                                    <?php echo date('Y/m/d H:i', strtotime($history['created_at'])); ?>
                                                    <?php if ($history['user_name']): ?>
                                                        توسط <?php echo htmlspecialchars($history['user_name']); ?>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<style>
@media print {
    .btn-toolbar, .sidebar, .border-bottom, .card-header {
        display: none !important;
    }
    
    .container-fluid {
        padding: 0 !important;
    }
    
    .card {
        border: none !important;
        box-shadow: none !important;
    }
    
    .card-body {
        padding: 0 !important;
    }
}

.timeline-item:last-child::before {
    display: none;
}

.timeline-item::before {
    content: '';
    position: absolute;
    left: 8px;
    top: 24px;
    bottom: -16px;
    width: 2px;
    background-color: #dee2e6;
}

.timeline {
    position: relative;
}
</style>

<?php include '../../includes/footer.php'; ?>