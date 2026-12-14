<?php
namespace Joomla\Plugin\System\Debelxendit\Extension;
\defined('_JEXEC') or die;
use Debel\Component\Debel\Site\Service\Xendit;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;

/** Standalone Xendit webhook bridge for com_debel. */
final class Debelxendit extends CMSPlugin
{
    protected $autoloadLanguage = true;

    public function onAfterRoute(): void
    {
        $app = Factory::getApplication();
        if ($app->isClient('administrator') || $app->input->getCmd('option') !== 'com_debel'
            || $app->input->getCmd('task') !== 'debelxendit.webhook') return;
        try {
            if (strtoupper($app->input->getMethod()) !== 'POST') throw new \RuntimeException('POST required');
            $payload = json_decode((string) file_get_contents('php://input'), true);
            if (!is_array($payload)) throw new \RuntimeException('Invalid JSON');
            $headers = function_exists('getallheaders') ? array_change_key_case((array) getallheaders(), CASE_LOWER) : [];
            if (empty($headers['x-callback-token']) && isset($_SERVER['HTTP_X_CALLBACK_TOKEN'])) $headers['x-callback-token'] = (string) $_SERVER['HTTP_X_CALLBACK_TOKEN'];
            Xendit::processWebhook($payload, $headers);
            $app->setHeader('status', '200', true);
            $app->setHeader('Content-Type', 'text/plain; charset=utf-8', true);
            echo 'OK';
        } catch (\Throwable $e) {
            $app->setHeader('status', '400', true);
            $app->setHeader('Content-Type', 'text/plain; charset=utf-8', true);
            echo 'Invalid webhook';
        }
        $app->close();
    }
}
