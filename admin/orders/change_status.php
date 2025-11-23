<?php
// admin/orders/change_status.php
require_once '../../config/config.php';

// بررسی دسترسی
check_permission('admin');

// بررسی متد درخواست
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !isset($_GET['id'])) {
    redirect('index.php');
}

$order = new Order($db);
$order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);
$new_status = isset($_POST['status']) ? $_POST['status'] : (isset($_GET['status']) ? $_GET['status'] : '');

$response = ['success' => false, 'message' => ''];

if (!$order_id) {
    $response['message'] = 'شناسه سفارش نامعتبر است.';
} elseif (empty($new_status)) {
    $response['message'] = 'وضعیت جدید مشخص نشده است.';
} else {
    // وضعیت‌های مجاز
    $valid_statuses = ['cancelled', 'preparing', 'ready', 'shipped', 'delivered'];
    
    if (!in_array($new_status, $valid_statuses)) {
        $response['message'] = 'وضعیت نامعتبر است.';
    } else {
        // بررسی وجود سفارش
        $order_data = $order->getById($order_id);
        if (!$order_data) {
            $response['message'] = 'سفارش یافت نشد.';
        } else {
            $user_role = get_user_role();
            $allowed = false;
            
            // بررسی مجوزها بر اساس وضعیت فعلی و جدید
            switch ($new_status) {
                case 'cancelled':
                    // فقط مدیر فروش و سیستم می‌توانند سفارش را لغو کنند
                    $allowed = in_array($user_role, ['sales_manager', 'system_admin']) && 
                               $order_data['status'] == 'pending';
                    break;
                    
                case 'preparing':
                case 'ready':
                case 'shipped':
                case 'delivered':
                    // فقط مدیر انبار و سیستم می‌توانند وضعیت‌های فیزیکی را تغییر دهند
                    $allowed = in_array($user_role, ['warehouse_manager', 'system_admin']);
                    
                    // بررسی ترتیب منطقی وضعیت‌ها
                    if ($allowed) {
                        $status_order = [
                            'approved' => 1,
                            'preparing' => 2,
                            'ready' => 3,
                            'shipped' => 4,
                            'delivered' => 5
                        ];
                        
                        $current_order = $status_order[$order_data['status']] ?? 0;
                        $new_order = $status_order[$new_status] ?? 0;
                        
                        // برای preparing باید سفارش approved باشد
                        if ($new_status == 'preparing' && $order_data['status'] != 'approved') {
                            $allowed = false;
                            $response['message'] = 'فقط سفارش‌های تایید شده قابل آماده‌سازی هستند.';
                        }
                        // برای سایر وضعیت‌ها باید همه مدیران تایید کرده باشند
                        elseif ($new_status != 'preparing' && 
                                (!$order_data['warehouse_approved'] || 
                                 !$order_data['sales_approved'] || 
                                 !$order_data['financial_approved'])) {
                            $allowed = false;
                            $response['message'] = 'سفارش باید توسط همه مدیران تایید شده باشد.';
                        }
                    }
                    break;
            }
            
            if (!$allowed && empty($response['message'])) {
                $response['message'] = 'شما مجاز به تغییر این وضعیت نیستید.';
            } elseif ($allowed) {
                if ($order->changeStatus($order_id, $new_status, $_SESSION['user_id'])) {
                    $response['success'] = true;
                    
                    $status_names = [
                        'cancelled' => 'لغو شده',
                        'preparing' => 'در حال آماده‌سازی',
                        'ready' => 'آماده ارسال',
                        'shipped' => 'ارسال شده',
                        'delivered' => 'تحویل شده'
                    ];
                    
                    $status_name = $status_names[$new_status] ?? $new_status;
                    $response['message'] = "وضعیت سفارش به '{$status_name}' تغییر کرد.";
                    
                    // اقدامات خاص برای هر وضعیت
                    switch ($new_status) {
                        case 'delivered':
                            // ثبت تاریخ تحویل و اقدامات مربوطه
                            $response['message'] .= ' سفارش با موفقیت تحویل داده شد.';
                            break;
                            
                        case 'cancelled':
                            // بازگردانی موجودی کیف پول اگر استفاده شده بود
                            if ($order_data['wallet_used'] > 0) {
                                try {
                                    $user = new User($db);
                                    $user->addToWallet(
                                        $order_data['user_id'], 
                                        $order_data['wallet_used'], 
                                        "بازگشت موجودی کیف پول از سفارش لغو شده #{$order_data['order_number']}"
                                    );
                                    $response['message'] .= ' موجودی کیف پول بازگردانده شد.';
                                } catch (Exception $e) {
                                    error_log("Error returning wallet balance: " . $e->getMessage());
                                }
                            }
                            break;
                    }
                } else {
                    $response['message'] = 'خطا در تغییر وضعیت سفارش.';
                }
            }
        }
    }
}

// بازگشت JSON برای AJAX یا هدایت برای درخواست معمولی
if (isset($_POST['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')) {
    header('Content-Type: application/json');
    echo json_encode($response);
} else {
    if ($response['success']) {
        $_SESSION['success_message'] = $response['message'];
    } else {
        $_SESSION['error_message'] = $response['message'];
    }
    
    // هدایت بازگشت
    $redirect_url = 'index.php';
    if (isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'view.php') !== false) {
        $redirect_url = "view.php?id={$order_id}";
    }
    
    redirect($redirect_url);
}
?>