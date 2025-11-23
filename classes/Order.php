<?php
// classes/Order.php
class Order {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // ایجاد سفارش جدید
    public function create($data) {
        try {
            $this->conn->beginTransaction();

            // تولید شماره سفارش
            $order_number = $this->generateOrderNumber();
            
            // بررسی اولین سفارش
            $is_first_order = $this->isFirstOrder($data['user_id']);
            
            $query = "INSERT INTO orders (user_id, order_number, total_amount, discount_amount, 
                     wallet_used, final_amount, payment_method, check_days, accessories_value, 
                     applied_rule_id, selected_benefit, is_first_order, notes) 
                     VALUES (:user_id, :order_number, :total_amount, :discount_amount, 
                     :wallet_used, :final_amount, :payment_method, :check_days, :accessories_value, 
                     :applied_rule_id, :selected_benefit, :is_first_order, :notes)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $data['user_id']);
            $stmt->bindParam(':order_number', $order_number);
            $stmt->bindParam(':total_amount', $data['total_amount']);
            $stmt->bindParam(':discount_amount', $data['discount_amount'] ?? 0);
            $stmt->bindParam(':wallet_used', $data['wallet_used'] ?? 0);
            $stmt->bindParam(':final_amount', $data['final_amount']);
            $stmt->bindParam(':payment_method', $data['payment_method'] ?? 'cash');
            $stmt->bindParam(':check_days', $data['check_days'] ?? 0);
            $stmt->bindParam(':accessories_value', $data['accessories_value'] ?? 0);
            $stmt->bindParam(':applied_rule_id', $data['applied_rule_id']);
            $stmt->bindParam(':selected_benefit', $data['selected_benefit']);
            $stmt->bindParam(':is_first_order', $is_first_order);
            $stmt->bindParam(':notes', $data['notes']);
            
            $stmt->execute();
            $order_id = $this->conn->lastInsertId();
            
            // اضافه کردن آیتم‌های سفارش
            if (!empty($data['items'])) {
                $this->addOrderItems($order_id, $data['items']);
            }
            
            // اضافه کردن اکسسوری‌ها (اگر انتخاب شده)
            if (!empty($data['accessories'])) {
                $this->addOrderItems($order_id, $data['accessories'], true);
            }
            
            // استفاده از کیف پول
            if (!empty($data['wallet_used']) && $data['wallet_used'] > 0) {
                $wallet = new Wallet($this->conn);
                $wallet->debit($data['user_id'], $data['wallet_used'], 'استفاده در سفارش #' . $order_number, null, $order_id);
            }
            
