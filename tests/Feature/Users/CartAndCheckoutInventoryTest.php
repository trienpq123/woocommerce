<?php

namespace Tests\Feature\Users;

use App\Enums\AttributeStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProductStatus;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttributeValues;
use App\Models\ProductVariants;
use App\Models\ProductVariantValues;
use App\Models\User;
use App\Services\Users\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartAndCheckoutInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_must_select_variant_for_variant_product(): void
    {
        $user = User::factory()->create();
        [$product] = $this->createVariantProduct();

        $response = $this->actingAs($user)->postJson('/cart/add', [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'status' => false,
            'message' => 'San pham nay co nhieu phien ban. Vui long chon phien ban truoc khi dat mua.',
        ]);
    }

    public function test_user_cannot_add_out_of_stock_variant(): void
    {
        $user = User::factory()->create();
        [$product, $inStockVariant, $outOfStockVariant] = $this->createVariantProduct();

        $response = $this->actingAs($user)->postJson('/cart/add', [
            'product_id' => $product->id,
            'product_variant_id' => $outOfStockVariant->id,
            'quantity' => 1,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'status' => false,
            'message' => 'San pham hien da het hang.',
        ]);
    }

    public function test_user_can_add_simple_product_without_variant(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'stock_quantity' => 8,
            'status' => ProductStatus::PUBLISHED,
        ]);

        $response = $this->actingAs($user)->postJson('/cart/add', [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $response->assertOk();
        $response->assertJson([
            'status' => true,
            'total' => 1,
        ]);
    }

    public function test_checkout_decrements_variant_stock_and_saves_variant_on_order(): void
    {
        $user = User::factory()->create();
        [$product, $inStockVariant] = $this->createVariantProduct();

        $this->actingAs($user);

        $order = app(CheckoutService::class)->createOrder([
            'full_name' => 'Variant Buyer',
            'phone_number' => '0900000000',
            'email_address' => 'variant@example.com',
            'address' => '123 Test Street',
            'payment_method' => PaymentMethod::COD->value,
            'total_amount' => 358000,
            'carts' => [
                [
                    'product_id' => $product->id,
                    'price' => 179000,
                    'quantity' => 2,
                    'variants' => [
                        'product_variant_id' => $inStockVariant->id,
                        'attributes' => $inStockVariant->name,
                    ],
                ],
            ],
        ]);

        $this->assertDatabaseHas('order_details', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_variant_id' => $inStockVariant->id,
            'quantity' => 2,
        ]);

        $this->assertSame(3, $inStockVariant->fresh()->stock);
    }

    public function test_checkout_decrements_simple_product_stock_quantity(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'stock_quantity' => 12,
            'status' => ProductStatus::PUBLISHED,
        ]);

        $this->actingAs($user);

        app(CheckoutService::class)->createOrder([
            'full_name' => 'Simple Buyer',
            'phone_number' => '0900000001',
            'email_address' => 'simple@example.com',
            'address' => '456 Test Street',
            'payment_method' => PaymentMethod::COD->value,
            'total_amount' => 300000,
            'carts' => [
                [
                    'product_id' => $product->id,
                    'price' => 100000,
                    'quantity' => 3,
                ],
            ],
        ]);

        $this->assertSame(9, (int) $product->fresh()->stock_quantity);
    }

    private function createVariantProduct(): array
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'status' => ProductStatus::PUBLISHED,
            'stock_quantity' => 0,
        ]);

        $color = Attribute::create([
            'name' => 'Color',
            'slug' => 'color',
            'status' => AttributeStatus::ACTIVE->value,
        ]);
        $storage = Attribute::create([
            'name' => 'Storage',
            'slug' => 'storage',
            'status' => AttributeStatus::ACTIVE->value,
        ]);

        $red = AttributeValue::create([
            'attribute_id' => $color->id,
            'name' => 'Red',
            'slug' => 'red',
        ]);
        $blue = AttributeValue::create([
            'attribute_id' => $color->id,
            'name' => 'Blue',
            'slug' => 'blue',
        ]);
        $storage64 = AttributeValue::create([
            'attribute_id' => $storage->id,
            'name' => '64GB',
            'slug' => '64gb',
        ]);
        $storage128 = AttributeValue::create([
            'attribute_id' => $storage->id,
            'name' => '128GB',
            'slug' => '128gb',
        ]);

        foreach ([$red, $blue] as $value) {
            ProductAttributeValues::create([
                'product_id' => $product->id,
                'attribute_id' => $color->id,
                'attribute_value_id' => $value->id,
            ]);
        }

        foreach ([$storage64, $storage128] as $value) {
            ProductAttributeValues::create([
                'product_id' => $product->id,
                'attribute_id' => $storage->id,
                'attribute_value_id' => $value->id,
            ]);
        }

        $inStockVariant = ProductVariants::create([
            'product_id' => $product->id,
            'price' => 199000,
            'sale_price' => 179000,
            'stock' => 5,
            'sku' => 'TEST-RED-64',
            'image' => 'https://placehold.co/600x400/fca5a5/7f1d1d?text=Variant+Do+64GB',
        ]);
        $outOfStockVariant = ProductVariants::create([
            'product_id' => $product->id,
            'price' => 229000,
            'sale_price' => 0,
            'stock' => 0,
            'sku' => 'TEST-BLUE-128',
            'image' => 'https://placehold.co/600x400/93c5fd/1e3a8a?text=Variant+Xanh+128GB',
        ]);

        foreach ([$red, $storage64] as $value) {
            ProductVariantValues::create([
                'product_variant_id' => $inStockVariant->id,
                'attribute_value_id' => $value->id,
            ]);
        }

        foreach ([$blue, $storage128] as $value) {
            ProductVariantValues::create([
                'product_variant_id' => $outOfStockVariant->id,
                'attribute_value_id' => $value->id,
            ]);
        }

        return [$product->fresh('productVariants.attributeValues.attribute'), $inStockVariant->fresh('attributeValues.attribute'), $outOfStockVariant->fresh('attributeValues.attribute')];
    }
}
