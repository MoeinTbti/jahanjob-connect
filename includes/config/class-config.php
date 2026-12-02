<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin Configuration
 *
 * @package JahanJobConnect
 */

class JJC_Config {

	const BA_API_BASE = 'https://rest.arbeitsagentur.de/jobboerse/jobsuche-service';
	
	const BA_API_VERSION = 'pc/v6';
	
	const BA_API_KEY = 'jobboerse-jobsuche';

	const API_TIMEOUT = 30;

	const API_RETRIES = 1;

	const USER_AGENT = 'JahanJob Connect/1.0 (+https://jahanjob.com)';
	
	const OPENAI_API_URL = 'https://api.avalai.ir/v1/chat/completions';
	
    const OPENAI_TIMEOUT = 90;

}