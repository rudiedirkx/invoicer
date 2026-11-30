<?php

use rdx\invoicer\Invoice;

require 'inc.bootstrap.php';

$invoice = Invoice::find($_GET['id'] ?? 0);
if (!$invoice) exit('No invoice');
if (!$invoice->canSendEmail()) exit("Can't send email");

$email = $invoice->createEmail();
$addresses = [
	'From' => $email->getFrom(),
	'To' => $email->getTo(),
	'Bcc' => $email->getBcc(),
];

require 'tpl.header.php';

?>
<style>
.email-html {
	width: 100%;
	height: 15em;
	border: solid 1px #aaa;
}
</style>

<h1>
	<a href="<?= get_url('index') ?>">&lt;&lt;</a> |
	<a href="<?= get_url('invoice', ['id' => $invoice->id]) ?>"><?= html($invoice->number_full) ?></a> -
	EMAIL
</h1>

<table>
	<? foreach ($addresses as $label => $list): ?>
		<tr>
			<th><?= $label ?></th>
			<td>
				<? foreach ($list as $address): ?>
					<div><?= html($address->toString()) ?></div>
				<? endforeach ?>
			</td>
		</tr>
	<? endforeach ?>
	<tr>
		<th>Subject</th>
		<td><?= html($email->getSubject()) ?></td>
	</tr>
	<tr>
		<th>Attachments</th>
		<td>
			<? foreach ($email->getAttachments() as $attachment): ?>
				<div><?= html($attachment->getFilename()) ?></div>
			<? endforeach ?>
		</td>
	</tr>
</table>

<br>

<iframe class="email-html" srcdoc="<?= html($email->getHtmlBody()) ?>"></iframe>

<?php

require 'tpl.footer.php';
