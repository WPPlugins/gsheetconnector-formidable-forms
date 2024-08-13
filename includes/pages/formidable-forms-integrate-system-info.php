<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
$frm_free_system_log = new GSCFRMDFORM_Main();
?>
<div class="system-statuswc">
	<div class="info-container">
		<h2 class="system-info"><?php esc_html_e( 'System Info', 'gsheetconnector-formidable-forms' ); ?></h2>
		<button onclick="copySystemInfo()" class="copy"><?php esc_html_e( 'Copy System Info to Clipboard', 'gsheetconnector-formidable-forms' ); ?></button>
		<?php 
		/* phpcs:disable */
		echo wp_kses_post( $frm_free_system_log->gscfrmdform_system_info() );
		/* phpcs:enable */
		 ?>
	</div>
</div>

<div class="system-debug-logs" id="opener" >
   <div class="info-container">
      <h2 class="systemifo"><span><?php echo esc_html(__('Debug Constants', 'gsheetconnector-formidable-forms')); ?></span>
    <span class="pro-ver"><?php echo esc_html(__('PRO', 'gsheetconnector-formidable-forms')); ?></span>
      
</h2>
<form method="post" style="pointer-events: none;">
<table>
  <tr>
    <th><?php echo esc_html(__('Key', 'gsheetconnector-formidable-forms')); ?></th>
    <th><?php echo esc_html(__('Info', 'gsheetconnector-formidable-forms')); ?></th>
    <th><?php echo esc_html(__('Status', 'gsheetconnector-formidable-forms')); ?></th>
  </tr>
  <tr>
    <th><?php echo esc_html(__('WP_DEBUG', 'gsheetconnector-formidable-forms')); ?></th>
    <td><?php echo esc_html(__('Enable WP_DEBUG mode', 'gsheetconnector-formidable-forms')); ?></td>
    <td>
    	<label class="switch">
  <input type="checkbox" name="frmdgsc-debug" value="">
  <span class="slider round"></span>
</label>
    </td>
  </tr>
  <tr>
    <th><?php echo esc_html(__('WP_DEBUG_LOG', 'gsheetconnector-formidable-forms')); ?></th>
    <td><?php echo esc_html(__('Enable Debug logging to the /wp-content/debug.log file', 'gsheetconnector-formidable-forms')); ?></td>
    <td>
    	<label class="switch">
  <input type="checkbox" name="frmdgsc-debug-log" value="">
  <span class="slider round"></span>
</label>
    </td>
  </tr>
  <tr>
    <th><?php echo esc_html(__('SCRIPT_DEBUG', 'gsheetconnector-formidable-forms')); ?></th>
    <td><?php echo esc_html(__('Use the “dev” versions of core CSS and JavaScript files', 'gsheetconnector-formidable-forms')); ?></td>
    <td>
    	<label class="switch">
  <input type="checkbox" name="frmdgsc-script-debug" value="">
  <span class="slider round"></span>
</label>
    </td>
  </tr>
  <tr>
    <th><?php echo esc_html(__('SAVEQUERIES', 'gsheetconnector-formidable-forms')); ?></th>
    <td>Enable database query logging, turn it off when not debuging cause it will effect site performace. The array is stored in the global $wpdb->queries.</td>
    <td>
    	<label class="switch">
  <input type="checkbox" name="frmdgsc-savequeries" value="">
  <span class="slider round"></span>
</label>
    </td>
  </tr>
</table>

<h2><input type="submit" class="button button-primary button-large debug-logs-save" name="frmdgsc_debug_settings" value="<?php echo __("Save", "gsheetconnector-formidable-forms"); ?>"/>
   <span class="beta-loading-sign-frmdgsc">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
</h2>
</form>

     </div>

  </div>

