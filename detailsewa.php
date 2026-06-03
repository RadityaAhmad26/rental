<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
header('Location: detail_sewa.php?id=' . $id);
exit;
