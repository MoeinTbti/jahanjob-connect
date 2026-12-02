<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="wrap">

	<h1><?php esc_html_e( 'JahanJob Connect', 'jahanjob-connect' ); ?></h1>

	<p class="description">
		<?php esc_html_e( 'International Job Synchronization Platform', 'jahanjob-connect' ); ?>
	</p>

	<hr>

	<div class="notice notice-info inline">
		<p>
			<strong>Version:</strong>
			<?php echo esc_html( JJC_Helper::version() ); ?>
		</p>
	</div>

	<table class="widefat striped">

		<tbody>

			<tr>
				<td width="250"><strong>Status</strong></td>
				<td id="jjc-status">
					<span style="color:#d63638;">Disconnected</span>
				</td>
			</tr>

			<tr>
				<td><strong>Provider</strong></td>
				<td>Bundesagentur für Arbeit</td>
			</tr>

			<tr>
				<td><strong>API Status</strong></td>
				<td id="jjc-api-status">Unknown</td>
			</tr>

			<tr>
				<td><strong>Imported Jobs</strong></td>
				<td>0</td>
			</tr>

			<tr>
				<td><strong>Updated Jobs</strong></td>
				<td>0</td>
			</tr>

			<tr>
				<td><strong>Failed Jobs</strong></td>
				<td>0</td>
			</tr>

			<tr>
				<td><strong>Last Sync</strong></td>
				<td>Never</td>
			</tr>

		</tbody>

	</table>

	<p style="margin-top:20px;">

		<button
			id="jjc-test-api"
			class="button button-primary"
			style="margin-left:10px;">

			Test Bundesagentur Connection

		</button>
		
		<button
        	id="jjc-fetch-jobs"
	        class="button button-secondary"
        	style="margin-left:10px;">

        	Fetch Jobs

        </button>
        
        <button
	        id="jjc-run-worker"
	        class="button button-secondary"
	        style="margin-left:10px;">

	        Run Translation Worker

        </button>
        
        <button
	        id="jjc-reset-queue"
	        class="button button-secondary"
	        style="margin-left:10px;">

	        Reset Translation Queue

        </button>

	</p>

	<div id="jjc-result"></div>
	<div id="jjc-fetch-result" style="margin-top:15px;"></div>
	<div id="jjc-worker-result" style="margin-top:15px;"></div>
	<div id="jjc-queue-result" style="margin-top:15px;"></div>

</div>

<script>

jQuery(function($){

	$('#jjc-test-api').on('click', function(){

		$('#jjc-result').html('<p>Checking connection...</p>');

		$.post(
			ajaxurl,
			{
				action : 'jjc_test_connection',
				nonce  : '<?php echo esc_js( wp_create_nonce( 'jjc_nonce' ) ); ?>'
			},
			function(response){

				if(response.success){

					if(response.data.connected){

						$('#jjc-status').html(
							'<span style="color:#00a32a;"><strong>Connected ✔</strong></span>'
						);

						$('#jjc-api-status').html('HTTP 200');

						$('#jjc-result').html(
							'<div class="notice notice-success inline"><p>Connection to Bundesagentur API established successfully.</p></div>'
						);

					}else{

						$('#jjc-status').html(
							'<span style="color:#d63638;"><strong>Disconnected</strong></span>'
						);

						$('#jjc-api-status').html('Connection Failed');

						$('#jjc-result').html(
							'<div class="notice notice-error inline"><p>Unable to connect to Bundesagentur API.</p></div>'
						);

					}

				}else{

					$('#jjc-result').html(
						'<div class="notice notice-error inline"><p>Unexpected AJAX error.</p></div>'
					);

				}

			}
		);

	});
	
	$('#jjc-fetch-jobs').on('click', function(){

	$('#jjc-fetch-result').html('<p>Fetching jobs...</p>');

	$.post(
		ajaxurl,
		{
			action : 'jjc_fetch_jobs',
			nonce  : '<?php echo esc_js( wp_create_nonce( 'jjc_nonce' ) ); ?>'
		},
		function(response){

			if(response.success){

				$('#jjc-fetch-result').html(
                 '<div class="notice notice-success inline">' +
                 '<p>' +
                    response.data.message +
                 '<br><strong>Jobs:</strong> ' +
                     response.data.count +
                 '</p>' +
                '</div>'
                );

			}else{

				$('#jjc-fetch-result').html(
					'<div class="notice notice-error inline">' +
					'<p>' + response.data.message + '</p>' +
					'</div>'
				);

			}

		}
	);

});

    $('#jjc-run-worker').on('click', function(){

	$('#jjc-worker-result').html(
		'<p>Running Worker...</p>'
	);

	$.post(

		ajaxurl,

		{

			action : 'jjc_run_translation_worker',

			nonce  : '<?php echo esc_js(
				wp_create_nonce('jjc_nonce')
			); ?>'

		},

		function(response){

			$('#jjc-worker-result').html(

				'<pre>' +

				JSON.stringify(
					response.data,
					null,
					2
				) +

				'</pre>'

			);

		}

	);

});

        $('#jjc-reset-queue').on('click', function(){


	if(
		! confirm(
			'Are you sure you want to reset translation queue?'
		)
	){

		return;

	}



	$('#jjc-queue-result').html(
		'<p>Resetting Translation Queue...</p>'
	);



	$.post(

		ajaxurl,

		{

			action : 'jjc_reset_translation_queue',

			nonce  : '<?php echo esc_js(
				wp_create_nonce('jjc_nonce')
			); ?>'

		},

		function(response){


			if(response.success){


				$('#jjc-queue-result').html(

					'<div class="notice notice-success inline">' +

					'<p>' +

					response.data.message +

					'<br><strong>Removed Items:</strong> ' +

					response.data.removed +

					'</p>' +

					'</div>'

				);


			}else{


				$('#jjc-queue-result').html(

					'<div class="notice notice-error inline">' +

					'<p>' +

					response.data.message +

					'</p>' +

					'</div>'

				);


			}


		}

	);


});

});

</script>