<div class="system-error">
	<div class="error-container">
		<h2 class="system-error"><?php esc_html_e( 'Error Log', 'gsheetconnector-formidable-forms' ); ?></h2>
		<p>
			<?php esc_html_e( 'If you have', 'gsheetconnector-formidable-forms' ); ?>
			<a href="https://www.gsheetconnector.com/how-to-enable-debugging-in-wordpress" target="_blank">
				<?php esc_html_e( 'WP_DEBUG_LOG', 'gsheetconnector-formidable-forms' ); ?>
			</a>
			<?php esc_html_e( 'enabled, errors are stored in a log file. Here you can find the last 100 lines in reversed order so that you or the GSheetConnector support team can view it easily. The file cannot be edited here.', 'ggsheetconnector-formidable-forms' ); ?>
		</p>
		<button onclick="copyErrorLog()" class="copy"><?php esc_html_e( 'Copy Error Log to Clipboard', 'gsheetconnector-formidable-forms' ); ?></button>
		<button class="clear-content-logs-frm"><?php esc_html_e( 'Clear', 'gsheetconnector-formidable-forms' ); ?></button>
		<span class="clear-loading-sign-logs-frm">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
		<div class="clear-content-logs-msg-frm"></div>
		<input type="hidden" name="gs-ajax-nonce" id="gs-ajax-nonce" value="<?php echo esc_attr( wp_create_nonce( 'gs-ajax-nonce' ) ); ?>" />
		<div class="copy-message" style="display: none;"><?php esc_html_e( 'Copied', 'gsheetconnector-formidable-forms' ); ?></div> <!-- Add a hidden div for the copy message -->
		<?php
		/* phpcs:disable */
		echo wp_kses_post( $frm_free_system_log->display_error_log() );
		/* phpcs:enable */
		?>
	</div>
</div>

<style>

.system-debug-logs h2 {
	display: flex;
	align-items: center;
	justify-content: flex-start;	
}
/* Rounded sliders */
.slider.round {
  border-radius: 34px;
}

.slider.round:before {
  border-radius: 50%;
}
/*beta version toggle style end*/
.system-debug-logs{
    position: relative;
    background-color: #fff;
    padding: 20px;
    border-radius: 5px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    border: 1px solid #b5bfc9;
    margin: 20px auto;
    width: 100%;
    box-sizing: border-box;
    overflow: hidden;
}

/* Heading CSS for PRO Tag //*/
.pro-ver {
display: inline-block;
    padding: 5px 10px;
    background-color: #FFD700;
    color: #873d10;
    font-weight: bold;
    border-radius: 5px;
    text-decoration: none;
    transition: background-color 0.3s ease, color 0.3s ease;
    overflow: hidden;
    cursor: pointer;
    white-space: nowrap;
    margin-left: 8px;
    font-size: 12px;	
}

.system-debug-logs h2 {
	 display: flex;
    align-items: center;
    justify-content: flex-start;	
}
/*beta version toggle style start*/
.switch {
  position: relative;
  display: inline-block;
  width: 45px;
  height: 25px;
}

.switch input { 
  opacity: 0;
  width: 0;
  height: 0;
}

.slider {
  position: absolute;
  cursor: pointer;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: #ccc;
  -webkit-transition: .4s;
  transition: .4s;
}

.slider:before {
  position: absolute;
  content: "";
  height: 15px;
  width: 15px;
  left: 3px;
  bottom: 5px;
  background-color: white;
  -webkit-transition: .4s;
  transition: .4s;
}

input:checked + .slider {
  background-color: #b8199a;
}

input:focus + .slider {
  box-shadow: 0 0 1px #b8199a;
}

input:checked + .slider:before {
  -webkit-transform: translateX(26px);
  -ms-transform: translateX(26px);
  transform: translateX(26px);
}
.info-button .dashicons {
	font-size: 21px; /* Adjust the size as needed */
	vertical-align: middle; /* Align the icon vertically with the button text */
	margin-left: 8px; /* Add space between the icon and button text */
}
  
