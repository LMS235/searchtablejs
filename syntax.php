<?php

/**
 * DokuWiki Plugin searchtablejs (Syntax Component)
 *
 * <searchtable [class]> ... </searchtable> adds a filter field above the tables inside,
 * the filtering is done by script.js.
 *
 * @license GPL 3 (https://www.gnu.org/licenses/gpl-3.0.html)
 * @author  Robert Henjes
 */

use dokuwiki\Extension\SyntaxPlugin;
use dokuwiki\Parsing\Handler;

class syntax_plugin_searchtablejs extends SyntaxPlugin
{
    /** @inheritdoc */
    public function getType()
    {
        return 'container';
    }

    /**
     * The container is a <div>, it must not be inside a paragraph
     *
     * @inheritdoc
     */
    public function getPType()
    {
        return 'block';
    }

    /** @inheritdoc */
    public function getSort()
    {
        return 999;
    }

    /**
     * Tables, lists, formatting and links inside the container are parsed by DokuWiki
     * (compatibility with the edittable plugin)
     *
     * @inheritdoc
     */
    public function getAllowedTypes()
    {
        return ['container', 'formatting', 'substition'];
    }

    /** @inheritdoc */
    public function connectTo($mode)
    {
        $this->Lexer->addEntryPattern('<searchtable[^>]*>(?=.*?</searchtable>)', $mode, $this->getMode());
    }

    /** @inheritdoc */
    public function postConnect()
    {
        $this->Lexer->addExitPattern('</searchtable>', $this->getMode());
    }

    /**
     * The format of the data is kept from former versions (cached instructions)
     *
     * - enter: [state, ' search<text>'] the text after the tag name is added as class 'search<text>'
     * - unmatched: [state, wiki text, position in the page]
     * - exit: [state, '']
     *
     * @inheritdoc
     */
    public function handle($match, $state, $pos, Handler $handler)
    {
        switch ($state) {
            case DOKU_LEXER_ENTER:
                $class = preg_match('/^<searchtable([^>]*)>$/', $match, $m) ? trim($m[1]) : '';
                return [$state, $class === '' ? '' : ' search' . $class];
            case DOKU_LEXER_UNMATCHED:
                return [$state, $match, $pos];
            case DOKU_LEXER_EXIT:
                return [$state, ''];
        }
        return [];
    }

    /** @inheritdoc */
    public function render($format, Doku_Renderer $renderer, $data)
    {
        if (empty($data)) {
            return false;
        }
        [$state, $match] = $data;

        if ($state === DOKU_LEXER_UNMATCHED) {
            $this->renderWikiText($renderer, $match, $data[2] ?? 0);
            return true;
        }
        if ($format !== 'xhtml') {
            return false;
        }

        if ($state === DOKU_LEXER_ENTER) {
            $renderer->doc .= $this->openContainer($match);
        } elseif ($state === DOKU_LEXER_EXIT) {
            $renderer->doc .= '</div>' . DOKU_LF;
        }
        return true;
    }

    /**
     * Returns the opening tag of the container and the filter field
     *
     * @param string $class ' search<text>' or ''
     * @return string HTML
     */
    protected function openContainer($class)
    {
        return '<div class="searchtable' . hsc($class) . '">' . DOKU_LF
            . '<form class="searchtable"><label>' . hsc($this->getLang('filter')) . ' '
            . '<input class="searchtable" name="filtertable" type="text" autocomplete="off">'
            . '</label></form>' . DOKU_LF;
    }

    /**
     * Renders wiki text inside the container that the lexer does not parse in this mode
     *
     * E.g. headings and code blocks: they are rendered like in former versions, but with the
     * current renderer, so headings are part of the table of contents, links are found by the
     * metadata renderer (backlinks) and the text is part of other output formats.
     *
     * @param Doku_Renderer $renderer
     * @param string $text wiki text
     * @param int $pos position of the text in the page
     * @return void
     */
    protected function renderWikiText(Doku_Renderer $renderer, $text, $pos)
    {
        if (trim($text) === '') {
            return;
        }

        foreach (p_get_instructions($text) as $instruction) {
            [$method, $args] = $instruction;
            if ($method === 'document_start' || $method === 'document_end' || !method_exists($renderer, $method)) {
                continue;
            }
            if ($method === 'header') {
                // position of the heading in the page, for section editing
                // (both positions count the line break that the parser adds in front of the text)
                $args[2] += $pos - 1;
            }
            call_user_func_array([$renderer, $method], $args ?: []);
        }
    }

    /**
     * Returns the name of the lexer mode of this component: plugin_<plugin>[_<component>]
     *
     * @return string
     */
    protected function getMode()
    {
        $component = $this->getPluginComponent();
        return 'plugin_' . $this->getPluginName() . ($component === '' ? '' : '_' . $component);
    }
}
