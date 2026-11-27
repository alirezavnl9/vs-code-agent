<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';

start_cafe_session();
send_security_headers();

if (!isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$menu = cafe_menu();
$config = cafe_config();
$notice = '';
$noticeType = 'success';
$page = 'home';
$paymentOrder = null;

if (isset($_GET['payment'])) {
    $page = 'payment';
    $noticeType = 'error';
    $orderId = (string)($_GET['order'] ?? '');
    $authority = (string)($_GET['Authority'] ?? '');
    $paymentStatus = (string)($_GET['Status'] ?? '');

    try {
        if ($orderId === '' || $authority === '') {
            throw new RuntimeException('اطلاعات بازگشت از درگاه کامل نیست.');
        }

        $order = find_order($orderId);
        if ($order === null || !hash_equals((string)($order['authority'] ?? ''), $authority)) {
            throw new RuntimeException('سفارش یا شناسه پرداخت معتبر نیست.');
        }
        $paymentOrder = $order;

        if (in_array(($order['status'] ?? ''), ['paid', 'preparing', 'ready', 'completed'], true)) {
            $notice = 'پرداخت این سفارش قبلاً با موفقیت ثبت شده است.';
            $noticeType = 'success';
            $_SESSION['cart'] = [];
        } elseif ($paymentStatus !== 'OK') {
            update_order($orderId, static function (array $current): array {
                $current['status'] = 'cancelled';
                return $current;
            });
            $paymentOrder = find_order($orderId);
            $notice = 'پرداخت انجام نشد یا توسط شما لغو شد. سفارش پرداخت‌نشده باقی ماند.';
        } else {
            $result = verify_zarinpal($authority, (int)$order['amount_rial']);
            if ($result['code'] === 100 || $result['code'] === 101) {
                update_order($orderId, static function (array $current) use ($result): array {
                    $current['status'] = 'paid';
                    $current['ref_id'] = (string)$result['ref_id'];
                    $current['paid_at'] = date(DATE_ATOM);
                    return $current;
                });
                $paymentOrder = find_order($orderId);
                $notice = 'پرداخت با موفقیت انجام شد. کد پیگیری: ' . $result['ref_id'];
                $noticeType = 'success';
                $_SESSION['cart'] = [];
            } else {
                update_order($orderId, static function (array $current): array {
                    $current['status'] = 'payment_failed';
                    return $current;
                });
                $paymentOrder = find_order($orderId);
                throw new RuntimeException('درگاه پرداخت را تأیید نکرد. کد پاسخ: ' . $result['code']);
            }
        }
    } catch (Throwable $exception) {
        $notice = $exception->getMessage();
        $noticeType = 'error';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $page = 'home';
    try {
        verify_csrf();
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'add') {
            $id = (string)($_POST['product_id'] ?? '');
            if (!isset($menu[$id])) {
                throw new RuntimeException('این محصول در منو موجود نیست.');
            }
            if (!$menu[$id]['available']) {
                throw new RuntimeException('این محصول موقتاً موجود نیست.');
            }
            $quantity = (int)($_SESSION['cart'][$id] ?? 0);
            if ($quantity >= 10) {
                throw new RuntimeException('حداکثر تعداد هر محصول در سبد خرید ۱۰ عدد است.');
            }
            $_SESSION['cart'][$id] = $quantity + 1;
            $notice = 'به سبد خرید اضافه شد.';
        } elseif ($action === 'clear_cart') {
            $_SESSION['cart'] = [];
            $notice = 'سبد خرید خالی شد.';
        } elseif ($action === 'update_cart') {
            $removedUnavailableProducts = false;
            foreach (array_keys($_SESSION['cart']) as $cartProductId) {
                if (!isset($menu[$cartProductId])) {
                    unset($_SESSION['cart'][$cartProductId]);
                    $removedUnavailableProducts = true;
                }
            }
            foreach ($menu as $id => $_product) {
                $quantity = filter_var($_POST['quantity'][$id] ?? 0, FILTER_VALIDATE_INT);
                if ($quantity === false || $quantity < 0 || $quantity > 10) {
                    throw new RuntimeException('تعداد واردشده معتبر نیست (۰ تا ۱۰).');
                }
                if ($quantity === 0) {
                    unset($_SESSION['cart'][$id]);
                } else {
                    $_SESSION['cart'][$id] = $quantity;
                }
            }
            $notice = $removedUnavailableProducts
                ? 'سبد به‌روزرسانی شد؛ محصول‌هایی که از منو غیرفعال شده بودند حذف شدند.'
                : 'سبد خرید به‌روزرسانی شد.';
        } elseif ($action === 'checkout') {
            $page = 'checkout';
            $name = trim((string)($_POST['name'] ?? ''));
            $phone = normalize_persian_digits(preg_replace('/\s+/', '', (string)($_POST['phone'] ?? '')));
            $fulfillment = (string)($_POST['fulfillment'] ?? 'pickup');
            $address = trim((string)($_POST['address'] ?? ''));

            if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
                throw new RuntimeException('نام باید بین ۲ تا ۸۰ نویسه باشد.');
            }
            if (!preg_match('/^(?:09\d{9}|\+989\d{9}|00989\d{9})$/', $phone)) {
                throw new RuntimeException('شماره موبایل معتبر وارد کنید؛ نمونه: 09123456789');
            }
            if (!in_array($fulfillment, ['pickup', 'delivery'], true)) {
                throw new RuntimeException('روش دریافت سفارش معتبر نیست.');
            }
            if ($fulfillment === 'delivery' && mb_strlen($address) < 10) {
                throw new RuntimeException('برای ارسال، نشانی کامل (حداقل ۱۰ نویسه) وارد کنید.');
            }

            foreach ($_SESSION['cart'] as $cartProductId => $cartQuantity) {
                if ((int)$cartQuantity > 0 && !isset($menu[$cartProductId])) {
                    throw new RuntimeException('یکی از محصولات سبد دیگر در منو فعال نیست؛ سبد را به‌روزرسانی کنید و دوباره سفارش دهید.');
                }
            }

            $cart = cart_details($menu, $_SESSION['cart']);
            $cartHasUnavailableProducts = count(array_filter($cart['items'], static fn (array $item): bool => !$item['available'])) > 0;
            $cartHasHiddenProducts = count(array_filter(
                $_SESSION['cart'],
                static fn (int|string $quantity, string|int $id): bool => (int)$quantity > 0 && !isset($menu[$id]),
                ARRAY_FILTER_USE_BOTH
            )) > 0;
            if ($cart['items'] === []) {
                throw new RuntimeException('سبد خرید شما خالی است.');
            }
            foreach ($cart['items'] as $item) {
                if (!$item['available']) {
                    throw new RuntimeException('«' . $item['name'] . '» موقتاً موجود نیست؛ از سبد حذفش کنید یا بعداً دوباره سفارش دهید.');
                }
            }

            $shipping = $fulfillment === 'delivery' ? $config['delivery_fee'] : 0;
            $total = $cart['subtotal'] + $shipping;
            $orderId = 'NAR-' . strtoupper(bin2hex(random_bytes(5)));
            $order = [
                'id' => $orderId,
                'created_at' => date(DATE_ATOM),
                'status' => 'pending',
                'customer' => ['name' => $name, 'phone' => $phone, 'address' => $address],
                'fulfillment' => $fulfillment,
                'items' => $cart['items'],
                'subtotal' => $cart['subtotal'],
                'shipping' => $shipping,
                'total' => $total,
                'amount_rial' => $total * 10,
            ];
            save_order($order);

            try {
                $payment = request_zarinpal($order);
                update_order($orderId, static function (array $current) use ($payment): array {
                    $current['authority'] = $payment['authority'];
                    return $current;
                });
                header('Location: ' . $payment['url'], true, 303);
                exit;
            } catch (Throwable $exception) {
                update_order($orderId, static function (array $current): array {
                    $current['status'] = 'payment_failed';
                    return $current;
                });
                throw $exception;
            }
        } else {
            throw new RuntimeException('درخواست معتبر نیست.');
        }
    } catch (Throwable $exception) {
        $notice = $exception->getMessage();
        $noticeType = 'error';
    }
}

