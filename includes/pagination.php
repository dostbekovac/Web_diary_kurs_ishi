<?php
function showPagination($currentPage, $totalPages, $baseUrl) {
    if ($totalPages <= 1) return;
    ?>
    <div class="pagination">
        <?php if ($currentPage > 1): ?>
            <a href="<?= $baseUrl ?>&page=<?= $currentPage - 1 ?>" class="page-btn">← Oldingi</a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="<?= $baseUrl ?>&page=<?= $i ?>"
               class="page-btn <?= $i === $currentPage ? 'active' : '' ?>">
               <?= $i ?>
            </a>
        <?php endfor; ?>

        <?php if ($currentPage < $totalPages): ?>
            <a href="<?= $baseUrl ?>&page=<?= $currentPage + 1 ?>" class="page-btn">Keyingi →</a>
        <?php endif; ?>
    </div>
    <?php
}