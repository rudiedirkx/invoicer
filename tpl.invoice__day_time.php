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
				<th>Dag</th>
				<th>Beschrijving</th>
				<th>Aantal</th>
				<th>Uurtarief</th>
			</tr>
			<? $day = 0 ?>
			<? foreach (array_values($invoice->lines) as $n => $line): ?>
				<tr>
					<td><?= $day == $line->day ? '' : html($line->day) ?></td>
					<td><?= html($line->description) ?></td>
					<td><?= html($line->subtotal_time) ?></td>
					<td><?= $n > 0 ? '' : html_money($invoice->rate) ?></td>
				</tr>
				<? $day = $line->day ?>
			<? endforeach ?>
			<tr class="space-before">
				<td colspan="2">Subtotaal</td>
				<td><?= html($invoice->total_subtotal_time) ?></td>
				<td class="money"><?= html_money($subtotal = $invoice->total_subtotal / 60 * $invoice->rate) ?></td>
			</tr>
			<tr class="space-before">
				<td colspan="2">BTW <?= $invoice->vat ?>%</td>
				<td></td>
				<td class="money"><?= html_money($vatAmount = $subtotal * $invoice->vat / 100) ?></td>
			</tr>
			<?if ($invoice->client->billing_footer): ?>
				<tr class="space-before client-footer">
					<td colspan="4"><?= $invoice->client->billing_footer ?></td>
				</tr>
			<? endif ?>
			<tr class="space-before total">
				<td colspan="2">Totaal</td>
				<td></td>
				<td class="money"><?= html_money($subtotal + $vatAmount) ?></td>
			</tr>
		</table>

		<? require __DIR__ . '/tpl.invoice_bottom.php'; ?>
	</body>
</html>
