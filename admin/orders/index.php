<?php
// admin/orders/index.php
require_once '../../config/config.php';

// بررسی دسترسی
check_permission('admin');

$order = new Order($db);

$message = '';
$error = '';

// پردازش عملیات
if (isset($_GET['action']) && isset($_GET['id'])) {
    $order_id = (int)$_GET['id'];
    $action = $_GET['action'];
    
    switch ($action) {
        case 'approve':
            $manager_type = '';
            $user_role = get_user_role();
            
            switch ($user_role) {
                case 'warehouse_manager':
                    $manager_type = 'warehouse';
                    break;
                case 'sales_manager':
                    $manager_type = 'sales';
                    break;
                case 'financial_manager':
                    $manager_type = 'financial';
                    break;
                case 'system_admin':
                    // مدیر سیستم می‌تواند به جای هر کدام تایید کند
                    $manager_type = $_GET['type'] ?? 'warehouse';
                    break;
            }
            
            if ($manager_type && $order->approve($order_id, $manager_type, $_SESSION['user_id'])) {
                $message = 'سفارش با موفقیت تایید شد.';
            } else {
                $error = 'خطا در تایید سفارش.';
            }
            break;
            
        case 'change_status':
            $new_status = $_GET['status'] ?? '';
            $valid_statuses = ['cancelled', 'preparing', 'ready', 'shipped', 'delivered'];
            
            if (in_array($new_status, $valid_statuses)) {
                if ($order->changeStatus($order_id, $new_status)) {
                    $message = 'وضعیت سفارش با موفقیت تغییر کرد.';
                } else {
                    $error = 'خطا در تغییر وضعیت سفارش.';
                }
            } else {
                $error = 'وضعیت نامعتبر است.';
            }
            break;
    }
}

// تنظیمات صفحه‌بندی و فیلتر
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

$status_filter = isset($_GET['status']) ? sanitize_input($_GET['status']) : null;

// دریافت سفارش‌ها
$orders = $order->getAllOrders($per_page, $offset, $status_filter);
$total_orders = $order->count($status_filter);
$total_pages = ceil($total_orders / $per_page);

