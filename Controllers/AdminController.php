<?php

class AdminController
{
    private $db;
    private $userModel;
    private $settingModel;
    private $pricingModel;
    private $currentUser;

    public function __construct(PDO $db)
    {
        $this->db = $db;

        require_once __DIR__ . '/../Models/UserModel.php';
        require_once __DIR__ . '/../Models/SettingModel.php';
        require_once __DIR__ . '/../Models/PricingModel.php';

        $this->userModel = new UserModel($db);
        $this->settingModel = new SettingModel($db);
        $this->pricingModel = new PricingModel($db);

        $this->currentUser = Permission::requireAdmin();
    }

    public function dashboard()
    {
        $pageTitle = 'Bảng điều khiển quản trị';
        $activeAdminPage = 'dashboard';

        require_once __DIR__ . '/../Models/ProductModel.php';
        require_once __DIR__ . '/../Models/OrderModel.php';
        require_once __DIR__ . '/../Models/PostModel.php';
        require_once __DIR__ . '/../Models/ContentModel.php';
        require_once __DIR__ . '/../Models/ReviewModel.php';
        require_once __DIR__ . '/../Models/CommentModel.php';
        require_once __DIR__ . '/../Models/ContactModel.php';

        $productModel = new ProductModel($this->db);
        $orderModel = new OrderModel($this->db);
        $postModel = new PostModel($this->db);
        $contentModel = new ContentModel($this->db);
        $reviewModel = new ReviewModel($this->db);
        $commentModel = new CommentModel($this->db);
        $contactModel = new ContactModel($this->db);

        $productStats = $productModel->stats();
        $orderCounts = $orderModel->statusCounts();
        $totalOrders = array_sum($orderCounts);
        $pendingOrders = (int) ($orderCounts[OrderModel::STATUS_PENDING] ?? 0);
        $completedRevenue = $orderModel->completedRevenue();
        $totalPosts = $postModel->getTotalPosts();
        $totalAboutSections = $contentModel->countAboutSections();
        $totalPlans = count($this->pricingModel->getAll());
        $totalFaqs = $contentModel->countFaqs();
        $totalReviews = $reviewModel->countForStaff('all');
        $totalComments = $commentModel->countAll();
        $totalContacts = $contactModel->countAll();
        $allUsers = $this->userModel->getAll();
        $totalUsers = count($allUsers);
        $staffCount = count(array_filter($allUsers, static function ($u) {
            return (int) $u['role'] === Permission::ROLE_STAFF;
        }));
        $recentOrders = $orderModel->search(['page' => 1, 'per_page' => 5])['items'];

        require __DIR__ . '/../Views/Backends/dashboard.php';
    }

    public function users()
    {
        $pageTitle = 'Quản lý tài khoản & Phân quyền';
        $activeAdminPage = 'users';

        $users = $this->userModel->getAll();
        $currentAdminId = (int) $this->currentUser['id'];
        $success = $_SESSION['admin_success'] ?? null;
        $error = $_SESSION['admin_error'] ?? null;
        unset($_SESSION['admin_success'], $_SESSION['admin_error']);

        require __DIR__ . '/../Views/Backends/users/index.php';
    }

