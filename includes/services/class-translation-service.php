<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JJC_Translation_Service {

	public static function translate(
		string $text
	): string {

		if ( empty( $text ) ) {
			return '';
		}

		$translator = JJC_Translator_Factory::make();

		return $translator->translate( $text );

	}

}