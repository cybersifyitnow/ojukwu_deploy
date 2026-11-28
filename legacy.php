<?php
// The family website now lives at index.php. Kept only so older links still work.
header('Location: index.php' . (isset($_GET['p']) ? '?p=' . rawurlencode((string)$_GET['p']) : ''), true, 301);
