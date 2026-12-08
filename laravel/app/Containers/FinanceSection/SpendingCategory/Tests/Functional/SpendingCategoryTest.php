<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\Tests\Functional;

use App\Containers\AppSection\User\Models\User;
use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Containers\FinanceSection\SpendingCategory\Models\SpendingCategory;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Ship\Enums\ContainerAliasEnum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SpendingCategoryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_user_can_create_update_list_and_delete_spending_category(): void
    {
        $created = $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/finance/spending-categories', [
                'name' => '  Продукты  ',
                'icon' => 'shopping_cart',
            ]);

        $created->assertCreated()
            ->assertJsonPath('data.type', ContainerAliasEnum::FINANCE_SPENDING_CATEGORY->value)
            ->assertJsonPath('data.attributes.name', 'Продукты')
            ->assertJsonPath('data.attributes.icon', 'shopping_cart');

        $id = $created->json('data.id');

        $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/finance/spending-categories', [
                'name' => 'Продукты',
                'icon' => 'shopping_cart',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->actingAs($this->user, 'api')
            ->patchJson('/api/v1/finance/spending-categories/'.$id, [
                'name' => 'Еда',
                'icon' => 'restaurant',
            ])
            ->assertOk()
            ->assertJsonPath('data.attributes.name', 'Еда')
            ->assertJsonPath('data.attributes.icon', 'restaurant');

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/spending-categories')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.name', 'Еда');

        $correspondent = Correspondent::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $this->actingAs($this->user, 'api')
            ->putJson('/api/v1/finance/spending-assignments', [
                'spending_category_id' => (int) $id,
                'spendable_type' => ContainerAliasEnum::FINANCE_CORRESPONDENT->value,
                'spendable_id' => $correspondent->id,
            ])
            ->assertOk();

        $this->actingAs($this->user, 'api')
            ->deleteJson('/api/v1/finance/spending-categories/'.$id)
            ->assertOk();

        $this->assertDatabaseMissing('finance_spending_categories', ['id' => $id]);
        $this->assertDatabaseMissing('finance_spending_assignments', [
            'spendable_type' => ContainerAliasEnum::FINANCE_CORRESPONDENT->value,
            'spendable_id' => $correspondent->id,
        ]);
        $this->assertDatabaseHas('finance_correspondents', ['id' => $correspondent->id]);
    }

    public function test_assignment_on_correspondent_is_inherited_and_transaction_can_override_it(): void
    {
        $products = SpendingCategory::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Продукты',
            'icon' => 'shopping_cart',
        ]);
        $fuel = SpendingCategory::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Бензин',
            'icon' => 'local_gas_station',
        ]);
        $shop = Correspondent::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Пятёрочка',
        ]);
        $bank = Correspondent::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Банк',
        ]);

        $inherited = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'correspondent_id' => $shop->id,
            'amount' => -100,
            'date' => '2026-11-02',
        ]);
        $override = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'correspondent_id' => $shop->id,
            'amount' => -40,
            'date' => '2026-11-03',
        ]);
        $plain = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'correspondent_id' => $bank->id,
            'amount' => -15,
            'date' => '2026-11-04',
        ]);
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'correspondent_id' => $bank->id,
            'amount' => 500,
            'date' => '2026-11-05',
        ]);

        $this->actingAs($this->user, 'api')
            ->putJson('/api/v1/finance/spending-assignments', [
                'spending_category_id' => $products->id,
                'spendable_type' => ContainerAliasEnum::FINANCE_CORRESPONDENT->value,
                'spendable_id' => $shop->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.attributes.spending_category.name', 'Продукты');

        $this->actingAs($this->user, 'api')
            ->putJson('/api/v1/finance/spending-assignments', [
                'spending_category_id' => $fuel->id,
                'spendable_type' => ContainerAliasEnum::FINANCE_TRANSACTION->value,
                'spendable_id' => $override->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.attributes.spending_category.source', 'transaction')
            ->assertJsonPath('data.attributes.spending_category.name', 'Бензин');

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/transactions/'.$inherited->id)
            ->assertOk()
            ->assertJsonPath('data.attributes.spending_category.name', 'Продукты')
            ->assertJsonPath('data.attributes.spending_category.source', 'correspondent');

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/transactions?filter[spending_category_id]='.$products->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (string) $inherited->id);

        $summary = $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/transactions/summary?filter[date_from]=2026-11-01&filter[date_to]=2026-11-30')
            ->assertOk();

        $categories = collect($summary->json('data.categories'))->keyBy('name');
        $this->assertSame('100.00', $categories['Продукты']['amount']);
        $this->assertSame(1, $categories['Продукты']['count']);
        $this->assertSame('40.00', $categories['Бензин']['amount']);
        $this->assertSame('15.00', $categories['Без вида']['amount']);
        $this->assertFalse($categories->contains(fn (array $item): bool => $item['amount'] === '500.00'));

        $this->actingAs($this->user, 'api')
            ->putJson('/api/v1/finance/spending-assignments', [
                'spending_category_id' => null,
                'spendable_type' => ContainerAliasEnum::FINANCE_TRANSACTION->value,
                'spendable_id' => $override->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.attributes.spending_category.name', 'Продукты')
            ->assertJsonPath('data.attributes.spending_category.source', 'correspondent');

        $this->assertSame(0, DB::table('finance_spending_assignments')
            ->where('spendable_type', ContainerAliasEnum::FINANCE_TRANSACTION->value)
            ->where('spendable_id', $override->id)
            ->count());

        $this->actingAs($this->user, 'api')
            ->putJson('/api/v1/finance/spending-assignments', [
                'spending_category_id' => $products->id,
                'spendable_type' => ContainerAliasEnum::FINANCE_TRANSACTION->value,
                'spendable_id' => $plain->id,
            ])
            ->assertOk();

        $foreign = Transaction::factory()->create([
            'user_id' => User::factory(),
        ]);

        $this->actingAs($this->user, 'api')
            ->putJson('/api/v1/finance/spending-assignments', [
                'spending_category_id' => $products->id,
                'spendable_type' => ContainerAliasEnum::FINANCE_TRANSACTION->value,
                'spendable_id' => $foreign->id,
            ])
            ->assertNotFound();
    }

    public function test_guest_cannot_manage_spending_categories(): void
    {
        $this->getJson('/api/v1/finance/spending-categories')->assertUnauthorized();
        $this->postJson('/api/v1/finance/spending-categories', [])->assertUnauthorized();
        $this->putJson('/api/v1/finance/spending-assignments', [])->assertUnauthorized();
    }
}
