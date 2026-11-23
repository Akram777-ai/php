<?php /** @var array $product */ ?>
<div class="card">
    <h1><?= e($product['name']) ?></h1>
    <dl>
        <dt>Артикул</dt><dd><?= e($product['sku']) ?></dd>
        <dt>Цена</dt><dd><?= e(money($product['price'])) ?> ₸</dd>
        <dt>Остаток</dt>
        <dd>
            <?php if ((int) $product['stock'] > 0): ?>
                <span class="badge in">в наличии: <?= (int) $product['stock'] ?> шт.</span>
            <?php else: ?>
                <span class="badge out">нет в наличии</span>
            <?php endif; ?>
        </dd>
    </dl>
    <div class="actions">
        <a class="btn secondary" href="/products">← К списку</a>
        <a class="btn" href="/products/<?= (int) $product['id'] ?>/edit">Изменить</a>
        <form class="inline" method="post" action="/products/<?= (int) $product['id'] ?>/delete"
              onsubmit="return confirm('Удалить товар?');">
            <?= csrf_field() ?>
            <button type="submit" class="danger">Удалить</button>
        </form>
    </div>
</div>
