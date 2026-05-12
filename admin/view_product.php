<?php
require_once __DIR__ . '/../config/initAdmin.php';
// Admin only
// if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
//   $_SESSION['redirect_after_login'] = 'admin/products.php';
// }
// header('Location: ' . BASE_URL . 'admin/products.php');
// exit;

// Admin only
if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
  $_SESSION['redirect_after_login'] = 'admin/products.php';
  header('Location: ' . BASE_URL . 'auth/login.php'); // Fixed redirect
  exit;
}
// Normal behavior for authorized admins
// (Add the rest of your view_product.php logic here)