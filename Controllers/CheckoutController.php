<?php

require_once __DIR__ . '/../Models/ProductModel.php';
require_once __DIR__ . '/../Models/CartModel.php';
require_once __DIR__ . '/../Models/OrderModel.php';

/**
 * Đặt hàng (hỗ trợ cả Thanh toán từ Giỏ hàng và Mua ngay độc lập):
 * - Người chưa đăng nhập bắt buộc đăng nhập bằng tài khoản Thành viên (role = 1).
 * - Quản trị viên (role = 0) và Nhân viên CSKH (role = 2) bị chặn 403.
 * - Khi Mua ngay (mode=buy_now), chỉ thanh toán đúng sản phẩm & số lượng vừa chọn,
 *   giữ nguyên toàn bộ giỏ hàng hiện tại của khách hàng.
 * - Giá và tồn kho luôn được OrderModel kiểm tra lại từ CSDL bên trong transaction.
 */
class CheckoutController
{
    /** Số giây tối thiểu giữa hai lần đặt hàng (chống gửi trùng). */
    const MIN_SECONDS_BETWEEN_ORDERS = 5;

    private $productModel;
    private $cartModel;
    private $orderModel;
    private $member;

    public function __construct(PDO $db)
    {
        $isBuyNowRequest = (($_GET['action'] ?? '') === 'buy-now')
            || (($_GET['mode'] ?? '') === 'buy_now');
        $redirectAfterLogin = $isBuyNowRequest
            ? 'index.php?controller=product&action=index'
            : 'index.php?controller=checkout&action=index';

        $this->member = Permission::requireMember(
            'Chỉ tài khoản Thành viên (Khách hàng) mới có quyền đặt hàng. Tài khoản Quản trị viên và Nhân viên CSKH không thực hiện đặt hàng.',
            'Vui lòng đăng nhập bằng tài khoản Thành viên (Khách hàng) để tiến hành đặt hàng.',
            $redirectAfterLogin
        );

        $this->productModel = new ProductModel($db);
        $this->cartModel = new CartModel($this->productModel);
        $this->orderModel = new OrderModel($db);
    }