$cart = cart_details($menu, $_SESSION['cart']);
$requestedPage = (string)($_GET['page'] ?? '');
if ($requestedPage === 'checkout') {
    $page = 'checkout';
}
$paymentReady = $config['merchant_id'] !== '' && $config['app_url'] !== '';
$checkoutShippingPreview = (($_POST['fulfillment'] ?? 'pickup') === 'delivery') ? $config['delivery_fee'] : 0;
$mapUrl = filter_var($config['cafe_map_url'], FILTER_VALIDATE_URL) !== false
    && in_array((string)parse_url($config['cafe_map_url'], PHP_URL_SCHEME), ['http', 'https'], true)
    ? $config['cafe_map_url']
    : '';
$paymentStatusLabels = ['paid' => 'پرداخت موفق', 'pending' => 'در انتظار پرداخت', 'cancelled' => 'پرداخت لغوشده', 'payment_failed' => 'پرداخت ناموفق', 'preparing' => 'در حال آماده‌سازی', 'ready' => 'آماده‌ی تحویل', 'completed' => 'تحویل‌شده'];
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#183c32">
    <meta name="description" content="کافه نارنج؛ قهوه‌ی تازه، شیرینی خانگی و لحظه‌هایی برای خودت. سفارش آنلاین با تحویل حضوری یا ارسال.">
    <title><?= $page === 'checkout' ? 'تکمیل سفارش | ' : ($page === 'payment' ? 'وضعیت سفارش | ' : '') ?>کافه نارنج</title>
    <link rel="preconnect" href="https://images.unsplash.com">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="site-header">
    <a class="brand" href="index.php" aria-label="صفحه اصلی کافه نارنج">
        <span class="brand-mark">ن</span>
        <span><strong>نارنج</strong><small>قهوه، با حالِ خوب</small></span>
    </a>
    <nav class="main-nav" aria-label="منوی اصلی">
        <a href="index.php#menu">منو</a>
        <a href="index.php#story">قصه‌ی ما</a>
        <a href="index.php#visit">نشانی کافه</a>
    </nav>
    <a class="cart-link" href="index.php#cart" aria-label="سبد خرید">
        <span class="cart-icon">♧</span><span>سبد خرید</span>
        <b><?= array_sum($_SESSION['cart']) ?></b>
    </a>
