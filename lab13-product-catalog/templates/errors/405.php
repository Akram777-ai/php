<?php /** @var array $allowed */ ?>
<div class="card">
    <h1>405 — метод не разрешён</h1>
    <p>Для этого адреса допустимы методы: <strong><?= e(implode(', ', $allowed)) ?></strong>.</p>
    <p><a class="btn" href="/products">К списку товаров</a></p>
</div>
