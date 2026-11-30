<?php

return [
	'version' => 13,
	'tables' => [
		'config' => [
			'name',
			'value',
		],
		'clients' => [
			'id' => ['pk' => true],
			'name',
			'prefix',
			'address',
			'billing_name',
			'billing_footer',
			'notes',
			'billing_email',
			'billing_email_text',
		],
		'invoices' => [
			'id' => ['pk' => true],
			'updated_on' => ['unsigned' => true],
			'client_id' => ['unsigned' => true, 'references' => ['clients', 'id', 'cascade']],
			'type',
			'number',
			'description',
			'rate' => ['unsigned' => true],
			'billing_date' => ['type' => 'date'],
			'paid_date' => ['type' => 'date'],
			'emailed_on' => ['unsigned' => true],
			'emailed_id',
			'notes',
		],
		'invoice_lines' => [
			'id' => ['pk' => true],
			'invoice_id' => ['unsigned' => true, 'references' => ['invoices', 'id', 'cascade']],
			'day' => ['unsigned' => true],
			'description',
			'subtotal' => ['unsigned' => true],
		],
	],
];
