=== Mautic CF7 ===
Contributors: lpecanha
Plugin URI: https://github.com/LPecanha/mautic-cf7
Tags: contact-form-7, cf7, mautic, integration
Requires at least: 5.0
Tested up to: 6.4
Requires PHP: 7.3
Stable tag: 1.0.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Connect your Contact Form 7 forms to Mautic for free.

== Description ==

Adds a "Mautic" panel to the editor of every Contact Form 7 form, with two fields:

* **Mautic Form URL** — Base URL of your Mautic instance (e.g. https://mautic.yourcompany.com).
* **Mautic Form ID**  — Numeric ID of the Mautic form.

When the CF7 form is submitted and passes validation, the plugin replicates the fields
to the `/form/submit?formId=...` endpoint of your Mautic instance and also forwards the
UTM parameters (`utm_source`, `utm_medium`, `utm_campaign`, `utm_content`, `utm_term`)
whenever they are present as form fields.

== Installation ==

= Minimum requirements =

* WordPress 5.0 or higher
* PHP 7.3 or higher
* Contact Form 7 5.0 or higher
* Mautic 7.1 or higher

= Installation =

1. Copy the `mautic-cf7` folder into `wp-content/plugins/`.
2. Activate the plugin under **Plugins → Installed Plugins**.
3. Edit a form under **Contact → Contact Forms** and open the **Mautic** tab.
4. Fill in the Mautic URL and the Mautic Form ID. Save.

== Field mapping ==

The `name` attribute of each CF7 shortcode (e.g. `[text* first_name]`, `[email* email]`)
must match the **alias** of the corresponding field in the Mautic form. For UTM tracking,
add hidden CF7 fields with the names `utm_source`, `utm_medium`, `utm_campaign`,
`utm_content`, `utm_term`.
