<?php
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>溯源系统</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "PingFang SC", "Microsoft YaHei", sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; background: linear-gradient(135deg, #1E3A8A, #2563eb); margin: 0; }
        .container { background: white; padding: 48px; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); text-align: center; max-width: 500px; }
        .logo { width: 80px; height: 80px; background: linear-gradient(135deg, #1E3A8A, #2563eb); border-radius: 20px; margin: 0 auto 24px; display: flex; align-items: center; justify-content: center; color: white; font-size: 36px; font-weight: bold; }
        h1 { color: #1E3A8A; margin-bottom: 12px; font-size: 24px; }
        p { color: #666; margin-bottom: 32px; }
        .links { display: flex; gap: 16px; justify-content: center; }
        .btn { padding: 14px 32px; border-radius: 10px; text-decoration: none; font-size: 16px; font-weight: 500; transition: all 0.3s; }
        .btn-primary { background: linear-gradient(135deg, #1E3A8A, #2563eb); color: white; }
        .btn-outline { border: 2px solid #1E3A8A; color: #1E3A8A; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(30,58,138,0.3); }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">溯</div>
        <h1>产品溯源系统</h1>
        <p>请选择您要访问的模块</p>
        <div class="links">
            <a href="/admin/" class="btn btn-primary">管理后台</a>
            <a href="/scan/" class="btn btn-outline">扫码页面</a>
        </div>
    </div>
</body>
</html>
