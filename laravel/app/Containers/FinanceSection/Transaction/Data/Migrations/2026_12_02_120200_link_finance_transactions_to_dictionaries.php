<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

return new class extends Migration
{
    private const LEGACY_OPERATION_NAMES = [
        'transfer' => 'Перевод',
        'salary' => 'Зарплата',
        'refund' => 'Возврат',
        'purchase' => 'Покупка',
        'payment' => 'Платёж',
        'other' => 'Другое',
    ];

    public function up(): void
    {
        Schema::table('finance_transactions', function (Blueprint $table): void {
            $table->unsignedBigInteger('operation_type_id')->nullable()->after('id');
            $table->unsignedBigInteger('counterparty_id')->nullable()->after('operation_type_id');
        });

        $this->backfill();

        $missing = DB::table('finance_transactions')
            ->where(function ($query): void {
                $query->whereNull('operation_type_id')
                    ->orWhereNull('counterparty_id');
            })
            ->count();

        if ($missing > 0) {
            throw new RuntimeException('Finance transaction dictionary backfill left empty foreign keys.');
        }

        DB::statement('ALTER TABLE finance_transactions MODIFY operation_type_id BIGINT UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE finance_transactions MODIFY counterparty_id BIGINT UNSIGNED NOT NULL');

        Schema::table('finance_transactions', function (Blueprint $table): void {
            $table->foreign('operation_type_id')
                ->references('id')
                ->on('finance_operation_types')
                ->restrictOnDelete();

            $table->foreign('counterparty_id')
                ->references('id')
                ->on('finance_counterparties')
                ->restrictOnDelete();

            $table->index(['user_id', 'operation_type_id']);
            $table->index(['user_id', 'counterparty_id']);

            $table->dropIndex(['user_id', 'operation_type']);
            $table->dropColumn(['counterparty', 'operation_type']);
        });
    }

    public function down(): void
    {
        Schema::table('finance_transactions', function (Blueprint $table): void {
            $table->string('counterparty', 255)->nullable()->after('direction');
            $table->string('operation_type', 32)->nullable()->after('counterparty');
        });

        DB::statement('
            UPDATE finance_transactions AS transactions
            INNER JOIN finance_counterparties AS counterparties
                ON counterparties.id = transactions.counterparty_id
            INNER JOIN finance_operation_types AS operation_types
                ON operation_types.id = transactions.operation_type_id
            SET transactions.counterparty = counterparties.name,
                transactions.operation_type = LEFT(operation_types.`key`, 32)
        ');

        Schema::table('finance_transactions', function (Blueprint $table): void {
            $table->dropForeign(['operation_type_id']);
            $table->dropForeign(['counterparty_id']);
            $table->dropIndex(['user_id', 'operation_type_id']);
            $table->dropIndex(['user_id', 'counterparty_id']);
            $table->dropIndex('finance_transactions_operation_type_id_foreign');
            $table->dropIndex('finance_transactions_counterparty_id_foreign');
            $table->dropColumn(['operation_type_id', 'counterparty_id']);
            $table->index(['user_id', 'operation_type']);
        });

        DB::statement('ALTER TABLE finance_transactions MODIFY counterparty VARCHAR(255) NOT NULL');
        DB::statement('ALTER TABLE finance_transactions MODIFY operation_type VARCHAR(32) NOT NULL');
    }

    private function backfill(): void
    {
        $rows = DB::table('finance_transactions')
            ->select('id', 'user_id', 'counterparty', 'operation_type')
            ->orderBy('id')
            ->get();

        /** @var array<string, int> $operationIds */
        $operationIds = [];
        /** @var array<string, int> $counterpartyIds */
        $counterpartyIds = [];
        /** @var array<int, array<string, true>> $operationNames */
        $operationNames = [];
        /** @var array<int, array<string, true>> $counterpartyKeys */
        $counterpartyKeys = [];
        $now = now();

        foreach ($rows as $row) {
            $userId = (int) $row->user_id;
            $operationKey = mb_substr(trim((string) $row->operation_type), 0, 64);
            if ($operationKey === '') {
                $operationKey = 'item';
            }

            $operationCache = $userId.'|'.$operationKey;

            if (! isset($operationIds[$operationCache])) {
                $name = self::LEGACY_OPERATION_NAMES[$operationKey] ?? $operationKey;
                $nameKey = mb_strtolower($name);

                if (isset($operationNames[$userId][$nameKey])) {
                    $name = mb_substr($name.' ('.$operationKey.')', 0, 255);
                }

                $operationNames[$userId][mb_strtolower($name)] = true;
                $operationIds[$operationCache] = DB::table('finance_operation_types')->insertGetId([
                    'user_id' => $userId,
                    'name' => $name,
                    'key' => $operationKey,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $counterpartyName = trim((string) $row->counterparty);
            $counterpartyCache = $userId.'|'.mb_strtolower($counterpartyName);

            if (! isset($counterpartyIds[$counterpartyCache])) {
                $counterpartyIds[$counterpartyCache] = DB::table('finance_counterparties')->insertGetId([
                    'user_id' => $userId,
                    'name' => mb_substr($counterpartyName, 0, 255),
                    'key' => $this->counterpartyKey($userId, $counterpartyName, $counterpartyKeys),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('finance_transactions')->where('id', $row->id)->update([
                'operation_type_id' => $operationIds[$operationCache],
                'counterparty_id' => $counterpartyIds[$counterpartyCache],
            ]);
        }
    }

    /**
     * @param  array<int, array<string, true>>  $keysByUser
     */
    private function counterpartyKey(int $userId, string $name, array &$keysByUser): string
    {
        $base = trim(Str::slug(Str::ascii($name)), '-');

        if ($base === '') {
            $base = 'item-'.substr(sha1($name), 0, 12);
        }

        $base = substr($base, 0, 64);
        $key = $base;
        $suffix = 2;

        while (isset($keysByUser[$userId][$key])) {
            $tail = '-'.$suffix;
            $key = substr($base, 0, 64 - strlen($tail)).$tail;
            $suffix++;
        }

        $keysByUser[$userId][$key] = true;

        return $key;
    }
};
