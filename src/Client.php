<?php

namespace rdx\invoicer;

class Client extends Model {

	static public $_table = 'clients';



	protected function relate_invoices() {
		return $this->to_many(Invoice::class, 'client_id')->order('cast(number as unsigned) DESC');
	}



	public function __toString() {
		return $this->name;
	}

	protected function get_prefix_padded() : string {
		return str_pad($this->prefix, 2, '0', STR_PAD_LEFT);
	}

}
