<?php

/**
 * DokuWiki Plugin searchtablejs (Syntax Component)
 *
 * <nosearchtable> ... </nosearchtable> excludes the tables inside from the setting alltables.
 *
 * @license GPL 3 (https://www.gnu.org/licenses/gpl-3.0.html)
 * @author  Florian Lamml <info@florian-lamml.de>
 */
class syntax_plugin_searchtablejs_nosearchtable extends syntax_plugin_searchtablejs
{
    /** @inheritdoc */
    public function connectTo($mode)
    {
        $this->Lexer->addEntryPattern('<nosearchtable>(?=.*?</nosearchtable>)', $mode, $this->getMode());
    }

    /** @inheritdoc */
    public function postConnect()
    {
        $this->Lexer->addExitPattern('</nosearchtable>', $this->getMode());
    }

    /** @inheritdoc */
    protected function openContainer($class)
    {
        return '<div class="nosearchtable">' . DOKU_LF;
    }
}
