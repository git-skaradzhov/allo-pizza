<?php

namespace Tests\Feature;

use App\Enums\BannerPosition;
use App\Enums\OrderStatus;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PromoCode;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesStoreData;
use Tests\TestCase;

class ComboGiftPromotionTest extends TestCase
{
    use CreatesStoreData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        Mail::fake();
        $this->createOpenStore();
        $this->actingAs(Customer::factory()->create()->user);
    }

    protected function enableCombo(array $overrides = []): void
    {
        StoreSetting::current()->update(array_merge([
            'combo_promotion_enabled' => true,
            'combo_promotion_gift' => '1 л Pepsi',
            'combo_promotion_starts_at' => null,
            'combo_promotion_ends_at' => null,
            'bundle_promotion_enabled' => true,
        ], $overrides));
    }

    protected function makePizza(int $diameter = 30, float $price = 12.00): Product
    {
        $category = Category::query()->firstOrCreate(
            ['slug' => 'pizza'],
            ['name' => 'Пици', 'description' => 'Тест', 'is_active' => true, 'allows_extras' => true, 'sort_order' => 1],
        );

        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Пица '.$diameter,
            'slug' => 'pica-'.Str::random(8),
            'short_description' => 'Тест',
            'description' => 'Тест',
            'base_price' => $price,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        ProductVariant::query()->create([
            'product_id' => $product->id,
            'name' => $diameter.' см',
            'size_label' => $diameter.' см',
            'diameter' => $diameter,
            'price' => $price,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        return $product->fresh('variants', 'category');
    }

    protected function addToCart(Product $product, int $quantity): void
    {
        $this->post('/cart/add', [
            'product_id' => $product->id,
            'product_variant_id' => $product->variants->first()->id,
            'quantity' => $quantity,
        ])->assertRedirect(route('cart'));
    }

    protected function checkout(array $session = []): Order
    {
        $this->withSession($session)->post('/checkout', [
            'customer_name' => 'Тест',
            'customer_phone' => '0888000000',
            'delivery_type' => 'pickup',
        ])->assertRedirect();

        return Order::query()->latest('id')->firstOrFail();
    }

    public function test_two_30cm_pizzas_earn_the_gift_and_it_is_saved_on_the_order(): void
    {
        $this->enableCombo();
        $this->addToCart($this->makePizza(30, 10.00), 2);

        $this->get('/cart')->assertOk()
            ->assertSee('получавате подарък', false)
            ->assertSee('Подарък: 1 л Pepsi', false);
        $this->get('/checkout')->assertOk()->assertSee('Подарък: 1 л Pepsi', false);

        $order = $this->checkout();

        $this->assertSame('1 л Pepsi', $order->promo_gift);
        $this->assertEqualsWithDelta(20.0, (float) $order->total, 0.01);
        $this->assertEqualsWithDelta(0.0, (float) $order->discount, 0.01);

        $this->get(route('checkout.thanks', $order))->assertOk()->assertSee('1 л Pepsi');
    }

    public function test_one_30cm_pizza_shows_progress_and_earns_nothing(): void
    {
        $this->enableCombo();
        $this->addToCart($this->makePizza(30), 1);

        $this->get('/cart')->assertOk()->assertSee('добавете още', false)->assertSee('пица 30 см', false);

        $this->assertNull($this->checkout()->promo_gift);
    }

    public function test_other_sizes_do_not_count(): void
    {
        $this->enableCombo();
        $this->addToCart($this->makePizza(45), 2);

        $this->assertNull($this->checkout()->promo_gift);
    }

    public function test_no_gift_when_promotion_is_disabled_or_outside_its_dates(): void
    {
        $pizza = $this->makePizza(30);
        $this->addToCart($pizza, 2);

        StoreSetting::current()->update(['combo_promotion_enabled' => false]);
        $this->get('/cart')->assertOk()->assertDontSee('Комбо меню', false);

        $this->enableCombo(['combo_promotion_ends_at' => now()->subMinute()]);
        $this->get('/cart')->assertOk()->assertDontSee('Комбо меню', false);

        $this->enableCombo(['combo_promotion_starts_at' => now()->addDay()]);
        $this->assertNull($this->checkout()->promo_gift);
    }

    public function test_gift_is_not_combined_with_the_4_plus_1_bundle(): void
    {
        $this->enableCombo();
        $this->addToCart($this->makePizza(30, 10.00), 5);

        $this->get('/cart')->assertOk()->assertSee('не се комбинира с 4+1', false);

        $order = $this->checkout();

        $this->assertNull($order->promo_gift);
        $this->assertEqualsWithDelta(10.0, (float) $order->discount, 0.01);
    }

    public function test_gift_is_not_combined_with_a_promo_code(): void
    {
        $this->enableCombo();
        PromoCode::query()->create(['code' => 'PIZZA20', 'discount_percent' => 20, 'is_active' => true, 'used_count' => 0]);
        $this->addToCart($this->makePizza(30, 10.00), 2);

        $this->withSession(['promo_code' => 'PIZZA20'])->get('/cart')
            ->assertOk()->assertSee('не се комбинира с промо код', false);

        $order = $this->checkout(['promo_code' => 'PIZZA20']);

        $this->assertNull($order->promo_gift);
        $this->assertSame('PIZZA20', $order->promo_code);
    }

    public function test_badges_and_menu_strip_follow_the_switch(): void
    {
        $pizza = $this->makePizza(30);

        $this->get('/menu')->assertOk()->assertDontSee('🎁 Комбо', false);

        $this->enableCombo();

        $this->get('/menu')->assertOk()->assertSee('🎁 Комбо', false)->assertSee('/pages/kombo-menyu', false);
        $this->get(route('product.show', $pizza->slug))->assertOk()->assertSee('🎁 Комбо', false);
    }

    public function test_api_orders_get_the_gift_too(): void
    {
        $this->enableCombo();
        $pizza = $this->makePizza(30, 10.00);

        $this->postJson('/api/orders', [
            'customer_name' => 'Мария',
            'customer_phone' => '0899111222',
            'delivery_type' => 'pickup',
            'payment_method' => 'pay_at_store',
            'items' => [[
                'product_id' => $pizza->id,
                'product_variant_id' => $pizza->variants->first()->id,
                'quantity' => 2,
            ]],
        ])->assertCreated();

        $this->assertSame('1 л Pepsi', Order::query()->latest('id')->value('promo_gift'));
    }

    public function test_kitchen_alert_payload_includes_the_gift(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::New, 'promo_gift' => '1 л Pepsi']);

        $this->actingAs(User::factory()->administrator()->create())
            ->postJson(route('admin.kitchen.pending-orders'))
            ->assertOk()
            ->assertJsonPath('orders.0.id', $order->id)
            ->assertJsonPath('orders.0.promo_gift', '1 л Pepsi');
    }

    protected function makeBanner(string $title, ?string $linkedPromotion): Banner
    {
        return Banner::query()->create([
            'title' => $title,
            'image' => 'banners/test.webp',
            'image_only' => true,
            'button_url' => '/pages/kombo-menyu',
            'position' => BannerPosition::HomeSmallCards,
            'is_active' => true,
            'linked_promotion' => $linkedPromotion,
            'sort_order' => 0,
        ]);
    }

    public function test_linked_banner_follows_the_promotion_switch_and_dates(): void
    {
        $linked = $this->makeBanner('Комбо банер', Banner::PROMOTION_COMBO_GIFT);
        $plain = $this->makeBanner('Обикновен банер', null);

        $visible = fn (): array => Banner::query()->active()->pluck('id')->all();

        $this->assertSame([$plain->id], $visible());
        $this->assertFalse($linked->isLinkedPromotionRunning());

        $this->enableCombo();
        $this->assertEqualsCanonicalizing([$linked->id, $plain->id], $visible());
        $this->assertTrue($linked->isLinkedPromotionRunning());
        $this->getJson('/api/banners')->assertOk()->assertJsonFragment(['id' => $linked->id]);

        $this->enableCombo(['combo_promotion_ends_at' => now()->subMinute()]);
        $this->assertSame([$plain->id], $visible());
        $this->getJson('/api/banners')->assertOk()->assertJsonMissing(['id' => $linked->id]);

        $this->enableCombo(['combo_promotion_starts_at' => now()->addHour()]);
        $this->assertSame([$plain->id], $visible());
    }

    public function test_home_page_hides_linked_banner_when_promotion_is_off(): void
    {
        $this->makeBanner('Комбо банер', Banner::PROMOTION_COMBO_GIFT);

        $this->get('/')->assertOk()->assertDontSee('Комбо банер', false);

        $this->enableCombo();

        $this->get('/')->assertOk()->assertSee('Комбо банер', false);
    }
}
