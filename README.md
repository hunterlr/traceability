# Traceability · 产品溯源系统

**English** | [中文](#中文)

> Batch-generate tamper-evident QR codes for physical products, then let a customer scan one and
> see the product, the batch and whether that code was scanned before.
> PHP 8 + MySQL, no framework — a small hand-rolled MVC with a Vue 3 admin SPA.

<p align="center">
  <img src="screenshots/02-dashboard.png" width="49%">
  <img src="screenshots/04-qrcodes.png" width="49%">
</p>
<p align="center">
  <img src="screenshots/01-login.png" width="32%">
  <img src="screenshots/03-products.png" width="32%">
  <img src="screenshots/05-scan.png" width="24%">
</p>

## Why it exists

A small producer — tea, oil, honey — has no way to prove that the jar in a customer's hand came
from them and not from a repacker. Sticking on a QR code is easy; making a *counterfeit-resistant*
code is not. If codes are sequential (`000001`, `000002`) anyone can print the next thousand. If
they are random but unchecked, a typo returns "product not found" and the customer assumes the
product is fake.

This system generates codes in batches, where every code carries a checksum derived from a
server-side secret. A mistyped or invented code fails the checksum before it ever reaches the
database, and the customer sees "invalid code" rather than "not found".

## What it does

| Area | Behaviour |
|---|---|
| Products | Create products with spec, category and description; the code batch hangs off a product |
| Batch generation | Pick a product, a batch number and a quantity; the server generates unique codes and renders a QR PNG for each |
| Code format | `TR` + `YYMMDD` + 6 random characters + 4 checksum characters, e.g. `TR261205-AZHJSX-22d5` |
| Integrity | The checksum is an HMAC-style digest over the prefix with a server secret; `validateCode()` rejects anything that does not match |
| Duplicates | Codes are generated against an in-memory set and a unique index, so a batch cannot contain a collision |
| Output | Download the batch as ZIP of PNGs, or export the code list as CSV |
| Consumer scan | First scan is flagged as authentic; repeat scans show how many times the code has been seen |
| Records | Every scan is stored with code, product and timestamp; the dashboard charts them |
| Access control | Roles with granular permissions (`products:create`, `qrcodes:export`, …), plus an operation log |

## Screenshots

Dashboard, batch list and the consumer result page are above. The batch list is where the work
happens: **批量生成二维码 / 下载ZIP / 导出CSV**, one row per batch.

## Structure

```
public/            document root
  admin/           Vue 3 + Element Plus SPA (login, dashboard, products, batches, users, settings)
  scan/            consumer page: reads the code from the URL fragment, calls the scan API
  api/index.php    route table — /api/auth, /api/products, /api/qrcodes, /api/scan, /api/settings
app/
  Core/            Router, Database (PDO), Request, Response, Auth (session based)
  Controller/      thin controllers, one per resource
  Service/         QrcodeService (generation, checksum, PNG), ScanService, OperationLog
  Repository/      one repository per table, no ORM
database/init.sql  schema + default admin + role permissions
config/            app + database config, both read from environment variables
```

QR rendering uses `endroid/qr-code`; everything else is hand-written. There is no framework
because the whole application is nine tables and a handful of endpoints — a framework would have
been more code than the app.

## Running it

```bash
composer install                          # endroid/qr-code is the only dependency
mysql -u root -p < database/init.sql      # creates database `traceability`

export DB_HOST=127.0.0.1 DB_PORT=3306 DB_NAME=traceability DB_USER=root
export DB_PASSWORD=... CODE_SECRET_KEY=...   # any long random string
php -S 127.0.0.1:8080 -t public
```

Open `http://127.0.0.1:8080/admin/`. The seed creates `admin` with the password `password` —
**change it immediately** (`/api/auth/change-password`), and set `CODE_SECRET_KEY` before the
first batch, because codes generated under one secret do not validate under another.

Consumer page: `http://127.0.0.1:8080/scan/index.html#<code>`.

## Notes

- **The secret matters.** `CODE_SECRET_KEY` is what makes a code unforgeable; rotating it
  invalidates every code already printed.
- **Codes are printed once.** The QR PNG is rendered at generation time and stored per batch, so
  re-downloading a batch is cheap and does not regenerate codes.
- **First scan is the signal.** `scan_count = 1` means this code has been seen exactly once; a
  jump to 5 on a sealed jar is the counterfeit signal the whole system exists to produce.

---

## 中文

给小型生产者做的防伪溯源：批量生成带校验位的二维码，消费者扫码看产品、批次和这个码被扫过几次。
PHP 8 + MySQL，不用框架——自己写的小 MVC 加一套 Vue 3 后台。

**为什么做这个**：茶、油、蜂蜜这类小厂没法证明客人手里那瓶是自己出的。贴个二维码容易，做得
**仿不了**不容易。顺序码（000001、000002）谁都能往后印一千个；纯随机但没校验，输错一位就显示
"查不到"，客人会以为买到假货。

这个系统的码里带校验位，由服务端密钥算出。打错或编造的码在进数据库之前就被拒掉，客人看到的是
"码无效"，而不是"找不到"。

**功能**：

| 模块 | 行为 |
|---|---|
| 产品 | 名称、规格、分类、描述；批次挂在产品下 |
| 批次生成 | 选产品、填批次号、填数量，服务端生成唯一码并渲染每张二维码 PNG |
| 码格式 | `TR` + `YYMMDD` + 6 位随机 + 4 位校验，例如 `TR261205-AZHJSX-22d5` |
| 完整性 | 校验位是对前缀做的摘要，`validateCode()` 不匹配就拒绝 |
| 输出 | 整批打包 ZIP 下载，或导出 CSV 码表 |
| 消费者扫码 | 首次扫码标记为正品，重复扫码显示被扫次数 |
| 记录 | 每次扫码入库，后台出趋势 |
| 权限 | 角色 + 细粒度权限（`products:create`、`qrcodes:export` 等），带操作日志 |

**跑起来**：`composer install` → 导入 `database/init.sql` → 设环境变量 → `php -S 127.0.0.1:8080 -t public`。
默认账号 `admin` / `password`，**装好第一件事就是改掉**；`CODE_SECRET_KEY` 必须在第一批码之前
设定，换了密钥，之前印出去的码全部失效。

截图是真的：本地起了一个独立 MySQL（3307）造了 3 个产品、3 个批次、100 个码，模拟了 12 次扫码，
再用无头浏览器逐个页面截的。
