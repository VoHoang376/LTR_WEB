<?php

require_once __DIR__ . '/../Models/ReviewModel.php';

/**
 * Quản trị viên (role = 0): Quản lý & kiểm duyệt phản hồi / đánh giá sản phẩm.
 *   - Xem toàn bộ đánh giá kèm phản hồi của Nhân viên CSKH
 *   - Ẩn (status = 2) hoặc Hiển thị (status = 1) phản hồi chủ động
 *   - Xóa vĩnh viễn đánh giá / phản hồi vi phạm
 */
class AdminReviewController
{
    private $reviewModel;

    public function __construct(PDO $db)
    {
        Permission::requireAdmin();
        $this->reviewModel = new ReviewModel($db);
    }

    public function index()
    {
        $filter = (string) ($_GET['filter'] ?? 'all');
        if (!in_array($filter, ['all', 'approved', 'hidden', 'unreplied'], true)) {
            $filter = 'all';
        }

        $perPage = 10;
        $totalItems = $this->reviewModel->countForStaff($filter);
        $pagination = paginate($totalItems, $perPage, max(1, (int) ($_GET['page'] ?? 1)));
        $reviews = $this->reviewModel->getForStaff($pagination['perPage'], $pagination['offset'], $filter);

        $allCount = $this->reviewModel->countForStaff('all');
        $approvedCount = $this->reviewModel->countForStaff('approved');
        $hiddenCount = $this->reviewModel->countForStaff('hidden');
        $unrepliedCount = $this->reviewModel->countUnreplied();

        $flash = flash_get('admin_reviews');
        $pageTitle = 'Quản lý phản hồi sản phẩm';
        $activeAdminPage = 'reviews';

        require __DIR__ . '/../Views/Backends/reviews/index.php';
    }

    public function updateStatus()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
            flash_set('admin_reviews', 'Yêu cầu cập nhật không hợp lệ hoặc phiên đã hết hạn.', 'danger');
            redirect('index.php?controller=admin&action=reviews');
        }

        $id = (int) ($_POST['id'] ?? 0);
        $status = (int) ($_POST['status'] ?? ReviewModel::STATUS_HIDDEN);

        if ($id > 0 && in_array($status, [ReviewModel::STATUS_APPROVED, ReviewModel::STATUS_HIDDEN], true)) {
            $this->reviewModel->updateStatus($id, $status);
            $msg = $status === ReviewModel::STATUS_HIDDEN
                ? 'Đã ẩn đánh giá sản phẩm #' . $id . '.'
                : 'Đã hiển thị lại đánh giá sản phẩm #' . $id . '.';
            flash_set('admin_reviews', $msg, 'success');
        } else {
            flash_set('admin_reviews', 'Dữ liệu trạng thái không hợp lệ.', 'danger');
        }

        redirect('index.php?controller=admin&action=reviews');
    }

    public function delete()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
            flash_set('admin_reviews', 'Yêu cầu xóa không hợp lệ hoặc phiên đã hết hạn.', 'danger');
            redirect('index.php?controller=admin&action=reviews');
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->reviewModel->delete($id);
            flash_set('admin_reviews', 'Đã xóa vĩnh viễn đánh giá sản phẩm #' . $id . '.', 'success');
        }

        redirect('index.php?controller=admin&action=reviews');
    }
}
