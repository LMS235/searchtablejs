<?php

/**
 * DokuWiki Plugin searchtablejs (Action Component)
 *
 * Passes the settings of the plugin to script.js.
 *
 * @license GPL 3 (https://www.gnu.org/licenses/gpl-3.0.html)
 * @author  Florian Lamml <info@florian-lamml.de>
 */

use dokuwiki\Extension\ActionPlugin;
use dokuwiki\Extension\Event;
use dokuwiki\Extension\EventHandler;

class action_plugin_searchtablejs extends ActionPlugin
{
    /** @inheritdoc */
    public function register(EventHandler $controller)
    {
        $controller->register_hook('DOKUWIKI_STARTED', 'AFTER', $this, 'addJsInfo');
    }

    /**
     * Adds the settings to $JSINFO
     *
     * @param Event $event DOKUWIKI_STARTED
     * @param mixed $param not used
     * @return void
     */
    public function addJsInfo(Event $event, $param)
    {
        global $JSINFO;

        $JSINFO['plugin_searchtablejs'] = [
            'multiword' => (bool)$this->getConf('multiword'),
            'showcount' => (bool)$this->getConf('showcount'),
            'alltables' => (bool)$this->getConf('alltables'),
        ];
    }
}
