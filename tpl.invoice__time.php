<?php

use rdx\invoicer\Invoice;

/** @var Invoice $invoice */

?>
<html>
	<head>
		<? require __DIR__ . '/tpl.invoice_head.php'; ?>
	</head>

	<body>
		<? require __DIR__ . '/tpl.invoice_top.php'; ?>

		<table class="lines">
			<tr class="space-after">
				<th>Beschrijving</th>
				<th>Aantal</th>
				<th>Uurtarief</th>
			</tr>
			<? $day = 0 ?>
			<? foreach (array_values($invoice->lines) as $n => $line): ?>
				<tr>
					<td><?= html($line->description) ?></td>
					<td><?= html($line->subtotal_time) ?></td>
					<td><?= $n > 0 ? '' : html_money($invoice->rate) ?></td>
				</tr>
				<? $day = $line->day ?>
			<? endforeach ?>
			<tr class="space-before">
				<td>Subtotaal</td>
				<td><?= html($invoice->total_subtotal_time) ?></td>
				<td class="money"><?= html_money($subtotal = $invoice->total_subtotal / 60 * $invoice->rate) ?></td>
			</tr>
			<tr class="space-before">
				<td>BTW <?= $invoice->vat ?>%</td>
				<td></td>
				<td class="money"><?= html_money($vatAmount = $subtotal * $invoice->vat / 100) ?></td>
			</tr>
			<?if ($invoice->client->billing_footer): ?>
				<tr class="space-before client-footer">
					<td colspan="3"><?= $invoice->client->billing_footer ?></td>
				</tr>
			<? endif ?>
			<tr class="space-before total">
				<td>Totaal</td>
				<td></td>
				<td class="money"><?= html_money($subtotal + $vatAmount) ?></td>
			</tr>
		</table>

		<? require __DIR__ . '/tpl.invoice_bottom.php'; ?>
	</body>
</html>
