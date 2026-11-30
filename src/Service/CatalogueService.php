<?php

declare(strict_types=1);

namespace Kcabor\Service;

use Kcabor\Collection;
use Kcabor\KcaborObject;

/**
 * Categories, products, stock and bulk catalogue sync for a linked store. Scope catalogue:read / catalogue:write.
 */
final class CatalogueService extends AbstractService
{
    public function categories(string $storeId, array $options = []): Collection
    {
        return $this->list('stores/'.self::id($storeId).'/categories', [], $options);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function createCategory(string $storeId, array $params, array $options = []): KcaborObject
    {
        return $this->post('stores/'.self::id($storeId).'/categories', $params, $options);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function updateCategory(string $storeId, string $categoryId, array $params, array $options = []): KcaborObject
    {
        return $this->patch('stores/'.self::id($storeId).'/categories/'.self::id($categoryId), $params, $options);
    }

    public function deleteCategory(string $storeId, string $categoryId, array $options = []): KcaborObject
    {
        return $this->delete('stores/'.self::id($storeId).'/categories/'.self::id($categoryId), $options);
    }

    /**
     * @param  array<string, mixed>  $params  limit, starting_after, category_id, q...
     */
    public function products(string $storeId, array $params = [], array $options = []): Collection
    {
        return $this->list('stores/'.self::id($storeId).'/products', $params, $options);
    }

    public function product(string $storeId, string $productId, array $options = []): KcaborObject
    {
        return $this->get('stores/'.self::id($storeId).'/products/'.self::id($productId), [], $options);
    }

    /**
     * @param  array<string, mixed>  $params  name, price (kobo), external_id, category_id, images...
     */
    public function createProduct(string $storeId, array $params, array $options = []): KcaborObject
    {
        return $this->post('stores/'.self::id($storeId).'/products', $params, $options);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function updateProduct(string $storeId, string $productId, array $params, array $options = []): KcaborObject
    {
        return $this->patch('stores/'.self::id($storeId).'/products/'.self::id($productId), $params, $options);
    }

    public function deleteProduct(string $storeId, string $productId, array $options = []): KcaborObject
    {
        return $this->delete('stores/'.self::id($storeId).'/products/'.self::id($productId), $options);
    }

    /**
     * @param  array{in_stock?: bool, quantity?: int, until?: string}  $params
     */
    public function updateStock(string $storeId, string $productId, array $params, array $options = []): KcaborObject
    {
        return $this->patch('stores/'.self::id($storeId).'/products/'.self::id($productId).'/stock', $params, $options);
    }

    /**
     * @param  array{items: list<array<string, mixed>>}  $params
     */
    public function bulkStock(string $storeId, array $params, array $options = []): KcaborObject
    {
        return $this->patch('stores/'.self::id($storeId).'/stock', $params, $options);
    }

    /**
     * Upsert (or replace) the catalogue in one call; per-item results arrive with catalogue.sync.completed.
     *
     * @param  array<string, mixed>  $params  mode, categories, products...
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function sync(string $storeId, array $params, array $options = []): KcaborObject
    {
        return $this->post('stores/'.self::id($storeId).'/catalogue/sync', $params, $options);
    }

    public function syncs(string $storeId, array $options = []): Collection
    {
        return $this->list('stores/'.self::id($storeId).'/catalogue/syncs', [], $options);
    }

    public function retrieveSync(string $storeId, string $syncId, array $options = []): KcaborObject
    {
        return $this->get('stores/'.self::id($storeId).'/catalogue/syncs/'.self::id($syncId), [], $options);
    }
}
