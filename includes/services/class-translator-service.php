<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JJC_Translator_Service {

	/**
	 * Translator
	 *
	 * @var JJC_Translator
	 */
	private $translator;

	public function __construct() {

		$this->translator = new JJC_OpenAI_Translator();

	}

	public function translate(
		string $text
	): string {

		if ( empty( trim( $text ) ) ) {
			return '';
		}

		JJC_Logger::write(
			'Translator Service Started'
		);

		return $this->translator->translate(
			$text
		);

	}

}