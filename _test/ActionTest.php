<?php

namespace dokuwiki\plugin\searchtablejs\test;

use DokuWikiTest;
use TestRequest;

/**
 * Tests for passing the settings to script.js
 *
 * @group plugin_searchtablejs
 * @group plugins
 */
class ActionTest extends DokuWikiTest
{
    protected $pluginsEnabled = ['searchtablejs'];

    public function testDefaultSettingsInJsInfo(): void
    {
        $response = (new TestRequest())->get(['id' => 'wiki:syntax']);

        $this->assertStringContainsString(
            '"plugin_searchtablejs":{"multiword":false,"showcount":true,"alltables":false}',
            $response->getContent()
        );
    }

    public function testChangedSettingsInJsInfo(): void
    {
        global $conf;
        $conf['plugin']['searchtablejs']['multiword'] = 1;
        $conf['plugin']['searchtablejs']['showcount'] = 0;
        $conf['plugin']['searchtablejs']['alltables'] = 1;

        $response = (new TestRequest())->get(['id' => 'wiki:syntax']);

        $this->assertStringContainsString(
            '"plugin_searchtablejs":{"multiword":true,"showcount":false,"alltables":true}',
            $response->getContent()
        );
    }
}
