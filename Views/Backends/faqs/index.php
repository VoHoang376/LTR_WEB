<?php
$pageTitle = 'Quản lý Hỏi / Đáp (FAQ)';
$activeAdminPage = 'faqs';
require __DIR__ . '/../../Layouts/Backend/header.php';
?>

<div class="space-y-6">
    <?php if (!empty($message)): ?>
        <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
            <?= $escape($message) ?>
        </div>
    <?php endif; ?>

    <p class="text-xs text-gray-500">
        Quản trị viên có quyền thêm mới, chỉnh sửa, sắp xếp, ẩn/hiển thị và <strong>xóa vĩnh viễn</strong> các câu hỏi thường gặp.
    </p>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="index.php?controller=adminFaq&amp;action=index"
                class="rounded-lg px-3 py-1.5 text-xs font-medium <?= $statusFilter === null ? 'bg-brand-500 text-white' : 'border border-gray-200 bg-white text-gray-700 hover:bg-gray-50' ?>">
                Tất cả (<?= (int) $allCount ?>)
            </a>
            <a href="index.php?controller=adminFaq&amp;action=index&amp;status=0"
                class="rounded-lg px-3 py-1.5 text-xs font-medium <?= $statusFilter === 0 ? 'bg-amber-500 text-white' : 'border border-amber-200 bg-white text-amber-700 hover:bg-amber-50' ?>">
                Chờ trả lời (<?= (int) $pendingCount ?>)
            </a>
            <a href="index.php?controller=adminFaq&amp;action=index&amp;status=1"
                class="rounded-lg px-3 py-1.5 text-xs font-medium <?= $statusFilter === 1 ? 'bg-emerald-600 text-white' : 'border border-emerald-200 bg-white text-emerald-700 hover:bg-emerald-50' ?>">
                Đang hiển thị (<?= (int) $publishedCount ?>)
            </a>
            <a href="index.php?controller=adminFaq&amp;action=index&amp;status=2"
                class="rounded-lg px-3 py-1.5 text-xs font-medium <?= $statusFilter === 2 ? 'bg-gray-700 text-white' : 'border border-gray-200 bg-white text-gray-600 hover:bg-gray-50' ?>">
                Đã ẩn (<?= (int) $hiddenCount ?>)
            </a>
        </div>
        <a class="inline-flex items-center rounded-lg bg-brand-500 px-4 py-2 text-xs font-medium text-white hover:bg-brand-600"
            href="index.php?controller=adminFaq&amp;action=create">
            + Thêm câu hỏi mới
        </a>
    </div>

    <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-full text-left text-sm text-gray-600">
                <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-3.5" scope="col">Câu hỏi &amp; Người gửi</th>
                        <th class="px-4 py-3.5" scope="col">Chủ đề</th>
                        <th class="px-4 py-3.5" scope="col">Thứ tự</th>
                        <th class="px-4 py-3.5" scope="col">Người trả lời</th>
                        <th class="px-4 py-3.5" scope="col">Trạng thái</th>
                        <th class="px-4 py-3.5 text-right" scope="col">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($faqs)): ?>
                        <tr>
                            <td class="px-4 py-8 text-center text-gray-400" colspan="6">Chưa có câu hỏi nào trong mục này.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($faqs as $faq): ?>
                            <?php $st = (int) $faq['status']; ?>
                            <tr>
                                <td class="px-4 py-3.5 max-w-md">
                                    <div class="font-medium text-gray-800"><?= $escape($faq['question']) ?></div>
                                    <div class="mt-0.5 text-xs text-gray-400">
                                        Gửi bởi: <?= $escape($faq['asker_name'] ?: ($faq['creator_name'] ?: 'Quản trị viên')) ?>
                                        <?= !empty($faq['asker_email']) ? ' (' . $escape($faq['asker_email']) . ')' : '' ?>
                                    </div>
                                    <?php if (!empty($faq['answer'])): ?>
                                        <div class="mt-1 text-xs text-gray-500 truncate">Trả lời: <?= $escape(excerpt($faq['answer'], 90)) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-gray-600"><?= $escape($faq['category'] ?: '—') ?></td>
                                <td class="px-4 py-3.5 text-xs text-gray-600"><?= (int) $faq['sort_order'] ?></td>
                                <td class="px-4 py-3.5 text-xs text-gray-500 whitespace-nowrap"><?= $escape($faq['staff_name'] ?: '—') ?></td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <?php if ($st === 0): ?>
                                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">Chờ trả lời</span>
                                    <?php elseif ($st === 1): ?>
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">Đang hiển thị</span>
                                    <?php else: ?>
                                        <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">Đã ẩn</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-2">
                                        <a class="rounded border border-gray-200 px-2.5 py-1 text-xs font-medium text-brand-500 hover:bg-gray-50"
                                            href="index.php?controller=adminFaq&amp;action=edit&amp;id=<?= (int) $faq['id'] ?>">
                                            Sửa
                                        </a>
                                        <?php if ($st === 1): ?>
                                            <form method="post" action="index.php?controller=adminFaq&amp;action=status" class="inline">
                                                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                                <input type="hidden" name="id" value="<?= (int) $faq['id'] ?>">
                                                <input type="hidden" name="status" value="2">
                                                <button class="rounded border border-amber-300 px-2.5 py-1 text-xs font-medium text-amber-800 hover:bg-amber-50" type="submit">
                                                    Ẩn
                                                </button>
                                            </form>
                                        <?php elseif (!empty($faq['answer'])): ?>
                                            <form method="post" action="index.php?controller=adminFaq&amp;action=status" class="inline">
                                                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                                <input type="hidden" name="id" value="<?= (int) $faq['id'] ?>">
                                                <input type="hidden" name="status" value="1">
                                                <button class="rounded border border-emerald-200 px-2.5 py-1 text-xs font-medium text-emerald-700 hover:bg-emerald-50" type="submit">
                                                    Hiển thị
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="post" action="index.php?controller=adminFaq&amp;action=delete" class="inline"
                                            data-confirm="Bạn có chắc muốn xóa vĩnh viễn câu hỏi này?">
                                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                            <input type="hidden" name="id" value="<?= (int) $faq['id'] ?>">
                                            <button class="rounded border border-red-200 px-2.5 py-1 text-xs text-red-600 hover:bg-red-50" type="submit">
                                                Xóa
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="px-4 pb-4">
            <?php require __DIR__ . '/../partials/pagination.php'; ?>
        </div>
    </section>
</div>

<?php require __DIR__ . '/../../Layouts/Backend/footer.php'; ?>