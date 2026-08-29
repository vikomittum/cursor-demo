<?php

declare(strict_types=1);

namespace App\Tests;

use App\MarkdownConverter;
use PHPUnit\Framework\TestCase;

final class MarkdownConverterTest extends TestCase
{
    private MarkdownConverter $converter;

    protected function setUp(): void
    {
        $this->converter = new MarkdownConverter();
    }

    public function testConvierteHeading(): void
    {
        $html = $this->converter->toHtml('# Hola');

        $this->assertStringContainsString('<h1>', $html);
        $this->assertStringContainsString('Hola', $html);
        $this->assertStringContainsString('</h1>', $html);
    }

    public function testConvierteEnfasisNegrita(): void
    {
        $html = $this->converter->toHtml('**negrita**');

        $this->assertStringContainsString('<strong>', $html);
        $this->assertStringContainsString('negrita', $html);
        $this->assertStringContainsString('</strong>', $html);
    }

    public function testConvierteListaYEnlace(): void
    {
        $markdown = "- [Docs](https://example.com)\n";
        $html = $this->converter->toHtml($markdown);

        $this->assertStringContainsString('<ul>', $html);
        $this->assertStringContainsString('<li>', $html);
        $this->assertStringContainsString('<a href="https://example.com"', $html);
        $this->assertStringContainsString('Docs', $html);
    }

    public function testCadenaVaciaProduceHtmlVacioOWhitespace(): void
    {
        $html = $this->converter->toHtml('');

        $this->assertSame('', trim($html));
    }

    public function testNoEjecutaHtmlCrudo(): void
    {
        $html = $this->converter->toHtml('<script>alert(1)</script>');

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('</script>', $html);
        $this->assertStringContainsString('alert(1)', $html);
    }
}
