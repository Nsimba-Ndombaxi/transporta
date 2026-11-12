<?php
try {
    $pdo = new PDO("mysql:host=localhost;dbname=transporta", "root", "");
} catch (PDOException $e) {
    error_log($e->getMessage());
    throw $e;
}
