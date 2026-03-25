<?php
/**
 * Plugin Name: AI Site Designer
 * Plugin URI: https://example.com
 * Description: Generate and edit WordPress pages, sections, blocks, content, and images with AI from an editor-friendly control panel.
 * Version: 1.0.0
 * Author: Codex
 * License: GPL2+
 * Text Domain: ai-site-designer
 */

if (! defined('ABSPATH')) {
    exit;
}

define('AISD_VERSION', '1.0.0');
define('AISD_PLUGIN_FILE', __FILE__);
define('AISD_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AISD_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once AISD_PLUGIN_DIR . 'includes/class-aisd-plugin.php';

AISD_Plugin::get_instance();
