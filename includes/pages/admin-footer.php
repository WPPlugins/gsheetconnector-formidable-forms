<!-- plugin promotion footer-->
<?php
function gsheetconnector_admin_footer_text()
{
  $review_url = 'https://wordpress.org/support/plugin/gsheetconnector-formidable-forms/reviews/';
  $plugin_name = 'GSheetConnector For Formidable Forms';

  $text = sprintf(
    /* translators: %1$s: plugin name, %2$s: link to reviews */
    esc_html__(
      'Enjoy using %1$s? Check out our reviews or leave your own on %2$s.',
      'gsheetconnector-formidable-forms'
    ),
    '<strong>' . esc_html($plugin_name) . '</strong>',
    '<a href="' . esc_url($review_url) . '" target="_blank" rel="noopener">' . esc_html__('WordPress.org', 'gsheetconnector-formidable-forms') . '</a>'
  );

  echo wp_kses_post('<span id="footer-left" class="alignleft">' . $text . '</span>');
}
add_filter('admin_footer_text', 'gsheetconnector_admin_footer_text');


?>