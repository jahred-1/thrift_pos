<?php

class RackCategory extends Model {
    
    public function __construct() {
        parent::__construct();
    }

    public function getAll() {
        $stmt = $this->db->query("SELECT * FROM rack_categories ORDER BY gender, subcategory, name");
        $categories = $stmt->fetchAll();
        foreach ($categories as &$cat) {
            // Fetch tier stocks for this rack
            $stmtTiers = $this->db->prepare("SELECT * FROM rack_tier_stocks WHERE rack_id = ? ORDER BY price ASC");
            $stmtTiers->execute([$cat['id']]);
            $cat['price_tiers'] = $stmtTiers->fetchAll();
            
            // Calculate overall stock
            $totalAvailable = 0;
            $totalStock = 0;
            foreach ($cat['price_tiers'] as $tier) {
                $totalAvailable += $tier['stock_available'];
                $totalStock += $tier['stock_total'];
            }
            $cat['stock_available'] = $totalAvailable;
            $cat['stock_total'] = $totalStock;
        }
        return $categories;
    }

    public function getByGender($gender) {
        $stmt = $this->db->prepare("SELECT * FROM rack_categories WHERE gender = ? ORDER BY subcategory, name");
        $stmt->execute([$gender]);
        $categories = $stmt->fetchAll();
        foreach ($categories as &$cat) {
            // Fetch tier stocks for this rack
            $stmtTiers = $this->db->prepare("SELECT * FROM rack_tier_stocks WHERE rack_id = ? ORDER BY price ASC");
            $stmtTiers->execute([$cat['id']]);
            $cat['price_tiers'] = $stmtTiers->fetchAll();

            // Calculate overall stock
            $totalAvailable = 0;
            $totalStock = 0;
            foreach ($cat['price_tiers'] as $tier) {
                $totalAvailable += $tier['stock_available'];
                $totalStock += $tier['stock_total'];
            }
            $cat['stock_available'] = $totalAvailable;
            $cat['stock_total'] = $totalStock;
        }
        return $categories;
    }

    public function findById($id) {
        $stmt = $this->db->prepare("SELECT * FROM rack_categories WHERE id = ?");
        $stmt->execute([$id]);
        $category = $stmt->fetch();
        if ($category) {
            // Fetch tier stocks
            $stmtTiers = $this->db->prepare("SELECT * FROM rack_tier_stocks WHERE rack_id = ? ORDER BY price ASC");
            $stmtTiers->execute([$id]);
            $category['price_tiers'] = $stmtTiers->fetchAll();

            // Calculate overall stock
            $totalAvailable = 0;
            $totalStock = 0;
            foreach ($category['price_tiers'] as $tier) {
                $totalAvailable += $tier['stock_available'];
                $totalStock += $tier['stock_total'];
            }
            $category['stock_available'] = $totalAvailable;
            $category['stock_total'] = $totalStock;
        }
        return $category;
    }

    public function findTier($rackId, $price) {
        $stmt = $this->db->prepare("SELECT * FROM rack_tier_stocks WHERE rack_id = ? AND price = ?");
        $stmt->execute([$rackId, $price]);
        return $stmt->fetch();
    }

    public function findTierById($tierId) {
        $stmt = $this->db->prepare("SELECT * FROM rack_tier_stocks WHERE id = ?");
        $stmt->execute([$tierId]);
        return $stmt->fetch();
    }

    public function findByName($name) {
        $stmt = $this->db->prepare("SELECT * FROM rack_categories WHERE name = ?");
        $stmt->execute([$name]);
        $category = $stmt->fetch();
        if ($category) {
            // Fetch tier stocks
            $stmtTiers = $this->db->prepare("SELECT * FROM rack_tier_stocks WHERE rack_id = ? ORDER BY price ASC");
            $stmtTiers->execute([$category['id']]);
            $category['price_tiers'] = $stmtTiers->fetchAll();

            // Calculate overall stock
            $totalAvailable = 0;
            $totalStock = 0;
            foreach ($category['price_tiers'] as $tier) {
                $totalAvailable += $tier['stock_available'];
                $totalStock += $tier['stock_total'];
            }
            $category['stock_available'] = $totalAvailable;
            $category['stock_total'] = $totalStock;
        }
        return $category;
    }
}
