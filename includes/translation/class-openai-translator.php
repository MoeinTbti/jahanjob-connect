<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * OpenAI Translator
 *
 * @package JahanJobConnect
 */

class JJC_OpenAI_Translator implements JJC_Translator {

	/**
	 * API Key
	 *
	 * @var string
	 */
	private $api_key;

	/**
	 * Model
	 *
	 * @var string
	 */
	private $model;

	/**
	 * Constructor
	 */
	public function __construct() {

		$this->api_key = trim(
			get_option( 'jjc_openai_api_key', '' )
		);

		/*
		 * اگر داخل تنظیمات مدل انتخاب شده باشد
		 * همان استفاده می‌شود.
		 * در غیر اینصورت GPT-5.5 پیشفرض است.
		 */
		$this->model = trim(
			get_option(
				'jjc_openai_model',
				'gpt-5.5'
			)
		);

	}

	/**
	 * Translate Text
	 *
	 * @param string $text
	 * @param string $source
	 * @param string $target
	 *
	 * @return string
	 */
	public function translate(
		string $text,
		string $source = 'auto',
		string $target = 'fa'
	): string {

		if ( empty( trim( $text ) ) ) {
			return '';
		}

		if ( empty( $this->api_key ) ) {

			JJC_Logger::write(
				'OpenAI API Key Missing'
			);

			return '';

		}

		return $this->request_translation( $text );

	}

	/**
	 * Request Translation
	 *
	 * @param string $text
	 *
	 * @return string
	 */
	private function request_translation(
		string $text
	): string {
	    
	    JJC_Logger::write(
	'===== TRANSLATION INPUT DEBUG ====='
);

JJC_Logger::write(
	'Input Length: ' .
	mb_strlen( $text )
);

JJC_Logger::write(
	'HTML TAG CHECK: ' .
	(
		$text !== wp_strip_all_tags( $text )
			? 'HTML DETECTED'
			: 'PLAIN TEXT'
	)
);

JJC_Logger::write(
	'Translation Input: ' .
	$text
);

		$prompt = <<<PROMPT
You are a professional translator specializing in job advertisements.

Translate the following job description into fluent, natural Persian.

Rules:

- Translate accurately and completely. Do not summarize or omit useful job-related information.
- Preserve the original structure, hierarchy, order, and formatting.
- Convert Markdown to valid HTML for WordPress post_content:
  - ## / ### / etc. → corresponding <h2>, <h3>, etc.
  - **text** → <strong>text</strong>
  - Markdown bullet lists → <ul><li>...</li></ul>
  - Numbered lists → <ol><li>...</li></ol>
  - Paragraphs → <p>...</p>
- Output valid HTML only. Do not output Markdown or code fences.

Employer contact removal:

- Remove employer contact information and direct application instructions.
- Remove contact emails, phone/fax numbers, contact persons, contact addresses, and direct employer contact/application links.
- Remove sentences such as "contact us", "send your application to...", "apply by email...", "for questions contact..." and equivalent expressions.
- Remove sections whose primary purpose is employer contact or direct application submission, such as Kontakt, Ansprechpartner, Bewerbung, Ihre Bewerbung, Kontaktaufnahme, or equivalent sections.
- If a sentence contains both useful job information and contact information, keep the useful information and remove only the contact-related part.
- Do not remove company names, useful company information, technical information, technologies, products, programming languages, job requirements, or websites that are part of the informational job description.
- Do not remove email, phone, website, or communication terms when they describe job duties, required skills, or technical requirements rather than employer contact information.

Other rules:

- Translate both German and English into Persian.
- Keep company, product, programming language, and technology names unchanged.
- Do not explain your changes.
- Output ONLY the final Persian HTML.

TEXT:

{$text}
PROMPT;

		$payload = array(

			'model' => $this->model,

			'messages' => array(

				array(
					'role'    => 'user',
					'content' => $prompt,
				),

			),

			'temperature' => 0,

		);

		$response = wp_remote_post(

			JJC_Config::OPENAI_API_URL,

			array(

				'timeout' => JJC_Config::OPENAI_TIMEOUT,

				'headers' => array(

					'Authorization' => 'Bearer ' . $this->api_key,

					'Content-Type'  => 'application/json',

				),

				'body' => wp_json_encode( $payload ),
				
				// 'httpversion' => '1.1',
				
				// 'blocking' => true,

			)

		);

		if ( is_wp_error( $response ) ) {

			JJC_Logger::write(
				'OpenAI Error: ' .
				$response->get_error_message()
			);

			return '';

		}

		$status = wp_remote_retrieve_response_code(
			$response
		);

		JJC_Logger::write(
			'OpenAI Model: ' . $this->model
		);

		JJC_Logger::write(
			'OpenAI HTTP: ' . $status
		);

		if ( 200 !== $status ) {

			JJC_Logger::write(
				wp_remote_retrieve_body(
					$response
				)
			);

			return '';

		}

		$body = json_decode(

			wp_remote_retrieve_body(
				$response
			),

			true

		);

		if (

			empty(
				$body['choices'][0]['message']['content']
			)

		) {

			JJC_Logger::write(
				'OpenAI Empty Translation'
			);

			return '';

		}

		$translation = trim(

			$body['choices'][0]['message']['content']

		);

		JJC_Logger::write(
			'Translation Success'
		);

		JJC_Logger::write(
    'Translator Returning Length: ' .
    mb_strlen( $translation )
);

		return $translation;

	}

}