$page_title = 'مدیریت سفارش‌ها';
include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-shopping-cart me-2"></i>مدیریت سفارش‌ها
                </h1>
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

            <!-- فیلتر وضعیت -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="btn-group" role="group">
                        <a href="?" class="btn <?php echo !$status_filter ? 'btn-primary' : 'btn-outline-primary'; ?>">
                            همه سفارش‌ها
                        </a>
                        <a href="?status=pending" class="btn <?php echo $status_filter == 'pending' ? 'btn-warning' : 'btn-outline-warning'; ?>">
                            در انتظار تایید
                        </a>
                        <a href="?status=approved" class="btn <?php echo $status_filter == 'approved' ? 'btn-success' : 'btn-outline-success'; ?>">
                            تایید شده
                        </a>
                        <a href="?status=preparing" class="btn <?php echo $status_filter == 'preparing' ? 'btn-info' : 'btn-outline-info'; ?>">
                            در حال آماده‌سازی
                        </a>
                        <a href="?status=ready" class="btn <?php echo $status_filter == 'ready' ? 'btn-secondary' : 'btn-outline-secondary'; ?>">
                            آماده ارسال
                        </a>
                        <a href="?status=shipped" class="btn <?php echo $status_filter == 'shipped' ? 'btn-dark' : 'btn-outline-dark'; ?>">
                            ارسال شده
                        </a>
                        <a href="?status=delivered" class="btn <?php echo $status_filter == 'delivered' ? 'btn-success' : 'btn-outline-success'; ?>">
                            تحویل شده
                        </a>
                        <a href="?status=cancelled" class="btn <?php echo $status_filter == 'cancelled' ? 'btn-danger' : 'btn-outline-danger'; ?>">
                            لغو شده
                        </a>
                    </div>
                </div>
            </div>

            <!-- آمار سریع -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-sm-2">
                                    <h5 class="text-primary"><?php echo number_format($total_orders); ?></h5>
                                    <small class="text-muted">کل سفارش‌ها</small>
                                </div>
                                <div class="col-sm-2">
                                    <?php
                                    $pending_count = $order->count('pending');
                                    echo "<h5 class='text-warning'>" . number_format($pending_count) . "</h5>";
                                    echo "<small class='text-muted'>در انتظار تایید</small>";
                                    ?>
                                </div>
                                <div class="col-sm-2">
                                    <?php
                                    $approved_count = $order->count('approved');
                                    echo "<h5 class='text-success'>" . number_format($approved_count) . "</h5>";
                                    echo "<small class='text-muted'>تایید شده</small>";
                                    ?>
                                </div>
                                <div class="col-sm-2">
                                    <?php
                                    $preparing_count = $order->count('preparing');
                                    echo "<h5 class='text-info'>" . number_format($preparing_count) . "</h5>";
                                    echo "<small class='text-muted'>در حال آماده‌سازی</small>";
                                    ?>
                                </div>
                                <div class="col-sm-2">
                                    <?php
                                    $delivered_count = $order->count('delivered');
                                    echo "<h5 class='text-success'>" . number_format($delivered_count) . "</h5>";
                                    echo "<small class='text-muted'>تحویل شده</small>";
                                    ?>
                                </div>
                                <div class="col-sm-2">
                                    <?php
                                    $cancelled_count = $order->count('cancelled');
                                    echo "<h5 class='text-danger'>" . number_format($cancelled_count) . "</h5>";
                                    echo "<small class='text-muted'>لغو شده</small>";
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- لیست سفارش‌ها -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        لیست سفارش‌ها
                        <?php if ($status_filter): ?>
                            - <?php echo Order::translateStatus($status_filter); ?>
                        <?php endif; ?>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($orders)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>شماره سفارش</th>
                                        <th>مشتری</th>
                                        <th>تعداد آیتم</th>
                                        <th>مبلغ کل</th>
                                        <th>مبلغ نهایی</th>
                                        <th>وضعیت</th>
                                        <th>تاییدات</th>
                                        <th>تاریخ ثبت</th>
                                        <th>عملیات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order_item): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($order_item['order_number']); ?></strong>
                                                <?php if ($order_item['is_first_order']): ?>
                                                    <br><span class="badge bg-info badge-sm">اولین سفارش</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($order_item['full_name']); ?></strong>
                                                </div>
                                                <div>
                                                    <small class="text-muted">
                                                        <?php echo translate_customer_type($order_item['customer_type']); ?>
                                                    </small>
                                                </div>
                                                <div>
                                                    <small class="text-muted">
                                                        <i class="fas fa-phone me-1"></i>
                                                        <?php echo htmlspecialchars($order_item['mobile']); ?>
                                                    </small>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary">
                                                    <?php echo $order_item['items_count']; ?> نوع
                                                </span>
                                                <br>
                                                <small class="text-muted">
                                                    <?php echo $order_item['total_quantity']; ?> عدد
                                                </small>
                                            </td>
                                            <td>
                                                <strong><?php echo number_format($order_item['total_amount']); ?></strong>
                                                <small class="text-muted">ریال</small>
                                                <?php if ($order_item['discount_amount'] > 0): ?>
                                                    <br><small class="text-success">
                                                        تخفیف: <?php echo number_format($order_item['discount_amount']); ?> ریال
                                                    </small>
                                                <?php endif; ?>
                                                <?php if ($order_item['wallet_used'] > 0): ?>
                                                    <br><small class="text-info">
                                                        کیف پول: <?php echo number_format($order_item['wallet_used']); ?> ریال
                                                    </small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong class="text-success">
                                                    <?php echo number_format($order_item['final_amount']); ?>
                                                </strong>
                                                <small class="text-muted">ریال</small>
                                                <?php if ($order_item['payment_method'] == 'check'): ?>
                                                    <br><span class="badge bg-warning">
                                                        چک <?php echo $order_item['check_days']; ?> روزه
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php
                                                $status_badges = [
                                                    'pending' => 'bg-warning',
                                                    'approved' => 'bg-success',
                                                    'cancelled' => 'bg-danger',
                                                    'preparing' => 'bg-info',
                                                    'ready' => 'bg-secondary',
                                                    'shipped' => 'bg-dark',
                                                    'delivered' => 'bg-success'
                                                ];
                                                $badge_class = $status_badges[$order_item['status']] ?? 'bg-secondary';
                                                ?>
                                                <span class="badge <?php echo $badge_class; ?>">
                                                    <?php echo Order::translateStatus($order_item['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex gap-1">
                                                    <?php
                                                    $user_role = get_user_role();
                                                    $can_approve_warehouse = in_array($user_role, ['warehouse_manager', 'system_admin']);
                                                    $can_approve_sales = in_array($user_role, ['sales_manager', 'system_admin']);
                                                    $can_approve_financial = in_array($user_role, ['financial_manager', 'system_admin']);
                                                    ?>
                                                    
                                                    <!-- تایید انبار -->
                                                    <?php if ($order_item['warehouse_approved']): ?>
                                                        <i class="fas fa-check-circle text-success" title="انبار تایید شده"></i>
                                                    <?php elseif ($can_approve_warehouse && $order_item['status'] == 'pending'): ?>
                                                        <a href="?action=approve&id=<?php echo $order_item['id']; ?>&type=warehouse" 
                                                           class="text-warning" title="تایید انبار"
                                                           onclick="return confirm('آیا این سفارش را از نظر انبار تایید می‌کنید؟')">
                                                            <i class="fas fa-warehouse"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <i class="fas fa-circle text-muted" title="انبار تایید نشده"></i>
                                                    <?php endif; ?>
                                                    
                                                    <!-- تایید فروش -->
                                                    <?php if ($order_item['sales_approved']): ?>
                                                        <i class="fas fa-check-circle text-success" title="فروش تایید شده"></i>
                                                    <?php elseif ($can_approve_sales && $order_item['status'] == 'pending'): ?>
                                                        <a href="?action=approve&id=<?php echo $order_item['id']; ?>&type=sales" 
                                                           class="text-warning" title="تایید فروش"
                                                           onclick="return confirm('آیا این سفارش را از نظر فروش تایید می‌کنید؟')">
                                                            <i class="fas fa-chart-line"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <i class="fas fa-circle text-muted" title="فروش تایید نشده"></i>
                                                    <?php endif; ?>
                                                    
                                                    <!-- تایید مالی -->
                                                    <?php if ($order_item['financial_approved']): ?>
                                                        <i class="fas fa-check-circle text-success" title="مالی تایید شده"></i>
                                                    <?php elseif ($can_approve_financial && $order_item['status'] == 'pending'): ?>
                                                        <a href="?action=approve&id=<?php echo $order_item['id']; ?>&type=financial" 
                                                           class="text-warning" title="تایید مالی"
                                                           onclick="return confirm('آیا این سفارش را از نظر مالی تایید می‌کنید؟')">
                                                            <i class="fas fa-dollar-sign"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <i class="fas fa-circle text-muted" title="مالی تایید نشده"></i>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo date('Y/m/d H:i', strtotime($order_item['created_at'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <a href="view.php?id=<?php echo $order_item['id']; ?>" 
                                                       class="btn btn-outline-primary" title="مشاهده جزئیات">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    
                                                    <?php if ($order_item['status'] == 'approved' && in_array($user_role, ['warehouse_manager', 'system_admin'])): ?>
                                                        <div class="btn-group btn-group-sm">
                                                            <button type="button" class="btn btn-outline-info dropdown-toggle" 
                                                                    data-bs-toggle="dropdown" title="تغییر وضعیت">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <ul class="dropdown-menu">
                                                                <li><a class="dropdown-item" 
                                                                       href="?action=change_status&id=<?php echo $order_item['id']; ?>&status=preparing">
                                                                    <i class="fas fa-cog me-2"></i>در حال آماده‌سازی
                                                                </a></li>
                                                                <li><a class="dropdown-item" 
                                                                       href="?action=change_status&id=<?php echo $order_item['id']; ?>&status=ready">
                                                                    <i class="fas fa-box me-2"></i>آماده ارسال
                                                                </a></li>
                                                                <li><a class="dropdown-item" 
                                                                       href="?action=change_status&id=<?php echo $order_item['id']; ?>&status=shipped">
                                                                    <i class="fas fa-shipping-fast me-2"></i>ارسال شده
                                                                </a></li>
                                                                <li><a class="dropdown-item" 
                                                                       href="?action=change_status&id=<?php echo $order_item['id']; ?>&status=delivered">
                                                                    <i class="fas fa-check me-2"></i>تحویل شده
                                                                </a></li>
                                                            </ul>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($order_item['status'] == 'pending' && in_array($user_role, ['sales_manager', 'system_admin'])): ?>
                                                        <a href="?action=change_status&id=<?php echo $order_item['id']; ?>&status=cancelled" 
                                                           class="btn btn-outline-danger" title="لغو سفارش"
                                                           onclick="return confirm('آیا از لغو این سفارش اطمینان دارید؟')">
                                                            <i class="fas fa-times"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- صفحه‌بندی -->
                        <?php if ($total_pages > 1): ?>
                            <nav aria-label="صفحه‌بندی سفارش‌ها" class="mt-4">
                                <ul class="pagination justify-content-center">
                                    <?php if ($page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?php echo $page-1; ?><?php echo $status_filter ? '&status='.$status_filter : ''; ?>">قبلی</a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <?php
                                    $start = max(1, $page - 2);
                                    $end = min($total_pages, $page + 2);
                                    
                                    for ($i = $start; $i <= $end; $i++):
                                    ?>
                                        <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $i; ?><?php echo $status_filter ? '&status='.$status_filter : ''; ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $total_pages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?php echo $page+1; ?><?php echo $status_filter ? '&status='.$status_filter : ''; ?>">بعدی</a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">هیچ سفارشی یافت نشد</h5>
                            <?php if ($status_filter): ?>
                                <p class="text-muted">
                                    سفارشی با وضعیت "<?php echo Order::translateStatus($status_filter); ?>" وجود ندارد.
                                </p>
                                <a href="?" class="btn btn-outline-primary">نمایش همه سفارش‌ها</a>
                            <?php else: ?>
                                <p class="text-muted">هنوز سفارشی ثبت نشده است.</p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>