<?php

use rdx\invoicer\Invoice;

if (PHP_SAPI !== 'cli') exit('CLI only');

require 'inc.bootstrap.php';

$today = date('Y-m-d');
$invoices = Invoice::all('billing_date = ? AND emailed_on IS NULL', [$today]);

$due = count($invoices);
if ( !$due ) {
	exit(0);
}
echo "Invoice emails for $today: $due due\n\n";

$sent = 0;
$failed = 0;
foreach ($invoices as $invoice) {
	echo "$invoice->id. $invoice->basename - ";

	try {
		if (!$invoice->canSendEmail()) {
			echo "skipped\n";
			continue;
		}

		$invoice->sendEmail();
		echo "sent\n";
		$sent++;
	}
	catch (Throwable $ex) {
		echo "FAILED: {$ex->getMessage()}\n";
		$failed++;
	}
}

echo "\n$sent sent, $failed failed\n";

exit($failed);