    /** Tiếp nhận sản phẩm & số lượng Mua ngay rồi chuyển sang trang Thanh toán riêng. */
    public function buyNow()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
            flash_set('cart', 'Phiên làm việc đã hết hạn, vui lòng thử lại.', 'danger');
            redirect('index.php?controller=product&action=index');
        }

        $productId = (int) ($_POST['product_id'] ?? 0);
        $quantity = max(1, (int) ($_POST['quantity'] ?? 1));

        $product = $this->productModel->findById($productId);
        if (!$product || (int) $product['status'] !== 1) {
            flash_set('cart', 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.', 'danger');
            redirect('index.php?controller=product&action=index');
        }

        $backUrl = 'index.php?controller=product&action=show&slug=' . rawurlencode($product['slug']);
        $stock = (int) $product['stock'];

        if ($stock <= 0) {
            flash_set('cart', 'Sản phẩm "' . $product['name'] . '" hiện đã hết hàng.', 'danger');
            redirect($backUrl);
        }
        if ($quantity > CartModel::MAX_QUANTITY) {
            flash_set('cart', 'Mỗi sản phẩm chỉ được đặt tối đa ' . CartModel::MAX_QUANTITY . ' sản phẩm.', 'danger');
            redirect($backUrl);
        }
        if ($quantity > $stock) {
            flash_set('cart', 'Sản phẩm "' . $product['name'] . '" chỉ còn ' . $stock . ' trong kho.', 'danger');
            redirect($backUrl);
        }

        $_SESSION['buy_now'] = [
            'product_id' => (int) $product['id'],
            'quantity' => $quantity,
        ];

        redirect('index.php?controller=checkout&action=index&mode=buy_now');
    }

    public function index()
    {
        $user = $this->member;
        $isBuyNow = (($_GET['mode'] ?? ($_POST['mode'] ?? '')) === 'buy_now');
        $buyNowBackUrl = 'index.php?controller=product&action=index';

        if ($isBuyNow) {
            $buyNowSession = $_SESSION['buy_now'] ?? null;
            if (!is_array($buyNowSession) || empty($buyNowSession['product_id'])) {
                flash_set('cart', 'Phiên Mua ngay đã kết thúc, vui lòng chọn lại sản phẩm.', 'warning');
                redirect('index.php?controller=product&action=index');
            }

            $product = $this->productModel->findById((int) $buyNowSession['product_id']);
            if (!$product || (int) $product['status'] !== 1 || (int) $product['stock'] <= 0) {
                unset($_SESSION['buy_now']);
                flash_set('cart', 'Sản phẩm bạn chọn hiện đã hết hàng hoặc ngừng kinh doanh.', 'danger');
                redirect('index.php?controller=product&action=index');
            }

            $qty = max(1, min(CartModel::MAX_QUANTITY, (int) ($buyNowSession['quantity'] ?? 1)));
            $price = (float) $product['price'];
            $lineTotal = round($price * $qty, 2);
            $buyNowBackUrl = 'index.php?controller=product&action=show&slug=' . rawurlencode($product['slug']);

            $cart = [
                'distinct' => 1,
                'count' => $qty,
                'subtotal' => $lineTotal,
                'items' => [[
                    'product' => $product,
                    'quantity' => $qty,
                    'price' => $price,
                    'line_total' => $lineTotal,
                    'stock' => (int) $product['stock'],
                    'in_stock' => (int) $product['stock'] >= $qty,
                ]],
            ];
            $checkoutItems = [[
                'product_id' => (int) $product['id'],
                'quantity' => $qty,
            ]];
        } else {
            $cart = $this->cartModel->detailed();
            if ($cart['distinct'] === 0) {
                flash_set('cart', 'Giỏ hàng đang trống, vui lòng chọn sản phẩm trước khi thanh toán.', 'warning');
                redirect('index.php?controller=cart&action=index');
            }
            $checkoutItems = $this->cartModel->itemsForCheckout();
        }

        $errors = [];
        $old = [
            'receiver_name' => (string) ($user['fullname'] ?? ''),
            'receiver_email' => (string) ($user['email'] ?? ''),
            'receiver_phone' => (string) ($user['phone'] ?? ''),
            'shipping_address' => (string) ($user['address'] ?? ''),
            'payment_method' => '0',
            'note' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'receiver_name' => trim((string) ($_POST['receiver_name'] ?? '')),
                'receiver_email' => trim((string) ($_POST['receiver_email'] ?? '')),
                'receiver_phone' => trim((string) ($_POST['receiver_phone'] ?? '')),
                'shipping_address' => trim((string) ($_POST['shipping_address'] ?? '')),
                'payment_method' => (string) ($_POST['payment_method'] ?? '0'),
                'note' => trim((string) ($_POST['note'] ?? '')),
            ];
            $errors = $this->validate($old);

            if (!csrf_verify()) {
                $errors['form'] = 'Phiên gửi biểu mẫu không hợp lệ, vui lòng thử lại.';
            }

            $lastOrderAt = (int) ($_SESSION['last_order_at'] ?? 0);
            if (!$errors && $lastOrderAt > 0 && time() - $lastOrderAt < self::MIN_SECONDS_BETWEEN_ORDERS) {
                $errors['form'] = 'Bạn vừa đặt một đơn hàng, vui lòng chờ vài giây rồi thử lại.';
            }

            if (!$errors) {
                foreach ($cart['items'] as $item) {
                    if ($item['quantity'] > $item['stock']) {
                        $errors['form'] = 'Sản phẩm "' . $item['product']['name'] . '" chỉ còn '
                            . $item['stock'] . ' trong kho. Vui lòng chọn lại số lượng phù hợp.';
                        break;
                    }
                }
            }

            if (!$errors) {
                try {
                    $orderId = $this->orderModel->create(
                        (int) $user['id'],
                        [
                            'receiver_name' => $old['receiver_name'],
                            'receiver_email' => $old['receiver_email'] !== '' ? $old['receiver_email'] : $user['email'],
                            'receiver_phone' => preg_replace('/[\s.\-]/', '', $old['receiver_phone']),
                            'shipping_address' => $old['shipping_address'],
                            'payment_method' => (int) $old['payment_method'],
                            'note' => $old['note'],
                        ],
                        $checkoutItems
                    );

                    if ($isBuyNow) {
                        unset($_SESSION['buy_now']);
                    } else {
                        $this->cartModel->clear();
                    }

                    $_SESSION['last_order_at'] = time();
                    $_SESSION['last_order_id'] = $orderId;

                    redirect('index.php?controller=checkout&action=success&id=' . $orderId);
                } catch (RuntimeException $exception) {
                    $errors['form'] = $exception->getMessage();
                } catch (Throwable $exception) {
                    $errors['form'] = 'Không thể tạo đơn hàng, vui lòng thử lại sau.';
                }
            }
        }

        $pageTitle = $isBuyNow ? 'Mua ngay – Thanh toán' : 'Thanh toán';
        $metaDescription = 'Xác nhận thông tin giao hàng và đặt hàng tại ' . site_name() . '.';
        $activeNav = $isBuyNow ? 'product' : 'cart';
        $cartData = $cart;

        require __DIR__ . '/../Views/Frontends/checkout/index.php';
    }

    /** Trang xác nhận sau khi đặt hàng thành công (chỉ Thành viên sở hữu đơn). */
    public function success()
    {
        $orderId = (int) ($_GET['id'] ?? 0);
        $order = $this->orderModel->findForUser($orderId, (int) $this->member['id']);
        if (!$order) {
            http_response_code(404);
            $pageTitle = 'Không tìm thấy đơn hàng';
            require __DIR__ . '/../Views/Frontends/errors/404.php';
            return;
        }

        $items = $this->orderModel->items($orderId);
        $pageTitle = 'Đặt hàng thành công';
        $metaDescription = 'Đơn hàng của bạn đã được ghi nhận.';
        $activeNav = 'cart';

        require __DIR__ . '/../Views/Frontends/checkout/success.php';
    }

    /** Validate phía server cho form thanh toán. */
    private function validate(array $old)
    {
        $errors = [];

        $nameLength = mb_strlen($old['receiver_name'], 'UTF-8');
        if ($nameLength < 2 || $nameLength > 100) {
            $errors['receiver_name'] = 'Họ tên người nhận phải có từ 2 đến 100 ký tự.';
        }

        if ($old['receiver_email'] !== '' && (strlen($old['receiver_email']) > 191 || !filter_var($old['receiver_email'], FILTER_VALIDATE_EMAIL))) {
            $errors['receiver_email'] = 'Địa chỉ email không hợp lệ.';
        }

        $phone = preg_replace('/[\s.\-]/', '', $old['receiver_phone']);
        if (!validate_phone($phone)) {
            $errors['receiver_phone'] = 'Số điện thoại không hợp lệ (10 số, bắt đầu bằng 0).';
        }

        $addressLength = mb_strlen($old['shipping_address'], 'UTF-8');
        if ($addressLength < 10 || $addressLength > 255) {
            $errors['shipping_address'] = 'Vui lòng nhập địa chỉ giao hàng chi tiết (tối thiểu 10 ký tự).';
        }

        if (!in_array($old['payment_method'], ['0', '1'], true)) {
            $errors['payment_method'] = 'Vui lòng chọn phương thức thanh toán.';
        }

        if (mb_strlen($old['note'], 'UTF-8') > 255) {
            $errors['note'] = 'Ghi chú không được vượt quá 255 ký tự.';
        }

        return $errors;
    }
}
