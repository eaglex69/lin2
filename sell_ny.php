<?php
// Old GET purchase endpoint was unsafe and could bypass the shop's payment checks.
header('Location: shop_ny.php');
exit;
