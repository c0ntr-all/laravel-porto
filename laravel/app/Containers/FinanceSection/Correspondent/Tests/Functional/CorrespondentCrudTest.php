<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Correspondent\Tests\Functional;

use App\Containers\AppSection\User\Models\User;
use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CorrespondentCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_user_can_create_list_update_and_read_correspondent(): void
    {
        Correspondent::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Другое',
            'key' => 'mama',
        ]);

        $created = $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/finance/correspondents', [
                'name' => '  Пятёрочка  ',
            ]);

        $created->assertCreated()
            ->assertJsonPath('data.type', ContainerAliasEnum::FINANCE_CORRESPONDENT->value)
            ->assertJsonPath('data.attributes.name', 'Пятёрочка');

        $key = $created->json('data.attributes.key');
        $this->assertIsString($key);
        $this->assertMatchesRegularExpression('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $key);

        $id = $created->json('data.id');

        $this->assertSame(1, DB::table('activity_use_case_logs')->where([
            'user_id' => $this->user->id,
            'loggable_type' => ContainerAliasEnum::FINANCE_CORRESPONDENT->value,
            'loggable_id' => (string) $id,
            'event_type' => EventTypesEnum::CREATED->value,
        ])->count());

        $explicit = $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/finance/correspondents', [
                'name' => 'Mama',
                'key' => 'parent',
            ]);

        $explicit->assertCreated()
            ->assertJsonPath('data.attributes.key', 'parent');

        $suffixed = $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/finance/correspondents', [
                'name' => 'Mama Shop',
                'key' => 'mama',
            ]);

        $suffixed->assertUnprocessable();

        $generated = $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/finance/correspondents', [
                'name' => 'Mama Market',
            ]);

        $generated->assertCreated();
        $this->assertNotSame('mama', $generated->json('data.attributes.key'));

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/correspondents?filter[name]=Пят')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.name', 'Пятёрочка');

        $this->actingAs($this->user, 'api')
            ->patchJson('/api/v1/finance/correspondents/'.$id, [
                'name' => 'Перекрёсток',
            ])
            ->assertOk()
            ->assertJsonPath('data.attributes.name', 'Перекрёсток')
            ->assertJsonPath('data.attributes.key', $key);

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/correspondents/'.$id)
            ->assertOk()
            ->assertJsonPath('data.attributes.name', 'Перекрёсток');
    }

    public function test_user_can_delete_unused_correspondent_and_cannot_delete_used_one(): void
    {
        $unused = Correspondent::factory()->create([
            'user_id' => $this->user->id,
        ]);
        $used = Correspondent::factory()->create([
            'user_id' => $this->user->id,
        ]);
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'correspondent_id' => $used->id,
        ]);

        $this->actingAs($this->user, 'api')
            ->deleteJson('/api/v1/finance/correspondents/'.$unused->id)
            ->assertOk()
            ->assertJsonPath('meta.message', 'Correspondent successfully deleted!');

        $this->assertDatabaseMissing('finance_correspondents', ['id' => $unused->id]);

        $this->actingAs($this->user, 'api')
            ->deleteJson('/api/v1/finance/correspondents/'.$used->id)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('correspondent');

        $this->assertDatabaseHas('finance_correspondents', ['id' => $used->id]);
    }

    public function test_user_cannot_see_another_users_correspondent(): void
    {
        $foreign = Correspondent::factory()->create([
            'user_id' => User::factory(),
            'name' => 'Секрет',
        ]);

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/correspondents')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/correspondents/'.$foreign->id)
            ->assertNotFound();

        $this->app['auth']->forgetGuards();

        $this->postJson('/api/v1/finance/correspondents', [
            'name' => 'Гость',
        ])->assertUnauthorized();
    }
}
