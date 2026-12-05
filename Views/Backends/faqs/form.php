<?php
$activeAdminPage = 'faqs';
$formAction = $isEdit
    ? 'index.php?controller=adminFaq&action=update'
    : 'index.php?controller=adminFaq&action=store';
require __DIR__ . '/../../Layouts/Backend/header.php';
?>
<div class="max-w-3xl">
    <?php if ($error !== null): ?>
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <?= $escape($error) ?>
        </div>
    <?php endif; ?>

    <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm md:p-6">
        <?php if ($isEdit && (!empty($faq['asker_name']) || !empty($faq['staff_name']))): ?>
            <div class="mb-5 rounded-xl border border-blue-100 bg-blue-50/70 px-4 py-3 text-xs text-blue-900 space-y-1">
                <?php if (!empty($faq['asker_name'])): ?>
                    <p>
                        <strong>Người đặt câu hỏi:</strong> <?= $escape($faq['asker_name']) ?>
                        <?= !empty($faq['asker_email']) ? ' (' . $escape($faq['asker_email']) . ')' : '' ?>
                    </p>
                <?php endif; ?>
                <?php if (!empty($faq['staff_name'])): ?>
                    <p><strong>Người trả lời gần nhất:</strong> <?= $escape($faq['staff_name']) ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <form id="faq-form" method="post" action="<?= $escape($formAction) ?>" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?= (int) $faq['id'] ?>">
            <?php endif; ?>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700" for="question">Câu hỏi <span class="text-red-500">*</span></label>
                <input class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm"
                       id="question" name="question" type="text"
                       value="<?= $escape($faq['question']) ?>" minlength="5" maxlength="255" required>
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700" for="answer">Câu trả lời</label>
                <textarea class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm"
                          id="answer" name="answer" rows="7" maxlength="10000"
                          placeholder="Nhập câu trả lời (bắt buộc nếu chọn trạng thái Hiển thị)..."><?= $escape($faq['answer'] ?? '') ?></textarea>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700" for="category">Danh mục</label>
                    <input class="w-full rounded-lg border border-gray-300 bg-transparent px-3.5 py-2.5 text-sm"
                           id="category" name="category" type="text"
                           value="<?= $escape($faq['category'] ?? '') ?>" maxlength="100"
                           placeholder="Bảo hành, Thanh toán...">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700" for="sort_order">Thứ tự hiển thị</label>
                    <input class="w-full rounded-lg border border-gray-300 bg-transparent px-3.5 py-2.5 text-sm"
                           id="sort_order" name="sort_order" type="number" min="0" max="2147483647"
                           value="<?= (int) $faq['sort_order'] ?>" required>
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700" for="status">Trạng thái</label>
                    <select class="w-full rounded-lg border border-gray-300 bg-transparent px-3.5 py-2.5 text-sm" id="status" name="status" required>
                        <option value="1" <?= (int) $faq['status'] === 1 ? 'selected' : '' ?>>Hiển thị công khai</option>
                        <option value="0" <?= (int) $faq['status'] === 0 ? 'selected' : '' ?>>Chờ trả lời</option>
                        <option value="2" <?= (int) $faq['status'] === 2 ? 'selected' : '' ?>>Ẩn</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap gap-3 pt-2">
                <button class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600" type="submit">Lưu</button>
                <a class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                   href="index.php?controller=adminFaq&amp;action=index">Quay lại</a>
            </div>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../../Layouts/Backend/footer.php'; ?>
