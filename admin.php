<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';

start_cafe_session();
send_security_headers();

if (!isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$config = cafe_config();
$notice = '';
$noticeType = 'success';
$productFormValues = [];
$editingProductId = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_csrf();
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'login') {
            if ($config['admin_password_hash'] === '') {
                throw new RuntimeException('برای فعال‌کردن پنل، ADMIN_PASSWORD_HASH را در فایل .env تنظیم کنید.');
            }
            if ((int)($_SESSION['admin_blocked_until'] ?? 0) > time()) {
                throw new RuntimeException('تلاش‌های ورود بیش از حد بوده است. چند دقیقه‌ی دیگر دوباره امتحان کنید.');
            }
            $password = (string)($_POST['password'] ?? '');
            if (!password_verify($password, $config['admin_password_hash'])) {
                $attempts = (int)($_SESSION['admin_login_attempts'] ?? 0) + 1;
                $_SESSION['admin_login_attempts'] = $attempts;
                if ($attempts >= 5) {
                    $_SESSION['admin_login_attempts'] = 0;
                    $_SESSION['admin_blocked_until'] = time() + 300;
                }
                throw new RuntimeException('رمز عبور واردشده صحیح نیست.');
            }

            session_regenerate_id(true);
            $_SESSION['admin_authenticated'] = true;
            $_SESSION['admin_last_activity'] = time();
            $_SESSION['admin_login_attempts'] = 0;
            unset($_SESSION['admin_blocked_until']);
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            header('Location: admin.php', true, 303);
            exit;
        }

        if (!is_admin_authenticated()) {
            throw new RuntimeException('برای انجام این کار ابتدا وارد پنل مدیریت شوید.');
        }

        if ($action === 'logout') {
            unset($_SESSION['admin_authenticated'], $_SESSION['admin_last_activity']);
            session_regenerate_id(true);
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            header('Location: admin.php', true, 303);
            exit;
        }

        if ($action === 'update_status') {
            $orderId = trim((string)($_POST['order_id'] ?? ''));
            $nextStatus = (string)($_POST['next_status'] ?? '');
            update_order_status($orderId, $nextStatus);
            header('Location: admin.php?updated=1', true, 303);
            exit;
        }

        if ($action === 'add_product') {
            add_menu_product($_POST);
            header('Location: admin.php?product_added=1', true, 303);
            exit;
        }

        if ($action === 'update_product') {
            update_menu_product($_POST);
            header('Location: admin.php?product_updated=1', true, 303);
            exit;
        }

        if ($action === 'toggle_product_availability' || $action === 'toggle_product_visibility') {
            $productId = trim((string)($_POST['product_id'] ?? ''));
            $enabled = filter_var($_POST['enabled'] ?? null, FILTER_VALIDATE_INT);
            if (!in_array($enabled, [0, 1], true)) {
                throw new RuntimeException('وضعیت جدید محصول معتبر نیست.');
            }
            if ($action === 'toggle_product_availability') {
                update_menu_product_availability($productId, $enabled === 1);
            } else {
                update_menu_product_visibility($productId, $enabled === 1);
            }
            header('Location: admin.php?product_updated=1', true, 303);
            exit;
        }

        throw new RuntimeException('درخواست معتبر نیست.');
    } catch (Throwable $exception) {
        $notice = $exception->getMessage();
        $noticeType = 'error';
        if (($_POST['action'] ?? '') === 'add_product') {
            foreach (['name', 'description', 'price', 'category', 'badge', 'photo'] as $key) {
                if (isset($_POST[$key]) && is_string($_POST[$key])) {
                    $productFormValues[$key] = $_POST[$key];
                }
            }
        } elseif (($_POST['action'] ?? '') === 'update_product') {
            $editingProductId = is_string($_POST['id'] ?? null) ? $_POST['id'] : '';
            foreach (['name', 'description', 'price', 'category', 'badge', 'photo', 'active', 'available'] as $key) {
                if (isset($_POST[$key]) && is_string($_POST[$key])) {
                    $productFormValues[$key] = $_POST[$key];
                }
            }
        }
    }
}

