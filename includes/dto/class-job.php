<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Job DTO
 *
 * Standard Job Object
 *
 * Used internally across all Providers.
 *
 * @package JahanJobConnect
 */

class JJC_Job {

	/**
	 * External Job ID
	 *
	 * @var string
	 */
	public $external_id = '';

	/**
	 * Provider Slug
	 *
	 * @var string
	 */
	public $provider = '';

	/**
	 * Job Title
	 *
	 * @var string
	 */
	public $title = '';

	/**
	 * Occupation
	 *
	 * @var string
	 */
	public $occupation = '';

	/**
	 * Internal Category
	 *
	 * @var string
	 */
	public $category = '';

	/**
	 * Employer
	 *
	 * Internal use only.
	 *
	 * @var string
	 */
	public $company = '';

	/**
	 * Job Description
	 *
	 * @var string
	 */
	public $description = '';
	
	/**
    * Original Description
    *
    * @var string
    */
    public $description_original = '';

	/**
	 * Primary Employment Type
	 *
	 * Legacy compatibility
	 *
	 * @var string
	 */
	public $employment_type = '';

	/**
	 * Multiple Job Types
	 *
	 * Examples:
	 * Full Time
	 * Part Time
	 * Hybrid
	 * Remote
	 * Internship
	 *
	 * @var array
	 */
	public $job_types = array();

	/**
	 * Contract Type
	 *
	 * @var string
	 */
	public $contract_type = '';
	
	/**
     * Qualification
    *
    * Education Level
    *
    * Examples:
    * گواهی
    * مدرک کارشناسی
    * مدرک کارشناسی ارشد
    * دکترا
    *
    * @var string
    */
    public $qualification = '';

	/**
	 * Remote Type
	 *
	 * Remote
	 * Hybrid
	 * On Site
	 *
	 * @var string
	 */
	public $remote_type = '';
	
	/**
    * Remote Availability
    *
    * @var bool
    */
    public $remote = false;
	
	/**
    * Experience
    *
    * @var string
    */
    public $experience = '';
    
    /**
    * Career Level
    *
    * @var string
    */
    public $career_level = '';
    
    /**
    * Gender
    *
    * @var string
    */
    public $gender = '';
    
    /**
    * Job Start Date
    *
    * @var string
    */
    public $start_date = '';

	/**
	 * Salary
	 *
	 * @var string
	 */
	public $salary = '';

	/**
	 * City
	 *
	 * @var string
	 */
	public $city = '';

	/**
	 * Region
	 *
	 * @var string
	 */
	public $region = '';

	/**
	 * Postal Code
	 *
	 * @var string
	 */
	public $postal_code = '';

	/**
	 * Country
	 *
	 * @var string
	 */
	public $country = '';

	/**
	 * Street
	 *
	 * @var string
	 */
	public $street = '';

	/**
	 * Latitude
	 *
	 * @var float
	 */
	public $latitude = 0;

	/**
	 * Longitude
	 *
	 * @var float
	 */
	public $longitude = 0;

	/**
	 * Language
	 *
	 * @var string
	 */
	public $language = 'de';

	/**
	 * Published Date
	 *
	 * @var string
	 */
	public $published_at = '';
	
	/**
    * Last Updated Date
    *
    * @var string
    */
    public $updated_at = '';

	/**
	 * Expiry Date
	 *
	 * @var string
	 */
	public $expiry_date = '';

	/**
	 * Apply URL
	 *
	 * @var string
	 */
	public $apply_url = '';

	/**
	 * Source URL
	 *
	 * @var string
	 */
	public $source_url = '';

	/**
	 * Raw Provider Response
	 *
	 * @var array
	 */
	public $raw = array();

}