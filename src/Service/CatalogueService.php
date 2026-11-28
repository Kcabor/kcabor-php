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
    public function categories(string $storeId): Collection
    {
        return $this->list('stores/'.self::id($storeId).'/categories');
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function createCategory(string $storeId, array $params): KcaborObject
    {
        return $this->post('stores/'.self::id($storeId).'/categories', $params);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function updateCategory(string $storeId, string $categoryId, array $params): KcaborObject
    {
        return $this->patch('stores/'.self::id($storeId).'/categories/'.self::id($categoryId), $params);
    }

    public function deleteCategory(string $storeId, string $categoryId): KcaborObject
    {
        return $this->delete('stores/'.self::id($storeId).'/categories/'.self::id($categoryId));
    }

    /**
     * @param  array<string, mixed>  $params  limit, starting_after, category_id, q...
     */
    public function products(string $storeId, array $params = []): Collection
    {
        return $this->list('stores/'.self::id($storeId).'/products', $params);
    }

    public function product(string $storeId, string $productId): KcaborObject
    {
        return $this->get('stores/'.self::id($storeId).'/products/'.self::id($productId));
    }

    /**
     * @param  array<string, mixed>  $params  name, price (kobo), external_id, category_id, images...
     */
    public function createProduct(string $storeId, array $params): KcaborObject
    {
        return $this->post('stores/'.self::id($storeId).'/products', $params);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function updateProduct(string $storeId, string $productId, array $params): KcaborObject
    {
        return $this->patch('stores/'.self::id($storeId).'/products/'.self::id($productId), $params);
    }

    public function deleteProduct(string $storeId, string $productId): KcaborObject
    {
        return $this->delete('stores/'.self::id($storeId).'/products/'.self::id($productId));
    }

    /**
     * @param  array{in_stock?: bool, quantity?: int, until?: string}  $params
     */
    public function updateStock(string $storeId, string $productId, array $params): KcaborObject
    {
        return $this->patch('stores/'.self::id($storeId).'/products/'.self::id($productId).'/stock', $params);
    }

    /**
     * @param  array{items: list<array<string, mixed>>}  $params
     */
    public function bulkStock(string $storeId, array $params): KcaborObject
    {
        return $this->patch('stores/'.self::id($storeId).'/stock', $params);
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

    public function syncs(string $storeId): Collection
    {
        return $this->list('stores/'.self::id($storeId).'/catalogue/syncs');
    }

    public function retrieveSync(string $storeId, string $syncId): KcaborObject
    {
        return $this->get('stores/'.self::id($storeId).'/catalogue/syncs/'.self::id($syncId));
    }
}