$isAdmin = is_admin_authenticated();
if (isset($_GET['updated'])) {
    $notice = 'وضعیت سفارش به‌روزرسانی شد.';
}
if (isset($_GET['product_added'])) {
    $notice = 'محصول جدید به منو اضافه شد.';
}
if (isset($_GET['product_updated'])) {
    $notice = 'تغییرات محصول ذخیره شد.';
}

$allowedFilters = ['', 'pending', 'paid', 'preparing', 'ready', 'completed', 'cancelled', 'payment_failed'];
$filter = (string)($_GET['status'] ?? '');
if (!in_array($filter, $allowedFilters, true)) {
    $filter = '';
}
$search = normalize_persian_digits(trim(substr((string)($_GET['q'] ?? ''), 0, 100)));
$adminRefreshQuery = http_build_query(array_filter(['status' => $filter, 'q' => $search], static fn (string $value): bool => $value !== ''));
$orders = [];
$products = [];
$metrics = ['order_count' => 0, 'pending_count' => 0, 'paid_count' => 0, 'paid_total' => 0];
$databaseError = '';
if ($isAdmin) {
    try {
        $orders = list_orders($filter, $search);
        $metrics = order_metrics();
        $products = list_menu_products();
    } catch (Throwable $exception) {
        $databaseError = $exception->getMessage();
    }
}

$statusLabels = [
    'pending' => 'در انتظار پرداخت',
    'payment_failed' => 'پرداخت ناموفق',
    'cancelled' => 'لغوشده',
    'paid' => 'پرداخت‌شده',
    'preparing' => 'در حال آماده‌سازی',
    'ready' => 'آماده‌ی تحویل',
    'completed' => 'تحویل‌شده',
];
$nextStatus = ['paid' => 'preparing', 'preparing' => 'ready', 'ready' => 'completed'];
$nextStatusLabels = ['preparing' => 'شروع آماده‌سازی', 'ready' => 'ثبت آماده‌شدن', 'completed' => 'ثبت تحویل'];
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#183c32">
    <title>مدیریت سفارش‌ها | کافه نارنج</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="admin-body">
<header class="site-header admin-header">
    <a class="brand" href="index.php"><span class="brand-mark">ن</span><span><strong>نارنج</strong><small>مدیریت کافه</small></span></a>
    <a class="back-link" href="index.php">← بازگشت به سایت</a>
    <?php if ($isAdmin): ?>
        <form method="post" action="admin.php">
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
            <input type="hidden" name="action" value="logout">
            <button class="button button-outline" type="submit">خروج از پنل</button>
        </form>
    <?php endif; ?>
</header>

<?php if ($notice !== ''): ?>
    <div class="notice <?= e($noticeType) ?>" role="status"><?= e($notice) ?></div>
<?php endif; ?>

<?php if (!$isAdmin): ?>
    <main class="admin-login-wrap">
        <form class="admin-login panel" method="post" action="admin.php">
            <span class="eyebrow">بخش مدیریت</span>
            <h1>خوش برگشتی.</h1>
            <p>برای مشاهده و پیگیری سفارش‌ها وارد شو.</p>
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
            <input type="hidden" name="action" value="login">
            <label for="password">رمز عبور مدیریت</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <button class="button button-primary full-width" type="submit">ورود به پنل</button>
            <?php if ($config['admin_password_hash'] === ''): ?>
                <small class="form-help">ورود غیرفعال است؛ ابتدا ADMIN_PASSWORD_HASH را در فایل .env تنظیم کنید.</small>
            <?php endif; ?>
        </form>
    </main>