    public function updateUser()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
            $_SESSION['admin_error'] = 'Yêu cầu không hợp lệ hoặc phiên đã hết hạn.';
            redirect('index.php?controller=admin&action=users');
        }

        $id = (int) ($_POST['id'] ?? 0);
        $role = (int) ($_POST['role'] ?? -1);
        $status = (int) ($_POST['status'] ?? -1);

        if ($id === (int) $this->currentUser['id']) {
            $_SESSION['admin_error'] = 'Bạn không thể tự thay đổi vai trò hoặc khóa chính tài khoản của mình.';
        } elseif ($id <= 0 || !$this->userModel->findById($id)) {
            $_SESSION['admin_error'] = 'Không tìm thấy tài khoản cần cập nhật.';
        } elseif (!in_array($role, [Permission::ROLE_ADMIN, Permission::ROLE_MEMBER, Permission::ROLE_STAFF], true)
            || !in_array($status, [0, 1], true)) {
            $_SESSION['admin_error'] = 'Vai trò hoặc trạng thái không hợp lệ.';
        } else {
            $this->userModel->updateRoleAndStatus($id, $role, $status);
            $_SESSION['admin_success'] = 'Đã cập nhật phân quyền & trạng thái cho tài khoản #' . $id . '.';
        }

        redirect('index.php?controller=admin&action=users');
    }

    public function settings()
    {
        $pageTitle = 'Cấu hình website';
        $activeAdminPage = 'settings';
        $success = null;
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_verify()) {
                $error = 'Phiên gửi biểu mẫu không hợp lệ. Vui lòng thử lại.';
            } else {
                $companyName = trim($_POST['company_name'] ?? '');
                $companySlogan = trim($_POST['company_slogan'] ?? '');
                $companyPhone = trim($_POST['company_phone'] ?? '');
                $companyEmail = trim($_POST['company_email'] ?? '');
                $companyAddress = trim($_POST['company_address'] ?? '');
                $companyHours = trim($_POST['company_hours'] ?? '');
                $companyIntro = trim($_POST['company_intro'] ?? '');

                if ($companyName === '') {
                    $error = 'Tên công ty không được để trống.';
                } elseif ($companyEmail !== '' && !filter_var($companyEmail, FILTER_VALIDATE_EMAIL)) {
                    $error = 'Địa chỉ email công ty không hợp lệ.';
                } else {
                    $uploadData = [];

                    // Xử lý xóa hoặc tải lên Logo
                    if (!empty($_POST['remove_logo'])) {
                        delete_upload_image($this->settingModel->get('company_logo'), 'company');
                        $uploadData['company_logo'] = '';
                    } elseif (!empty($_FILES['company_logo']['name'])) {
                        $uploadError = null;
                        $logoFile = upload_image($_FILES['company_logo'], 'company', $uploadError);
                        if ($uploadError !== null) {
                            $error = $uploadError;
                        } elseif ($logoFile !== null) {
                            delete_upload_image($this->settingModel->get('company_logo'), 'company');
                            $uploadData['company_logo'] = $logoFile;
                        }
                    }

                    // Xử lý xóa hoặc tải lên Favicon
                    if ($error === null) {
                        if (!empty($_POST['remove_favicon'])) {
                            delete_upload_image($this->settingModel->get('company_favicon'), 'company');
                            $uploadData['company_favicon'] = '';
                        } elseif (!empty($_FILES['company_favicon']['name'])) {
                            $uploadError = null;
                            $favFile = upload_image($_FILES['company_favicon'], 'company', $uploadError, true);
                            if ($uploadError !== null) {
                                $error = $uploadError;
                            } elseif ($favFile !== null) {
                                delete_upload_image($this->settingModel->get('company_favicon'), 'company');
                                $uploadData['company_favicon'] = $favFile;
                            }
                        }
                    }

                    if ($error === null) {
                        $saveData = array_merge([
                            'company_name' => $companyName,
                            'company_slogan' => $companySlogan,
                            'company_phone' => $companyPhone,
                            'company_email' => $companyEmail,
                            'company_address' => $companyAddress,
                            'company_hours' => $companyHours,
                            'company_intro' => $companyIntro,
                        ], $uploadData);

                        $this->settingModel->saveMultiple($saveData, $this->currentUser['id']);
                        $success = 'Đã lưu cấu hình website và tải lên hình ảnh thành công!';
                    }
                }
            }
        }

        $settings = $this->settingModel->getAll();

        require __DIR__ . '/../Views/Backends/settings/index.php';
    }

    public function pricing()
    {
        $pageTitle = 'Quản lý bảng giá';
        $activeAdminPage = 'pricing';

        $plans = $this->pricingModel->getAll();
        $editingPlan = null;
        if (!empty($_GET['edit'])) {
            $editingPlan = $this->pricingModel->findById((int) $_GET['edit']);
        }

        $success = $_SESSION['admin_success'] ?? null;
        $error = $_SESSION['admin_error'] ?? null;
        unset($_SESSION['admin_success'], $_SESSION['admin_error']);

        require __DIR__ . '/../Views/Backends/pricing/index.php';
    }

    public function savePricing()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
            $_SESSION['admin_error'] = 'Yêu cầu không hợp lệ hoặc đã hết hạn.';
            redirect('index.php?controller=admin&action=pricing');
        }

        $id = (int) ($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $price = (float) ($_POST['price'] ?? 0);
        $billingCycle = trim($_POST['billing_cycle'] ?? 'tháng');
        $description = trim($_POST['description'] ?? '');
        $features = trim($_POST['features'] ?? '');
        $isFeatured = !empty($_POST['is_featured']) ? 1 : 0;
        $sortOrder = (int) ($_POST['sort_order'] ?? 1);
        $status = (int) ($_POST['status'] ?? 1);

        if ($name === '') {
            $_SESSION['admin_error'] = 'Tên gói dịch vụ không được để trống.';
        } elseif ($price < 0) {
            $_SESSION['admin_error'] = 'Giá dịch vụ không được là số âm.';
        } else {
            if ($id > 0) {
                $this->pricingModel->update($id, $name, $price, $billingCycle, $description, $features, $isFeatured, $sortOrder, $status);
                $_SESSION['admin_success'] = 'Đã cập nhật gói dịch vụ thành công!';
            } else {
                $this->pricingModel->create($name, $price, $billingCycle, $description, $features, $isFeatured, $sortOrder, $status);
                $_SESSION['admin_success'] = 'Đã thêm gói dịch vụ mới thành công!';
            }
        }

        redirect('index.php?controller=admin&action=pricing');
    }

    public function deletePricing()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
            $_SESSION['admin_error'] = 'Yêu cầu không hợp lệ hoặc đã hết hạn.';
            redirect('index.php?controller=admin&action=pricing');
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->pricingModel->delete($id);
            $_SESSION['admin_success'] = 'Đã xóa gói dịch vụ thành công.';
        }

        redirect('index.php?controller=admin&action=pricing');
    }
}
