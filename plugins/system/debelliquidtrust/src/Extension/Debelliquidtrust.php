<?php
namespace Joomla\Plugin\System\Debelliquidtrust\Extension;
\defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;

/** Fail-closed LiquidTrust integration boundary. Provider-specific API calls are intentionally absent until private partner docs are supplied. */
final class Debelliquidtrust extends CMSPlugin
{
    protected $autoloadLanguage = true;
    public function onAfterRoute(): void
    {
        $app = Factory::getApplication();
        if ($app->isClient('administrator') || $app->input->getCmd('option') !== 'com_debel'
            || $app->input->getCmd('task') !== 'debelliquidtrust.webhook') return;
        $app->setHeader('status', '503', true);
        $app->setHeader('Content-Type', 'text/plain; charset=utf-8', true);
        echo 'LiquidTrust connector is not enabled until the partner API and webhook contract is configured.';
        $app->close();
    }
}
