<?php
require_once __DIR__ . '/database/app/Core/Model.php';
require_once __DIR__ . '/database/app/Models/RackCategory.php';

try {
    $model = new RackCategory();
    $categories = $model->getAll();
    echo "Found " . count($categories) . " rack categories.\n";
    if (count($categories) > 0) {
        echo "First category: " . $categories[0]['name'] . " (" . $categories[0]['subcategory'] . ")\n";
    }
    echo "Success!\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
