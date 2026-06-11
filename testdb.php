<?php
require 'config.php';
try {
    $pdo = getPDO();
    echo "DB OK";
} catch (Exception $e) {
    echo "DB ERROR: " . $e->getMessage();
}
