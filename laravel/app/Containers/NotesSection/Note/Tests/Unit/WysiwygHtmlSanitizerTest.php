<?php

declare(strict_types=1);

namespace App\Containers\NotesSection\Note\Tests\Unit;

use App\Containers\NotesSection\Note\Support\WysiwygHtmlSanitizer;
use PHPUnit\Framework\TestCase;

class WysiwygHtmlSanitizerTest extends TestCase
{
    private WysiwygHtmlSanitizer $sanitizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sanitizer = new WysiwygHtmlSanitizer;
    }

    public function test_keeps_editor_formatting_and_cyrillic_text(): void
    {
        $clean = $this->sanitizer->sanitize(
            '<p style="text-align: center">Привет <b>мир</b> <a href="https://example.com" target="_blank">ссылка</a></p>'
        );

        $this->assertNotNull($clean);
        $this->assertStringContainsString('Привет', $clean);
        $this->assertStringContainsString('<b>мир</b>', $clean);
        $this->assertStringContainsString('href="https://example.com"', $clean);
        $this->assertStringContainsString('text-align: center', $clean);
        $this->assertStringContainsString('rel="noopener noreferrer"', $clean);
    }

    public function test_drops_scripts_event_handlers_and_unsafe_urls(): void
    {
        $clean = $this->sanitizer->sanitize(
            '<p onclick="alert(1)">Hi</p><script>alert(1)</script><a href="javascript:alert(1)">x</a><img src="data:text/html,hi" onerror="alert(1)">'
        );

        $this->assertNotNull($clean);
        $lower = strtolower($clean);
        $this->assertStringContainsString('Hi', $clean);
        $this->assertStringContainsString('x', $clean);
        $this->assertStringNotContainsString('script', $lower);
        $this->assertStringNotContainsString('onclick', $lower);
        $this->assertStringNotContainsString('onerror', $lower);
        $this->assertStringNotContainsString('javascript:', $lower);
        $this->assertStringNotContainsString('data:', $lower);
    }

    public function test_keeps_callout_classes_and_drops_other_classes(): void
    {
        $clean = $this->sanitizer->sanitize(
            '<div class="note-callout note-callout--red evil"><span class="note-callout__mark">!</span><p>Текст</p></div>'
        );

        $this->assertNotNull($clean);
        $this->assertStringContainsString('note-callout', $clean);
        $this->assertStringContainsString('note-callout--red', $clean);
        $this->assertStringContainsString('note-callout__mark', $clean);
        $this->assertStringContainsString('Текст', $clean);
        $this->assertStringNotContainsString('evil', $clean);
    }

    public function test_keeps_a_note_table_and_drops_unknown_classes(): void
    {
        $clean = $this->sanitizer->sanitize(
            '<table class="note-table evil"><tbody><tr><td>А</td><td>Б</td></tr></tbody></table>'
        );

        $this->assertNotNull($clean);
        $this->assertStringContainsString('note-table', $clean);
        $this->assertStringContainsString('А', $clean);
        $this->assertStringContainsString('Б', $clean);
        $this->assertStringNotContainsString('evil', $clean);
        $this->assertStringContainsString('<td>', strtolower($clean));
    }

    public function test_keeps_image_pixel_size_and_drops_unsafe_size(): void
    {
        $clean = $this->sanitizer->sanitize(
            '<img src="https://example.com/a.jpg" alt="Фото" width="320" height="180" style="width: 320px; height: 180px; background-image: url(https://evil)">'
        );

        $this->assertNotNull($clean);
        $this->assertStringContainsString('width="320"', $clean);
        $this->assertStringContainsString('height="180"', $clean);
        $this->assertStringContainsString('width: 320px', $clean);
        $this->assertStringContainsString('height: 180px', $clean);
        $this->assertStringNotContainsString('url(', strtolower($clean));

        $bad = $this->sanitizer->sanitize(
            '<img src="https://example.com/a.jpg" width="100%" height="0" style="width: 10vw; height: expression(alert(1))">'
        );

        $this->assertNotNull($bad);
        $lower = strtolower($bad);
        $this->assertStringNotContainsString('width=', $lower);
        $this->assertStringNotContainsString('height=', $lower);
        $this->assertStringNotContainsString('style', $lower);
        $this->assertStringNotContainsString('expression', $lower);
    }

    public function test_keeps_gallery_image_id_and_drops_unsafe_values(): void
    {
        $clean = $this->sanitizer->sanitize(
            '<img src="https://example.com/a.jpg" data-gallery-id="15" alt="Фото">'
        );

        $this->assertNotNull($clean);
        $this->assertStringContainsString('data-gallery-id="15"', $clean);

        $bad = $this->sanitizer->sanitize(
            '<img src="https://example.com/a.jpg" data-gallery-id="javascript:alert(1)">'
        );

        $this->assertNotNull($bad);
        $this->assertStringNotContainsString('data-gallery-id', strtolower($bad));
    }

    public function test_keeps_code_language_class_and_drops_unknown_classes(): void
    {
        $clean = $this->sanitizer->sanitize(
            '<pre class="note-code evil"><code class="language-php language-nope">echo 1;</code></pre>'
        );

        $this->assertNotNull($clean);
        $this->assertStringContainsString('note-code', $clean);
        $this->assertStringContainsString('language-php', $clean);
        $this->assertStringContainsString('echo 1;', $clean);
        $this->assertStringNotContainsString('evil', $clean);
        $this->assertStringNotContainsString('language-nope', $clean);
    }

    public function test_drops_gallery_file_access_token_and_keeps_the_file_url(): void
    {
        $clean = $this->sanitizer->sanitize(
            '<img src="http://docker-porto.loc/api/v1/gallery/images/14/file?access_token=secret-token" alt="Фото">'
        );

        $this->assertNotNull($clean);
        $this->assertStringContainsString('http://docker-porto.loc/api/v1/gallery/images/14/file', $clean);
        $this->assertStringNotContainsString('access_token', $clean);
        $this->assertStringNotContainsString('secret-token', $clean);
    }

    public function test_null_and_blank_content_stay_empty(): void
    {
        $this->assertNull($this->sanitizer->sanitize(null));
        $this->assertSame('', $this->sanitizer->sanitize('   '));
    }
}