<?php else: ?>
    <main class="admin-page">
        <div class="admin-title-row">
            <div><span class="eyebrow">پنل مدیریت</span><h1>سفارش‌های کافه</h1><p>سفارش‌های پرداخت‌شده را از آماده‌سازی تا تحویل پیگیری کن.</p></div>
            <a class="admin-refresh" href="admin.php<?= $adminRefreshQuery !== '' ? '?' . e($adminRefreshQuery) : '' ?>">به‌روزرسانی صفحه ↻</a>
        </div>

        <?php if ($databaseError !== ''): ?>
            <div class="notice error"><?= e($databaseError) ?></div>
        <?php else: ?>
            <section class="admin-metrics" aria-label="خلاصه فروش">
                <article class="metric-card panel"><span>کل سفارش‌ها</span><strong><?= number_format($metrics['order_count']) ?></strong></article>
                <article class="metric-card panel"><span>در انتظار پرداخت</span><strong><?= number_format($metrics['pending_count']) ?></strong></article>
                <article class="metric-card panel"><span>پرداخت‌های تأییدشده</span><strong><?= number_format($metrics['paid_count']) ?></strong></article>
                <article class="metric-card panel"><span>جمع پرداخت موفق</span><strong><?= money($metrics['paid_total']) ?><small> تومان</small></strong></article>
            </section>

            <section class="admin-catalog">
                <div class="admin-catalog-heading"><h2>مدیریت منو</h2><p><?= number_format(count($products)) ?> محصول در منو · افزودن محصول جدید از همین بخش</p></div>
                <div class="admin-catalog-grid">
                    <form class="add-product-form panel" method="post" action="admin.php" enctype="multipart/form-data">
                        <h3>افزودن محصول</h3>
                        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                        <input type="hidden" name="action" value="add_product">
                        <label for="product-name">نام محصول</label>
                        <input id="product-name" name="name" type="text" required minlength="2" maxlength="80" value="<?= e($productFormValues['name'] ?? '') ?>" placeholder="مثلاً لاته کارامل">
                        <label for="product-description">توضیحات کوتاه</label>
                        <textarea id="product-description" name="description" rows="2" required minlength="3" maxlength="240" placeholder="مواد یا ویژگی اصلی محصول"><?= e($productFormValues['description'] ?? '') ?></textarea>
                        <label for="product-price">قیمت (تومان)</label>
                        <input id="product-price" name="price" type="text" inputmode="numeric" pattern="[0-9۰-۹٠-٩٬, ]{1,15}" maxlength="15" required value="<?= e($productFormValues['price'] ?? '') ?>" placeholder="مثلاً ۱۵۰۰۰۰">
                        <label for="product-category">دسته‌بندی</label>
                        <select id="product-category" name="category" required>
                            <?php foreach (cafe_categories() as $categoryId => $categoryName): ?>
                                <option value="<?= e($categoryId) ?>" <?= ($productFormValues['category'] ?? 'coffee') === $categoryId ? 'selected' : '' ?>><?= e($categoryName) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label for="product-badge">برچسب (اختیاری)</label>
                        <input id="product-badge" name="badge" type="text" maxlength="24" value="<?= e($productFormValues['badge'] ?? '') ?>" placeholder="مثلاً جدید">
                        <label for="product-photo">لینک تصویر HTTPS (اختیاری)</label>
                        <input id="product-photo" name="photo" type="url" value="<?= e($productFormValues['photo'] ?? '') ?>" placeholder="https://example.com/product.jpg">
                        <label for="product-photo-file">یا بارگذاری تصویر (حداکثر ۵ مگابایت؛ بر لینک تصویر اولویت دارد)</label>
                        <input id="product-photo-file" name="photo_file" type="file" accept="image/jpeg,image/png,image/webp">
                        <button class="button button-primary full-width" type="submit">افزودن به منو <span>+</span></button>
                    </form>

                    <div class="admin-product-list panel">
                        <h3>محصولات فعلی</h3>
                        <?php foreach ($products as $product): ?>
                            <?php $editValues = $editingProductId === $product['id'] ? $productFormValues : []; ?>
                            <div class="admin-product-row <?= !$product['active'] ? 'product-hidden' : '' ?>">
                                <span class="admin-product-thumb"><?php if ($product['photo'] !== ''): ?><img src="<?= e($product['photo']) ?>" alt="" loading="lazy"><?php else: ?><?= e($product['emoji']) ?><?php endif; ?></span>
                                <span><strong class="admin-product-name"><?= e($product['name']) ?></strong><small class="admin-product-meta"><?= e(cafe_categories()[$product['category']] ?? $product['category']) ?><?= $product['badge'] !== '' ? ' · ' . e($product['badge']) : '' ?> · <?= !$product['active'] ? 'پنهان از منو' : ($product['available'] ? 'موجود' : 'ناموجود') ?></small></span>
                                <strong class="admin-product-price"><?= money($product['price']) ?> تومان</strong>
                                <div class="admin-product-details">
                                    <details <?= $editingProductId === $product['id'] ? 'open' : '' ?>>
                                        <summary>ویرایش مشخصات</summary>
                                        <form class="edit-product-form" method="post" action="admin.php" enctype="multipart/form-data">
                                            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                                            <input type="hidden" name="action" value="update_product">
                                            <input type="hidden" name="id" value="<?= e($product['id']) ?>">
                                            <label for="name-<?= e($product['id']) ?>">نام محصول</label>
                                            <input id="name-<?= e($product['id']) ?>" name="name" type="text" required minlength="2" maxlength="80" value="<?= e($editValues['name'] ?? $product['name']) ?>">
                                            <label for="description-<?= e($product['id']) ?>">توضیحات</label>
                                            <textarea id="description-<?= e($product['id']) ?>" name="description" rows="2" required minlength="3" maxlength="240"><?= e($editValues['description'] ?? $product['description']) ?></textarea>
                                            <label for="price-<?= e($product['id']) ?>">قیمت (تومان)</label>
                                            <input id="price-<?= e($product['id']) ?>" name="price" type="text" inputmode="numeric" pattern="[0-9۰-۹٠-٩٬, ]{1,15}" maxlength="15" required value="<?= e($editValues['price'] ?? (string)$product['price']) ?>">
                                            <label for="category-<?= e($product['id']) ?>">دسته‌بندی</label>
                                            <select id="category-<?= e($product['id']) ?>" name="category" required>
                                                <?php foreach (cafe_categories() as $categoryId => $categoryName): ?>
                                                    <option value="<?= e($categoryId) ?>" <?= ($editValues['category'] ?? $product['category']) === $categoryId ? 'selected' : '' ?>><?= e($categoryName) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <label for="badge-<?= e($product['id']) ?>">برچسب</label>
                                            <input id="badge-<?= e($product['id']) ?>" name="badge" type="text" maxlength="24" value="<?= e($editValues['badge'] ?? $product['badge']) ?>">
                                            <label for="photo-<?= e($product['id']) ?>">لینک تصویر HTTPS (خالی = تصویر فعلی)</label>
                                            <input id="photo-<?= e($product['id']) ?>" name="photo" type="text" value="<?= e($editValues['photo'] ?? $product['photo']) ?>">
                                            <label for="photo-file-<?= e($product['id']) ?>">جایگزینی تصویر (حداکثر ۵ مگابایت)</label>
                                            <input id="photo-file-<?= e($product['id']) ?>" name="photo_file" type="file" accept="image/jpeg,image/png,image/webp">
                                            <div class="product-flags">
                                                <label><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" <?= ($editValues['active'] ?? (int)$product['active']) == 1 ? 'checked' : '' ?>> نمایش در منو</label>
                                                <label><input type="hidden" name="available" value="0"><input type="checkbox" name="available" value="1" <?= ($editValues['available'] ?? (int)$product['available']) == 1 ? 'checked' : '' ?>> موجود برای سفارش</label>
                                                <?php if ($product['photo'] !== ''): ?><label><input type="checkbox" name="remove_photo" value="1"> حذف تصویر فعلی</label><?php endif; ?>
                                            </div>
                                            <button class="button button-primary full-width" type="submit">ذخیره تغییرات</button>
                                        </form>
                                    </details>
                                </div>
                                <div class="product-admin-actions">
                                    <form method="post" action="admin.php">
                                        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                                        <input type="hidden" name="action" value="toggle_product_availability">
                                        <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
                                        <input type="hidden" name="enabled" value="<?= $product['available'] ? '0' : '1' ?>">
                                        <button class="button button-outline" type="submit"><?= $product['available'] ? 'اتمام موجودی' : 'موجود شد' ?></button>
                                    </form>
                                    <form method="post" action="admin.php">
                                        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                                        <input type="hidden" name="action" value="toggle_product_visibility">
                                        <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
                                        <input type="hidden" name="enabled" value="<?= $product['active'] ? '0' : '1' ?>">
                                        <button class="button button-outline" type="submit"><?= $product['active'] ? 'پنهان‌کردن' : 'نمایش‌دادن' ?></button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <section class="admin-orders panel">
                <div class="admin-orders-heading">
                    <h2>فهرست سفارش‌ها</h2>
                    <form class="admin-search" method="get" action="admin.php">
                        <select name="status" aria-label="فیلتر وضعیت">
                            <option value="">همه‌ی وضعیت‌ها</option>
                            <?php foreach ($allowedFilters as $status): ?>
                                <?php if ($status !== ''): ?><option value="<?= e($status) ?>" <?= $filter === $status ? 'selected' : '' ?>><?= e($statusLabels[$status]) ?></option><?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                        <input type="search" name="q" value="<?= e($search) ?>" placeholder="شماره سفارش، نام یا موبایل" aria-label="جست‌وجوی سفارش">
                        <button class="button button-outline" type="submit">جست‌وجو</button>
                    </form>
                </div>

                <?php if ($orders === []): ?>
                    <div class="admin-empty"><span>☕</span><strong>هنوز سفارشی پیدا نشد.</strong><p>با ثبت سفارش جدید، جزئیات اینجا نمایش داده می‌شود.</p></div>
                <?php else: ?>
                    <div class="order-list">
                        <?php foreach ($orders as $order): ?>
                            <article class="order-card">
                                <div class="order-card-top">
                                    <div><span class="order-id"><?= e($order['id']) ?></span><span class="order-date"><?= e(date('Y/m/d · H:i', strtotime($order['created_at']))) ?></span></div>
                                    <span class="status-badge status-<?= e($order['status']) ?>"><?= e($statusLabels[$order['status']] ?? $order['status']) ?></span>
                                </div>
                                <div class="order-card-content">
                                    <div class="order-customer">
                                        <strong><?= e($order['customer']['name']) ?></strong>
                                        <a href="tel:<?= e($order['customer']['phone']) ?>"><?= e($order['customer']['phone']) ?></a>
                                        <span><?= $order['fulfillment'] === 'delivery' ? 'ارسال با پیک' : 'تحویل حضوری' ?></span>
                                        <?php if ($order['fulfillment'] === 'delivery' && $order['customer']['address'] !== ''): ?><p><?= e($order['customer']['address']) ?></p><?php endif; ?>
                                    </div>
                                    <div class="order-items">
                                        <?php foreach ($order['items'] as $item): ?>
                                            <span><?= e($item['name']) ?> <b>× <?= (int)$item['quantity'] ?></b></span>
                                        <?php endforeach; ?>
                                        <strong>جمع کل: <?= money($order['total']) ?> تومان</strong>
                                        <?php if ($order['ref_id'] !== null && $order['ref_id'] !== ''): ?><small>کد پیگیری پرداخت: <?= e((string)$order['ref_id']) ?></small><?php endif; ?>
                                    </div>
                                    <div class="order-card-action">
                                        <?php if (isset($nextStatus[$order['status']])): ?>
                                            <form method="post" action="admin.php">
                                                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="order_id" value="<?= e($order['id']) ?>">
                                                <input type="hidden" name="next_status" value="<?= e($nextStatus[$order['status']]) ?>">
                                                <button class="button button-primary" type="submit"><?= e($nextStatusLabels[$nextStatus[$order['status']]]) ?></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
<?php endif; ?>

<footer class="site-footer"><a class="brand footer-brand" href="index.php"><span class="brand-mark">ن</span><span><strong>نارنج</strong><small>قهوه، با حالِ خوب</small></span></a><span>پنل مدیریت کافه نارنج</span></footer>
</body>
</html>
