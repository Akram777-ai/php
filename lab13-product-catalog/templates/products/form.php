<?php
/** Общая форма для режимов create и edit.
 *  @var string $mode     'create' | 'edit'
 *  @var array  $product  значения полей
 *  @var array  $errors   ошибки по полям */
$isEdit = $mode === 'edit';
$action = $isEdit ? '/products/' . (int) $product['id'] . '/edit' : '/products';
$fields = [
    'sku'   => 'Артикул (например, NB-1001)',
    'name'  => 'Название',
    'price' => 'Цена, ₸',
    'stock' => 'Остаток, шт.',
];
?>
<div class="card">
    <h1><?= $isEdit ? 'Редактирование товара' : 'Новый товар' ?></h1>

    <?php if ($errors !== []): ?>
        <div class="alert error">Форма содержит ошибки — исправьте их и повторите.</div>
    <?php endif; ?>

    <form method="post" action="<?= e($action) ?>" novalidate>
        <?= csrf_field() ?>
        <?php foreach ($fields as $name => $label): ?>
            <label><?= e($label) ?>
                <input type="text" name="<?= e($name) ?>" value="<?= e($product[$name] ?? '') ?>">
            </label>
            <?php if (isset($errors[$name])): ?>
                <p class="err"><?= e($errors[$name]) ?></p>
            <?php endif; ?>
        <?php endforeach; ?>

        <div class="actions">
            <button type="submit"><?= $isEdit ? 'Сохранить' : 'Добавить' ?></button>
            <a class="btn secondary" href="/products">Отмена</a>
        </div>
    </form>
</div>