            $this->conn->commit();
            return $order_id;
            
        } catch (PDOException $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    // دریافت سفارش‌های کاربر
    public function getUserOrders($user_id, $limit = 10, $offset = 0) {
        try {
            $query = "SELECT o.*, 
                        COUNT(oi.id) as items_count,
                        SUM(oi.quantity) as total_quantity
                     FROM orders o
                     LEFT JOIN order_items oi ON o.id = oi.order_id
                     WHERE o.user_id = :user_id
                     GROUP BY o.id
                     ORDER BY o.created_at DESC
                     LIMIT :offset, :limit";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    // دریافت همه سفارش‌ها برای مدیران
    public function getAllOrders($limit = 50, $offset = 0, $status = null) {
        try {
            $where_clause = "";
            $params = [];
            
            if ($status) {
                $where_clause = "WHERE o.status = :status";
                $params[':status'] = $status;
            }
            
            $query = "SELECT o.*, u.full_name, u.customer_type, u.mobile,
                        COUNT(oi.id) as items_count,
                        SUM(oi.quantity) as total_quantity
                     FROM orders o
                     INNER JOIN users u ON o.user_id = u.id
                     LEFT JOIN order_items oi ON o.id = oi.order_id
                     $where_clause
                     GROUP BY o.id
                     ORDER BY o.created_at DESC
                     LIMIT :offset, :limit";
            
            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    // دریافت جزئیات سفارش
    public function getById($order_id) {
        try {
            $query = "SELECT o.*, u.full_name, u.username, u.mobile, u.customer_type,
                        r.name as rule_name, r.benefit_description
                     FROM orders o
                     INNER JOIN users u ON o.user_id = u.id
                     LEFT JOIN order_rules r ON o.applied_rule_id = r.id
                     WHERE o.id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $order_id);
            $stmt->execute();
            
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($order) {
                $order['items'] = $this->getOrderItems($order_id);
            }
            
            return $order;
        } catch (PDOException $e) {
            return false;
        }
    }

    // دریافت آیتم‌های سفارش
    public function getOrderItems($order_id) {
        try {
            $query = "SELECT oi.*, p.main_image_url
                     FROM order_items oi
                     LEFT JOIN products p ON oi.product_id = p.id
                     WHERE oi.order_id = :order_id
                     ORDER BY oi.is_accessory ASC, oi.id ASC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':order_id', $order_id);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    // تایید سفارش توسط مدیران
    public function approve($order_id, $manager_type, $user_id) {
        try {
            $field_map = [
                'warehouse' => 'warehouse_approved',
                'sales' => 'sales_approved', 
                'financial' => 'financial_approved'
            ];
            
            $by_field_map = [
                'warehouse' => 'warehouse_approved_by',
                'sales' => 'sales_approved_by',
                'financial' => 'financial_approved_by'  
            ];
            
            $at_field_map = [
                'warehouse' => 'warehouse_approved_at',
                'sales' => 'sales_approved_at',
                'financial' => 'financial_approved_at'
            ];
            
            if (!isset($field_map[$manager_type])) {
                return false;
            }
            
            $field = $field_map[$manager_type];
            $by_field = $by_field_map[$manager_type];
            $at_field = $at_field_map[$manager_type];
            
            $query = "UPDATE orders SET $field = TRUE, $by_field = :user_id, $at_field = NOW() 
                     WHERE id = :order_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':order_id', $order_id);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            // بررسی تایید همه مدیران
            $this->checkFullApproval($order_id);
            
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    // تغییر وضعیت سفارش
    public function changeStatus($order_id, $status) {
        try {
            $valid_statuses = ['pending', 'approved', 'cancelled', 'preparing', 'ready', 'shipped', 'delivered'];
            
            if (!in_array($status, $valid_statuses)) {
                return false;
            }
            
            $query = "UPDATE orders SET status = :status WHERE id = :order_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':order_id', $order_id);
            $stmt->bindParam(':status', $status);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    // محاسبه سود مشتری
    public function calculateCustomerProfit($order_id) {
        try {
            $order = $this->getById($order_id);
            if (!$order) return 0;
            
            $profit = 0;
            
            foreach ($order['items'] as $item) {
                if (!$item['is_accessory']) {
                    // دریافت قیمت مصرف‌کننده
                    $query = "SELECT price_consumer FROM products WHERE id = :id";
                    $stmt = $this->conn->prepare($query);
                    $stmt->bindParam(':id', $item['product_id']);
                    $stmt->execute();
                    $product = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($product) {
                        $consumer_price = $product['price_consumer'] * $item['quantity'];
                        $customer_price = $item['total_price'];
                        $profit += ($consumer_price - $customer_price);
                    }
                }
            }
            
            // اضافه کردن ارزش اکسسوری‌ها
            $profit += $order['accessories_value'];
            
            // اضافه کردن مبلغ کیف پول
            $profit += $order['wallet_used'];
            
            return $profit;
        } catch (PDOException $e) {
            return 0;
        }
    }

    // بررسی تایید کامل و اعمال قوانین کیف پول
    private function checkFullApproval($order_id) {
        try {
            $query = "SELECT * FROM orders WHERE id = :order_id AND 
                     warehouse_approved = TRUE AND sales_approved = TRUE AND financial_approved = TRUE";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':order_id', $order_id);
            $stmt->execute();
            
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($order) {
                // تغییر وضعیت به تایید شده
                $this->changeStatus($order_id, 'approved');
                
                // اعمال قوانین کیف پول
                $walletRule = new WalletRule($this->conn);
                $walletRule->applyRules($order['user_id']);
            }
        } catch (PDOException $e) {
            // خطا در لاگ ثبت شود
        }
    }

    // اضافه کردن آیتم‌های سفارش
    private function addOrderItems($order_id, $items, $is_accessory = false) {
        try {
            $query = "INSERT INTO order_items (order_id, product_id, product_name, product_code, 
                     unit_price, quantity, total_price, is_accessory) 
                     VALUES (:order_id, :product_id, :product_name, :product_code, 
                     :unit_price, :quantity, :total_price, :is_accessory)";
            
            $stmt = $this->conn->prepare($query);
            
            foreach ($items as $item) {
                $stmt->bindParam(':order_id', $order_id);
                $stmt->bindParam(':product_id', $item['product_id']);
                $stmt->bindParam(':product_name', $item['product_name']);
                $stmt->bindParam(':product_code', $item['product_code']);
                $stmt->bindParam(':unit_price', $item['unit_price']);
                $stmt->bindParam(':quantity', $item['quantity']);
                $stmt->bindParam(':total_price', $item['total_price']);
                $stmt->bindParam(':is_accessory', $is_accessory);
                $stmt->execute();
            }
            
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    // تولید شماره سفارش
    private function generateOrderNumber() {
        try {
            $query = "UPDATE order_sequence SET last_order_number = last_order_number + 1";
            $this->conn->prepare($query)->execute();
            
            $query = "SELECT last_order_number FROM order_sequence LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $result['last_order_number'];
        } catch (PDOException $e) {
            return rand(1000, 9999);
        }
    }

    // بررسی اولین سفارش
    public function isFirstOrder($user_id) {
        try {
            $query = "SELECT COUNT(*) as count FROM orders WHERE user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $result['count'] == 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    // شمارش سفارش‌ها
    public function count($status = null) {
        try {
            $where_clause = "";
            $params = [];
            
            if ($status) {
                $where_clause = "WHERE status = :status";
                $params[':status'] = $status;
            }
            
            $query = "SELECT COUNT(*) as total FROM orders $where_clause";
            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'];
        } catch (PDOException $e) {
            return 0;
        }
    }

    // ترجمه وضعیت سفارش
    public static function translateStatus($status) {
        $statuses = [
            'pending' => 'در حال بررسی',
            'approved' => 'تایید شده',
            'cancelled' => 'لغو شده',
            'preparing' => 'در حال آماده‌سازی',
            'ready' => 'آماده ارسال',
            'shipped' => 'ارسال شده',
            'delivered' => 'تحویل داده شده'
        ];
        return $statuses[$status] ?? $status;
    }
}
?>