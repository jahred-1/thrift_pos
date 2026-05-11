<?php
require_once __DIR__ . '/../Models/Item.php';

class InventoryController extends Controller {
    public function __construct() {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            $this->redirect('/');
        }
    }

    public function index() {
        require_once __DIR__ . '/../Models/RackCategory.php';
        $rackCategoryModel = new RackCategory();
        $rackCategories = $rackCategoryModel->getAll();
        
        // Transform rack categories into inventory items
        $inventoryItems = [];
        foreach ($rackCategories as $rack) {
            foreach ($rack['price_tiers'] as $tier) {
                $inventoryItems[] = [
                    'id' => $tier['id'], // Use tier ID
                    'name' => $rack['name'] . ' Rack',
                    'category' => $rack['subcategory'],
                    'gender' => $rack['gender'],
                    'price' => $tier['price'],
                    'stock' => $tier['stock_available'],
                    'stock_total' => $tier['stock_total'],
                    'stock_reserved' => $tier['stock_reserved'],
                    'stock_sold' => $tier['stock_sold'],
                    'rack_id' => $rack['id'],
                    'is_rack' => true
                ];
            }
        }
        
        $itemModel = new Item();
        $categories = $itemModel->getCategories();
        
        $this->view('admin/inventory', [
            'items' => $inventoryItems, 
            'categories' => $categories
        ]);
    }

    public function update() {
        $db = getDB();
        
        if (isset($_POST['is_rack']) && $_POST['is_rack'] == '1') {
            $tierId = $_POST['id'];
            $stock = $_POST['stock'];
            $price = $_POST['price'];

            $stmt = $db->prepare("UPDATE rack_tier_stocks SET stock_available = ?, price = ? WHERE id = ?");
            $stmt->execute([$stock, $price, $tierId]);
        }
        
        $this->redirect('/inventory');
    }

    public function delete() {
        $db = getDB();
        
        if (isset($_POST['ids']) && is_array($_POST['ids'])) {
            $placeholders = str_repeat('?,', count($_POST['ids']) - 1) . '?';
            
            // First delete from sale_items
            $stmtDeleteSaleItems = $db->prepare("DELETE FROM sale_items WHERE item_id IN ($placeholders)");
            $stmtDeleteSaleItems->execute($_POST['ids']);
            
            // Then delete from items
            $stmt = $db->prepare("DELETE FROM items WHERE id IN ($placeholders)");
            $stmt->execute($_POST['ids']);
        } else if (isset($_POST['id'])) {
            $itemId = $_POST['id'];
            
            // First delete from sale_items
            $stmtDeleteSaleItems = $db->prepare("DELETE FROM sale_items WHERE item_id = ?");
            $stmtDeleteSaleItems->execute([$itemId]);
            
            // Then delete from items
            $stmt = $db->prepare("DELETE FROM items WHERE id = ?");
            $stmt->execute([$itemId]);
        }
        
        $this->redirect('/inventory');
    }

    public function addBulk() {
        $db = getDB();
        $batchName = 'Bulk Upload ' . date('Y-m-d H:i:s');
        
        $itemModel = new Item();
        require_once __DIR__ . '/../Models/RackCategory.php';
        $rackCategoryModel = new RackCategory();

        $products = [];
        
        // Handle new bulk upload form with multiple products
        if (isset($_POST['bulk_products'])) {
            $products = json_decode($_POST['bulk_products'], true);
        }

        if (empty($products)) {
            // Fallback to old single category bulk upload
            $category = $_POST['category'] ?? '';
            $gender = $_POST['gender'] ?? 'unisex';
            $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 10;
            $tag_color = $_POST['tag_color'] ?? 'yellow';
            $price = isset($_POST['price']) ? (float)$_POST['price'] : null;

            if ($quantity <= 0 || $quantity > 1000) {
                $this->redirect('/inventory');
                return;
            }

            $cat = $rackCategoryModel->findByName($category);
            
            if (!$price && $cat) {
                $price = $cat['price'];
            }
            
            for ($i = 0; $i < $quantity; $i++) {
                $name = $this->generateItemName($category, $gender, $batchName, $i);
                $stmt = $db->prepare("INSERT INTO items (name, category, gender, price, tag_color, status, batch_name) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $name,
                    $category,
                    $gender,
                    $price,
                    $tag_color,
                    'available',
                    $batchName
                ]);
            }
            
            if ($cat) {
                $stmtUpdateStock = $db->prepare('UPDATE rack_categories SET stock_total = stock_total + ?, stock_available = stock_available + ? WHERE id = ?');
                $stmtUpdateStock->execute([$quantity, $quantity, $cat['id']]);
            }
        } else {
            // Handle new row-based bulk upload
            foreach ($products as $product) {
                $name = trim($product['name'] ?? '');
                $category = trim($product['category'] ?? '');
                $gender = trim($product['gender'] ?? 'unisex');
                $price = isset($product['price']) ? (float)$product['price'] : 0;
                $stock = isset($product['stock']) ? (int)$product['stock'] : 1;
                
                if (empty($name) || empty($category) || $price <= 0 || $stock <= 0) {
                    continue;
                }

                $cat = $rackCategoryModel->findByName($category);
                
                for ($i = 0; $i < $stock; $i++) {
                    $itemName = $name . ($stock > 1 ? ' ' . ($i + 1) : '');
                    $stmt = $db->prepare("INSERT INTO items (name, category, gender, price, tag_color, status, batch_name) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $itemName,
                        $category,
                        $gender,
                        $price,
                        'yellow',
                        'available',
                        $batchName
                    ]);
                }

                if ($cat) {
                    $stmtUpdateStock = $db->prepare('UPDATE rack_categories SET stock_total = stock_total + ?, stock_available = stock_available + ? WHERE id = ?');
                    $stmtUpdateStock->execute([$stock, $stock, $cat['id']]);
                }
            }
        }
        
        $this->redirect('/inventory');
    }

    private function generateItemName($category, $gender, $batch_name = '', $index = 0) {
        $itemModel = new Item();
        $names = $itemModel->getGeneratedNamesForGender($gender);
        
        if (isset($names[$category])) {
            $categoryNames = $names[$category];
            $name = $categoryNames[array_rand($categoryNames)];
        } else {
            $name = ucfirst($category) . ' Item';
        }
        
        if ($batch_name) {
            $name .= ' (' . $batch_name . ')';
        }
        
        // Ensure uniqueness
        $db = getDB();
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM items WHERE name = ?");
        $stmt->execute([$name]);
        $count = $stmt->fetch()['count'];
        
        if ($count > 0) {
            $name .= ' ' . ($count + 1);
        }
        
        return $name;
    }
}
