<?php
$activeStaffPage = 'faqs';
require __DIR__ . '/../../Layouts/Backend/staff_header.php';
$st = (int) ($faq['status'] ?? 0);
?>

<div class="max-w-3xl">
    <?php if (!empty($error)): ?>
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <?= $escape($error) ?>
        </div>
    <?php endif; ?>

    <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm space-y-5">
        <div class="rounded-xl border border-blue-100 bg-blue-50/70 p-4 space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-blue-900">
                <span>
                    <strong>Người đặt câu hỏi:</strong>
                    <?= $escape($faq['asker_name'] ?: ($faq['creator_name'] ?: 'Khách hàng')) ?>
                    <?= !empty($faq['asker_email']) ? ' (' . $escape($faq['asker_email']) . ')' : '' ?>
                    <?php if (!empty($faq['created_at'])): ?> · <?= $escape(format_datetime($faq['created_at'])) ?><?php endif; ?>
                </span>
                <?php if (!empty($faq['category'])): ?>
                    <span class="rounded-full bg-white px-2.5 py-0.5 font-medium text-blue-700"><?= $escape($faq['category']) ?></span>
                <?php endif; ?>
            </div>
            <h2 class="text-base font-semibold text-gray-900"><?= $escape($faq['question']) ?></h2>
            <p class="text-xs text-gray-500">
                Trạng thái hiện tại:
                <?php if ($st === 0): ?>
                    <strong class="text-amber-700">Chờ trả lời</strong> (sẽ tự hiển thị công khai sau khi bạn lưu câu trả lời)
                <?php elseif ($st === 1): ?>
                    <strong class="text-emerald-700">Đang hiển thị công khai</strong>
                <?php else: ?>
                    <strong class="text-gray-600">Đang bị ẩn bởi Quản trị viên</strong>
                <?php endif; ?>
            </p>
        </div>

        <form method="post" action="index.php?controller=staff&amp;action=faq-update" class="space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $faq['id'] ?>">

            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700" for="faq-answer">
                    Nội dung trả lời của bạn <span class="text-red-500">*</span>
                </label>
                <textarea id="faq-answer" name="answer" rows="7" minlength="5" maxlength="10000" required
                          placeholder="Nhập câu trả lời chi tiết cho khách hàng..."
                          class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm focus:border-brand-500 focus:outline-none"><?= $escape($faq['answer'] ?? '') ?></textarea>
            </div>

            <div class="flex flex-wrap gap-3 pt-2">
                <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">
                    Lưu câu trả lời
                </button>
                <a href="index.php?controller=staff&amp;action=faqs"
                   class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Quay lại
                </a>
            </div>
        </form>
    </section>
</div>

<?php require __DIR__ . '/../../Layouts/Backend/footer.php'; ?>
