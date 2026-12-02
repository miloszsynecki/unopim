<?php

use Illuminate\Testing\TestResponse;
use Webkul\Product\Models\Product;

/*
 * The product list folds variants under their parent: a parent row carries
 * `variants_count` and loads its variants with `filters[parent]`. Searching
 * or filtering by a product property lists matching variants directly.
 */

beforeEach(function () {
    config(['elasticsearch.enabled' => false]);

    $this->loginAsAdmin();
});

function foldingGrid(array $data = []): TestResponse
{
    return test()->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->json('GET', route('admin.catalog.products.index'), $data + [
            'pagination' => ['page' => 1, 'per_page' => 50],
        ])->assertOk();
}

it('lists the parent with its variant count and hides the variants', function () {
    $parent = Product::factory()->configurable()->withVariantProduct()->create(['sku' => 'fold-parent']);
    $variants = Product::where('parent_id', $parent->id)->pluck('sku');

    expect($variants)->not->toBeEmpty();

    $records = collect(foldingGrid(['filters' => ['sku' => ['fold-parent']]])->json('records'));
    $all = collect(foldingGrid()->json('records'));

    expect($all->pluck('sku'))->toContain('fold-parent')
        ->and($all->pluck('sku')->intersect($variants))->toBeEmpty()
        ->and($all->firstWhere('sku', 'fold-parent')['variants_count'])->toBe($variants->count())
        ->and($records->pluck('sku')->all())->toBe(['fold-parent']);
});

it('keeps variants folded under filters that do not look for a product', function () {
    $parent = Product::factory()->configurable()->withVariantProduct()->create(['sku' => 'fold-typed']);

    $skus = collect(foldingGrid(['filters' => ['type' => ['simple']]])->json('records'))->pluck('sku');

    expect($skus->intersect(Product::where('parent_id', $parent->id)->pluck('sku')))->toBeEmpty();
});

it('loads the variants of an expanded parent', function () {
    $parent = Product::factory()->configurable()->withVariantProduct()->create(['sku' => 'fold-open']);

    $skus = collect(foldingGrid(['filters' => ['parent' => ['fold-open']]])->json('records'))->pluck('sku')->all();

    expect($skus)->toEqualCanonicalizing(Product::where('parent_id', $parent->id)->pluck('sku')->all());
});

it('finds a variant by its own sku', function () {
    $parent = Product::factory()->configurable()->withVariantProduct()->create(['sku' => 'fold-search']);
    $variant = Product::where('parent_id', $parent->id)->value('sku');

    $skus = collect(foldingGrid(['filters' => ['sku' => [$variant]]])->json('records'))->pluck('sku')->all();

    expect($skus)->toContain($variant);
});
