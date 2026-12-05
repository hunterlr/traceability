<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('Asia/Shanghai');

define('ROOT_PATH', dirname(__DIR__, 2));

require_once ROOT_PATH . '/vendor/autoload.php';

require_once ROOT_PATH . '/app/Core/Database.php';
require_once ROOT_PATH . '/app/Core/Router.php';
require_once ROOT_PATH . '/app/Core/Response.php';
require_once ROOT_PATH . '/app/Core/Request.php';
require_once ROOT_PATH . '/app/Core/Auth.php';
require_once ROOT_PATH . '/app/Repository/autoload.php';
require_once ROOT_PATH . '/app/Service/ScanService.php';
require_once ROOT_PATH . '/app/Service/QrcodeService.php';
require_once ROOT_PATH . '/app/Service/OperationLog.php';
require_once ROOT_PATH . '/app/Controller/AuthController.php';
require_once ROOT_PATH . '/app/Controller/ProductController.php';
require_once ROOT_PATH . '/app/Controller/ScanController.php';
require_once ROOT_PATH . '/app/Controller/QrcodeController.php';
require_once ROOT_PATH . '/app/Controller/DashboardController.php';
require_once ROOT_PATH . '/app/Controller/SettingController.php';
require_once ROOT_PATH . '/app/Controller/UserController.php';

$router = new Router('/api');

$router->post('/auth/login', [AuthController::class, 'login']);
$router->post('/auth/logout', [AuthController::class, 'logout']);
$router->get('/auth/check', [AuthController::class, 'check']);
$router->post('/auth/change-password', [AuthController::class, 'changePassword']);
$router->get('/auth/me', [AuthController::class, 'check']);

$router->get('/scan/{code}', [ScanController::class, 'scan']);

$router->get('/dashboard', [DashboardController::class, 'index']);

$router->get('/products', [ProductController::class, 'index']);
$router->post('/products/create', [ProductController::class, 'create']);
$router->put('/products/{id}', [ProductController::class, 'update']);
$router->delete('/products/{id}', [ProductController::class, 'delete']);
$router->get('/products/{id}', [ProductController::class, 'show']);
$router->get('/products/categories', [ProductController::class, 'categories']);

$router->post('/qrcodes/generate', [QrcodeController::class, 'generate']);
$router->get('/qrcodes/list', [QrcodeController::class, 'list']);
$router->get('/qrcodes/codes/{batch_id}', [QrcodeController::class, 'codes']);
$router->get('/qrcodes/codes-detail/{batch_id}', [QrcodeController::class, 'codesDetail']);
$router->get('/qrcodes/scan-records/{batch_id}', [QrcodeController::class, 'scanRecords']);
$router->get('/qrcodes/download/{batch_id}', [QrcodeController::class, 'download']);
$router->get('/qrcodes/export/{batch_id}', [QrcodeController::class, 'export']);

$router->get('/settings/company', [SettingController::class, 'company']);
$router->put('/settings/company', [SettingController::class, 'updateCompany']);
$router->get('/settings/all', [SettingController::class, 'getAll']);
$router->get('/settings/qrcode', [SettingController::class, 'qrCode']);
$router->put('/settings/qrcode', [SettingController::class, 'updateQrCode']);

$router->get('/users', [UserController::class, 'index']);
$router->post('/users/create', [UserController::class, 'create']);
$router->put('/users/{id}', [UserController::class, 'update']);
$router->delete('/users/{id}', [UserController::class, 'delete']);
$router->get('/users/roles', [UserController::class, 'roles']);
$router->put('/users/permissions', [UserController::class, 'updateRolePermissions']);

$router->dispatch($_SERVER['REQUEST_URI'], $_SERVER['REQUEST_METHOD']);
