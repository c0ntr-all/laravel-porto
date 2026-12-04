<?php

declare(strict_types=1);

namespace App\Ship\Tests\Unit;

use App\Ship\Support\Jsonl\JsonlParseException;
use App\Ship\Support\Jsonl\JsonlReader;
use Tests\TestCase;

class JsonlReaderTest extends TestCase
{
    public function test_reads_objects_and_skips_blank_lines_and_bom(): void
    {
        $contents = "\xEF\xBB\xBF".'{"uohId":"a"}'."\n\n".'{"uohId":"b"}'."\n";

        $rows = (new JsonlReader)->readString($contents);

        $this->assertCount(2, $rows);
        $this->assertSame(1, $rows[0]->line);
        $this->assertSame('a', $rows[0]->values['uohId']);
        $this->assertSame(3, $rows[1]->line);
        $this->assertSame('b', $rows[1]->values['uohId']);
    }

    public function test_rejects_a_broken_line(): void
    {
        $this->expectException(JsonlParseException::class);
        $this->expectExceptionMessage('Строка 2');

        (new JsonlReader)->readString("{\"uohId\":\"a\"}\n{not-json}\n");
    }
}
