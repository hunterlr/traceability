<?php
$uri = $_SERVER['REQUEST_URI'];
if (preg_match('/^\/scan\/(.+)$/', $uri, $matches)) {
    $code = $matches[1];
    header('Location: /scan/index.html#' . $code);
    exit;
}
header('Location: /');
exit;
