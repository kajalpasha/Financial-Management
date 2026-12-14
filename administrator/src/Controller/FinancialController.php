<?php
/**
 * @version    CVS: 5.0.0
 * @package    Com_Debel
 * @author     Nasim Kajal <nasimkajal@gmail.com>
 * @copyright  2024 Nasim Kajal
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Debel\Component\Debel\Administrator\Controller;

\defined('_JEXEC') or die;

use \Joomla\CMS\Factory;
use \Joomla\CMS\MVC\Controller\BaseController;
use \Joomla\CMS\Router\Route;
use \Joomla\CMS\Language\Text;
use \Debel\Component\Debel\Administrator\Helper\FinancialHelper;

class FinancialController extends BaseController
{
    public function save(): void
    {
        $this->checkToken();
        $app = Factory::getApplication();
		
        if (!$app->getIdentity()->authorise('core.manage', 'com_debel'))
		{
			throw new \RuntimeException('Not authorised', 403);
		}
        
		$input = $app->getInput();
        $pageKey = $input->getCmd('page');
		$pages = FinancialHelper::pages();
        
		if (!isset($pages[$pageKey]) || empty($pages[$pageKey]['fields']))
		{
			$app->enqueueMessage(Text::_('COM_DEBEL_FINANCIAL_INVALID_REQUEST'), 'error');
			$this->setRedirect(Route::_('index.php?option=com_debel', false));
			return;
		}
		
        $page = $pages[$pageKey];
		$data = $input->post->get('jform', [], 'array');
		$id = $input->getInt('id');
        $allowed = array_keys($page['fields']);
		$row = [];
        
		foreach ($allowed as $field)
		{
            if (array_key_exists($field, $data))
			{
                $value = is_array($data[$field]) ? '' : trim((string) $data[$field]);
                
				if (in_array($field, ['user_id','related_id','project_id','buyer_id','seller_id','interval_count','enabled'], true)) $value = (int) $value;
                
				if ($pageKey === 'emailcontents' && $field === 'event') $value = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', $value));
                
				if (in_array($field, ['amount','fee'], true)) $value = is_numeric($value) ? (float) $value : 0;
               
				if ($field === 'status' && !array_key_exists($value, FinancialHelper::statusOptions())) continue;
                
				$row[$field] = $value;
            }
        }
        
		if ($pageKey === 'emailcontents' && (empty($row['event']) || empty($row['subject']) || empty($row['body'])))
		{
			$app->enqueueMessage(Text::_('COM_DEBEL_EMAILCONT_REQUIRED_FIELD'), 'error');
			$this->setRedirect(Route::_('index.php?option=com_debel&view=emailcontents&layout=edit&id=' . $id, false));
			
			return;
		}
        
		$db = Factory::getContainer()->get('DatabaseDriver');
		$table = $db->quoteName($page['table']);
        $userId = (int) $app->getIdentity()->id;
        
		if (in_array($pageKey, ['externaltransactions','internaltransactions','virtualcards','escrows','paymentmethods','emailcontents'], true))
		{
            $row['modified'] = Factory::getDate()->toSql();
            
			if (in_array($pageKey, ['externaltransactions','internaltransactions','virtualcards','emailcontents'], true))
			{	
				$row['modified_by'] = $userId;
			}
			
            if ($pageKey === 'escrows' && isset($row['status']) && $row['status'] === 'approved')
			{
				$row['approved_by'] = $userId;
				$row['approved_at'] = Factory::getDate()->toSql();
			}
            
			if ($pageKey === 'paymentmethods' && isset($row['status']) && in_array($row['status'], ['approved','rejected'], true))
			{
				$row['reviewed_by'] = $userId;
				$row['reviewed_at'] = Factory::getDate()->toSql();
			}
        }
        try
		{
            $query = $db->getQuery(true);
            if ($id > 0)
			{
                $sets = [];
                foreach ($row as $field => $value) $sets[] = $db->quoteName($field) . ' = ' . $db->quote($value);
                
				if (!$sets) throw new \RuntimeException('No editable values submitted.');
                
				$query->update($table)->set($sets)->where($db->quoteName('id') . ' = ' . $id);
                $db->setQuery($query)->execute();
            }
			else
			{
                $row['created'] = Factory::getDate()->toSql();
                $columns = array_keys($row); $values = array_map([$db, 'quote'], array_values($row));
                
				$query->insert($table)->columns(array_map([$db, 'quoteName'], $columns))->values(implode(',', $values));
                $db->setQuery($query)->execute();
            }
			
            if ($pageKey === 'virtualcards' && isset($row['status']) && in_array($row['status'], ['approved','rejected'], true) && $id > 0)
			{
                $notifyQuery = $db->getQuery(true)->select(['c.user_id','c.application_reference','c.admin_note','u.name','u.email'])
                    ->from($db->quoteName('#__debel_virtual_cards','c'))
                    ->join('LEFT',$db->quoteName('#__users','u').' ON u.id = c.user_id')
                    ->where('c.id = '.(int)$id);
                $db->setQuery($notifyQuery); $card = $db->loadObject();
                
				if ($card && filter_var($card->email, FILTER_VALIDATE_EMAIL))
				{
                    $event = $row['status'] === 'approved' ? 'card.application.approved' : 'card.application.rejected';
                    
					$tq = $db->getQuery(true)->select(['subject','body'])->from($db->quoteName('#__debel_email_templates'))
                        ->where($db->quoteName('event').' = '.$db->quote($event))->where($db->quoteName('enabled').' = 1');
                    $db->setQuery($tq); $template = $db->loadObject();
                    
					if ($template)
					{
                        $vars = ['customer_name'=>$card->name,'status'=>$row['status'],'application_reference'=>$card->application_reference,
                            'admin_note'=>$card->admin_note,'site_name'=>$app->get('sitename'),'site_url'=>\Joomla\CMS\Uri\Uri::root()];
                        $replace = [];
						
						foreach($vars as $key=>$value) $replace['{{'.$key.'}}']=(string)$value;
                        
						try
						{
                            $mailer=Factory::getMailer(); $mailer->addRecipient($card->email);
                            $mailer->setSubject(strtr((string)$template->subject,$replace)); $mailer->isHtml(true);
                            $mailer->setBody(strtr((string)$template->body,$replace)); $mailer->Send();
                        } catch (\Throwable $mailError) { /* Admin update is retained if notification fails. */ }
                    }
                }
            }
			
            $app->enqueueMessage(Text::_('COM_DEBEL_FINANCIAL_UPDATE_SUCCESS'), 'message');
        }
		catch (\Throwable $e)
		{
			$app->enqueueMessage($e->getMessage(), 'error');
		}
        
		$this->setRedirect(Route::_('index.php?option=com_debel&view=' . $pageKey, false));
    }
	
    public function deleteEmailTemplate(): void
    {
        $this->checkToken();
        $app = Factory::getApplication();
        
		if (!$app->getIdentity()->authorise('core.manage', 'com_debel'))
		{
			throw new \RuntimeException('Not authorised', 403);
		}
		
        $id = $app->getInput()->post->getInt('id');
        if ($id < 1)
		{
			throw new \RuntimeException('Invalid email template ID.', 400);
		}
		
        $db = Factory::getContainer()->get('DatabaseDriver');
        $query = $db->getQuery(true)->delete($db->quoteName('#__debel_email_templates'))->where($db->quoteName('id') . ' = ' . (int) $id);
        $db->setQuery($query)->execute();
        
		$app->enqueueMessage(Text::_('COM_DEBEL_EMAILCONT_TEMPLATE_DELETED'), 'message');        
		$this->setRedirect(Route::_('index.php?option=com_debel&view=emailcontents', false));
    }

    public function saveSettings(): void
    {
        $this->checkToken();
        $app = Factory::getApplication();
		
        if (!$app->getIdentity()->authorise('core.manage', 'com_debel'))
		{
			throw new \RuntimeException('Not authorised', 403);
		}
        
		$values = $app->getInput()->post->get('settings', [], 'array');
        $db = Factory::getContainer()->get('DatabaseDriver');
       
        foreach ($values as $key => $value)
		{
            $key = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $key);
            if ($key === '') continue;
            
			$query = $db->getQuery(true)->update($db->quoteName('#__debel_financial_settings'))
                ->set($db->quoteName('setting_value') . ' = ' . $db->quote(is_scalar($value) ? (string) $value : ''))
                ->set($db->quoteName('modified') . ' = ' . $db->quote(Factory::getDate()->toSql()))
                ->set($db->quoteName('modified_by') . ' = ' . (int) $app->getIdentity()->id)
                ->where($db->quoteName('setting_key') . ' = ' . $db->quote($key));
            $db->setQuery($query)->execute();
        }
		
        $app->enqueueMessage(Text::_('COM_DEBEL_FINANCIAL_FIN_SETTINGS_SAVED'), 'message');
        $this->setRedirect(Route::_('index.php?option=com_debel&view=financialsettings', false));
    }

	public function export(): void
	{
		$app = Factory::getApplication();
		$user = $app->getIdentity();

		if (!$user || !$user->authorise('core.manage', 'com_debel'))
		{
			throw new \RuntimeException('Not authorised', 403);
		}

		$input   = $app->getInput();
		$pageKey = $input->getCmd('page');
		$format  = strtolower($input->getCmd('format', 'csv'));

		$pages = FinancialHelper::pages();

		if (
			!isset($pages[$pageKey])
			|| empty($pages[$pageKey]['columns'])
			|| !in_array($format, ['csv', 'pdf'], true)
		)
		{
			throw new \RuntimeException('Invalid export request', 400);
		}

		$page = $pages[$pageKey];
		$columns = array_keys($page['columns']);

		$db = Factory::getContainer()->get('DatabaseDriver');

		$query = $db->getQuery(true)
			->select($db->quoteName($columns))
			->from($db->quoteName($page['table']))
			->order($db->quoteName('id') . ' DESC');

		$db->setQuery($query, 0, 50000);
		$rows = $db->loadAssocList() ?: [];

		// Remove any buffered output before sending the download.
		while (ob_get_level() > 0)
		{
			ob_end_clean();
		}

		$filename = $pageKey . '-' . date('Ymd-His');

		// CSV export
		if ($format === 'csv') {
			header('Content-Type: text/csv; charset=UTF-8');
			header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
			header('Cache-Control: no-store, no-cache, must-revalidate');
			header('Pragma: no-cache');
			header('X-Content-Type-Options: nosniff');

			// UTF-8 BOM for Excel compatibility.
			echo "\xEF\xBB\xBF";

			$output = fopen('php://output', 'wb');

			fputcsv($output, array_values($page['columns']));

			foreach ($rows as $row)
			{
				$line = [];
				foreach ($columns as $column)
				{
					$line[] = $row[$column] ?? '';
				}

				fputcsv($output, $line);
			}

			fclose($output);

			// Stop Joomla from rendering its HTML document.
			exit;
		}

		// PDF export
		$lines = [
			ucwords(str_replace('_', ' ', $pageKey)),
			'Generated: ' . Factory::getDate()->format('Y-m-d H:i:s'),
			implode(' | ', array_values($page['columns'])),
			str_repeat('-', 100)
		];

		foreach ($rows as $row)
		{
			$values = [];

			foreach ($columns as $column)
			{
				$values[] = (string) ($row[$column] ?? '');
			}

			$line = implode(' | ', $values);
			foreach (explode("\n", wordwrap($line, 110, "\n", true)) as $wrapped)
			{
				$lines[] = $wrapped;
			}
		}

		$pdf = $this->makePdf($lines);

		header('Content-Type: application/pdf');
		header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
		header('Content-Length: ' . strlen($pdf));
		header('Cache-Control: no-store, no-cache, must-revalidate');
		header('Pragma: no-cache');
		header('X-Content-Type-Options: nosniff');

		echo $pdf;

		// Stop Joomla from appending HTML to the PDF.
		exit;
	}


    /** Build a valid multi-page PDF without requiring a third-party PDF library. */
    private function makePdf(array $lines): string
    {
        $pages = array_chunk($lines, 58);
        if (!$pages) $pages = [[]];
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        $fontObject = 3 + (count($pages) * 2);
        
		foreach ($pages as $index => $pageLines)
		{
            $pageObject = 3 + ($index * 2);
            $contentObject = $pageObject + 1;
            $kids[] = $pageObject . ' 0 R';
            $stream = "BT /F1 8 Tf 40 800 Td 11 TL\n";
            
			foreach ($pageLines as $line)
			{
                $line = (string) $line;
                if (function_exists('iconv'))
				{
                    $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $line);
                    if ($converted !== false) $line = $converted;
                }
				
                $line = preg_replace('/[^\x20-\x7E]/', '?', $line);
                $line = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], substr($line, 0, 150));
                $stream .= '(' . $line . ") Tj T*\n";
            }
			
            $stream .= 'ET';
            $objects[$pageObject] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 ' . $fontObject . ' 0 R >> >> /Contents ' . $contentObject . ' 0 R >>';
            $objects[$contentObject] = '<< /Length ' . strlen($stream) . ">>\nstream\n" . $stream . "\nendstream";
        }
		
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($pages) . ' >>';
        $objects[$fontObject] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        ksort($objects);
        
		$pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        $maxObject = max(array_keys($objects));
        
		for ($i = 1; $i <= $maxObject; $i++)
		{
            $offsets[$i] = strlen($pdf);
            $pdf .= $i . " 0 obj\n" . ($objects[$i] ?? 'null') . "\nendobj\n";
        }
		
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . ($maxObject + 1) . "\n0000000000 65535 f \n";
        
		for ($i = 1; $i <= $maxObject; $i++) $pdf .= sprintf('%010d 00000 n ', $offsets[$i]) . "\n";
        
		$pdf .= 'trailer << /Size ' . ($maxObject + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
        
		return $pdf;
    }

    public function reviewRefund(): void
    {
        $this->checkToken();
        $app = Factory::getApplication();
		
        if (!$app->getIdentity()->authorise('core.manage','com_debel'))
		{	
			throw new \RuntimeException('Not authorised',403);
		}
        
		$input = $app->input;
		$id = $input->post->getInt('id');
		$decision = $input->post->getCmd('decision');
        
		if ($id<1 || !in_array($decision,['approved','rejected'],true))
		{
			throw new \RuntimeException('Invalid refund review request.',400);
		}
        
		$db = Factory::getDbo();
        $q = $db->getQuery(true)->select('*')->from($db->quoteName('#__debel_refund_requests'))->where('id='.(int)$id);
        $db->setQuery($q); $row=$db->loadObject();
        
		if (!$row || !in_array($row->status,['pending','in_review'],true))
		{
			throw new \RuntimeException('This refund request is no longer awaiting review.',409);
		}
        
		$update = (object) ['id' => $id, 'status' => $decision, 'admin_note' => trim($input->post->getString('admin_note')), 'reviewed_by' => (int) $app->getIdentity()->id, 'reviewed_at' => Factory::getDate()->toSql(), 'modified' => Factory::getDate()->toSql()];
        $db->updateObject('#__debel_refund_requests', $update, 'id');
        
		$app->enqueueMessage(Text::sprintf('COM_DEBEL_FINANCIAL_REFUND_REQUEST_DECISION', $decision), 'message');
        $this->setRedirect(Route::_('index.php?option=com_debel&view=refundrequests',false));
    }

    public function processRefund(): void
    {
        $this->checkToken();
        $app = Factory::getApplication();
		
        if (!$app->getIdentity()->authorise('core.manage','com_debel'))
		{
			throw new \RuntimeException('Not authorised',403);
		}
        
		$id = $app->input->post->getInt('id');
		if($id<1)
		{
			throw new \RuntimeException('Invalid refund request.',400);
		}
		
        $db = Factory::getDbo(); $db->transactionStart();
        
		try
		{
            $q = $db->getQuery(true)->select('*')->from($db->quoteName('#__debel_refund_requests'))->where('id='.(int)$id.' FOR UPDATE');
            $db->setQuery($q); $r=$db->loadObject();
            
			if(!$r || $r->status!=='approved' || (int)$r->processed_transaction_id>0)
			{
				throw new \RuntimeException('Only an approved, unprocessed refund can be credited.');
			}
            
			$q = $db->getQuery(true)->select('*')->from($db->quoteName('#__debel_financial_balances'))
                ->where('user_id='.(int)$r->user_id)->where('currency='.$db->quote($r->currency).' FOR UPDATE');
            $db->setQuery($q);
			$b = $db->loadObject();

            if(!$b)
			{
                $db->insertObject('#__debel_financial_balances',(object)['user_id'=>(int)$r->user_id,'currency'=>$r->currency,'available_balance'=>0,'pending_balance'=>0,'lifetime_credits'=>0,'lifetime_debits'=>0,'modified'=>Factory::getDate()->toSql()]);
                
				$q = $db->getQuery(true)->select('*')->from($db->quoteName('#__debel_financial_balances'))->where('user_id='.(int)$r->user_id)->where('currency='.$db->quote($r->currency).' FOR UPDATE');
                $db->setQuery($q);
				$b = $db->loadObject();
            }
            
			$amount = (float)$r->amount;
			if($amount<=0)
			{
				throw new \RuntimeException('Invalid refund amount.');
			}
            
			$after = (float)$b->available_balance+$amount;
            $balanceUpdate = (object) ['id' => (int) $b->id, 'available_balance' => number_format($after, 6, '.', ''), 'lifetime_credits' => number_format((float) $b->lifetime_credits + $amount, 6, '.', ''), 'modified' => Factory::getDate()->toSql()];
            
			$db->updateObject('#__debel_financial_balances', $balanceUpdate, 'id');
            
			$ledger = (object)['user_id'=>(int)$r->user_id,'currency'=>$r->currency,'transaction_scope'=>'refund','transaction_id'=>(int)$r->id,'entry_type'=>'credit','amount_delta'=>number_format($amount,6,'.',''),'balance_after'=>number_format($after,6,'.',''),'description'=>'Refund for purchase '.$r->purchase_reference,'created'=>Factory::getDate()->toSql()];
            $db->insertObject('#__debel_balance_ledger',$ledger);
            
			$refundUpdate = (object) ['id' => $id, 'status' => 'succeeded', 'processed_transaction_id' => (int) $ledger->id, 'modified' => Factory::getDate()->toSql()];
            $db->updateObject('#__debel_refund_requests', $refundUpdate, 'id');
            
			$db->transactionCommit();
            
			$app->enqueueMessage(Text::_('COM_DEBEL_FINANCIAL_REFUND_CREDITED'),'message');
        } catch(\Throwable $e) {
			$db->transactionRollback();
			$app->enqueueMessage($e->getMessage(),'error');
		}
       
	   $this->setRedirect(Route::_('index.php?option=com_debel&view=refundrequests',false));
    }
}
