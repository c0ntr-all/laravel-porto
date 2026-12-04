<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Upload\Tests\Unit;

use App\Containers\MusicSection\Upload\Support\DiscNumberParser;
use Tests\TestCase;

class DiscNumberParserTest extends TestCase
{
    public function test_it_reads_a_plain_disc_number_and_the_current_part_of_a_fraction(): void
    {
        $parser = new DiscNumberParser();

        $this->assertSame(1, $parser->parse('1'));
        $this->assertSame(2, $parser->parse('2'));
        $this->assertSame(3, $parser->parse('03'));
        $this->assertSame(1, $parser->parse('1/2'));
        $this->assertSame(2, $parser->parse('2/3'));
        $this->assertSame(2, $parser->parse('2 / 3'));
        $this->assertNull($parser->parse('0'));
        $this->assertNull($parser->parse('Disc 2'));
        $this->assertNull($parser->parse(null));
    }
}
