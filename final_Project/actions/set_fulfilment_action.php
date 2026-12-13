<?php
// AI declaration: see controllers/OrderController.php (cart, checkout and payment).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

require_post_with_csrf('views/cart.php');

set_fulfilment_ctr((string) ($_POST['fulfilment'] ?? 'delivery'));
unset($_SESSION['shipping']);
redirect_back('views/cart.php');
