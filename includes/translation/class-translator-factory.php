<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JJC_Translator_Factory {

	public static function make(): JJC_Translator {

		return new JJC_OpenAI_Translator();

	}

}