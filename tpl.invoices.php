<?php

use rdx\invoicer\Invoice;

/**
 * @var array<int, Invoice> $invoices
 * @var bool $show_client
 * @var bool $show_total
 */

Invoice::eagers($invoices, ['num_lines', 'total_subtotal']);

?>
<style>
body:not(.show-dates) .dates-date,
body:not(.show-admin-notes) .admin-notes {
	display: none;
}
td.emailed {
	background-color: #afa;
}
</style>

<div class="vscroll" tabindex="-1">
	<table>
		<thead>
			<tr>
				<th>Num</th>
				<th class="c">
					<input type="checkbox" onchange="document.body.classList.toggle('show-dates')" title="Toggle showing dates" />
				</th>
				<th class="dates-date r" nowrap>Billed</th>
				<th class="dates-date" nowrap>Billing</th>
				<th class="dates-date" nowrap>Paid</th>
				<? if ($show_client): ?>
					<th>Client</th>
				<? endif ?>
				<th>Subject</th>
				<th>
					Summary
					<input type="checkbox" onchange="document.body.classList.toggle('show-admin-notes')" title="Toggle admin notes" />
				</th>
				<th class="admin-notes">Admin notes</th>
			</tr>
		</thead>
		<tbody>
			<? $total = 0 ?>
			<? foreach ($invoices as $invoice): ?>
				<? $total += $invoice->total_subtotal_money ?>
				<tr>
					<td nowrap><a href="<?= get_url('invoice', ['id' => $invoice->id]) ?>"><?= html($invoice->number_full) ?></a></td>
					<td class="c<?= $invoice->emailed_id ? ' emailed' : '' ?>" title="<?= html($invoice->dates_title) ?>">
						<? if ($invoice->paid_date): ?>
							<span class="unicode-icon paid">&#128176;</span>
						<? elseif ($invoice->billing_date): ?>
							<span class="unicode-icon billed">&#128338;</span>
						<? endif ?>
					</td>
					<td class="dates-date r" nowrap><?= html_money(round($invoice->total_subtotal_money_inc_vat), 0, currency: false) ?></td>
					<td class="dates-date" nowrap><?= out_date($invoice->billing_date) ?></td>
					<td class="dates-date" nowrap><?= out_date($invoice->paid_date) ?></td>
					<? if ($show_client): ?>
						<td><?= html($invoice->client) ?></td>
					<? endif ?>
					<td><?= html($invoice->description) ?></td>
					<td><?= html($invoice->summary) ?></td>
					<td class="admin-notes"><?= html($invoice->notes) ?></td>
				</tr>
			<? endforeach ?>
		</tbody>
		<? if ($show_total): ?>
			<tfoot>
				<tr>
					<td colspan="3"></td>
					<td colspan="2" class="dates-date"></td>
					<td style="font-weight: bold"><?= html_money($total, 0) ?></td>
				</tr>
			</tfoot>
		<? endif ?>
	</table>
</div>
