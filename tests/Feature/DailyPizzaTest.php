<?php

namespace Tests\Feature;

use App\Filament\Resources\DailyPizzaResource;
use App\Models\DailyPizza;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesStoreData;
use Tests\TestCase;

class DailyPizzaTest extends TestCase
{
    use CreatesStoreData;
    use RefreshDatabase;

    public function test_home_shows_todays_pizza_card_with_terms(): void
    {
        $this->travelTo('2026-12-21 12:00:00');
        $this->createOpenStore();
        $product = $this->createProductWithVariant();
        $product->update(['name' => 'Реджина']);

        DailyPizza::query()->create([
            'date' => '2026-12-21',
            'product_id' => $product->id,
            'discount_percent' => 30,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('data-daily-pizza-open', false)
            ->assertSee('21 дек, понеделник')
            ->assertSee('Пица на деня за 21 декември, понеделник - Реджина с -30%.')
            ->assertSee('Промоцията важи през целия работен ден и се отнася за цели пици, поръчани на място или по телефон.')
            ->assertSee('Промоцията не се комбинира с други наши промоции.');
    }

    public function test_card_is_hidden_on_other_days_and_when_inactive(): void
    {
        $this->travelTo('2026-12-22 12:00:00');
        $this->createOpenStore();
        $product = $this->createProductWithVariant();

        DailyPizza::query()->create(['date' => '2026-12-21', 'product_id' => $product->id]);
        DailyPizza::query()->create(['date' => '2026-12-22', 'product_id' => $product->id, 'is_active' => false]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('data-daily-pizza-open', false);
    }

    public function test_home_no_longer_lists_featured_products(): void
    {
        $this->createOpenStore();
        $this->createProductWithVariant()->update(['is_featured' => true]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Препоръчани продукти');
    }

    public function test_admin_can_open_daily_pizza_pages(): void
    {
        $this->createOpenStore();
        $product = $this->createProductWithVariant();
        $record = DailyPizza::query()->create(['date' => today(), 'product_id' => $product->id]);

        $this->actingAs(User::factory()->administrator()->create());

        $this->get(DailyPizzaResource::getUrl('index'))->assertOk()->assertSee($product->name);
        $this->get(DailyPizzaResource::getUrl('create'))->assertOk();
        $this->get(DailyPizzaResource::getUrl('edit', ['record' => $record]))->assertOk();
    }
}
