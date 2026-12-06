<?php

/** Quản trị viên (role = 0): Quản lý, ẩn/hiện chủ động và xóa phản hồi sản phẩm. */
$pageTitle = 'Quản lý phản hồi sản phẩm';
$activeAdminPage = 'reviews';
require __DIR__ . '/../../Layouts/Backend/header.php';
?>

<div class="space-y-6">
    <?php if (!empty($flash)): ?>
        <div class="rounded-xl border px-4 py-3 text-sm <?= $flash['type'] === 'danger' ? 'border-red-200 bg-red-50 text-red-800' : 'border-green-200 bg-green-50 text-green-800' ?>" role="status">
            <?= $escape($flash['message']) ?>
        </div>
    <?php endif; ?>

    <p class="text-xs text-gray-500">
        Quản trị viên có quyền <strong>Ẩn</strong> hoặc <strong>Xóa vĩnh viễn</strong> các đánh giá/phản hồi sản phẩm vi phạm. Việc trả lời trực tiếp cho khách hàng do Nhân viên CSKH đảm nhiệm.
    </p>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="index.php?controller=admin&amp;action=reviews"
                class="rounded-lg px-3 py-1.5 text-xs font-medium <?= $filter === 'all' ? 'bg-brand-500 text-white' : 'border border-gray-200 bg-white text-gray-700 hover:bg-gray-50' ?>">
                Tất cả (<?= (int) $allCount ?>)
            </a>
            <a href="index.php?controller=admin&amp;action=reviews&amp;filter=approved"
                class="rounded-lg px-3 py-1.5 text-xs font-medium <?= $filter === 'approved' ? 'bg-emerald-600 text-white' : 'border border-emerald-200 bg-white text-emerald-700 hover:bg-emerald-50' ?>">
                Đang hiển thị (<?= (int) $approvedCount ?>)
            </a>
            <a href="index.php?controller=admin&amp;action=reviews&amp;filter=hidden"
                class="rounded-lg px-3 py-1.5 text-xs font-medium <?= $filter === 'hidden' ? 'bg-gray-700 text-white' : 'border border-gray-200 bg-white text-gray-600 hover:bg-gray-50' ?>">
                Đã ẩn (<?= (int) $hiddenCount ?>)
            </a>
            <a href="index.php?controller=admin&amp;action=reviews&amp;filter=unreplied"
                class="rounded-lg px-3 py-1.5 text-xs font-medium <?= $filter === 'unreplied' ? 'bg-amber-500 text-white' : 'border border-amber-200 bg-white text-amber-700 hover:bg-amber-50' ?>">
                Chưa CSKH phản hồi (<?= (int) $unrepliedCount ?>)
            </a>
        </div>
        <span class="text-xs text-gray-500">
            Trang <?= (int) $pagination['page'] ?> / <?= (int) $pagination['totalPages'] ?> (<?= (int) $pagination['total'] ?> đánh giá)
        </span>
    </div>

    <div class="space-y-4">
        <?php if (empty($reviews)): ?>
            <div class="rounded-2xl border border-gray-200 bg-white p-8 text-center text-sm text-gray-400">
                Chưa có đánh giá sản phẩm nào trong mục này.
            </div>
        <?php else: ?>
            <?php foreach ($reviews as $review): ?>
                <?php $st = (int) $review['status']; ?>
                <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 pb-3">
                        <div>
                            <a href="index.php?controller=product&amp;action=show&amp;slug=<?= rawurlencode($review['product_slug']) ?>#reviews"
                                target="_blank" rel="noopener"
                                class="text-sm font-semibold text-brand-500 hover:underline">
                                <?= $escape($review['product_name']) ?> &nearr;
                            </a>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                                <span class="font-mono text-gray-400">#<?= (int) $review['id'] ?></span>
                                <span class="font-semibold text-amber-500"><?= str_repeat('★', (int) $review['rating']) . str_repeat('☆', 5 - (int) $review['rating']) ?></span>
                                <span class="font-medium text-gray-800"><?= $escape($review['author_name']) ?></span>
                                <span class="text-gray-400">(<?= $escape($review['author_email']) ?>)</span>
                                <span class="text-gray-400">· <?= $escape(format_datetime($review['created_at'])) ?></span>
                                <?php if ($st === 1): ?>
                                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">Đang hiển thị</span>
                                <?php else: ?>
                                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-600">Đã ẩn</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <form method="post" action="index.php?controller=admin&amp;action=review-status" class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $review['id'] ?>">
                                <input type="hidden" name="status" value="<?= $st === 1 ? 2 : 1 ?>">
                                <button type="submit"
                                    class="rounded border <?= $st === 1 ? 'border-amber-300 text-amber-800 hover:bg-amber-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50' ?> px-2.5 py-1 text-xs font-medium">
                                    <?= $st === 1 ? 'Ẩn' : 'Hiển thị lại' ?>
                                </button>
                            </form>
                            <form method="post" action="index.php?controller=admin&amp;action=review-delete" class="inline"
                                data-confirm="Bạn có chắc muốn xóa vĩnh viễn đánh giá này?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $review['id'] ?>">
                                <button type="submit" class="rounded border border-red-200 px-2.5 py-1 text-xs text-red-600 hover:bg-red-50">
                                    Xóa
                                </button>
                            </form>
                        </div>
                    </div>

                    <p class="mt-3 rounded-xl bg-gray-50 p-3.5 text-sm text-gray-700" style="white-space: pre-line;">
                        <?= $escape($review['comment']) ?>
                    </p>

                    <?php if (!empty($review['staff_reply'])): ?>
                        <div class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3.5 text-sm text-emerald-900">
                            <p class="text-xs font-semibold text-emerald-700 mb-1">
                                Phản hồi của CSKH<?= !empty($review['staff_name']) ? ' (' . $escape($review['staff_name']) . ')' : '' ?><?= !empty($review['replied_at']) ? ' · ' . $escape(format_datetime($review['replied_at'])) : '' ?>:
                            </p>
                            <p style="white-space: pre-line;"><?= $escape($review['staff_reply']) ?></p>
                        </div>
                    <?php else: ?>
                        <p class="mt-2.5 text-xs italic text-gray-400">Chưa có phản hồi từ Nhân viên CSKH.</p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if ($pagination['totalPages'] > 1): ?>
        <nav class="flex items-center justify-between pt-2" aria-label="Phân trang">
            <span class="text-xs text-gray-500">Trang <?= (int) $pagination['page'] ?> / <?= (int) $pagination['totalPages'] ?></span>
            <div class="flex gap-1">
                <?php for ($i = 1; $i <= $pagination['totalPages']; $i++): ?>
                    <a href="<?= $escape(query_url(['page' => $i])) ?>"
                        class="rounded-lg px-3 py-1.5 text-xs font-medium <?= $i === $pagination['page'] ? 'bg-brand-500 text-white' : 'border border-gray-200 bg-white text-gray-700' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
            </div>
        </nav>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../Layouts/Backend/footer.php'; ?>