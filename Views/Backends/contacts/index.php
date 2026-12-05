<?php
$pageTitle = 'Quản lý liên hệ';
$activeAdminPage = 'contacts';
require __DIR__ . '/../../Layouts/Backend/header.php';
?>

<div class="space-y-6">
    <?php if (!empty($flash)): ?>
        <div class="rounded-xl border px-4 py-3 text-sm <?= $flash['type'] === 'danger' ? 'border-red-200 bg-red-50 text-red-800' : 'border-green-200 bg-green-50 text-green-800' ?>" role="status">
            <?= $escape($flash['message']) ?>
        </div>
    <?php endif; ?>

    <p class="text-xs text-gray-500">
        Quản trị viên theo dõi danh sách liên hệ, kiểm tra nội dung đã phản hồi bởi Nhân viên CSKH, cập nhật trạng thái và xóa các liên hệ rác/spam.
    </p>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="index.php?controller=admin&amp;action=contacts"
               class="rounded-lg px-3 py-1.5 text-xs font-medium <?= $statusFilter === null ? 'bg-brand-500 text-white' : 'border border-gray-200 bg-white text-gray-700 hover:bg-gray-50' ?>">
                Tất cả (<?= (int) $allCount ?>)
            </a>
            <a href="index.php?controller=admin&amp;action=contacts&amp;status=0"
               class="rounded-lg px-3 py-1.5 text-xs font-medium <?= $statusFilter === 0 ? 'bg-amber-500 text-white' : 'border border-amber-200 bg-white text-amber-700 hover:bg-amber-50' ?>">
                Chưa xử lý (<?= (int) $unprocessedCount ?>)
            </a>
            <a href="index.php?controller=admin&amp;action=contacts&amp;status=1"
               class="rounded-lg px-3 py-1.5 text-xs font-medium <?= $statusFilter === 1 ? 'bg-emerald-600 text-white' : 'border border-emerald-200 bg-white text-emerald-700 hover:bg-emerald-50' ?>">
                Đã phản hồi
            </a>
        </div>
        <span class="text-xs text-gray-500">
            Trang <?= (int) $pagination['page'] ?> / <?= (int) $pagination['totalPages'] ?> (<?= (int) $pagination['total'] ?> liên hệ)
        </span>
    </div>

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600">
                <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-3.5">ID</th>
                        <th class="px-4 py-3.5">Khách hàng</th>
                        <th class="px-4 py-3.5">Nội dung &amp; Phản hồi CSKH</th>
                        <th class="px-4 py-3.5">Thời gian</th>
                        <th class="px-4 py-3.5">Trạng thái</th>
                        <th class="px-4 py-3.5 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($contacts)): ?>
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-gray-400">Chưa có liên hệ nào trong mục này.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($contacts as $contact): ?>
                            <tr>
                                <td class="px-4 py-3.5 font-mono text-xs text-gray-400">#<?= (int) $contact['id'] ?></td>
                                <td class="px-4 py-3.5">
                                    <div class="font-medium text-gray-800"><?= $escape($contact['fullname']) ?></div>
                                    <div class="text-xs text-gray-500"><?= $escape($contact['email']) ?></div>
                                    <?php if (!empty($contact['phone'])): ?>
                                        <div class="text-xs text-gray-400"><?= $escape($contact['phone']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3.5 max-w-md space-y-1.5">
                                    <p class="text-xs text-gray-700" style="white-space: pre-line;"><?= $escape($contact['message']) ?></p>
                                    <?php if (!empty($contact['reply_message'])): ?>
                                        <div class="rounded-lg border border-emerald-200 bg-emerald-50/70 px-3 py-2 text-xs text-emerald-900">
                                            <span class="font-semibold text-emerald-700">
                                                CSKH<?= !empty($contact['handler_name']) ? ' (' . $escape($contact['handler_name']) . ')' : '' ?>:
                                            </span>
                                            <?= $escape($contact['reply_message']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-gray-400 whitespace-nowrap">
                                    <?= $escape(format_datetime($contact['created_at'])) ?>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <?php if ((int) $contact['status'] === 1): ?>
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">Đã phản hồi</span>
                                    <?php else: ?>
                                        <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700">Chưa xử lý</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-2">
                                        <form method="post" action="index.php?controller=admin&amp;action=contact-status" class="inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $contact['id'] ?>">
                                            <input type="hidden" name="status" value="<?= (int) $contact['status'] === 1 ? 0 : 1 ?>">
                                            <button type="submit" class="rounded border border-gray-200 px-2.5 py-1 text-xs text-gray-600 hover:bg-gray-100">
                                                <?= (int) $contact['status'] === 1 ? 'Chưa xử lý' : 'Đã xử lý' ?>
                                            </button>
                                        </form>
                                        <form method="post" action="index.php?controller=admin&amp;action=contact-delete" class="inline"
                                              data-confirm="Bạn có chắc muốn xóa vĩnh viễn liên hệ này?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $contact['id'] ?>">
                                            <button type="submit" class="rounded border border-red-200 px-2.5 py-1 text-xs text-red-600 hover:bg-red-50">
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

        <?php if ($pagination['totalPages'] > 1): ?>
            <nav class="flex items-center justify-between border-t border-gray-200 bg-gray-50 px-5 py-3" aria-label="Phân trang">
                <span class="text-xs text-gray-500">Trang <?= (int) $pagination['page'] ?> / <?= (int) $pagination['totalPages'] ?></span>
                <div class="flex items-center gap-1">
                    <?php for ($i = 1; $i <= $pagination['totalPages']; $i++): ?>
                        <a href="<?= $escape(query_url(['page' => $i])) ?>"
                           class="rounded-lg px-3 py-1.5 text-xs font-medium <?= $i === $pagination['page'] ? 'bg-brand-500 text-white' : 'border border-gray-200 bg-white text-gray-700 hover:bg-gray-100' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                </div>
            </nav>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../../Layouts/Backend/footer.php'; ?>
