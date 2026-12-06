<?php

class AuthController
{
    private $userModel;

    public function __construct(PDO $db)
    {
        require_once __DIR__ . '/../Models/UserModel.php';
        $this->userModel = new UserModel($db);
    }

    public function register()
    {
        $this->rememberRedirectFromQuery();
        $error = null;
        $old = [
            'email' => '',
            'fullname' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old['email'] = trim($_POST['email'] ?? '');
            $old['fullname'] = trim($_POST['fullname'] ?? '');
            $password = $_POST['password'] ?? '';
            $passwordConfirmation = $_POST['password_confirmation'] ?? '';

            if (!csrf_verify()) {
                $error = 'Phiên gửi biểu mẫu không hợp lệ. Vui lòng thử lại.';
            } elseif (strlen($old['email']) > 191 || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
                $error = 'Vui lòng nhập địa chỉ email hợp lệ.';
            } elseif (mb_strlen($old['fullname'], 'UTF-8') < 2 || mb_strlen($old['fullname'], 'UTF-8') > 100) {
                $error = 'Họ tên phải có từ 2 đến 100 ký tự.';
            } elseif (strlen($password) < 8) {
                $error = 'Mật khẩu phải có ít nhất 8 ký tự.';
            } elseif ($password !== $passwordConfirmation) {
                $error = 'Mật khẩu xác nhận không khớp.';
            } elseif ($this->userModel->findByEmail($old['email'])) {
                $error = 'Email này đã được đăng ký.';
            } else {
                $userId = $this->userModel->create(
                    $old['email'],
                    password_hash($password, PASSWORD_DEFAULT),
                    $old['fullname'],
                    '',
                    ''
                );

                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $userId;
                $_SESSION['role'] = 1;
                $_SESSION['fullname'] = $old['fullname'];
                $redirectTo = $this->takeRedirectTarget();
                redirect($redirectTo !== null ? $redirectTo : 'index.php?controller=auth&action=profile');
            }
        }

        $csrfToken = csrf_token();
        require __DIR__ . '/../Views/Frontends/auth/register.php';
    }

