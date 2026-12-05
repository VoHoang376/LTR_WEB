<?php
$pageTitle = 'ThÃªm bÃ i viáº¿t má»›i';
$activeAdminPage = 'posts';
require __DIR__ . '/../../Layouts/Backend/header.php';
?>

<div class="max-w-4xl">
    <?php if (!empty($error)): ?>
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <?= $escape($error) ?>
        </div>
    <?php endif; ?>

    <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] md:p-6">
        <form method="post" action="index.php?controller=admin&amp;action=post-store" enctype="multipart/form-data" class="space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="MAX_FILE_SIZE" value="2097152">

            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300" for="post-title">
                    TiÃªu Ä‘á» bÃ i viáº¿t <span class="text-red-500">*</span>
                </label>
                <input type="text" id="post-title" name="title" value="<?= $escape($post['title']) ?>"
                    minlength="3" maxlength="255" required
                    class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm focus:border-brand-500 focus:outline-none">
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300" for="post-slug">
                        ÄÆ°á»ng dáº«n (Slug â€“ bá» trá»‘ng Ä‘á»ƒ tá»± sinh)
                    </label>
                    <input type="text" id="post-slug" name="slug" value="<?= $escape($post['slug']) ?>"
                        maxlength="255" placeholder="vi-du-bai-viet-moi"
                        class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm focus:border-brand-500 focus:outline-none">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300" for="post-status">
                        Tráº¡ng thÃ¡i
                    </label>
                    <select id="post-status" name="status"
                        class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm focus:border-brand-500 focus:outline-none">
                        <option value="1" <?= (string) $post['status'] === '1' ? 'selected' : '' ?>>Xuáº¥t báº£n ngay</option>
                        <option value="0" <?= (string) $post['status'] === '0' ? 'selected' : '' ?>>LÆ°u báº£n nhÃ¡p</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300" for="post-summary">
                    TÃ³m táº¯t ngáº¯n
                </label>
                <textarea id="post-summary" name="summary" rows="2"
                    class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm focus:border-brand-500 focus:outline-none"><?= $escape($post['summary']) ?></textarea>
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300" for="post-content">
                    Ná»™i dung chi tiáº¿t <span class="text-red-500">*</span>
                </label>
                <textarea id="post-content" name="content" rows="8" minlength="10" required
                    class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm focus:border-brand-500 focus:outline-none"><?= $escape($post['content']) ?></textarea>
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300" for="post-thumbnail">
                    áº¢nh Ä‘áº¡i diá»‡n (JPG, PNG, WebP â€“ tá»‘i Ä‘a 2 MB)
                </label>
                <input type="file" id="post-thumbnail" name="thumbnail" accept="image/jpeg,image/png,image/webp"
                    class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300" for="post-keywords">
                        Tá»« khÃ³a SEO (Meta Keywords)
                    </label>
                    <input type="text" id="post-keywords" name="meta_keywords" value="<?= $escape($post['meta_keywords']) ?>"
                        maxlength="255" placeholder="mÃ¡y in, giáº£i phÃ¡p vÄƒn phÃ²ng..."
                        class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm focus:border-brand-500 focus:outline-none">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300" for="post-meta-desc">
                        MÃ´ táº£ SEO (Meta Description)
                    </label>
                    <input type="text" id="post-meta-desc" name="meta_description" value="<?= $escape($post['meta_description']) ?>"
                        maxlength="320" placeholder="Tá»‘i Ä‘a 160â€“320 kÃ½ tá»± cho cÃ´ng cá»¥ tÃ¬m kiáº¿m"
                        class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm focus:border-brand-500 focus:outline-none">
                </div>
            </div>

            <div class="flex flex-wrap gap-3 pt-2">
                <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">
                    LÆ°u bÃ i viáº¿t
                </button>
                <a href="index.php?controller=admin&amp;action=posts"
                    class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Há»§y
                </a>
            </div>
        </form>
    </section>
</div>

<?php require __DIR__ . '/../../Layouts/Backend/footer.php'; ?>