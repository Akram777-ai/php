<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Response;
use App\Repository\ProductRepository;
use App\Support\Csrf;
use App\Support\Flash;
use App\Validation\ProductValidator;
use App\View\Renderer;

/** Координирует HTTP-сценарии. Здесь нет ни SQL, ни HTML-разметки. */
final readonly class ProductController
{
    public function __construct(
        private ProductRepository $products,
        private Renderer $views,
    ) {}

    public function index(array $query = []): Response
    {
        $q = isset($query['q']) && is_string($query['q']) ? trim($query['q']) : '';
        $q = preg_match('/^.{0,100}/us', $q, $m) === 1 ? $m[0] : '';

        $stock = $query['stock'] ?? '';
        if (!in_array($stock, ['in', 'out'], true)) {
            $stock = '';
        }

        return Response::html($this->views->render('products/index', [
            'title' => 'Товары',
            'products' => $this->products->all($q, $stock),
            'q' => $q,
            'stock' => $stock,
        ]));
    }

    public function show(string $id): Response
    {
        $product = $this->products->find((int) $id);
        if ($product === null) {
            return $this->notFound();
        }

        return Response::html($this->views->render('products/show', [
            'title' => (string) $product['name'],
            'product' => $product,
        ]));
    }

    public function create(): Response
    {
        return $this->form('create', ['sku' => '', 'name' => '', 'price' => '', 'stock' => '0'], []);
    }

    public function store(array $input): Response
    {
        if (!Csrf::isValid($input['_csrf'] ?? null)) {
            return $this->forbidden();
        }

        [$errors, $data] = ProductValidator::validate($input);
        if (!isset($errors['sku']) && $this->products->skuExists($data['sku'])) {
            $errors['sku'] = 'Товар с таким артикулом уже существует.';
        }
        if ($errors !== []) {
            return $this->form('create', $data, $errors, 422);
        }

        $id = $this->products->create($data);
        Flash::success('Товар добавлен.');

        return Response::redirect('/products/' . $id);
    }

    public function edit(string $id): Response
    {
        $product = $this->products->find((int) $id);
        if ($product === null) {
            return $this->notFound();
        }

        return $this->form('edit', $product, []);
    }

    public function update(string $id, array $input): Response
    {
        if (!Csrf::isValid($input['_csrf'] ?? null)) {
            return $this->forbidden();
        }
        $productId = (int) $id;
        if ($this->products->find($productId) === null) {
            return $this->notFound();
        }

        [$errors, $data] = ProductValidator::validate($input);
        if (!isset($errors['sku']) && $this->products->skuExists($data['sku'], $productId)) {
            $errors['sku'] = 'Товар с таким артикулом уже существует.';
        }
        if ($errors !== []) {
            return $this->form('edit', ['id' => $productId] + $data, $errors, 422);
        }

        $this->products->update($productId, $data);
        Flash::success('Изменения сохранены.');

        return Response::redirect('/products/' . $productId);
    }

    public function destroy(string $id, array $input): Response
    {
        if (!Csrf::isValid($input['_csrf'] ?? null)) {
            return $this->forbidden();
        }
        $productId = (int) $id;
        if ($this->products->find($productId) === null) {
            return $this->notFound();
        }

        $this->products->delete($productId);
        Flash::success('Товар удалён.');

        return Response::redirect('/products');
    }

    private function form(string $mode, array $product, array $errors, int $status = 200): Response
    {
        return Response::html($this->views->render('products/form', [
            'title' => $mode === 'create' ? 'Новый товар' : 'Редактирование товара',
            'mode' => $mode,
            'product' => $product,
            'errors' => $errors,
        ]), $status);
    }

    private function notFound(): Response
    {
        return Response::html($this->views->render('errors/404', ['title' => 'Не найдено']), 404);
    }

    private function forbidden(): Response
    {
        return Response::html($this->views->render('errors/403', ['title' => 'Доступ запрещён']), 403);
    }
}
