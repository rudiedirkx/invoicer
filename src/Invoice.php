<?php

namespace rdx\invoicer;

use Dompdf\Dompdf;
use Dompdf\Options;
use League\CommonMark\CommonMarkConverter;
use RuntimeException;
use Symfony\Component\Mailer\Transport\Smtp\Auth\LoginAuthenticator;
use Symfony\Component\Mailer\Transport\Smtp\Auth\PlainAuthenticator;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class Invoice extends Model {

	private const MONTHS = [
		'nl' => ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'],
		'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
	];

	static public $_table = 'invoices';

	/** @var array<string, class-string<InvoiceType>> */
	static public array $types = [
		'time' => Types\Time::class,
		'day_time' => Types\DayTime::class,
		'specific' => Types\Specific::class,
	];

	/**
	 * @return array<string, string>
	 */
	static public function getTypesOptions() : array {
		return array_map(function($class) {
			return (new $class())->getLabel();
		}, self::$types);
	}



	/**
	 * @param AssocArray $override
	 */
	public function copy( array $override, bool $copyLines = false ) : int {
		self::insert($override + [
			'updated_on' => time(),
			'client_id' => $this->client_id,
			'number' => $this->number,
			'description' => $this->description,
			'type' => $this->type,
			'rate' => $this->rate,
		]);
		$id = self::$_db->insert_id();

		if ($copyLines) {
			foreach ($this->lines as $line) {
				InvoiceLine::insert([
					'invoice_id' => $id,
					'day' => $line->day,
					'description' => $line->description,
					'subtotal' => $line->subtotal,
				]);
			}
		}

		return $id;
	}

	public function renderHtml() : string {
		$html = call_user_func(function(Invoice $invoice) {
			ob_start();
			require $this->typer->getPdfTemplate();
			return ob_get_clean();
		}, $this);

		return $html;
	}

	public function renderPdf() : Dompdf {
		$html = $this->renderHtml();

		$dompdf = new Dompdf(new Options(['defaultPaperSize' => 'a4']));
		$dompdf->loadHtml($html);
		$dompdf->render();

		return $dompdf;
	}

	public function canSendEmail() : bool {
		if (!INVOICER_SMTP_HOST || !INVOICER_SMTP_PORT || !INVOICER_SMTP_USER || !INVOICER_SMTP_PASS) {
			return false;
		}

		if (!config()->mail_subject) {
			return false;
		}

		return $this->client->billing_email && $this->client->billing_email_text;
	}

	public function sendEmail() : void {
		$email = $this->createEmail();

		$transport = new EsmtpTransport(INVOICER_SMTP_HOST, INVOICER_SMTP_PORT);
		$transport->setRequireTls(true);
		// $transport->setAuthenticators([new PlainAuthenticator(), new LoginAuthenticator()]);
		$transport->setUsername(INVOICER_SMTP_USER);
		$transport->setPassword(INVOICER_SMTP_PASS);
		$sent = $transport->send($email);
		if (!$sent) {
			throw new RuntimeException('Email not sent');
		}

		$now = time();
		if (INVOICER_MAIL_LOG) {
			$this->writeEmailLog($sent->getDebug(), $now);
		}

		$this->update([
			'emailed_on' => $now,
			'emailed_id' => $sent->getMessageId(),
		]);
		// echo $sent->getDebug();
	}

	protected function writeEmailLog( string $debug, int $time ) : void {
		$debug = preg_replace([
			'#(> AUTH \S+ ).+#',
			'#(< 334 .*\s+\[[^\]]+\] > ).+#',
		], '$1***', $debug);

		$file = sprintf(INVOICER_MAIL_LOG, $this->id . '-' . $time);
		file_put_contents($file, $debug);
	}

	protected function renderEmailHtml() : string {
		$subject = $this->getEmailSubject();
		$text = $this->getEmailText();

		$converter = new CommonMarkConverter([
			'html_input' => 'escape',
			'allow_unsafe_links' => false,
		]);
		$body = $converter->convert($text)->getContent();

		ob_start();
		require dirname(__DIR__) . '/tpl.invoice_email.php';
		return ob_get_clean();
	}

	public function createEmail() : Email {
		$subject = $this->getEmailSubject();
		$text = $this->getEmailText();
		$html = $this->renderEmailHtml();
		$pdf = $this->renderPdf()->output();

		$from = new Address(INVOICER_SMTP_USER, config()->mail_from_name);
		$to = new Address($this->client->billing_email, $this->client->billing_name);

		$email = (new Email())
			->from($from)
			->to($to)
			->subject($subject)
			->text($text)
			->html($html)
			->attach($pdf, $this->filename, 'application/pdf');

		if (INVOICER_MAIL_BCC) {
			$email->bcc(INVOICER_MAIL_BCC);
		}

		return $email;
	}

	protected function getEmailSubject() : string {
		$placeholders = $this->getEmailPlaceholders();
		return strtr(config()->mail_subject, $placeholders);
	}

	protected function getEmailText() : string {
		$placeholders = $this->getEmailPlaceholders();
		return strtr($this->client->billing_email_text ?? '', $placeholders);
	}

	/**
	 * @return array<string, string>
	 */
	protected function getEmailPlaceholders() : array {
		$months = self::MONTHS[INVOICER_LOCALE];
		$billed = $this->billing_date ?? 'today';
		$period = strtotime($billed . ' -1 week');
		$month = (int) date('n', $period);

		return [
			'MONTH' => $months[$month - 1],
			'YEAR' => date('Y', $period),
			'FROM_NAME' => config()->mail_from_name,
		];
	}

	public function getTypedSummary() : string {
		return $this->typer->getSummary($this);
	}

	static public function presave(array &$data) : void {
		self::presaveTrim($data);
		self::presaveNull($data, ['rate', 'billing_date']);

		$data['updated_on'] = time();
	}



	protected function relate_client() {
		return $this->to_one(Client::class, 'client_id');
	}

	protected function relate_lines() {
		return $this->to_many(InvoiceLine::class, 'invoice_id')->order('day asc, id asc');
	}

	protected function relate_num_lines() {
		return $this->to_count(InvoiceLine::$_table, 'invoice_id');
	}

	protected function relate_total_subtotal() {
		return $this->to_aggregate(InvoiceLine::$_table, 'sum(subtotal)', 'invoice_id');
	}



	/**
	 * @return array<int, string>
	 */
	protected function get_use_searchable_descriptions() : array {
		$prev = $this->number ? self::first([
			'client_id' => $this->client_id,
			'number' => (int) $this->number - 1,
		]) : null;
		$descs = array_unique([...$this->searchable_descriptions, ...$prev->searchable_descriptions ?? []]);
		natcasesort($descs);
		return $descs;
	}

	/**
	 * @return array<int, string>
	 */
	protected function get_searchable_descriptions() : array {
		$descs = array_unique(array_column($this->lines, 'description'));
		natcasesort($descs);
		return $descs;
	}

	protected function get_next_number() : int {
		return (int) $this->number + 1;
	}

	protected function get_next_description() : string {
		$months = self::MONTHS[INVOICER_LOCALE];
		$pattern = '#\b(' . implode('|', array_map('preg_quote', $months)) . ') (\d{4})\b#i';
		if (preg_match($pattern, $this->description, $match)) {
			$m = array_search($match[1], $months);
			$upper = false;
			if ($m === false) {
				$m = array_search(strtolower($match[1]), $months);
				$upper = $m !== false;
			}
			if ($m !== false) {
				$y = (int) $match[2];
				$m++;
				if ($m == count($months)) {
					$m = 0;
					$y++;
				}

				$month = $months[$m];
				if ($upper) {
					$month = mb_strtoupper($month[0]) . substr($month, 1);
				}
				return str_replace($match[0], $month . ' ' . $y, $this->description);
			}
		}

		return $this->description;
	}

	protected function get_typer() : InvoiceType {
		$class = self::$types[$this->type];
		return new $class();
	}

	protected function get_basename() : string {
		return get_ascii("{$this->client->name} {$this->number_full}", '-');
	}

	protected function get_filename() : string {
		return $this->basename . '.pdf';
	}

	protected function get_vat() : int {
		return (int) config()->vat;
	}

	protected function get_summary() : string {
		return rtrim($this->num_lines . ' lines, ' . $this->getTypedSummary(), ', ');
	}

	protected function get_number_full() : string {
		return $this->client->prefix_padded . $this->number_padded;
	}

	protected function get_number_padded() : string {
		return str_pad($this->number, 3, '0', STR_PAD_LEFT);
	}

	protected function get_total_subtotal_money() : int {
		return $this->typer->getMoney($this, $this->total_subtotal);
	}

	protected function get_total_subtotal_money_inc_vat() : float {
		return $this->total_subtotal_money * (100 + $this->vat) / 100;
	}

	protected function get_total_subtotal_time() : string {
		return InvoiceLine::minutesToPretty($this->total_subtotal);
	}

	protected function get_dates_title() : string {
		$billed = out_date($this->billing_date) ?: '-';
		$emailed = $this->emailed_on ? date('j-n-Y H:i', $this->emailed_on) : '-';
		$paid = out_date($this->paid_date) ?: '-';
		return "Billed $billed\nEmailed $emailed\nPaid $paid";
	}

}
