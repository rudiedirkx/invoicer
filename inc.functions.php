<?php

use rdx\invoicer\Config;
use rdx\invoicer\InvoiceLine;

function get_ascii( string $raw, string $delim = '-' ) : string {
	return trim(preg_replace('#[' . preg_quote($delim, '#') . ']+#', $delim, preg_replace('#[^a-z0-9]+#i', $delim, $raw)), $delim);
}

/**
 * @param AssocArray $query
 */
function get_url( string $path, array $query = array() ) : string {
	$query = $query ? '?' . http_build_query($query) : '';
	$path = $path ? $path . '.php' : basename($_SERVER['SCRIPT_NAME']);
	return $path . $query;
}

/**
 * @param AssocArray $query
 */
function do_redirect( string $path, array $query = array() ) : never {
	$url = get_url($path, $query);
	header('Location: ' . $url);
	exit;
}

function html_asset( string $src ) : string {
	$buster = '?_' . filemtime($src);
	return $src . $buster;
}

function html_money( float $amount, int $decimals = 2, string $locale = INVOICER_LOCALE, bool $currency = true ) : string {
	$seps = InvoiceLine::MONEY_SEPARATORS[$locale];
	$currency = $currency ? INVOICER_CURRENCY . ' ' : '';
	return $currency . number_format($amount, $decimals, $seps[1], $seps[0]);
}

function out_date( null|int|string $date, ?string $format = null ) : string {
	if (!$date) {
		return '';
	}
	$time = is_numeric($date) ? (int) $date : strtotime($date);
	return date($format ?? 'd-m-Y', $time);
}

function out_datetime( null|int|string $time ) : string {
	return out_date($time, 'd-m-Y H:i');
}

/**
 * @param array<int|string, string> $options
 * @param array<int|string>|int|string|null $selected
 */
function html_options( array $options, array|int|string|null $selected = null, string $empty = '' ) : string {
	$selected = (array) $selected;

	$html = '';
	$empty && $html .= '<option value="">' . $empty;
	foreach ( $options AS $value => $label ) {
		$isSelected = in_array($value, $selected) ? ' selected' : '';
		$html .= '<option value="' . html($value) . '"' . $isSelected . '>' . html($label) . '</option>';
	}
	return $html;
}

function html( string|int|float|Stringable|null $text ) : string {
	return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8') ?: htmlspecialchars((string)$text, ENT_QUOTES, 'ISO-8859-1');
}

function db() : db_generic {
	return $GLOBALS['db'];
}

function config() : Config {
	return $GLOBALS['config'];
}