.systemerror{
/*  color: #0073e6;*/
	font-size: 20px;
	margin-left: -2px;
	color: #242628;
	position: relative;
	z-index: 1;
}
.clear-content-logs-msg-frm{
	font-size: 14px;
	font-weight: bold;
	color: green;
}
/* Style for the "Clear" button */
.clear-content-logs-frm {
	margin: 1rem 0;
	display: inline-flex;
	align-items: center;
	margin: 0.5rem 0 1rem;
	font-size: 14px;
	line-height: 38px;
	height: auto;
	min-height: 30px;
	padding: 0 20px;
	color: #6b7278;
	border: 1px solid #7f868d;
	border-radius: 3px;
	background: #f8f9fa;
	-webkit-box-shadow: none;
	box-shadow: none;
	margin-left: -2px;
}

.clear-content-logs-frm:hover {
	color: #069de3;
	border-color: #069de3;
	background: #f8f9fa;;
}

/* Style for the paragraph text */
.error-container p {
	font-size: 16px; /* Adjust the font size as needed */
	margin: 10px 0; /* Add margin for spacing */
	color: #333; /* Text color */
	line-height: 1.5; /* Line height for readability */
}

/* Style for the link within the paragraph */
.error-container a {
	color: #007BFF; /* Link color (blue) */
	text-decoration: underline; /* Underline the link */
}

.error-container a:hover {
	text-decoration: none; /* Remove underline on hover */
}

/* Style for the "Copied" message */
.copy-message {
	display: none;
	background-color: #4CAF50; /* Green background color */
	color: #fff; /* White text color */
	font-size: 14px;
	padding: 10px 15px;
	border-radius: 5px;
	position: absolute;
	top: 50%; /* Position it vertically centered */
	left: 50%; /* Position it horizontally centered */
	transform: translate(-50%, -50%); /* Center it precisely */
	z-index: 999; /* Ensure it appears above other elements */
	opacity: 0.9; /* Adjust the opacity as needed */
	transition: opacity 0.3s ease;
}

.copy-message.show {
	display: block;
}
.errorlog {
	cursor: default;
	font-family: monospace;
	border: 1px solid #ccc;
	padding: 10px;
	background-color: #32344b;
	width: 100%;
	height: 400px; /* Set a fixed height for the "screen" */  
	border-color: #32344b;
	color: azure;
}
.systemifo{
/*  color: #0073e6;*/
	font-size: 20px;
	margin-left: -2px;
	color: #242628;
	position: relative;
	z-index: 1;
}
.system-Error {
	position: relative;
	background-color: #fff;
	padding: 20px;
	border-radius: 5px;
	box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
	border: 1px solid #b5bfc9;
	margin: 20px auto;
	width: 100%;
	box-sizing: border-box; /* Add box-sizing property */
	overflow: hidden; /* or overflow: auto; depending on your content */
}
.system-statuswc {
	position: relative;
	background-color: #fff;
	padding: 20px;
	border-radius: 5px;
	box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
	border: 1px solid #b5bfc9;
	margin: 20px auto;
	width: 100%;
	box-sizing: border-box; /* Add box-sizing property */
	overflow: hidden; /* or overflow: auto; depending on your content */
}


.info-button {
	background-color: white;
	color: #2c3338;
	padding: 13px 17px;
	cursor: pointer;
	display: flex;
	justify-content: space-between;
	align-items: center;
	width: 100%;
	font-weight: 400;
	flex-grow: 1;
	font-size: 14px;
	margin: 0;
	border: 1px solid #c5c5c5;
	border-radius: 3px;
	background: #f8f9fa;
	box-sizing: border-box; /* Add box-sizing property */
	overflow: hidden; /* or overflow: auto; depending on your content */
}

.info-button:hover {
	background-color: white;
}

.info-button span {
	font-size: 16px;
	margin-left: 26px;
}

