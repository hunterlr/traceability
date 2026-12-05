<?php
class SettingController {
    private $settingRepo;

    public function __construct() {
        Auth::require();
        $this->settingRepo = new SettingRepository();
    }

    public function company() {
        $info = $this->settingRepo->getCompanyInfo();
        Response::success($info);
    }

    public function updateCompany() {
        $data = Request::input();
        $this->settingRepo->updateCompanyInfo($data);
        Response::success(null, '更新成功');
    }

    public function getAll() {
        $db = Database::getInstance();
        $settings = $db->fetchAll("SELECT `key`, value FROM settings");
        $result = [];
        foreach ($settings as $row) {
            $result[$row['key']] = $row['value'];
        }
        Response::success($result);
    }

    public function qrCode() {
        $appConfig = require ROOT_PATH . '/config/app.php';
        $qrConfig = $appConfig['qr_code'] ?? [];
        Response::success([
            'app_url' => $appConfig['app_url'] ?? '',
            'foreground_color' => $qrConfig['foreground_color'] ?? '#000000',
            'background_color' => $qrConfig['background_color'] ?? '#FFFFFF',
            'size' => $qrConfig['size'] ?? 300,
            'quiet_zone' => $qrConfig['quiet_zone'] ?? 4,
        ]);
    }

    public function updateQrCode() {
        $data = Request::input();
        $configPath = ROOT_PATH . '/config/app.php';
        $config = require $configPath;

        if (isset($data['app_url'])) {
            $config['app_url'] = $data['app_url'];
        }
        if (isset($data['foreground_color'])) {
            $config['qr_code']['foreground_color'] = $data['foreground_color'];
        }
        if (isset($data['background_color'])) {
            $config['qr_code']['background_color'] = $data['background_color'];
        }
        if (isset($data['size'])) {
            $config['qr_code']['size'] = (int)$data['size'];
        }
        if (isset($data['quiet_zone'])) {
            $config['qr_code']['quiet_zone'] = (int)$data['quiet_zone'];
        }

        $content = '<?php' . "\nreturn [\n";
        $content .= "    'app_name' => " . var_export($config['app_name'], true) . ",\n";
        $content .= "    'app_url' => " . var_export($config['app_url'], true) . ",\n";
        $content .= "    'debug' => " . var_export($config['debug'], true) . ",\n";
        $content .= "    'timezone' => " . var_export($config['timezone'], true) . ",\n";
        $content .= "    'session_lifetime' => " . var_export($config['session_lifetime'], true) . ",\n";
        $content .= "    'code_secret_key' => " . var_export($config['code_secret_key'], true) . ",\n";
        $content .= "    'qr_code' => [\n";
        $content .= "        'foreground_color' => " . var_export($config['qr_code']['foreground_color'], true) . ",\n";
        $content .= "        'background_color' => " . var_export($config['qr_code']['background_color'], true) . ",\n";
        $content .= "        'size' => " . var_export($config['qr_code']['size'], true) . ",\n";
        $content .= "        'quiet_zone' => " . var_export($config['qr_code']['quiet_zone'], true) . ",\n";
        $content .= "        'error_correction' => " . var_export($config['qr_code']['error_correction'], true) . ",\n";
        $content .= "    ],\n";
        $content .= "];\n";

        file_put_contents($configPath, $content);
        Response::success(null, '保存成功');
    }
}
