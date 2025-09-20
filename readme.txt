=== Top Ten Post Generator ===
Contributors: yourname
Tags: posts, generator, top ten lists, content creation
Requires at least: 6.0
Tested up to: 6.4
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Generate individual posts from Top Ten Lists items with a user-friendly interface.

== Description ==

Top Ten Post Generator is a WordPress plugin that works in conjunction with the Top Ten Lists plugin to automatically generate individual posts from list items. This powerful tool allows content creators to efficiently convert their top ten list items into standalone posts for better SEO and content distribution.

= Features =

* **Seamless Integration**: Works directly with the Top Ten Lists plugin
* **User-Friendly Interface**: Clean, intuitive table-based interface in the post editor
* **Bulk Operations**: Generate multiple posts at once with bulk selection
* **Individual Generation**: Generate posts one at a time for more control
* **Status Tracking**: Keeps track of which items have already been converted to posts
* **Smart Duplicate Prevention**: Prevents duplicate post creation from the same list item
* **Draft Creation**: All generated posts start as drafts for review
* **Content Inheritance**: Generated posts inherit categories, tags, and author from the parent post
* **Featured Images**: Automatically sets featured images from list item images
* **AJAX-Powered**: Smooth user experience with real-time updates

= How It Works =

1. Create a post with Top Ten Lists items using the Top Ten Lists plugin
2. In the post editor, you'll see a new meta box called "Generate Posts from Top Ten List"
3. Click "Load Top Ten List Items" to see all your list items in a table
4. Use checkboxes to select items you want to convert to posts
5. Click "Generate" for individual items or "Generate Selected Posts" for bulk creation
6. Generated posts appear as drafts in your WordPress admin for review and publishing

= Requirements =

* WordPress 6.0 or higher
* PHP 8.0 or higher
* Top Ten Lists plugin (must be installed and activated)

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/top-ten-post-generator` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Make sure you have the Top Ten Lists plugin installed and activated.
4. The plugin will automatically add a meta box to post edit pages that contain Top Ten Lists.

== Frequently Asked Questions ==

= Does this plugin work without the Top Ten Lists plugin? =

No, this plugin requires the Top Ten Lists plugin to be installed and activated. It reads the list data created by that plugin to generate posts.

= What happens to the original Top Ten List when I generate posts? =

Nothing! The original list remains intact. This plugin only reads the list data and creates new posts based on it.

= Can I generate posts from the same list item multiple times? =

No, the plugin prevents duplicate generation. Once a post has been created from a list item, that item will show as "Generated" and cannot be used again.

= What post status do generated posts have? =

All generated posts are created with "draft" status so you can review and edit them before publishing.

= Do generated posts inherit anything from the parent post? =

Yes! Generated posts inherit:
- Categories and tags
- Author
- Featured image (from the list item image)

= Can I customize the content structure of generated posts? =

Currently, the plugin uses a standard format, but you can modify the generated posts after creation. Future versions may include customization options.

= What happens if I delete a generated post? =

The tracking relationship is maintained, so the plugin won't try to regenerate a post from that item even if the post is deleted. This prevents accidental recreation.

== Screenshots ==

1. The meta box interface showing Top Ten List items ready for post generation
2. Bulk selection interface with "Select All" and "Generate Selected" options
3. Individual item generation with status tracking
4. Generated posts marked as completed with links to edit

== Changelog ==

= 1.0.0 =
* Initial release
* Core functionality for generating posts from Top Ten Lists
* Bulk and individual post generation
* Status tracking and duplicate prevention
* AJAX-powered interface
* Integration with WordPress post meta and taxonomies

== Upgrade Notice ==

= 1.0.0 =
Initial release of Top Ten Post Generator. Requires Top Ten Lists plugin to be installed and activated.

== Technical Details ==

= Database Storage =

The plugin stores minimal data in WordPress post meta:
* `ttpg_generated_posts`: Array mapping list item keys to generated post IDs
* `ttpg_parent_post_id`: Stored on generated posts to track their source
* `ttpg_source_item`: Original list item data stored on generated posts
* `ttpg_generated_date`: Timestamp of when the post was generated

= Hooks and Filters =

The plugin is designed to be extensible. Future versions will include hooks and filters for customization.

= Security =

* All AJAX requests are protected with WordPress nonces
* User capability checks ensure only authorized users can generate posts
* Input sanitization and output escaping throughout
* No direct database queries - uses WordPress APIs

= Performance =

* AJAX-based interface prevents page reloads
* Efficient database queries using WordPress built-in functions
* Minimal resource footprint
* Compatible with caching plugins

== Support ==

For support questions, feature requests, or bug reports, please contact the plugin author or visit the plugin's GitHub repository.

== Contributing ==

Contributions are welcome! Please see the GitHub repository for contribution guidelines and development setup instructions.
