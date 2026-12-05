<?php

require_once __DIR__ . '/../Models/ContactModel.php';

/**
 * Quản trị viên (role = 0): Quản lý, đổi trạng thái và xóa yêu cầu liên hệ khách hàng.
 * (Việc trực tiếp trả lời khách hàng thuộc Nhân viên CSKH trong StaffController.)
 */
class AdminContactController
{
    private $contactModel;
    private $currentUser;

    public function __construct(PDO $db)
    {
        $this->currentUser = Permission::requireAdmin();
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

    public function updateStatus()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
            flash_set('admin_contacts', 'Yêu cầu không hợp lệ hoặc phiên đã hết hạn.', 'danger');
            redirect('index.php?controller=admin&action=contacts');
        }

        $id = (int) ($_POST['id'] ?? 0);
        $newStatus = (int) ($_POST['status'] ?? 0);

        if ($id > 0 && in_array($newStatus, [0, 1], true)) {
            $this->contactModel->updateStatus($id, $newStatus, (int) $this->currentUser['id']);
            flash_set('admin_contacts', 'Đã cập nhật trạng thái liên hệ #' . $id . '.', 'success');
        } else {
            flash_set('admin_contacts', 'Dữ liệu cập nhật không hợp lệ.', 'danger');
        }

        redirect('index.php?controller=admin&action=contacts');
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
