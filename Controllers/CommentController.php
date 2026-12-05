<?php

require_once __DIR__ . '/../Models/CommentModel.php';

/**
 * Quản trị viên (role = 0): Quản lý, gỡ (ẩn), khôi phục và xóa bình luận bài viết.
 */
class CommentController
{
    private $commentModel;

    public function __construct(PDO $db)
    {
        Permission::requireAdmin();
        $this->commentModel = new CommentModel($db);
    }

    public function adminIndex()
    {
        $statusFilter = isset($_GET['status']) && $_GET['status'] !== '' ? (int) $_GET['status'] : null;
        if ($statusFilter !== null && !in_array($statusFilter, [CommentModel::STATUS_APPROVED, CommentModel::STATUS_HIDDEN], true)) {
            $statusFilter = null;
        }

        $perPage = 12;
        $totalItems = $this->commentModel->countAll($statusFilter);
        $pagination = paginate($totalItems, $perPage, max(1, (int) ($_GET['page'] ?? 1)));
        $comments = $this->commentModel->getAllComments($pagination['perPage'], $pagination['offset'], $statusFilter);
        $visibleCount = $this->commentModel->countVisible();
        $hiddenCount = $this->commentModel->countHidden();
        $allCount = $this->commentModel->countAll();

        $flash = flash_get('admin_comments');
        $pageTitle = 'Quản lý bình luận bài viết';
        $activeAdminPage = 'comments';

        require __DIR__ . '/../Views/Backends/comments/index.php';
    }

    public function updateStatus()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
            flash_set('admin_comments', 'Yêu cầu cập nhật không hợp lệ hoặc phiên đã hết hạn.', 'danger');
            redirect('index.php?controller=admin&action=comments');
        }

        $id = (int) ($_POST['id'] ?? 0);
        $status = (int) ($_POST['status'] ?? CommentModel::STATUS_HIDDEN);

        if ($id > 0 && in_array($status, [CommentModel::STATUS_APPROVED, CommentModel::STATUS_HIDDEN], true)) {
            $this->commentModel->updateCommentStatus($id, $status);
            $msg = $status === CommentModel::STATUS_HIDDEN
                ? 'Đã gỡ (ẩn) bình luận #' . $id . ' khỏi bài viết.'
                : 'Đã khôi phục hiển thị bình luận #' . $id . '.';
            flash_set('admin_comments', $msg, 'success');
        } else {
            flash_set('admin_comments', 'Dữ liệu trạng thái không hợp lệ.', 'danger');
        }

        redirect('index.php?controller=admin&action=comments');
    }

    public function delete()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
            flash_set('admin_comments', 'Yêu cầu xóa không hợp lệ hoặc phiên đã hết hạn.', 'danger');
            redirect('index.php?controller=admin&action=comments');
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->commentModel->deleteComment($id);
            flash_set('admin_comments', 'Đã xóa vĩnh viễn bình luận #' . $id . '.', 'success');
        }

        redirect('index.php?controller=admin&action=comments');
    }
}
