<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface JJC_Translator {

	public function translate(
		string $text,
		string $source = 'auto',
		string $target = 'fa'
	): string;

}