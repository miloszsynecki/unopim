<?php

use Webkul\Product\Models\Product;

/*
 * M2.13: the product page shows filled fields (plus required and variant-axis
 * ones) and hides the empty rest behind a toggle remembered in a cookie.
 */

beforeEach(function () {
    config(['app.product_fields_default' => 'filled']);
    $this->loginAsAdmin();
});

function editPage(?string $mode = null)
{
    $product = Product::factory()->simple()->create();
    $request = test();

    if ($mode) {
        $request = $request->withUnencryptedCookie('pim_product_fields', $mode);
    }

    return [$product, $request->get(route('admin.catalog.products.edit', $product->id))->assertOk()];
}

it('hides empty optional fields by default and offers to show them', function () {
    [$product, $response] = editPage();

    $response->assertSee($product->sku)
        ->assertSee(trans('admin::app.catalog.products.edit.fields.show-all'))
        ->assertSee(trim(explode(':count', trans('admin::app.catalog.products.edit.fields.show-empty'))[1]));
});

it('shows every field once "show all" is chosen', function () {
    [, $all] = editPage('all');
    [, $filled] = editPage('filled'); // explicit: test cookies carry over between requests

    $emptyLink = trim(explode(':count', trans('admin::app.catalog.products.edit.fields.show-empty'))[1]);

    $all->assertSee(trans('admin::app.catalog.products.edit.fields.show-filled'))->assertDontSee($emptyLink);

    expect(strlen($all->getContent()))->toBeGreaterThan(strlen($filled->getContent()));
});

it('shows every field by default where the install keeps upstream behaviour', function () {
    config(['app.product_fields_default' => 'all']);
    $product = Product::factory()->simple()->create();

    test()->get(route('admin.catalog.products.edit', $product->id))->assertOk()
        ->assertSee(trans('admin::app.catalog.products.edit.fields.show-filled'));
});
