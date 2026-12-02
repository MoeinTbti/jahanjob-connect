<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Category Rules
 *
 * Maps German job occupations/titles
 * to Jahan Job internal categories.
 *
 * Unmatched jobs are assigned to "سایر".
 *
 * @package JahanJobConnect
 */

class JJC_Category_Rules {

	public static function get() {

		return array(

			/**
			 * ---------------------------------------
			 * 1. فناوری اطلاعات
			 * ---------------------------------------
			 */
			'فناوری اطلاعات' => array(

				// Software / Development
				'softwareentwickler',
				'software engineer',
				'webentwickler',
				'web developer',
				'frontendentwickler',
				'frontend developer',
				'backendentwickler',
				'backend developer',
				'full-stack',
				'full stack',
				'programmierer',
				'programmiererin',
				'softwareprogrammierer',

				// IT / Informatik
				'informatiker',
				'informatikerin',
				'informatik',
				'fachinformatiker',
				'fachinformatikerin',
				'it-systemadministrator',
				'systemadministrator',
				'it-administrator',
				'it-support',
				'it service',
				'it-service',

				// IT Infrastructure / Data
				'devops',
				'cloud engineer',
				'cloud computing',
				'softwarearchitekt',
				'datenbankadministrator',
				'datenbankentwickler',

				// Programming / Technology-specific roles
				'javascript entwickler',
				'typescript entwickler',
				'python entwickler',
				'java entwickler',
				'php entwickler',
				'node.js entwickler',
				'react entwickler',
				'angular entwickler',
				'vue.js entwickler',
				'laravel entwickler',
				'wordpress developer',

			),

			/**
			 * ---------------------------------------
			 * 2. برق و الکترونیک
			 * ---------------------------------------
			 */
			'برق و الکترونیک' => array(

				// Electrical
				'elektriker',
				'elektrikerin',
				'elektroniker',
				'elektronikerin',
				'elektroinstallateur',
				'elektroinstallateurin',
				'elektroingenieur',
				'elektroingenieurin',
				'elektrotechnik',
				'elektrotechniker',
				'elektrotechnikerin',

				// Electronics
				'elektronikentwickler',
				'elektronikentwicklerin',
				'electronics engineer',
				'electrical engineer',
				'electrical engineering',

				// Energy / Electrical systems
				'energietechnik',
				'energietechniker',
				'energietechnikerin',
				'energietechnikingenieur',
				'stromversorgung',

			),

			/**
            * ---------------------------------------
            * 3. مکانیک
            * ---------------------------------------
            */
            'مکانیک' => array(

        	// Mechanical Engineering
        	'maschinenbau',
        	'maschinenbauingenieur',
        	'maschinenbauingenieurin',
        	'maschinenbauingenieur/in',
        	'maschinenbautechniker',
        	'maschinenbautechnikerin',
        	'maschinenbautechniker/in',
        
        	'mechanical engineer',
        	'mechanical engineering',
        	'mechanikingenieur',
        	'mechanikingenieurin',
        	'mechanikingenieur/in',
        
        	// Industrial Mechanics
        	'industriemechaniker',
        	'industriemechanikerin',
        	'industriemechaniker/in',
        
        	'konstruktionsmechaniker',
        	'konstruktionsmechanikerin',
        	'konstruktionsmechaniker/in',
        
        	'werkzeugmechaniker',
        	'werkzeugmechanikerin',
        	'werkzeugmechaniker/in',
        
        	'verfahrensmechaniker',
        	'verfahrensmechanikerin',
        	'verfahrensmechaniker/in',
        
        	'instandhaltungsmechaniker',
        	'instandhaltungsmechanikerin',
        	'instandhaltungsmechaniker/in',
        
        	'mechaniker',
        	'mechanikerin',
        	'mechaniker/in',
        
        	// Automotive
        	'kfz-mechaniker',
        	'kfz-mechanikerin',
        	'kfz-mechaniker/in',
        
        	'kfz-mechatroniker',
        	'kfz-mechatronikerin',
        	'kfz-mechatroniker/in',
        
        	'kraftfahrzeugtechniker',
        	'kraftfahrzeugtechnikerin',
        	'kraftfahrzeugtechniker/in',
        
        	'kraftfahrzeugtechnikermeister',
        	'kraftfahrzeugtechnikermeisterin',
        	'kraftfahrzeugtechnikermeister/in',
        
        	'kfz-techniker',
        	'kfz-technikermeister',
        	'kfz-meister',
        
        	'fahrzeugtechnik',
        	'fahrzeugtechniker',
        
        	// CNC / Manufacturing
        	'zerspanungsmechaniker',
        	'zerspanungsmechanikerin',
        	'zerspanungsmechaniker/in',
        
        	'cnc-fräser',
        	'cnc fräser',
        	'cnc-fräser/in',
        
        	'cnc-dreher',
        	'cnc dreher',
        	'cnc-dreher/in',
        
        	// Machines / Production Equipment
        	'maschinen- und anlagenführer',
        	'maschinen-und-anlagenführer',
        	'maschinenanlagenführer',
        	'anlagenführer',
        	'maschinenführer',
        	'maschinenbediener',
        
        	// Mechanical Maintenance
        	'mechanische instandhaltung',
        	'mechanische wartung',
        	'instandhaltung',
        	'wartung mechanisch',
        
        	// Mechatronics
        	'mechatroniker',
        	'mechatronikerin',
        	'mechatroniker/in',
        
            ),

			/**
			 * ---------------------------------------
			 * 4. عمران و تاسیسات
			 * ---------------------------------------
			 */
			'عمران و تاسیسات' => array(

				// Civil Engineering
				'bauingenieur',
				'bauingenieurin',
				'bauingenieurwesen',
				'bauleiter',
				'bauleiterin',
				'bautechniker',
				'bautechnikerin',
				'hochbau',
				'tiefbau',
				'straßenbau',
				'kanalbau',
				'konstruktiver ingenieurbau',

				// Construction
				'construction engineer',
				'civil engineer',
				'civil engineering',
				'construction management',

				// Building Services
				'haustechnik',
				'gebäudetechnik',
				'versorgungstechnik',
				'versorgungstechniker',
				'versorgungstechnikerin',
				'heizung',
				'sanitär',
				'heizung sanitär klima',
				'shkl',
				'klimatechnik',
				'lüftungstechnik',
				'anlagentechnik',
				'anlagenmechaniker',
				'anlagenmechanikerin',

			),

			/**
			 * ---------------------------------------
			 * 5. پرستاری
			 * ---------------------------------------
			 */
			'پرستاری' => array(

	            // Nursing
	            'pflegefachkraft',
	            'pflegefachmann',
	            'pflegefachfrau',
	            'pflegefachkraft/in',

	            'gesundheits- und krankenpfleger',
	            'gesundheits- und krankenpflegerin',
	            'gesundheits- und krankenpfleger/in',

	            'krankenpfleger',
	            'krankenpflegerin',
	            'krankenpfleger/in',

	            'altenpfleger',
	            'altenpflegerin',
	            'altenpfleger/in',

	            'kinderkrankenpfleger',
	            'kinderkrankenpflegerin',
	            'kinderkrankenpfleger/in',

	            'pflegeassistent',
	            'pflegeassistentin',
	            'pflegeassistent/in',

	            'pflegehelfer',
	            'pflegehelferin',
	            'pflegehelfer/in',

	            // Nursing Management
	            'pflegedienstleiter',
	            'pflegedienstleiterin',
	            'pflegedienstleiter/in',
	            'pflegedienstleitung',

	            'nursing',
	            'nurse',

            ),

			/**
			 * ---------------------------------------
			 * 6. پیراپزشکی
			 * ---------------------------------------
			 */
			'پیراپزشکی' => array(

				// Speech Therapy
				'logopäde',
				'logopädin',
				'logopäd',

				// Physiotherapy
				'physiotherapeut',
				'physiotherapeutin',
				'physiotherapie',

				// Occupational Therapy
				'ergotherapeut',
				'ergotherapeutin',
				'ergotherapie',

				// Medical Assistant
				'medizinische/r fachangestellte/r',
				'medizinische fachangestellte',
				'medizinischer fachangestellter',
				'mfa',

				// Medical Technical Professions
				'mtra',
				'medizinisch-technische radiologie',
				'medizinisch-technischer radiologieassistent',
				'mtla',
				'medizinisch-technische laboratorium',
				'mta',
				'pta',

				// Emergency Medical Professions
				'notfallsanitäter',
				'notfallsanitäterin',
				'rettungssanitäter',
				'rettungssanitäterin',

				// Midwifery
				'hebamme',
				'entbindungspfleger',
				'geburtshilfe',

				// Other Allied Health
				'podologe',
				'podologin',
				'podologie',
				'diätassistent',
				'diätassistentin',

				// Medical / Clinical
				'assistenzarzt',
				'assistenzärztin',

			),

		);

	}

}