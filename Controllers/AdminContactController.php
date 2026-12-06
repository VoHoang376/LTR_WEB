<?php

require_once __DIR__ . '/../Models/ContactModel.php';

/**
 * Quản trị viên (role = 0): Theo dõi danh sách và xóa yêu cầu liên hệ khách hàng.
 * Trạng thái Đã phản hồi chỉ được cập nhật tự động khi Nhân viên CSKH gửi phản hồi thành công.
 */
class AdminContactController
{
    private $contactModel;

    public function __construct(PDO $db)
    {
        Permission::requireAdmin();
        $this->contactModel = new ContactModel($db);
    }

    public function index()
    {
        $pageTitle = 'Quản lý liên hệ';
        $activeAdminPage = 'contacts';

        $statusFilter = isset($_GET['status']) && $_GET['status'] !== '' ? (int) $_GET['status'] : null;
        $perPage = 10;
        $totalItems = $this->contactModel->countAll($statusFilter);
        $pagination = paginate($totalItems, $perPage, max(1, (int) ($_GET['page'] ?? 1)));
        $contacts = $this->contactModel->getPaginated($pagination['page'], $pagination['perPage'], $statusFilter);
        $allCount = $this->contactModel->countAll();
        $unprocessedCount = $this->contactModel->countUnprocessed();

        $flash = flash_get('admin_contacts');

        require __DIR__ . '/../Views/Backends/contacts/index.php';
    }

    public function delete()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
            flash_set('admin_contacts', 'Yêu cầu không hợp lệ hoặc phiên đã hết hạn.', 'danger');
            redirect('index.php?controller=admin&action=contacts');
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->contactModel->delete($id);
            flash_set('admin_contacts', 'Đã xóa liên hệ #' . $id . '.', 'success');
        }

        redirect('index.php?controller=admin&action=contacts');
    }
}