</header>

<?php if ($notice !== ''): ?>
    <div class="notice <?= e($noticeType) ?>" role="status"><?= e($notice) ?></div>
<?php endif; ?>

<?php if ($page === 'payment'): ?>
    <main class="payment-result section-wrap">
        <div class="payment-card panel">
            <span class="payment-result-icon <?= $noticeType === 'success' ? 'is-success' : 'is-error' ?>"><?= $noticeType === 'success' ? '✓' : '!' ?></span>
            <span class="eyebrow">وضعیت سفارش</span>
            <h1><?= $noticeType === 'success' ? 'ممنون از سفارشت.' : 'پرداخت کامل نشد.' ?></h1>
            <p><?= e($notice) ?></p>
            <?php if ($paymentOrder !== null): ?>
                <div class="receipt-meta"><span>شماره سفارش</span><strong dir="ltr"><?= e($paymentOrder['id']) ?></strong></div>
                <div class="receipt-meta"><span>وضعیت</span><strong><?= e($paymentStatusLabels[$paymentOrder['status']] ?? $paymentOrder['status']) ?></strong></div>
                <?php if ($paymentOrder['ref_id'] !== null && $paymentOrder['ref_id'] !== ''): ?><div class="receipt-meta"><span>کد رهگیری پرداخت</span><strong><?= e((string)$paymentOrder['ref_id']) ?></strong></div><?php endif; ?>
                <div class="receipt-items">
                    <?php foreach ($paymentOrder['items'] as $item): ?>
                        <div><span><?= e($item['name']) ?> × <?= (int)$item['quantity'] ?></span><strong><?= money((int)$item['line_total']) ?> تومان</strong></div>
                    <?php endforeach; ?>
                    <div class="receipt-total"><span>مبلغ سفارش</span><strong><?= money((int)$paymentOrder['total']) ?> تومان</strong></div>
                </div>
            <?php endif; ?>
            <a class="button button-primary" href="index.php#menu">بازگشت به منو <span>←</span></a>
        </div>
    </main>
