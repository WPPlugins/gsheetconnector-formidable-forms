jQuery(document).ready(function () {
    


/**
 * verify the auth manual api code
 * @since 1.0
 */
jQuery(document).on('click', '#save-gscfrmdform-manual', function (event) {
    event.preventDefault();
     jQuery('#error_spread').html('');
    var clientId = jQuery('#gscfrmdform-client-id').val();
    var secretId = jQuery('#gscfrmdform-secret-id').val();

    if(clientId !="" && secretId !=""){
    jQuery(".loading-sign-gscfrmdform").addClass("loading");
    var data = {
        action: 'save_client_id_sec_id_gapi_gscfrmdform',
        client_id: jQuery('#gscfrmdform-client-id').val(),
        secret_id: jQuery('#gscfrmdform-secret-id').val(),
        gs_frmgsc_client_token: jQuery('#gscfrmdform-client-token').val(),
        security: jQuery('#gs-ajax-nonce').val()
    };
    jQuery.post(ajaxurl, data, function (response) {
        if (!response.success) {
            jQuery(".loading-sign-gscfrmdform").removeClass("loading");
            jQuery("#gscfrmdform-validation-message").empty();
            jQuery("<span class='error-message'>Access code Can't be blank.</span>").appendTo('#gscfrmdform-validation-message');
        } else {
            jQuery(".loading-sign").removeClass("loading");
            jQuery("#gscfrmdform-validation-message").empty();
            jQuery("<span class='frmgsc-valid-message'>Your Google Access Code is Authorized and Saved.</span> ").appendTo('#gscfrmdform-validation-message');

            setTimeout(function () {
                window.location.href = jQuery("#redirect_auth_gscfrmdform").val();
            }, 1000);
           
        }
    });
}
else{
  jQuery('#error_spread').html('Please Enter Client ID and Client Secret Value.');
}
});

/**
 * verify the deactivate manual api code
 * @since 1.0
 */
jQuery(document).on('click', '#gscfrmdform-deactivate-auth', function (event) {
    event.preventDefault();
    jQuery(".loading-sign-gscfrmdform").addClass("loading");
    var data = {
        action: 'deactivate_auth_token_gapi_manual_gscfrmdform',
        security: jQuery('#gs-ajax-nonce').val()
    };
    jQuery.post(ajaxurl, data, function (response) {
        if (!response.success) {
            jQuery(".loading-sign-gscfrmdform").removeClass("loading");
            jQuery("#gscfrmdform-validation-message").empty();
            
            } else {
            jQuery(".loading-sign-gscfrmdform").removeClass("loading");
            jQuery("#gscfrmdform-validation-message").empty();
            jQuery("<span class='frmgsc-valid-message'>Your account is removed. Reauthenticate again to integrate Contact Form with Google Sheet.</span>").appendTo('#gscfrmdform-validation-message');
            setTimeout(function () {
                location.reload();
            }, 1000);
        }
    });

});
   
    
  /**
     * reset form
     @since 1.0
     */
    jQuery(document).on('click', '#save-gscfrmdform-reset', function (event) {
        jQuery("#gscfrmdform-client-id").val('');
        jQuery("#gscfrmdform-secret-id").val('');
        jQuery("#gscfrmdform-client-token").val('');
        jQuery("#gscfrmdform-client-id").removeAttr('disabled');
        jQuery("#gscfrmdform-secret-id").removeAttr('disabled');
        jQuery("#save-gscfrmdform-manual").removeAttr('disabled');

    });


	function html_decode(input) {
      var doc = new DOMParser().parseFromString(input, "text/html");
      return doc.documentElement.textContent;
   }

  /**
    * Clear debug for system status tab
    */
   jQuery(document).on('click', '.clear-content-logs-frm', function () {

      jQuery(".clear-loading-sign-logs-frm").addClass("loading");
      var data = {
         action: 'gscfrmdform_clear_debug_logs',
         security: jQuery('#gs-ajax-nonce').val()
      };
      jQuery.post(ajaxurl, data, function ( response ) {
         if (response == -1) {
            return false; // Invalid nonce
         }
         
         if (response.success) {
            jQuery(".clear-loading-sign-logs-frm").removeClass("loading");
            jQuery('.clear-content-logs-msg-frm').html('Logs are cleared.');
            setTimeout(function () {
                        location.reload();
                    }, 1000);
         }
      });
   });
});