.info-content {
	display: none;
	background-color: #fff;
	border: 1px solid #ccc;
	padding: 20px;
	box-sizing: border-box;
	width: 100%; /* Make the content width 100% to match the card width */

}
.info-content td {
    padding: 10px !important;
    word-break: break-word;
}
.info-content tr:nth-child(even) {
	background-color: #ffffff; /* Light background color for even rows */
}
  
.info-content tr:nth-child(odd) {
	background-color: #f5f5f5; /* Dark background color for odd rows */
}

.info-content h3 {
	color: #0073e6;
}

.info-content table {
	width: 100%; /* Make the table width 100% to match the content width */
	border-collapse: collapse;
}

.info-content td {
	padding: 8px 0;
/*    border-bottom: 1px solid #ccc;*/
}

.info-content tr:last-child td {
	border-bottom: none;
}
.copy-success-message {
	position: fixed;
	top: 50%;
	left: 50%;
	transform: translate(-50%, -50%);
	padding: 10px;
	background-color: #4CAF50;
	color: #fff;
	font-weight: bold;
	border-radius: 4px;
	z-index: 9999;
}
.copy {
	margin: 1rem 0;
	display: inline-flex;
	align-items: center;
	margin: 0.5rem 0 1rem;
	font-size: 14px;
	line-height: 38px;
	height: auto;
	min-height: 30px;
	padding: 0 20px;
	color: #6b7278;
	border: 1px solid #7f868d;
	border-radius: 3px;
	background: #f8f9fa;
	-webkit-box-shadow: none;
	box-shadow: none;
	margin-left: -2px;
}

.copy:hover {
	color: #069de3;
	border-color: #069de3;
	background: #f8f9fa;;
}

.copy:focus {
	outline: none;
}
/* Media query for screens smaller than 768px */
@media (max-width: 768px) {
	.info-button .dashicons {
		font-size: 18px; /* Adjust the size for smaller screens */
	}

	.systemerror {
		font-size: 16px; /* Adjust the size for smaller screens */
	}

	 .gsheet-header .gsheet-logo-text {
    font-size: 16px;
	}


	.gsheet-header a.gsheet-help, .gsheet-header a:focus.gsheet-help {
		top:50px;
	}


	/* Table CSS */
.adding_extra_table, .info-content table, .info-container table {
    border: 0;
	overflow: hidden;
}

.adding_extra_table thead, .info-content table thead, .info-container table thead {
	border: none;
	clip: rect(0 0 0 0);
	height: 1px;
	margin: -1px;
	overflow: hidden;
	padding: 0;
	position: absolute;
	width: 1px;
}

.adding_extra_table tr, .info-content table tr, .info-container table tr {
	border-bottom: 3px solid #ddd;
	display: block;
	margin-bottom: .625em;
}

.adding_extra_table td, .info-content table td, .info-container table td {
	border-bottom: 1px solid #ddd;
	display: block;
	text-align: left;
}
.info-container table td::before { 
	margin-right:25px; 
}
.adding_extra_table td::before, .info-content table td::before, .info-container table td::before {
	content: attr(data-label);
	float: left;
	font-weight: bold;
	text-transform: uppercase;
}
.adding_extra_table td:last-child, .info-content table td:last-child, .info-container table td:last-child {
	border-bottom: 0;
}
.adding_extra_table td, .info-content table td {
	word-break: break-all;
}
table .table-title { font-weight:normal; }

.adding_extra_table {
    margin-left: 0px;
}
}



</style>

