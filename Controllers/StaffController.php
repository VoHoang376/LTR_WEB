<?php

require_once __DIR__ . '/../Models/ContactModel.php';
require_once __DIR__ . '/../Models/ContentModel.php';
require_once __DIR__ . '/../Models/ReviewModel.php';

/**
 * Kênh Nhân viên Chăm sóc Khách hàng (role = 2).
 *
 * Nguyên tắc phân quyền:
 *   - Nhân viên CSKH CHỈ có quyền trả lời và chỉnh sửa câu trả lời do CHÍNH MÌNH viết tại 3 mục:
 *       1. Giải quyết liên hệ khách hàng (contacts)
 *       2. Trả lời câu hỏi Hỏi/Đáp (faqs)
 *       3. Phản hồi đánh giá sản phẩm (reviews)
 *   - KHÔNG có quyền ẩn/xóa dữ liệu, thêm FAQ mới hay quản lý bình luận bài viết
 *     (toàn bộ các quyền kiểm duyệt đó thuộc Quản trị viên – role = 0).
 */
class StaffController
{
    private $staff;
    private $contactModel;
    private $contentModel;
    private $reviewModel;

    public function __construct(PDO $db)
    {
        $this->staff = Permission::requireStaff();
        $this->contactModel = new ContactModel($db);
        $this->contentModel = new ContentModel($db);
        $this->reviewModel = new ReviewModel($db);
    }

    public function dashboard()
    {
        $pageTitle = 'Bảng điều khiển CSKH';
        $activeStaffPage = 'dashboard';

        $unprocessedContacts = $this->contactModel->countUnprocessed();
        $totalContacts = $this->contactModel->countAll();
        $pendingFaqs = $this->contentModel->countPendingFaqs();
        $totalFaqs = $this->contentModel->countFaqs();
        $unrepliedReviews = $this->reviewModel->countUnreplied();
        $totalReviews = $this->reviewModel->countForStaff('all');

        $recentContacts = $this->contactModel->getPaginated(1, 5, 0);
        $recentPendingFaqs = $this->contentModel->getFaqs(5, 0, 0);
        $recentUnrepliedReviews = $this->reviewModel->getForStaff(5, 0, 'unreplied');

        require __DIR__ . '/../Views/Backends/staff/dashboard.php';
    }

    /* ===================================================== 1. Liên hệ KH */

    public function contacts()
    {
        $pageTitle = 'Giải quyết liên hệ khách hàng';
        $activeStaffPage = 'contacts';
        $currentStaffId = (int) $this->staff['id'];

        $statusFilter = isset($_GET['status']) && $_GET['status'] !== '' ? (int) $_GET['status'] : null;
        $perPage = 8;
        $totalItems = $this->contactModel->countAll($statusFilter);
        $pagination = paginate($totalItems, $perPage, max(1, (int) ($_GET['page'] ?? 1)));
        $contacts = $this->contactModel->getPaginated($pagination['page'], $pagination['perPage'], $statusFilter);
        $allCount = $this->contactModel->countAll();
        $unprocessedCount = $this->contactModel->countUnprocessed();

        $flash = flash_get('staff');

        require __DIR__ . '/../Views/Backends/staff/contacts.php';
    }

    public function replyContact()
    {
        $this->guardPost('index.php?controller=staff&action=contacts');

        $id = (int) ($_POST['id'] ?? 0);
        $replyMessage = trim((string) ($_POST['reply_message'] ?? ''));
        $contact = $id > 0 ? $this->contactModel->findById($id) : null;

        if (!$contact) {
            flash_set('staff', 'Không tìm thấy yêu cầu liên hệ.', 'danger');
        } elseif (!empty($contact['reply_message']) && (int) ($contact['handled_by'] ?? 0) !== (int) $this->staff['id']) {
            flash_set('staff', 'Liên hệ #' . $id . ' đã được nhân viên khác phản hồi. Bạn chỉ được sửa phản hồi của chính mình.', 'danger');
        } elseif (mb_strlen($replyMessage, 'UTF-8') < 5 || mb_strlen($replyMessage, 'UTF-8') > 3000) {
            flash_set('staff', 'Nội dung phản hồi phải có từ 5 đến 3.000 ký tự.', 'danger');
        } else {
            $this->contactModel->reply($id, $replyMessage, (int) $this->staff['id']);
            flash_set('staff', 'Đã lưu phản hồi cho liên hệ #' . $id . '.', 'success');
        }

        redirect('index.php?controller=staff&action=contacts');
    }

    /* ===================================================== 2. Hỏi / Đáp FAQ */

    public function faqs()
    {
        $pageTitle = 'Trả lời Hỏi / Đáp (FAQ)';
        $activeStaffPage = 'faqs';
        $currentStaffId = (int) $this->staff['id'];

        $statusFilter = isset($_GET['status']) && $_GET['status'] !== '' ? (int) $_GET['status'] : null;
        $perPage = 10;
        $totalItems = $this->contentModel->countFaqs($statusFilter);
        $pagination = paginate($totalItems, $perPage, max(1, (int) ($_GET['page'] ?? 1)));
        $faqs = $this->contentModel->getFaqs($pagination['perPage'], $pagination['offset'], $statusFilter);
        $allCount = $this->contentModel->countFaqs();
        $pendingCount = $this->contentModel->countPendingFaqs();

        $flash = flash_get('staff');

        require __DIR__ . '/../Views/Backends/staff/faqs.php';
    }

