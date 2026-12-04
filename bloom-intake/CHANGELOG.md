

1.1.0
- Added: Settings Submenu and form to save credentials in database
- Improvement: Make string translation compatible
- Fixed: Form appears above the heading | replaced echo with output buffering
- Fixed: Phone numbers look wrong | replaced phone column type int to varchar in db
- Improvement: Remove unused jQuery cdn and used stylesheet when shortcode present in page
- Fixed: Emails stopped after installing SMTP plugin | using wp_mail() instead of mail()
- Improvement: Two step data saveing process, retry unset enquiries using wp cron. 
- Fixed: PHPCS issues | regarding sanitization user input, output escaping
- Fixed: PHPCS issues | replace raw mysql query with prepared query
- Fixed: Nonce verification in form and client action.
- Improvement: Funding status has to be 'Approved' in order to display Funding type field in the form.
- Improvement: Form submits via AJAX (admin-ajax) without page reload; success/error message shown under the form. Non-JS browsers still fall back to the standard POST flow.