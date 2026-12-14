<?php

namespace dokuwiki\plugin\searchtablejs\test;

use DokuWikiTest;

/**
 * Tests for the <searchtable> and <nosearchtable> syntax
 *
 * @group plugin_searchtablejs
 * @group plugins
 */
class SyntaxTest extends DokuWikiTest
{
    protected $pluginsEnabled = ['searchtablejs'];

    /**
     * Renders wiki text to XHTML
     *
     * @param string $text
     * @return string
     */
    protected function render($text)
    {
        $info = [];
        return p_render('xhtml', p_get_instructions($text), $info);
    }

    public function testTableWithFilterField(): void
    {
        $html = $this->render("<searchtable>\n^ Head ^\n| [[foo:bar]] |\n</searchtable>");

        $this->assertStringContainsString('<div class="searchtable">', $html);
        $this->assertStringContainsString(
            '<form class="searchtable"><label>Filter: <input class="searchtable" name="filtertable" type="text" autocomplete="off"></label></form>',
            $html
        );
        $this->assertStringContainsString('<table class="inline">', $html);
        $this->assertStringContainsString('data-wiki-id="foo:bar"', $html);
        // no inline JavaScript
        $this->assertStringNotContainsString('onkeyup', $html);
        $this->assertStringNotContainsString('onsubmit', $html);
        // the container is not inside a paragraph
        $this->assertDoesNotMatchRegularExpression('#<p>\s*<div class="searchtable#', $html);
        $this->assertDoesNotMatchRegularExpression('#<p>\s*</div>#', $html);
    }

    public function testClassFromTagIsKept(): void
    {
        $html = $this->render("<searchtable wide>\n^ Head ^\n| a |\n</searchtable>");
        $this->assertStringContainsString('<div class="searchtable searchwide">', $html);
    }

    public function testAttributesInTagAreEscaped(): void
    {
        $html = $this->render("<searchtable x\" onmouseover=\"alert(1)>\n^ Head ^\n| a |\n</searchtable>");

        $this->assertStringContainsString('<div class="searchtable searchx&quot; onmouseover=&quot;alert(1)">', $html);
        $this->assertStringNotContainsString('onmouseover="', $html);
    }

    public function testTextInsideIsRendered(): void
    {
        $html = $this->render("<searchtable>\nIntro\n===== Inner =====\n^ Head ^\n| a |\n</searchtable>");

        $this->assertStringContainsString('Intro', $html);
        $this->assertMatchesRegularExpression('#<h2 class="sectionedit\d+" id="inner">Inner</h2>#', $html);
        $this->assertStringNotContainsString('=====', $html);
    }

    public function testHeadingInsideIsPartOfTocAndSectionEditing(): void
    {
        global $TOC;
        $TOC = null;

        $text = "Text\n\n===== H2 =====\nx\n<searchtable>\n===== Inner =====\ny\n^ A ^\n| b |\n</searchtable>\n"
            . "===== H3 =====\nz\n";
        $html = $this->render($text);

        $this->assertEquals(['H2', 'Inner', 'H3'], array_column((array)$TOC, 'title'));

        // section edit ranges are positions in the page (starting at 1)
        $start = strpos($text, '===== Inner') + 1;
        $end = strpos($text, '===== H3');
        $this->assertStringContainsString('&quot;range&quot;:&quot;' . $start . '-' . $end . '&quot;', $html);
        $this->assertStringContainsString('&quot;range&quot;:&quot;7-' . ($start - 1) . '&quot;', $html);
        // unique heading ids and section ids
        $this->assertEquals(1, substr_count($html, 'id="inner"'));
        preg_match_all('/class="(?:table )?sectionedit(\d+)"/', $html, $matches);
        $this->assertEquals(count($matches[1]), count(array_unique($matches[1])));
    }

    public function testLinksInsideAreInMetadata(): void
    {
        saveWikiText('test:page', "<searchtable>\nIntro [[test:inner]]\n^ A ^\n| [[test:target]] |\n</searchtable>", 'test');

        $references = p_get_metadata('test:page', 'relation references');
        $this->assertArrayHasKey('test:inner', $references);
        $this->assertArrayHasKey('test:target', $references);
        $this->assertStringContainsString('Intro', p_get_metadata('test:page', 'description abstract'));
    }

    public function testInstructionsOfFormerVersionsAreRendered(): void
    {
        // cached instructions of former versions have no position for unmatched text
        $instructions = [
            ['document_start', [], 0],
            ['plugin', ['searchtablejs', [DOKU_LEXER_ENTER, ' searchold'], DOKU_LEXER_ENTER, '<searchtable old>'], 1],
            ['plugin', ['searchtablejs', [DOKU_LEXER_UNMATCHED, "\nsome **text**\n"], DOKU_LEXER_UNMATCHED, ''], 18],
            ['plugin', ['searchtablejs', [DOKU_LEXER_EXIT, ''], DOKU_LEXER_EXIT, '</searchtable>'], 33],
            ['document_end', [], 47],
        ];
        $info = [];
        $html = p_render('xhtml', $instructions, $info);

        $this->assertStringContainsString('<div class="searchtable searchold">', $html);
        $this->assertStringContainsString('some <strong>text</strong>', $html);
        $this->assertStringContainsString('</div>', $html);
    }

    public function testNoSearchTable(): void
    {
        $html = $this->render("<nosearchtable>\n^ Head ^\n| a |\n</nosearchtable>");

        $this->assertStringContainsString('<div class="nosearchtable">', $html);
        $this->assertStringContainsString('<table class="inline">', $html);
        $this->assertStringNotContainsString('<form', $html);
        $this->assertStringNotContainsString('nosearchtable>', $html);
    }

    public function testWithoutClosingTagNothingHappens(): void
    {
        $html = $this->render("<searchtable>\n^ Head ^\n| a |\n");

        $this->assertStringContainsString('&lt;searchtable&gt;', $html);
        $this->assertStringNotContainsString('<form', $html);
    }
}
