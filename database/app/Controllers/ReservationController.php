<?php
require_once __DIR__ . '/../Models/RackCategory.php';

class ReservationController extends Controller {
    public function __construct() {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/');
        }
        $db = getDB();
        $this->checkAndExpireReservations($db);
    }

    private function checkAndExpireReservations($db) {
        $stmtCheckExpire = $db->query("SHOW COLUMNS FROM reservations LIKE 'expiration_date'");
        $hasExpiration = $stmtCheckExpire->fetch() !== false;
        
        if (!$hasExpiration) {
            return;
        }

        $stmt = $db->prepare("
            SELECT r.id, r.category_id 
            FROM reservations r 
            WHERE r.status IN ('reserved', 'pending') 
            AND r.expiration_date IS NOT NULL 
            AND r.expiration_date < NOW()
        ");
        $stmt->execute();
        $expiredReservations = $stmt->fetchAll();

        foreach ($expiredReservations as $res) {
            try {
                $db->beginTransaction();
                $stmtUpdateRes = $db->prepare('UPDATE reservations SET status = ? WHERE id = ?');
                $stmtUpdateRes->execute(['expired', $res['id']]);

                if ($res['price_tier_id']) {
                    $stmtUpdateStock = $db->prepare('UPDATE rack_tier_stocks SET stock_available = stock_available + 1, stock_reserved = stock_reserved - 1 WHERE id = ?');
                    $stmtUpdateStock->execute([$res['price_tier_id']]);
                } else if ($res['category_id']) {
                    // Fallback for old reservations
                    $stmtUpdateStock = $db->prepare('UPDATE rack_categories SET stock_available = stock_available + 1 WHERE id = ?');
                    $stmtUpdateStock->execute([$res['category_id']]);
                }

                $db->commit();
            } catch (Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
            }
        }
    }

    public function index() {
        $db = getDB();
        $this->checkAndExpireReservations($db);

        $reservations = $db->query("
            SELECT r.*, r.item_id, rc.name as item_name
            FROM reservations r 
            LEFT JOIN rack_categories rc ON r.category_id = rc.id 
            ORDER BY r.created_at DESC
        ")->fetchAll();
        
        $this->view('pos/reservations', ['reservations' => $reservations]);
    }

    public function add() {
        $db = getDB();
        try {
            $categoryId = $_POST['category_id'] ?? null;
            $customerName = trim($_POST['customer_name'] ?? '');
            $contactNumber = trim($_POST['contact_number'] ?? '');
            $duration = isset($_POST['duration']) ? (int)$_POST['duration'] : 1;
            $imagesJson = $_POST['images'] ?? null;
            $price = isset($_POST['price']) ? (float)$_POST['price'] : null;

            $contactNumber = preg_replace('/\D+/', '', $contactNumber);

            if ($duration <= 0) {
                throw new Exception('Reservation duration must be at least 1 day.');
            }

            if (!$categoryId) {
                throw new Exception('Category ID is required.');
            }
            if (empty($customerName)) {
                throw new Exception('Customer name is required.');
            }
            if (empty($contactNumber)) {
                throw new Exception('Contact number is required.');
            }
            if (!$price) {
                throw new Exception('Price selection is required.');
            }
            if (!$imagesJson) {
                throw new Exception('Item photos are required.');
            }

            $db->beginTransaction();

            $rackCategoryModel = new RackCategory();
            $category = $rackCategoryModel->findById($categoryId);
            if (!$category) {
                throw new Exception('Category not found');
            }

            // Find the specific tier
            $tier = null;
            foreach ($category['price_tiers'] as $t) {
                if ((float)$t['price'] === (float)$price) {
                    $tier = $t;
                    break;
                }
            }

            if (!$tier) {
                throw new Exception('Price tier ₱' . $price . ' not found for ' . $category['name']);
            }

            $quantity = isset($_POST['quantity']) ? (int) $_POST['quantity'] : 1;
            if ($quantity < 1) {
                throw new Exception('Reservation quantity must be at least 1.');
            }

            $imageUrls = [];
            $images = json_decode($imagesJson, true);
            if (is_array($images)) {
                $upload_dir = __DIR__ . '/../../../public/uploads/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

                foreach ($images as $idx => $imgData) {
                    $imgData = str_replace('data:image/png;base64,', '', $imgData);
                    $imgData = str_replace('data:image/jpeg;base64,', '', $imgData);
                    $imgData = str_replace('data:image/jpg;base64,', '', $imgData);
                    $imgData = str_replace(' ', '+', $imgData);
                    $imgData = base64_decode($imgData);
                    
                    $file_name = 'reservation_' . time() . '_' . uniqid() . '_' . $idx . '.png';
                    $target_file = $upload_dir . $file_name;
                    
                    if (file_put_contents($target_file, $imgData)) {
                        $imageUrls[] = '/thrift_pos/uploads/' . $file_name;
                    }
                }
            }

            if (count($imageUrls) < $quantity) {
                throw new Exception('Please provide a photo for each item (Total: ' . $quantity . ').');
            }
            $imageUrl = json_encode($imageUrls);

            if ($tier['stock_available'] < $quantity) {
                throw new Exception('Not enough stock available for ' . $category['name'] . ' (₱' . $price . '). Available: ' . $tier['stock_available'] . ', Requested: ' . $quantity);
            }

            // Decrement stock available and increment stock reserved for the specific tier
            $stmtUpdateStock = $db->prepare('UPDATE rack_tier_stocks SET stock_available = stock_available - ?, stock_reserved = stock_reserved + ? WHERE id = ?');
            $stmtUpdateStock->execute([$quantity, $quantity, $tier['id']]);

            $stmtEnum = $db->query("SHOW COLUMNS FROM reservations LIKE 'status'")->fetch();
            $statusValue = 'reserved';
            if ($stmtEnum && strpos($stmtEnum['Type'], "'reserved'") === false) {
                $statusValue = 'pending';
            }

            $expirationDate = date('Y-m-d H:i:s', strtotime('+' . $duration . ' days'));
            $totalPrice = $price * $quantity;

            $stmtRes = $db->prepare('INSERT INTO reservations (customer_name, contact_number, status, duration_days, expiration_date, image_url, category_id, price_tier_id, unit_price, total_price, quantity) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmtRes->execute([$customerName, $contactNumber, $statusValue, $duration, $expirationDate, $imageUrl, $categoryId, $tier['id'], $price, $totalPrice, $quantity]);

            $db->commit();

            $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) || strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;
            if ($isAjax) {
                $this->json(['success' => true, 'message' => 'Item successfully reserved!', 'redirect' => '/thrift_pos/reservations']);
            }

            $this->redirect('/reservations');
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) || strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;
            if ($isAjax) {
                $this->json(['success' => false, 'message' => $e->getMessage()]);
            }

            die('Reservation Error: ' . $e->getMessage());
        }
    }

    public function delete() {
        $db = getDB();
        $id = $_POST['id'] ?? null;

        if (!$id) {
            $this->redirect('/reservations');
        }

        try {
            $db->beginTransaction();

            $stmt = $db->prepare('SELECT category_id, price_tier_id, quantity, status FROM reservations WHERE id = ?');
            $stmt->execute([$id]);
            $res = $stmt->fetch();

            if ($res) {
                if (in_array($res['status'], ['reserved', 'pending'], true)) {
                    if ($res['price_tier_id']) {
                        $stmtUpdate = $db->prepare('UPDATE rack_tier_stocks SET stock_available = stock_available + ?, stock_reserved = stock_reserved - ? WHERE id = ?');
                        $stmtUpdate->execute([$res['quantity'], $res['quantity'], $res['price_tier_id']]);
                    } else if ($res['category_id']) {
                        $stmtUpdate = $db->prepare('UPDATE rack_categories SET stock_available = stock_available + ? WHERE id = ?');
                        $stmtUpdate->execute([$res['quantity'], $res['category_id']]);
                    }
                }

                $stmtDel = $db->prepare('DELETE FROM reservations WHERE id = ?');
                $stmtDel->execute([$id]);
            }

            $db->commit();
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
        }

        $this->redirect('/reservations');
    }

    public function complete() {
        $db = getDB();
        $id = $_POST['id'];

        try {
            $db->beginTransaction();

            $stmt = $db->prepare('SELECT r.* FROM reservations r WHERE r.id = ?');
            $stmt->execute([$id]);
            $res = $stmt->fetch();

            if (!$res || $res['status'] !== 'paid') {
                throw new Exception('Only paid reservations can be finalized.');
            }

            $stmtComplete = $db->prepare('UPDATE reservations SET status = ? WHERE id = ?');
            $stmtComplete->execute(['completed', $id]);

            $db->commit();
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
        }

        $this->redirect('/reservations');
    }

    public function pay() {
        $db = getDB();
        $id = $_POST['reservation_id'] ?? null;
        $payment_method = $_POST['payment_method'] ?? null;
        $user_id = $_SESSION['user_id'];

        try {
            if (!$id) {
                throw new Exception('Reservation ID is required.');
            }
            if (!in_array($payment_method, ['cash', 'gcash', 'paymaya', 'card', 'bdo', 'bpi', 'unionbank', 'maribank', 'other_bank'], true)) {
                throw new Exception('Invalid payment method.');
            }

            $db->beginTransaction();

            $stmt = $db->prepare(
                'SELECT r.*, rc.name as rack_name, rc.gender 
                 FROM reservations r 
                 LEFT JOIN rack_categories rc ON r.category_id = rc.id 
                 WHERE r.id = ? AND r.status IN (\'reserved\', \'pending\')'
            );
            $stmt->execute([$id]);
            $res = $stmt->fetch();

            if (!$res) {
                throw new Exception('Reservation not found or already processed.');
            }

            $unit_price = $res['unit_price'];
            $quantity = $res['quantity'];
            $total_amount = $res['total_price'];
            
            // Get all images for this reservation
            $reservationImages = json_decode($res['image_url'], true) ?: [$res['image_url']];

            // 1. Create Sale Record (Shared table)
            $stmtSale = $db->prepare('INSERT INTO sales (user_id, total_amount, payment_method, status, transaction_type, reservation_id) VALUES (?, ?, ?, ?, ?, ?)');
            $stmtSale->execute([$user_id, $total_amount, $payment_method, 'paid', 'reservation', $id]);
            $saleId = $db->lastInsertId();

            // 2. Create Sale Items (Shared table)
            // We create a dummy item record just like direct POS sales do
            $stmtCreateItem = $db->prepare("INSERT INTO items (name, category, gender, price, tag_color, image_url, status, batch_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtInsertSaleItem = $db->prepare('INSERT INTO sale_items (sale_id, item_id, price, discount, final_price) VALUES (?, ?, ?, ?, ?)');

            for ($i = 0; $i < $quantity; $i++) {
                $itemName = $res['rack_name'] . ' (₱' . $unit_price . ') - Res Sale #' . $saleId . ' Item ' . ($i + 1);
                
                $itemImageUrl = $reservationImages[$i] ?? ($reservationImages[0] ?? null);

                $stmtCreateItem->execute([
                    $itemName,
                    $res['rack_name'],
                    $res['gender'],
                    $unit_price,
                    'yellow',
                    $itemImageUrl, // Transfer the reservation image to the item record
                    'sold',
                    'Reservation Sale #' . $saleId
                ]);
                $itemId = $db->lastInsertId();
                
                $stmtInsertSaleItem->execute([$saleId, $itemId, $unit_price, 0, $unit_price]);
            }

            // 3. Update Reservation Status
            $stmtRes = $db->prepare('UPDATE reservations SET status = ? WHERE id = ?');
            $stmtRes->execute(['completed', $id]);

            // 4. Move stock from reserved to sold (if price_tier_id exists)
            if ($res['price_tier_id']) {
                $stmtUpdate = $db->prepare('UPDATE rack_tier_stocks SET stock_reserved = stock_reserved - ?, stock_sold = stock_sold + ? WHERE id = ?');
                $stmtUpdate->execute([$quantity, $quantity, $res['price_tier_id']]);
            }

            $db->commit();
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            die($e->getMessage());
        }

        $this->redirect('/reservations');
    }

    public function cancel() {
        $db = getDB();
        $id = $_POST['id'] ?? null;

        if (!$id) {
            $this->redirect('/reservations');
        }

        $stmt = $db->prepare('SELECT category_id, price_tier_id, quantity, status FROM reservations WHERE id = ?');
        $stmt->execute([$id]);
        $res = $stmt->fetch();

        if ($res && in_array($res['status'], ['reserved', 'pending'], true)) {
            $db->beginTransaction();
            $stmtCancel = $db->prepare('UPDATE reservations SET status = ? WHERE id = ?');
            $stmtCancel->execute(['cancelled', $id]);
            
            if ($res['price_tier_id']) {
                $stmtUpdate = $db->prepare('UPDATE rack_tier_stocks SET stock_available = stock_available + ?, stock_reserved = stock_reserved - ? WHERE id = ?');
                $stmtUpdate->execute([$res['quantity'], $res['quantity'], $res['price_tier_id']]);
            } else if ($res['category_id']) {
                $stmtUpdate = $db->prepare('UPDATE rack_categories SET stock_available = stock_available + ? WHERE id = ?');
                $stmtUpdate->execute([$res['quantity'], $res['category_id']]);
            }
            
            $db->commit();
        }

        $this->redirect('/reservations');
    }
}
