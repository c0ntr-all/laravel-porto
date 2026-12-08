<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Tests\Functional;

use App\Containers\AppSection\User\Models\User;
use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Containers\FinanceSection\Transaction\Enums\TransactionDirectionEnum;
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
        [$correspondent, $operationType] = $this->dictionaries('Пятёрочка', 'pyaterochka', 'Покупка', 'purchase');

        $response = $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/finance/transactions', [
                'amount' => '-1250.50',
                'correspondent_id' => $correspondent->id,
                'operation_type_id' => $operationType->id,
                'is_nfc' => true,
                'external_transaction_id' => 'ext-1',
                'card' => 'Visa Gold',
                'state' => 'executed',
                'payment_type' => 'payment',
                'balance_after_transaction' => '-300.00',
                'date' => '2026-11-27',
                'time' => '14:30',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.type', ContainerAliasEnum::FINANCE_TRANSACTION->value)
            ->assertJsonPath('data.attributes.amount', '-1250.50')
            ->assertJsonPath('data.attributes.direction', TransactionDirectionEnum::EXPENSE->value)
            ->assertJsonPath('data.attributes.is_nfc', true)
            ->assertJsonPath('data.attributes.external_transaction_id', 'ext-1')
            ->assertJsonPath('data.attributes.card', 'Visa Gold')
            ->assertJsonPath('data.attributes.state', 'executed')
            ->assertJsonPath('data.attributes.payment_type', 'payment')
            ->assertJsonPath('data.attributes.balance_after_transaction', '-300.00')
            ->assertJsonPath('data.attributes.correspondent_id', (string) $correspondent->id)
            ->assertJsonPath('data.attributes.operation_type_id', (string) $operationType->id)
            ->assertJsonPath('data.attributes.correspondent.name', 'Пятёрочка')
            ->assertJsonPath('data.attributes.operation_type.key', 'purchase')
            ->assertJsonPath('data.attributes.date', '2026-11-27')
            ->assertJsonPath('data.attributes.time', '14:30:00');

        $this->assertDatabaseHas('finance_transactions', [
            'user_id' => $this->user->id,
            'correspondent_id' => $correspondent->id,
            'operation_type_id' => $operationType->id,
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
        [$olderCorrespondent, $purchase] = $this->dictionaries('Магнит', 'magnit', 'Покупка', 'purchase');
        $older = Transaction::factory()->expense()->create([
            'user_id' => $this->user->id,
            'correspondent_id' => $olderCorrespondent->id,
            'operation_type_id' => $purchase->id,
            'date' => '2026-11-20',
        ]);

        [$incomeCorrespondent, $salary] = $this->dictionaries('ООО Ромашка', 'romashka', 'Зарплата', 'salary');
        Transaction::factory()->income()->create([
            'user_id' => $this->user->id,
            'correspondent_id' => $incomeCorrespondent->id,
            'operation_type_id' => $salary->id,
            'date' => '2026-11-25',
        ]);

        Transaction::factory()->create([
            'user_id' => User::factory(),
            'date' => '2026-11-26',
        ]);

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/transactions')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.has_more', false)
            ->assertJsonPath('data.0.attributes.correspondent.name', 'ООО Ромашка')
            ->assertJsonCount(2, 'data');

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/transactions?filter[direction]=income')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.operation_type.key', 'salary');

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/transactions?filter[operation_type]=purchase&filter[correspondent]=Маг')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (string) $older->id);

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/transactions/'.$older->id)
            ->assertOk()
            ->assertJsonPath('data.attributes.correspondent.name', 'Магнит');
    }

    public function test_user_can_soft_delete_transaction(): void
    {
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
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

    public function test_user_can_save_and_clear_transaction_note(): void
    {
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $this->actingAs($this->user, 'api')
            ->patchJson('/api/v1/finance/transactions/'.$transaction->id.'/note', [
                'note' => '  Оплата квартиры  ',
            ])
            ->assertOk()
            ->assertJsonPath('data.attributes.note', 'Оплата квартиры');

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/transactions/'.$transaction->id)
            ->assertOk()
            ->assertJsonPath('data.attributes.note', 'Оплата квартиры');

        $this->actingAs($this->user, 'api')
            ->patchJson('/api/v1/finance/transactions/'.$transaction->id.'/note', [
                'note' => '   ',
            ])
            ->assertOk()
            ->assertJsonPath('data.attributes.note', null);

        $other = Transaction::factory()->create([
            'user_id' => User::factory(),
        ]);

        $this->actingAs($this->user, 'api')
            ->patchJson('/api/v1/finance/transactions/'.$other->id.'/note', [
                'note' => 'чужая',
            ])
            ->assertNotFound();
    }

    public function test_transaction_update_is_not_available(): void
    {
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $this->actingAs($this->user, 'api')
            ->patchJson('/api/v1/finance/transactions/'.$transaction->id, [
                'amount' => '250.00',
            ])
            ->assertStatus(405);
    }

    public function test_signed_amount_defines_direction(): void
    {
        [$correspondent, $operationType] = $this->dictionaries('Пятёрочка', 'pyaterochka', 'Перевод', 'transfer');

        $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/finance/transactions', [
                'correspondent_id' => $correspondent->id,
                'operation_type_id' => $operationType->id,
                'date' => '2026-11-27',
            ])
            ->assertCreated()
            ->assertJsonPath('data.attributes.amount', null)
            ->assertJsonPath('data.attributes.direction', null);

        $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/finance/transactions', [
                'amount' => '10.00',
                'correspondent_id' => $correspondent->id,
                'operation_type_id' => $operationType->id,
                'date' => '2026-11-28',
            ])
            ->assertCreated()
            ->assertJsonPath('data.attributes.direction', TransactionDirectionEnum::INCOME->value);

        $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/finance/transactions', [
                'amount' => '0',
                'correspondent_id' => $correspondent->id,
                'operation_type_id' => $operationType->id,
                'date' => '2026-11-29',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('amount');

        $foreign = Correspondent::factory()->create([
            'user_id' => User::factory(),
        ]);

        $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/finance/transactions', [
                'amount' => '-10.00',
                'correspondent_id' => $foreign->id,
                'operation_type_id' => $operationType->id,
                'date' => '2026-11-27',
            ])
            ->assertUnprocessable();
    }

    public function test_guests_cannot_create_or_list_transactions(): void
    {
        $this->postJson('/api/v1/finance/transactions', [])->assertUnauthorized();
        $this->getJson('/api/v1/finance/transactions')->assertUnauthorized();
    }

    public function test_user_cannot_read_or_delete_another_users_transaction(): void
    {
        $transaction = Transaction::factory()->create([
            'user_id' => User::factory(),
        ]);

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/transactions/'.$transaction->id)
            ->assertNotFound();

        $this->actingAs($this->user, 'api')
            ->deleteJson('/api/v1/finance/transactions/'.$transaction->id)
            ->assertNotFound();

        $this->assertDatabaseHas('finance_transactions', [
            'id' => $transaction->id,
            'deleted_at' => null,
        ]);
    }

    /**
     * @return array{Correspondent, OperationType}
     */
    private function dictionaries(string $correspondentName, string $correspondentKey, string $operationName, string $operationKey): array
    {
        return [
            Correspondent::factory()->create([
                'user_id' => $this->user->id,
                'name' => $correspondentName,
                'key' => $correspondentKey,
            ]),
            OperationType::factory()->create([
                'user_id' => $this->user->id,
                'name' => $operationName,
                'key' => $operationKey,
            ]),
        ];
    }
}
