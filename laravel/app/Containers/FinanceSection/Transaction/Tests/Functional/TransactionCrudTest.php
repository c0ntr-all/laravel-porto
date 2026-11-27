<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Tests\Functional;

use App\Containers\AppSection\User\Models\User;
use App\Containers\FinanceSection\Transaction\Enums\TransactionDirectionEnum;
use App\Containers\FinanceSection\Transaction\Enums\TransactionOperationTypeEnum;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TransactionCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_user_can_create_transaction(): void
    {
        $response = $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/finance/transactions', [
                'amount' => '1250.50',
                'direction' => TransactionDirectionEnum::EXPENSE->value,
                'counterparty' => '  Пятёрочка  ',
                'operation_type' => TransactionOperationTypeEnum::PURCHASE->value,
                'occurred_on' => '2026-11-27',
                'occurred_time' => '14:30',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.type', ContainerAliasEnum::FINANCE_TRANSACTION->value)
            ->assertJsonPath('data.attributes.amount', '1250.50')
            ->assertJsonPath('data.attributes.direction', TransactionDirectionEnum::EXPENSE->value)
            ->assertJsonPath('data.attributes.counterparty', 'Пятёрочка')
            ->assertJsonPath('data.attributes.operation_type', TransactionOperationTypeEnum::PURCHASE->value)
            ->assertJsonPath('data.attributes.occurred_on', '2026-11-27')
            ->assertJsonPath('data.attributes.occurred_time', '14:30:00');

        $this->assertDatabaseHas('finance_transactions', [
            'user_id' => $this->user->id,
            'counterparty' => 'Пятёрочка',
            'direction' => TransactionDirectionEnum::EXPENSE->value,
        ]);

        $this->assertSame(1, DB::table('activity_use_case_logs')->where([
            'user_id' => $this->user->id,
            'loggable_type' => ContainerAliasEnum::FINANCE_TRANSACTION->value,
            'loggable_id' => (string) $response->json('data.id'),
            'event_type' => EventTypesEnum::CREATED->value,
        ])->count());
    }

    public function test_user_can_list_filter_and_open_own_transaction(): void
    {
        $older = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'direction' => TransactionDirectionEnum::EXPENSE,
            'operation_type' => TransactionOperationTypeEnum::PURCHASE,
            'counterparty' => 'Магнит',
            'occurred_on' => '2026-11-20',
        ]);
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'direction' => TransactionDirectionEnum::INCOME,
            'operation_type' => TransactionOperationTypeEnum::SALARY,
            'counterparty' => 'ООО Ромашка',
            'occurred_on' => '2026-11-25',
        ]);
        Transaction::factory()->create([
            'user_id' => User::factory(),
            'counterparty' => 'Чужая',
            'occurred_on' => '2026-11-26',
        ]);

        $list = $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/transactions');

        $list->assertOk()
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.has_more', false)
            ->assertJsonPath('data.0.attributes.counterparty', 'ООО Ромашка')
            ->assertJsonCount(2, 'data');

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/transactions?filter[direction]=income')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.operation_type', TransactionOperationTypeEnum::SALARY->value);

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/transactions/'.$older->id)
            ->assertOk()
            ->assertJsonPath('data.attributes.counterparty', 'Магнит');
    }

    public function test_user_can_update_transaction(): void
    {
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => '100.00',
            'direction' => TransactionDirectionEnum::EXPENSE,
            'counterparty' => 'Старое',
            'operation_type' => TransactionOperationTypeEnum::OTHER,
            'occurred_on' => '2026-11-01',
            'occurred_time' => null,
        ]);

        $this->actingAs($this->user, 'api')
            ->patchJson('/api/v1/finance/transactions/'.$transaction->id, [
                'amount' => '250.00',
                'counterparty' => 'Новое',
                'occurred_time' => '09:15:00',
            ])
            ->assertOk()
            ->assertJsonPath('data.attributes.amount', '250.00')
            ->assertJsonPath('data.attributes.counterparty', 'Новое')
            ->assertJsonPath('data.attributes.occurred_time', '09:15:00')
            ->assertJsonPath('data.attributes.direction', TransactionDirectionEnum::EXPENSE->value);
    }

    public function test_user_can_soft_delete_transaction(): void
    {
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'counterparty' => 'Удалить',
        ]);

        $this->actingAs($this->user, 'api')
            ->deleteJson('/api/v1/finance/transactions/'.$transaction->id)
            ->assertOk()
            ->assertJsonPath('meta.message', 'Transaction successfully deleted!');

        $this->assertSoftDeleted('finance_transactions', ['id' => $transaction->id]);

        $this->assertSame(1, DB::table('activity_use_case_logs')->where([
            'user_id' => $this->user->id,
            'loggable_type' => ContainerAliasEnum::FINANCE_TRANSACTION->value,
            'loggable_id' => (string) $transaction->id,
            'event_type' => EventTypesEnum::DELETED->value,
        ])->count());

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/transactions/'.$transaction->id)
            ->assertNotFound();
    }

    public function test_amount_and_direction_are_required(): void
    {
        $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/finance/transactions', [
                'counterparty' => 'Без суммы',
                'operation_type' => TransactionOperationTypeEnum::OTHER->value,
                'occurred_on' => '2026-11-27',
            ])
            ->assertUnprocessable();
    }

    public function test_guests_cannot_create_or_list_transactions(): void
    {
        $this->postJson('/api/v1/finance/transactions', [
            'amount' => '10.00',
            'direction' => TransactionDirectionEnum::EXPENSE->value,
            'counterparty' => 'Секрет',
            'operation_type' => TransactionOperationTypeEnum::OTHER->value,
            'occurred_on' => '2026-11-27',
        ])->assertUnauthorized();

        $this->getJson('/api/v1/finance/transactions')->assertUnauthorized();
    }

    public function test_user_cannot_read_or_change_another_users_transaction(): void
    {
        $transaction = Transaction::factory()->create([
            'user_id' => User::factory(),
            'counterparty' => 'Секрет',
        ]);

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/transactions/'.$transaction->id)
            ->assertNotFound();

        $this->actingAs($this->user, 'api')
            ->patchJson('/api/v1/finance/transactions/'.$transaction->id, [
                'counterparty' => 'Взлом',
            ])
            ->assertNotFound();

        $this->actingAs($this->user, 'api')
            ->deleteJson('/api/v1/finance/transactions/'.$transaction->id)
            ->assertNotFound();

        $this->assertDatabaseHas('finance_transactions', [
            'id' => $transaction->id,
            'counterparty' => 'Секрет',
            'deleted_at' => null,
        ]);
    }
}