<?php elseif ($page === 'checkout'): ?>
    <main class="checkout-page">
        <a class="back-link" href="index.php#cart">← بازگشت به منو</a>
        <div class="section-heading">
            <span class="eyebrow">فقط یک قدم تا قهوه‌ی خوب</span>
            <h1>تکمیل سفارش</h1>
            <p>اطلاعاتت رو وارد کن تا سفارش رو برات آماده کنیم.</p>
        </div>
        <div class="checkout-layout">
            <form class="checkout-form panel" method="post" action="index.php">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                <input type="hidden" name="action" value="checkout">
                <h2>اطلاعات تماس</h2>
                <label for="name">نام و نام خانوادگی</label>
                <input id="name" name="name" type="text" autocomplete="name" required minlength="2" maxlength="80" value="<?= e((string)($_POST['name'] ?? '')) ?>">
                <label for="phone">شماره موبایل</label>
                <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="09123456789" required value="<?= e((string)($_POST['phone'] ?? '')) ?>">
                <fieldset>
                    <legend>روش دریافت سفارش</legend>
                    <label class="choice"><input type="radio" name="fulfillment" value="pickup" <?= (($_POST['fulfillment'] ?? 'pickup') === 'pickup') ? 'checked' : '' ?>> تحویل حضوری <span>رایگان</span></label>
                    <label class="choice"><input type="radio" name="fulfillment" value="delivery" <?= (($_POST['fulfillment'] ?? '') === 'delivery') ? 'checked' : '' ?>> ارسال با پیک <span><?= money($config['delivery_fee']) ?> تومان</span></label>
                </fieldset>
                <label for="address">نشانی برای ارسال <span class="muted">(در صورت انتخاب پیک)</span></label>
                <textarea id="address" name="address" rows="3" maxlength="500" placeholder="خیابان، کوچه، پلاک و واحد"><?= e((string)($_POST['address'] ?? '')) ?></textarea>
                <button class="button button-primary full-width" type="submit" <?= $cart['items'] === [] || !$paymentReady || $cartHasUnavailableProducts ? 'disabled' : '' ?>>پرداخت امن با زرین‌پال <span>←</span></button>
                <?php if ($cartHasUnavailableProducts): ?><p class="form-help">یک یا چند محصول سبد موجود نیست؛ تعدادشان را در سبد خرید صفر کنید.</p><?php endif; ?>
                <?php if (!$paymentReady): ?>
                    <p class="form-help">برای فعال‌کردن پرداخت، مقدارهای ZARINPAL_MERCHANT_ID و APP_URL را در فایل .env تنظیم کنید.</p>
                <?php endif; ?>
                <p class="secure-note">پرداخت از طریق درگاه رسمی زرین‌پال انجام می‌شود؛ اطلاعات بانکی شما در سایت ذخیره نمی‌شود.</p>
            </form>

            <aside class="order-summary panel">
                <h2>خلاصه سفارش</h2>
                <?php if ($cart['items'] === []): ?>
                    <p class="muted">سبد خرید خالی است.</p>
                    <a class="button button-outline full-width" href="index.php#menu">دیدن منو</a>
                <?php else: ?>
                    <?php foreach ($cart['items'] as $item): ?>
                        <div class="summary-row"><span><?= e($item['name']) ?> × <?= $item['quantity'] ?></span><strong><?= money($item['line_total']) ?></strong></div>
                    <?php endforeach; ?>
                    <div class="summary-row"><span>جمع سفارش</span><strong><?= money($cart['subtotal']) ?></strong></div>
                    <div class="summary-row"><span>هزینه ارسال</span><strong id="shipping-value"><?= $checkoutShippingPreview > 0 ? money($checkoutShippingPreview) . ' تومان' : 'رایگان' ?></strong></div>
                    <div class="summary-total"><span>مبلغ قابل پرداخت</span><strong id="checkout-total" data-subtotal="<?= $cart['subtotal'] ?>" data-delivery-fee="<?= $config['delivery_fee'] ?>"><?= money($cart['subtotal'] + $checkoutShippingPreview) ?> تومان</strong></div>
                <?php endif; ?>
            </aside>
        </div>
    </main>
