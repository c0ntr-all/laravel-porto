<?php

declare(strict_types=1);

namespace App\Ship\Tests\Unit;

use App\Ship\Support\Csv\CsvParseException;
use App\Ship\Support\Csv\CsvReader;
use App\Ship\Support\TechnicalKey;
use Tests\TestCase;

class CsvReaderTest extends TestCase
{
    public function test_reads_semicolon_headers_quotes_and_bom(): void
    {
        $csv = "\xEF\xBB\xBFДата;Цель;Операция;Сумма\n"
            ."01.12.2026;\"ООО; \"\"Ромашка\"\"\";Покупка;10,50\n"
            ."\n";

        $document = (new CsvReader)->readString($csv);

        $this->assertSame(';', $document->delimiter);
        $this->assertSame(['Дата', 'Цель', 'Операция', 'Сумма'], $document->headers);
        $this->assertCount(1, $document->rows);
        $this->assertSame(2, $document->rows[0]->line);
        $this->assertSame('ООО; "Ромашка"', $document->rows[0]->values['Цель']);
        $this->assertSame('10,50', $document->rows[0]->values['Сумма']);
    }

    public function test_detects_comma_delimiter_and_windows_1251(): void
    {
        $csv = mb_convert_encoding(
            "Дата,Цель,Операция,Сумма\n02.12.2026,Пятёрочка,Продукты,\"1 250,50\"\n",
            'Windows-1251',
            'UTF-8',
        );

        $document = (new CsvReader)->readString($csv);

        $this->assertSame(',', $document->delimiter);
        $this->assertSame('Пятёрочка', $document->rows[0]->values['Цель']);
        $this->assertSame('1 250,50', $document->rows[0]->values['Сумма']);
    }

    public function test_rejects_a_duplicated_header(): void
    {
        $this->expectException(CsvParseException::class);

        (new CsvReader)->readString("Дата;Дата\n01.12.2026;x\n");
    }

    public function test_technical_key_is_ascii_and_gets_a_suffix_when_taken(): void
    {
        $this->assertSame('mama', TechnicalKey::fromName('Mama'));
        $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', TechnicalKey::fromName('Пятёрочка'));

        $seen = [];
        $key = TechnicalKey::unique('Магнит', function (string $candidate) use (&$seen): bool {
            $seen[] = $candidate;

            return count($seen) === 1;
        });

        $this->assertSame($seen[0].'-2', $key);
    }
}