<script>
	function copySystemInfo() {
		const systemInfoContainer = document.querySelector('.info-container');
		const systemInfoElements = systemInfoContainer.querySelectorAll('.info-content h3, .info-content td');
		let systemInfoText = ''; // Initialize with an empty string

		let currentHeading = ''; // To keep track of the current heading

		systemInfoElements.forEach((element) => {
			if (element.innerText) {
				const tagName = element.tagName.toLowerCase();
				if (tagName === 'h3') {
					if (currentHeading !== '') {
						systemInfoText += '\n'; // Add a newline before the next heading
					}
					currentHeading = element.innerText;
					systemInfoText += `${currentHeading}\n`; // Add heading on a new line
				} else if (tagName === 'td') {
					systemInfoText += ` ${element.innerText}\n`; // Add value on a new line
				}
			}
		});

		// Copy the formatted text to the clipboard
		navigator.clipboard.writeText(systemInfoText.trim())
			.then(() => {
				const messageElement = document.createElement('div');
				messageElement.textContent = 'System info copied!';
				messageElement.classList.add('copy-success-message');
				document.body.appendChild(messageElement);

				setTimeout(() => {
					messageElement.remove();
				}, 3000);
			})
			.catch((error) => {
				console.error('Unable to copy system info:', error);
			});
	}


	
	jQuery(document).ready(function($) {
		$("#show-info-button").click(function() {
			$("#info-container").slideToggle();
		});
		$("#show-wordpress-info-button").click(function() {
			$("#wordpress-info-container").slideToggle();
		});
		$("#show-Drop-info-button").click(function() {
			$("#Drop-info-container").slideToggle();
		});
		$("#show-active-info-button").click(function() {
			$("#active-info-container").slideToggle();
		});
		$("#show-netplug-info-button").click(function() {
			$("#netplug-info-container").slideToggle();
		});
		$("#show-acplug-info-button").click(function() {
			$("#acplug-info-container").slideToggle();
		});
		$("#show-server-info-button").click(function() {
			$("#server-info-container").slideToggle();
		});
		$("#show-database-info-button").click(function() {
			$("#database-info-container").slideToggle();
		});
		$("#show-wrcons-info-button").click(function() {
			$("#wrcons-info-container").slideToggle();
		});
		$("#show-ftps-info-button").click(function() {
			$("#ftps-info-container").slideToggle();
		});
	});
	// JavaScript function to copy the error log to the clipboard
	function copyErrorLog() {
		// Select the textarea containing the error log
		var textarea = document.querySelector('.errorlog');
		// Select the message div
		var copyMessage = document.querySelector('.copy-message');

		// Check if the textarea and message div exist
		if (textarea && copyMessage) {
			// Select the text within the textarea
			textarea.select();

			try {
				// Attempt to copy the selected text to the clipboard
				document.execCommand('copy');
				// Display the "Copied" message
				copyMessage.style.display = 'block';

				// Hide the message after a few seconds (e.g., 3 seconds)
				setTimeout(function() {
					copyMessage.style.display = 'none';
				}, 3000);
			} catch (err) {
				console.error('Unable to copy error log: ' + err);
				alert('Error log copy failed. Please copy it manually.');
			}

			// Deselect the text
			textarea.blur();
		} else {
			alert('Error log textarea or copy message not found.');
		}
	}

	// Add an event listener to call the copyErrorLog function when the button is clicked
	document.addEventListener('DOMContentLoaded', function() {
		var copyButton = document.querySelector('.copy');

		if (copyButton) {
			copyButton.addEventListener('click', function(event) {
				event.preventDefault();
				copyErrorLog();
			});
		}
	});

	// JavaScript function to clear the error log textarea
	function clearErrorLog() {
		var textarea = document.querySelector('.errorlog');

		if (textarea) {
			// Clear the textarea content
			textarea.value = '';
		}
	}

	// Add an event listener to call the clearErrorLog function when the "Clear" button is clicked
	document.addEventListener('DOMContentLoaded', function() {
		var clearButton = document.querySelector('.clear');

		if (clearButton) {
			clearButton.addEventListener('click', function(event) {
				event.preventDefault();
				clearErrorLog();
			});
		}
	});

</script>

<!-- popup file include herre -->
<?php include( GSCFRMDFORM_VERSION_PATH . "includes/pages/pro-popup.php" ) ;?>