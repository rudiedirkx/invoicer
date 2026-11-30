<?php

namespace rdx\invoicer;

use db_generic;
use ReflectionClass;

class Config {

	private const TABLE = 'config';

	protected db_generic $db;

	public string $company_name;
	public string $company_header;
	public string $vat;
	public string $mail_from_name;
	public string $mail_subject;

	static public function create(db_generic $db) : self {
		$store = $db->select_fields(self::TABLE, 'name, value', '1');

		$config = new self($db);
		foreach ((new ReflectionClass(__CLASS__))->getProperties() as $prop) {
			if (!$prop->isPublic()) continue;
			$name = $prop->getName();

			if (isset($store[$name])) {
				$config->$name = $store[$name];
			}
			else {
				$config->add($name, '');
				$config->$name = '';
			}
		}

		return $config;
	}

	public function __construct(db_generic $db) {
		$this->db = $db;
	}

	public function add(string $name, string $value) : void {
		$this->db->insert(self::TABLE, compact('name', 'value'));
	}

	/**
	 * @param array<string, string> $config
	 */
	public function update(array $config) : void {
		foreach ($config as $name => $value) {
			$this->set($name, $value);
		}
	}

	public function set(string $name, string $value) : void {
		$this->db->update(self::TABLE, compact('value'), compact('name'));
	}

}
