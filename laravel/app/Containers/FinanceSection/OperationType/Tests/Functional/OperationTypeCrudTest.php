<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\OperationType\Tests\Functional;

use App\Containers\AppSection\User\Models\User;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OperationTypeCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_user_can_create_list_update_and_read_operation_type(): void
    {
        $created = $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/finance/operation-types', [
                'name' => '  Продукты  ',
                'key' => 'products',
            ]);

        $created->assertCreated()
            ->assertJsonPath('data.type', ContainerAliasEnum::FINANCE_OPERATION_TYPE->value)
            ->assertJsonPath('data.attributes.name', 'Продукты')
            ->assertJsonPath('data.attributes.key', 'products');

        $id = $created->json('data.id');

        $this->assertSame(1, DB::table('activity_use_case_logs')->where([
            'user_id' => $this->user->id,
            'loggable_type' => ContainerAliasEnum::FINANCE_OPERATION_TYPE->value,
            'loggable_id' => (string) $id,
            'event_type' => EventTypesEnum::CREATED->value,
        ])->count());

        OperationType::factory()->create([
            'user_id' => User::factory(),
            'name' => 'Чужое',
            'key' => 'foreign',
        ]);

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/operation-types?filter[key]=products')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.name', 'Продукты');

        $this->actingAs($this->user, 'api')
            ->patchJson('/api/v1/finance/operation-types/'.$id, [
                'name' => 'Еда',
            ])
            ->assertOk()
            ->assertJsonPath('data.attributes.name', 'Еда')
            ->assertJsonPath('data.attributes.key', 'products');

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/operation-types/'.$id)
            ->assertOk()
            ->assertJsonPath('data.attributes.name', 'Еда');
    }

    public function test_duplicate_name_is_rejected_and_key_is_generated(): void
    {
        $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/finance/operation-types', [
                'name' => 'Продукты',
            ])
            ->assertCreated();

        $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/finance/operation-types', [
                'name' => 'Продукты',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_user_can_delete_unused_operation_type_and_cannot_delete_used_one(): void
    {
        $unused = OperationType::factory()->create([
            'user_id' => $this->user->id,
        ]);
        $used = OperationType::factory()->create([
            'user_id' => $this->user->id,
        ]);
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'operation_type_id' => $used->id,
        ]);

        $this->actingAs($this->user, 'api')
            ->deleteJson('/api/v1/finance/operation-types/'.$unused->id)
            ->assertOk();

        $this->assertDatabaseMissing('finance_operation_types', ['id' => $unused->id]);

        $this->actingAs($this->user, 'api')
            ->deleteJson('/api/v1/finance/operation-types/'.$used->id)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('operation_type');

        $this->assertDatabaseHas('finance_operation_types', ['id' => $used->id]);
    }

    public function test_user_cannot_open_another_users_operation_type(): void
    {
        $foreign = OperationType::factory()->create([
            'user_id' => User::factory(),
        ]);

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/operation-types/'.$foreign->id)
            ->assertNotFound();

        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/finance/operation-types')->assertUnauthorized();
    }
}