    public function login()
    {
        $this->rememberRedirectFromQuery();
        $error = null;
        $email = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            if (!csrf_verify()) {
                $error = 'Phiên gửi biểu mẫu không hợp lệ. Vui lòng thử lại.';
            } else {
                $user = $this->userModel->findByEmail($email);

                if (!$user || !password_verify($password, $user['password'])) {
                    $error = 'Email hoặc mật khẩu không chính xác.';
                } elseif ((int) $user['status'] !== 1) {
                    $error = 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int) $user['id'];
                    $_SESSION['role'] = (int) $user['role'];
                    $_SESSION['fullname'] = $user['fullname'];

                    // Xoá giỏ hàng tạm nếu người đăng nhập là Quản trị viên hoặc Nhân viên CSKH.
                    if ((int) $user['role'] !== Permission::ROLE_MEMBER) {
                        unset($_SESSION['cart']);
                    }

                    // Quay lại trang người dùng định vào trước khi bị yêu cầu đăng nhập.
                    $redirectTo = $this->takeRedirectTarget();

                    if ((int) $user['role'] === Permission::ROLE_ADMIN) {
                        redirect('index.php?controller=admin&action=dashboard');
                    } elseif ((int) $user['role'] === Permission::ROLE_STAFF) {
                        redirect('index.php?controller=staff&action=dashboard');
                    } elseif ($redirectTo !== null) {
                        redirect($redirectTo);
                    } else {
                        redirect('index.php');
                    }
                }
            }
        }

        $csrfToken = csrf_token();
        require __DIR__ . '/../Views/Frontends/auth/login.php';
    }

    public function logout()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
            http_response_code(400);
            exit('Yêu cầu đăng xuất không hợp lệ.');
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $cookie = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $cookie['path'],
                $cookie['domain'],
                $cookie['secure'],
                $cookie['httponly']
            );
        }
        session_destroy();

        redirect('index.php?controller=auth&action=login');
    }

    public function profile()
    {
        $user = Permission::requireLogin();

        $error = null;
        $success = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_verify()) {
                $error = 'Phiên gửi biểu mẫu không hợp lệ. Vui lòng thử lại.';
            } else {
                $fullname = trim($_POST['fullname'] ?? '');
                $phone = trim($_POST['phone'] ?? '');
                $address = trim($_POST['address'] ?? '');
                $newAvatar = $user['avatar'] ?: 'default_avatar.png';

                if (mb_strlen($fullname, 'UTF-8') < 2 || mb_strlen($fullname, 'UTF-8') > 100) {
                    $error = 'Họ tên phải có từ 2 đến 100 ký tự.';
                } elseif (mb_strlen($phone, 'UTF-8') > 20 || mb_strlen($address, 'UTF-8') > 255) {
                    $error = 'Số điện thoại hoặc địa chỉ vượt quá độ dài cho phép.';
                } else {
                    $currentPassword = $_POST['current_password'] ?? '';
                    $newPassword = $_POST['new_password'] ?? '';
                    $passwordConfirmation = $_POST['password_confirmation'] ?? '';

                    if ($newPassword !== '' || $currentPassword !== '' || $passwordConfirmation !== '') {
                        $storedPassword = $this->passwordHash($user['id']);
                        if ($storedPassword === null || !password_verify($currentPassword, $storedPassword)) {
                            $error = 'Mật khẩu hiện tại không chính xác.';
                        } elseif (strlen($newPassword) < 8) {
                            $error = 'Mật khẩu mới phải có ít nhất 8 ký tự.';
                        } elseif ($newPassword !== $passwordConfirmation) {
                            $error = 'Mật khẩu mới xác nhận không khớp.';
                        }
                    }

                    $removeAvatar = !empty($_POST['remove_avatar']);
                    $oldAvatar = $user['avatar'] ?: 'default_avatar.png';
                    $uploadedNewAvatar = false;

                    if ($error === null) {
                        $uploadError = null;
                        $uploadedFilename = upload_image($_FILES['avatar'] ?? null, 'avatars', $uploadError);
                        if ($uploadError !== null) {
                            $error = $uploadError;
                        } elseif ($uploadedFilename !== null) {
                            $newAvatar = $uploadedFilename;
                            $uploadedNewAvatar = true;
                        }
                    }
                    if ($error === null && !$uploadedNewAvatar && $removeAvatar) {
                        $newAvatar = 'default_avatar.png';
                    }
                    if ($error === null) {
                        $this->userModel->updateProfile(
                            $user['id'],
                            $fullname,
                            $phone,
                            $address,
                            $newAvatar
                        );

                        // Dọn file avatar cũ trên server nếu người dùng đã gỡ hoặc đổi ảnh mới.
                        if (($uploadedNewAvatar || $removeAvatar)
                            && $oldAvatar !== 'default_avatar.png'
                            && $oldAvatar !== $newAvatar) {
                            delete_upload_image($oldAvatar, 'avatars');
                        }

                        if ($newPassword !== '') {
                            $this->userModel->updatePassword(
                                $user['id'],
                                password_hash($newPassword, PASSWORD_DEFAULT)
                            );
                            $success = 'Đã cập nhật hồ sơ và mật khẩu.';
                        } else {
                            $success = 'Đã cập nhật hồ sơ.';
                        }

                        Permission::refresh();
                        $user = Permission::user();
                    }
                }
            }
        }

        $csrfToken = csrf_token();
        require __DIR__ . '/../Views/Frontends/auth/profile.php';
    }

    private function passwordHash($id)
    {
        return $this->userModel->findPasswordById($id);
    }

    /**
     * Lưu đường dẫn nội bộ từ query (?redirect=...) để sau khi đăng nhập/đăng ký
     * người dùng được đưa về đúng bài viết, sản phẩm hoặc trang Hỏi/Đáp đang xem.
     */
    private function rememberRedirectFromQuery()
    {
        if (!isset($_GET['redirect']) || !is_string($_GET['redirect'])) {
            return;
        }
        $candidate = trim($_GET['redirect']);
        if ($this->isSafeInternalTarget($candidate)) {
            $_SESSION['redirect_after_login'] = $candidate;
        }
    }

    /**
     * Lấy URL nội bộ cần quay lại sau khi đăng nhập (do Permission::requireLogin đặt vào session).
     * Chỉ chấp nhận chuỗi bắt đầu bằng "index.php" và không chứa scheme/host.
     */
    private function takeRedirectTarget()
    {
        $target = $_SESSION['redirect_after_login'] ?? null;
        unset($_SESSION['redirect_after_login']);

        if (!is_string($target) || !$this->isSafeInternalTarget($target)) {
            return null;
        }

        return $target;
    }

    private function isSafeInternalTarget($target)
    {
        return is_string($target)
            && $target !== ''
            && preg_match('/^index\.php(\?[A-Za-z0-9_\-\.%&=]*)?(#[A-Za-z0-9_\-]+)?$/', $target) === 1;
    }
}
