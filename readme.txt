=== Formidable Forms Google Sheet Connector ===
A powerful and easy-to-use plugin to connect Formidable Forms with Google Sheets for real-time form data sync.
Contributors: westerndeal, abdullah17, gsheetconnector  
Author: GSheetConnector  
Author URI: https://www.gsheetconnector.com/  
Tags: formidable forms, google sheet, formidable forms google sheets, google sheet integration, formidable google sheet  
Tested up to: 6.8.1
Requires at least: 5.6  
Requires PHP: 7.4  
Requires Plugins: formidable  
Stable tag: 1.0.10  
License: GPLv3  
License URI: https://www.gnu.org/licenses/gpl-3.0.html

A powerful and easy-to-use plugin to connect Formidable Forms with Google Sheets for real-time form data sync.

== Description ==

[GSheetConnector for Formidable Forms](https://wordpress.org/plugins/gsheetconnector-formidable-forms/) is an addon plugin of [Formidable Forms](https://wordpress.org/plugins/formidable/)!  
A bridge between your WordPress-based Formidable Forms and Google Sheets.

✔🚀 Quick and Simple to use WordPress Plugin.  
It's an easy-to-use plugin that quickly transfers form submissions to Google Sheets. If you're using [Formidable Forms](https://wordpress.org/plugins/formidable/) by [Strategy11](https://formidableforms.com/), you can use GSheetConnector for Formidable Forms to streamline this process. It works with both Lite and PRO versions.

The plugin helps you collect form data and store leads directly in your connected Google Sheet. Just authorize it with your Google account and grant permissions.

== Features ==

- **Effortless Integration:** Seamlessly connect Formidable Forms with Google Sheets.  
- **Workflow Optimization:** Automate form data transfer to Sheets.  
- **User-Friendly Interface:** Quick setup and configuration.

== Installation ==

### Option 1: Install from WordPress Plugin Repository

1. Go to Plugins → Add New in WordPress admin.
2. Search for "GSheetConnector for Formidable Forms".
3. Click "Install Now", then "Activate".
4. Navigate to the 'Formidable' menu → 'Google Sheet'.

### Option 2: Manual Upload

1. Download the plugin ZIP from [WordPress.org](https://wordpress.org/plugins/gsheetconnector-for-formidable-forms/).
2. Upload and install via WordPress admin or extract to the `wp-content/plugins` directory.
3. Activate via 'Plugins' menu.
4. Configure settings in the Formidable Forms integration panel.

== Getting Started ==

1. **Authentication:**
   - Go to "Formidable" → "Google Sheets".
   - Click "Sign in with Google".
   - Grant permissions.
   - Plugin will auto-fill the auth code and activate.

2. **Connect Form with Sheet:**
   - Inside your form settings, go to `Settings` → `Actions & Notifications`.
   - Click `GSheetConnector`.
   - Add Sheet Name, Sheet ID, Tab Name, and Tab ID.
   - Save.

3. **Add Headers in Google Sheet:**
   - Use form field labels as headers in your sheet.  
   - Submit the form to test data flow.

== Screenshots ==

1. Google Sheet Integration with Google Auth.  
2. Create a form.  
3. Enter Sheet Name and Tab Name.  
4. Feed configuration view.  
5. Add field header names in Google Sheet.  
6. Pro Features Extension UI.

== Frequently Asked Questions ==

**Where can I get support for this plugin?**  
Visit our official site at [https://www.gsheetconnector.com](https://www.gsheetconnector.com) for help and support.

== Changelog ==

= 1.0.10 (19-05-2025) =  
- Added: Timestamp (date and time) recorded on form submission.

= 1.0.9 (22-04-2025) =  
- Added: Store credentials in DB for auto integration.

= 1.0.8 (06-02-2025) =  
- Fixed: Minor changes.

= 1.0.7 (05-02-2025) =  
- Fixed: Minor UI updates.

= 1.0.6 (27-01-2025) =  
- Fixed: UI enhancements.  
- Added: Required plugin check.

= 1.0.5 (30-11-2024) =  
- Added: Feed configuration system.  
- Added: Pro feature section.  
- Improved UI.

= 1.0.4 (13-08-2024) =  
- Added: Auth expiration notice.

= 1.0.3 (02-08-2024) =  
- Fixed: Google unverified app issue.

= 1.0.2 (30-05-2024) =  
- Fixed: UI updates.

= 1.0.1 =  
- Added: Manual and automatic integration.  
- Added: Freemius SDK v2.5.10.  
- Improved responsiveness and debug tools.

= 1.0.0 =  
- Initial release.

== Upgrade Notice ==

= 1.0.10 =  
Timestamp is now automatically recorded when a form is submitted.

= 1.0.9 =  
Credentials are now stored in the database. You may need to reauthenticate once.