    public function faqEdit()
    {
        $id = (int) ($_GET['id'] ?? 0);
        $faq = $id > 0 ? $this->contentModel->findFaq($id) : null;
        if (!$faq) {
            flash_set('staff', 'Không tìm thấy câu hỏi.', 'danger');
            redirect('index.php?controller=staff&action=faqs');
        }

        $hasAnswer = trim((string) ($faq['answer'] ?? '')) !== '';
        if ($hasAnswer && (int) ($faq['answered_by'] ?? 0) !== (int) $this->staff['id']) {
            flash_set('staff', 'Câu hỏi #' . $id . ' đã được trả lời bởi người khác. Bạn chỉ được sửa câu trả lời của chính mình.', 'danger');
            redirect('index.php?controller=staff&action=faqs');
        }

        $error = null;
        $pageTitle = $hasAnswer ? 'Chỉnh sửa câu trả lời FAQ #' . $id : 'Trả lời câu hỏi FAQ #' . $id;
        $activeStaffPage = 'faqs';

        require __DIR__ . '/../Views/Backends/staff/faq_form.php';
    }

    public function faqUpdate()
    {
        $this->guardPost('index.php?controller=staff&action=faqs');

        $id = (int) ($_POST['id'] ?? 0);
        $faq = $id > 0 ? $this->contentModel->findFaq($id) : null;
        if (!$faq) {
            flash_set('staff', 'Không tìm thấy câu hỏi.', 'danger');
            redirect('index.php?controller=staff&action=faqs');
        }

        $hasAnswer = trim((string) ($faq['answer'] ?? '')) !== '';
        if ($hasAnswer && (int) ($faq['answered_by'] ?? 0) !== (int) $this->staff['id']) {
            flash_set('staff', 'Câu hỏi #' . $id . ' đã được trả lời bởi người khác. Bạn chỉ được sửa câu trả lời của chính mình.', 'danger');
            redirect('index.php?controller=staff&action=faqs');
        }

        $answer = trim((string) ($_POST['answer'] ?? ''));
        $error = null;
        if (mb_strlen($answer, 'UTF-8') < 5 || mb_strlen($answer, 'UTF-8') > 10000) {
            $error = 'Nội dung câu trả lời phải có từ 5 đến 10.000 ký tự.';
        }

        if ($error !== null) {
            http_response_code(422);
            $faq['answer'] = $answer;
            $pageTitle = $hasAnswer ? 'Chỉnh sửa câu trả lời FAQ #' . $id : 'Trả lời câu hỏi FAQ #' . $id;
            $activeStaffPage = 'faqs';
            require __DIR__ . '/../Views/Backends/staff/faq_form.php';
            return;
        }

        $this->contentModel->answerFaq($id, $answer, (int) $this->staff['id']);

        flash_set('staff', 'Đã lưu câu trả lời cho câu hỏi #' . $id . '.', 'success');
        redirect('index.php?controller=staff&action=faqs');
    }

    /* ============================================= 3. Phản hồi Sản phẩm */

    public function reviews()
    {
        $pageTitle = 'Phản hồi sản phẩm';
        $activeStaffPage = 'reviews';
        $currentStaffId = (int) $this->staff['id'];

        $filter = (string) ($_GET['filter'] ?? 'all');
        if (!in_array($filter, ['all', 'unreplied', 'approved', 'hidden'], true)) {
            $filter = 'all';
        }

        $perPage = 10;
        $totalItems = $this->reviewModel->countForStaff($filter);
        $pagination = paginate($totalItems, $perPage, max(1, (int) ($_GET['page'] ?? 1)));
        $reviews = $this->reviewModel->getForStaff($pagination['perPage'], $pagination['offset'], $filter);
        $allCount = $this->reviewModel->countForStaff('all');
        $unrepliedCount = $this->reviewModel->countUnreplied();

        $flash = flash_get('staff');

        require __DIR__ . '/../Views/Backends/staff/reviews.php';
    }

    public function replyReview()
    {
        $this->guardPost('index.php?controller=staff&action=reviews');

        $id = (int) ($_POST['id'] ?? 0);
        $reply = trim((string) ($_POST['staff_reply'] ?? ''));
        $review = $id > 0 ? $this->reviewModel->findById($id) : null;

        if (!$review) {
            flash_set('staff', 'Không tìm thấy đánh giá sản phẩm.', 'danger');
        } elseif (!empty($review['staff_reply']) && (int) ($review['replied_by'] ?? 0) !== (int) $this->staff['id']) {
            flash_set('staff', 'Đánh giá #' . $id . ' đã được nhân viên khác phản hồi. Bạn chỉ được sửa phản hồi của chính mình.', 'danger');
        } elseif (mb_strlen($reply, 'UTF-8') < 3 || mb_strlen($reply, 'UTF-8') > 2000) {
            flash_set('staff', 'Nội dung phản hồi sản phẩm phải có từ 3 đến 2.000 ký tự.', 'danger');
        } else {
            $this->reviewModel->reply($id, $reply, (int) $this->staff['id']);
            flash_set('staff', 'Đã lưu phản hồi CSKH cho đánh giá #' . $id . '.', 'success');
        }

        redirect('index.php?controller=staff&action=reviews');
    }

    /* ======================================================= Helpers */

    private function guardPost($redirectUrl)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
            flash_set('staff', 'Yêu cầu không hợp lệ hoặc phiên đã hết hạn.', 'danger');
            redirect($redirectUrl);
        }
    }
}