<?php else: ?>
<main>
    <section class="hero">
        <div class="hero-copy">
            <span class="eyebrow"><span class="eyebrow-dot"></span> قهوه، نوشیدنی و شیرینی</span>
            <h1>یه فنجون<br><em>آرامش،</em> نزدیکه.</h1>
            <p>قهوه‌ی تازه‌دم، شیرینی‌های خونگی و یه گوشه‌ی دنج برای حالِ خوبت. انتخاب کن، سفارش بده، لذت ببر.</p>
            <div class="hero-actions">
                <a class="button button-primary" href="#menu">دیدن منو <span>←</span></a>
                <a class="text-link" href="#story">قصه‌ی نارنج <span>↓</span></a>
            </div>
            <div class="hero-rating"><span class="caption-icon">↗</span><span><strong>سفارش آنلاین</strong><small>تحویل حضوری یا ارسال با پیک</small></span></div>
        </div>
        <div class="hero-visual">
            <div class="hero-photo"></div>
            <div class="photo-caption"><span class="caption-icon">✳</span><span><strong>تازه برشته‌شده</strong><small>هر فنجون، با دقت</small></span></div>
            <div class="hero-stamp">GOOD<br>MOOD<br>ONLY</div>
        </div>
        <div class="hero-scroll">کمی پایین‌تر بیا <span>↓</span></div>
    </section>

    <section class="menu-section section-wrap" id="menu">
        <div class="section-heading">
            <span class="eyebrow">از منوی نارنج</span>
            <h2>خوشمزه‌ها <em>منتظرن.</em></h2>
            <p>از اسپرسوی تازه‌دم تا صبحانه و شیرینی‌های خونگی؛ هرچی دلت بخواد، توی منوی نارنج پیدا می‌شه.</p>
        </div>
        <div class="category-pills" aria-label="دسته‌بندی منو">
            <button class="active" type="button" data-filter="all">همه‌ی خوشمزه‌ها</button>
            <?php foreach (cafe_categories() as $categoryId => $categoryName): ?>
                <button type="button" data-filter="<?= e($categoryId) ?>"><?= e($categoryName) ?></button>
            <?php endforeach; ?>
        </div>
        <div class="product-grid">
            <?php foreach ($menu as $product): ?>
                <article class="product-card" data-category="<?= e($product['category']) ?>">
                    <div class="product-image">
                        <?php if ($product['photo'] !== ''): ?>
                            <img class="product-photo" src="<?= e($product['photo']) ?>" alt="<?= e($product['name']) ?>" loading="lazy" decoding="async">
                        <?php else: ?>
                            <span class="product-placeholder" aria-hidden="true"><?= e($product['emoji']) ?></span>
                        <?php endif; ?>
                        <?php if ($product['badge'] !== ''): ?><span class="product-badge"><?= e($product['badge']) ?></span><?php endif; ?>
                        <?php if (!$product['available']): ?><span class="sold-out-badge">فعلاً موجود نیست</span><?php endif; ?>
                    </div>
                    <div class="product-info">
                        <div class="product-title"><h3><?= e($product['name']) ?></h3></div>
                        <p><?= e($product['description']) ?></p>
                        <div class="product-bottom">
                            <strong><?= money($product['price']) ?> <small>تومان</small></strong>
                            <form method="post" action="index.php">
                                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
                                <button class="add-button" type="submit" aria-label="افزودن <?= e($product['name']) ?> به سبد" <?= !$product['available'] ? 'disabled' : '' ?>>+</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="cart-section section-wrap" id="cart">
        <div class="section-heading compact-heading">
            <span class="eyebrow">انتخاب‌های تو</span>
            <h2>سبد <em>خرید.</em></h2>
        </div>
        <div class="cart-panel panel">
            <?php if ($cart['items'] === []): ?>
                <?php if ($cartHasHiddenProducts): ?>
                    <div class="empty-cart"><p>یک محصول از سبد دیگر در منو فعال نیست.</p><form method="post" action="index.php"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="clear_cart"><button class="button button-outline" type="submit">خالی‌کردن سبد</button></form></div>
                <?php else: ?>
                    <p class="empty-cart">هنوز چیزی انتخاب نکردی؛ از منوی بالا یه چیزی به دلت بشینه.</p>
                <?php endif; ?>
            <?php else: ?>
                <?php if ($cartHasHiddenProducts): ?><p class="form-help">یک محصول از این سبد دیگر در منو فعال نیست؛ برای حذف آن از سبد، «به‌روزرسانی سبد» را بزن.</p><?php endif; ?>
                <form method="post" action="index.php">
                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                    <input type="hidden" name="action" value="update_cart">
                    <?php foreach ($cart['items'] as $item): ?>
                        <div class="cart-row">
                            <span class="cart-product-emoji"><?= e($item['emoji']) ?></span>
                            <span class="cart-product-name"><?= e($item['name']) ?><?= !$item['available'] ? ' · ناموجود' : '' ?></span>
                            <label class="quantity-label" for="qty-<?= e($item['id']) ?>">تعداد</label>
                            <input id="qty-<?= e($item['id']) ?>" class="quantity-input" type="number" name="quantity[<?= e($item['id']) ?>]" min="0" max="10" value="<?= $item['quantity'] ?>">
                            <strong><?= money($item['line_total']) ?> <small>تومان</small></strong>
                        </div>
                    <?php endforeach; ?>
                    <div class="cart-footer">
                        <span>جمع کل <strong><?= money($cart['subtotal']) ?> تومان</strong></span>
                        <div class="cart-actions">
                            <button class="button button-outline" type="submit">به‌روزرسانی سبد</button>
                            <?php if (array_filter($cart['items'], static fn (array $item): bool => !$item['available']) !== []): ?>
                                <span class="button button-primary" aria-disabled="true">یک محصول ناموجود است</span>
                            <?php else: ?>
                                <a class="button button-primary" href="index.php?page=checkout">ادامه و پرداخت <span>←</span></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </section>

    <section class="story-section" id="story">
        <div class="story-photo"></div>
        <div class="story-copy">
            <span class="eyebrow">قصه‌ی نارنج</span>
            <h2>نارنج؛ یه جای<br>کوچیک برای <em>مکث.</em></h2>
            <p>ما فکر می‌کنیم قهوه فقط یه نوشیدنی نیست؛ یه بهونه‌ست برای چند دقیقه دورشدن از شلوغی‌ها. توی نارنج، هر دونه رو با حوصله انتخاب می‌کنیم و هر فنجون رو همون‌طور که خودمون دوست داریم، برات آماده می‌کنیم.</p>
            <a class="text-link" href="#visit">بیا ببینیمت <span>←</span></a>
        </div>
    </section>

    <section class="visit-section section-wrap" id="visit">
        <div><span class="eyebrow">راهت رو کج کن سمت ما</span><h2>منتظرت <em>هستیم.</em></h2></div>
        <div class="visit-card panel"><span class="visit-icon">⌖</span><div><strong><?= $config['cafe_address'] !== '' ? e($config['cafe_address']) : 'نشانی کافه را در تنظیمات وارد کنید' ?></strong><?php if ($config['cafe_hours'] !== ''): ?><p><?= e($config['cafe_hours']) ?></p><?php endif; ?><?php if ($config['cafe_phone'] !== ''): ?><p><a href="tel:<?= e($config['cafe_phone']) ?>"><?= e($config['cafe_phone']) ?></a></p><?php endif; ?></div><?php if ($mapUrl !== ''): ?><a class="button button-outline" href="<?= e($mapUrl) ?>" target="_blank" rel="noopener noreferrer">مسیریابی <span>↗</span></a><?php endif; ?></div>
    </section>
</main>
<?php endif; ?>

<footer class="site-footer">
    <a class="brand footer-brand" href="index.php"><span class="brand-mark">ن</span><span><strong>نارنج</strong><small>قهوه، با حالِ خوب</small></span></a>
    <p>یه فنجون خوب، برای روزهای معمولی.</p>
    <a class="admin-link" href="admin.php">ورود مدیریت</a>
    <span>© کافه نارنج · ساخته‌شده با عشق</span>
</footer>
<script src="assets/app.js" defer></script>
</body>
</html>
