<?php
/** @var array  $products
 *  @var string $q      строка поиска
 *  @var string $stock  фильтр по наличию: '', 'in', 'out' */
?>
<div class="card">
    <h1>Товары</h1>

    <form method="get" action="/products" class="filters">
        <label>Поиск
            <input type="text" name="q" value="<?= e($q) ?>" placeholder="Название или артикул">
        </label>
        <label>Наличие
            <select name="stock">
                <option value=""<?= $stock === '' ? ' selected' : '' ?>>Все</option>
                <option value="in"<?= $stock === 'in' ? ' selected' : '' ?>>В наличии</option>
                <option value="out"<?= $stock === 'out' ? ' selected' : '' ?>>Нет в наличии</option>
            </select>
        </label>
        <div class="actions">
            <button type="submit">Найти</button>
            <a class="btn secondary" href="/products">Сбросить</a>
            <a class="btn" href="/products/create">Добавить</a>
        </div>
    </form>

    <?php if ($products === []): ?>
        <p class="muted">Ничего не найдено.</p>
    <?php else: ?>
        <p class="muted">Найдено: <?= count($products) ?></p>
        <table>
            <thead>
            <tr>
                <th>Артикул</th>
                <th>Название</th>
                <th class="num">Цена, ₸</th>
                <th class="num">Остаток</th>
                <th>Действия</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td><?= e($product['sku']) ?></td>
                    <td><a href="/products/<?= (int) $product['id'] ?>"><?= e($product['name']) ?></a></td>
                    <td class="num"><?= e(money($product['price'])) ?></td>
                    <td class="num">
                        <?php if ((int) $product['stock'] > 0): ?>
                            <span class="badge in"><?= (int) $product['stock'] ?> шт.</span>
                        <?php else: ?>
                            <span class="badge out">нет</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="actions">
                            <a class="btn secondary" href="/products/<?= (int) $product['id'] ?>/edit">Изменить</a>
                            <form class="inline" method="post"
                                  action="/products/<?= (int) $product['id'] ?>/delete"
                                  onsubmit="return confirm('Удалить товар?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="danger">Удалить</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
