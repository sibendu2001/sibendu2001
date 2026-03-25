<?php

if (! defined('ABSPATH')) {
    exit;
}

require_once AISD_PLUGIN_DIR . 'includes/class-aisd-ai-client.php';

class AISD_Plugin
{
    private static $instance = null;

    private $option_key = 'aisd_settings';

    public static function get_instance()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function __construct()
    {
        add_action('admin_menu', [$this, 'register_admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('rest_api_init', [$this, 'register_rest_routes']);
    }

    public function register_admin_menu()
    {
        add_menu_page(
            __('AI Site Designer', 'ai-site-designer'),
            __('AI Site Designer', 'ai-site-designer'),
            'edit_posts',
            'ai-site-designer',
            [$this, 'render_admin_page'],
            'dashicons-superhero',
            58
        );

        add_submenu_page(
            'ai-site-designer',
            __('Settings', 'ai-site-designer'),
            __('Settings', 'ai-site-designer'),
            'manage_options',
            'ai-site-designer-settings',
            [$this, 'render_settings_page']
        );
    }

    public function register_settings()
    {
        register_setting('aisd_settings_group', $this->option_key, [
            'type'              => 'array',
            'sanitize_callback' => [$this, 'sanitize_settings'],
            'default'           => [
                'api_key' => '',
                'model'   => 'gpt-4.1-mini',
            ],
        ]);

        add_settings_section(
            'aisd_main_settings',
            __('AI Provider Settings', 'ai-site-designer'),
            function () {
                echo '<p>' . esc_html__('Configure your AI provider credentials and defaults.', 'ai-site-designer') . '</p>';
            },
            'ai-site-designer-settings'
        );

        add_settings_field(
            'api_key',
            __('OpenAI API Key', 'ai-site-designer'),
            [$this, 'render_api_key_field'],
            'ai-site-designer-settings',
            'aisd_main_settings'
        );

        add_settings_field(
            'model',
            __('Text Model', 'ai-site-designer'),
            [$this, 'render_model_field'],
            'ai-site-designer-settings',
            'aisd_main_settings'
        );
    }

    public function sanitize_settings($input)
    {
        $output = [];
        $output['api_key'] = isset($input['api_key']) ? sanitize_text_field($input['api_key']) : '';
        $output['model'] = isset($input['model']) ? sanitize_text_field($input['model']) : 'gpt-4.1-mini';

        return $output;
    }

    public function render_api_key_field()
    {
        $settings = get_option($this->option_key, []);
        $api_key = isset($settings['api_key']) ? $settings['api_key'] : '';
        printf(
            '<input type="password" class="regular-text" name="%1$s[api_key]" value="%2$s" autocomplete="off" />',
            esc_attr($this->option_key),
            esc_attr($api_key)
        );
        echo '<p class="description">' . esc_html__('Stored in WordPress options. For production, prefer secrets in wp-config and override via filter.', 'ai-site-designer') . '</p>';
    }

    public function render_model_field()
    {
        $settings = get_option($this->option_key, []);
        $model = isset($settings['model']) ? $settings['model'] : 'gpt-4.1-mini';
        printf(
            '<input type="text" class="regular-text" name="%1$s[model]" value="%2$s" />',
            esc_attr($this->option_key),
            esc_attr($model)
        );
    }

    public function enqueue_assets($hook_suffix)
    {
        if ('toplevel_page_ai-site-designer' !== $hook_suffix) {
            return;
        }

        wp_enqueue_style(
            'aisd-admin-css',
            AISD_PLUGIN_URL . 'assets/css/admin.css',
            [],
            AISD_VERSION
        );

        wp_enqueue_script(
            'aisd-admin-js',
            AISD_PLUGIN_URL . 'assets/js/admin.js',
            ['wp-api-fetch'],
            AISD_VERSION,
            true
        );

        wp_localize_script('aisd-admin-js', 'AISD_CONFIG', [
            'nonce'      => wp_create_nonce('wp_rest'),
            'restBase'   => esc_url_raw(rest_url('aisd/v1')),
            'newPostUrl' => admin_url('post-new.php?post_type=page'),
            'i18n'       => [
                'generating' => __('Generating...', 'ai-site-designer'),
                'generated'  => __('Done! Draft created.', 'ai-site-designer'),
            ],
        ]);
    }

    public function render_admin_page()
    {
        if (! current_user_can('edit_posts')) {
            wp_die(esc_html__('Insufficient permissions', 'ai-site-designer'));
        }

        include AISD_PLUGIN_DIR . 'includes/views-admin-page.php';
    }

    public function render_settings_page()
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('Insufficient permissions', 'ai-site-designer'));
        }

        ?>
        <div class="wrap">
            <h1><?php esc_html_e('AI Site Designer Settings', 'ai-site-designer'); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('aisd_settings_group');
                do_settings_sections('ai-site-designer-settings');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    public function register_rest_routes()
    {
        register_rest_route('aisd/v1', '/generate', [
            'methods'             => 'POST',
            'permission_callback' => function () {
                return current_user_can('edit_posts');
            },
            'callback'            => [$this, 'handle_generate'],
            'args'                => [
                'type' => [
                    'required'          => true,
                    'sanitize_callback' => 'sanitize_text_field',
                ],
                'prompt' => [
                    'required'          => true,
                    'sanitize_callback' => 'sanitize_textarea_field',
                ],
                'targetPageId' => [
                    'required'          => false,
                    'sanitize_callback' => 'absint',
                ],
            ],
        ]);
    }

    public function handle_generate(WP_REST_Request $request)
    {
        $settings = get_option($this->option_key, []);

        $api_key = isset($settings['api_key']) ? $settings['api_key'] : '';
        $model = isset($settings['model']) ? $settings['model'] : 'gpt-4.1-mini';

        if (empty($api_key)) {
            return new WP_REST_Response([
                'message' => __('API key is missing. Please configure plugin settings.', 'ai-site-designer'),
            ], 400);
        }

        $generator = new AISD_AI_Client($api_key, $model);

        $type = $request->get_param('type');
        $prompt = $request->get_param('prompt');

        $result = $generator->generate($type, $prompt);

        if (is_wp_error($result)) {
            return new WP_REST_Response([
                'message' => $result->get_error_message(),
            ], 500);
        }

        $created = $this->create_or_update_content($type, $result, absint($request->get_param('targetPageId')));

        if (is_wp_error($created)) {
            return new WP_REST_Response([
                'message' => $created->get_error_message(),
            ], 500);
        }

        return new WP_REST_Response([
            'message' => __('Content generated successfully.', 'ai-site-designer'),
            'data'    => $created,
        ], 200);
    }

    private function create_or_update_content($type, $result, $target_page_id = 0)
    {
        if ('image' === $type) {
            return [
                'image_url' => esc_url_raw($result['image_url']),
                'html'      => '<figure class="wp-block-image"><img src="' . esc_url($result['image_url']) . '" alt="" /></figure>',
            ];
        }

        if (in_array($type, ['section', 'block', 'content'], true) && $target_page_id > 0) {
            $existing_post = get_post($target_page_id);

            if (! $existing_post || 'page' !== $existing_post->post_type) {
                return new WP_Error('invalid_target', __('Target page not found.', 'ai-site-designer'));
            }

            $updated = wp_update_post([
                'ID'           => $target_page_id,
                'post_content' => $existing_post->post_content . "\n\n" . wp_kses_post($result['content']),
            ], true);

            if (is_wp_error($updated)) {
                return $updated;
            }

            return [
                'post_id'   => $updated,
                'edit_link' => get_edit_post_link($updated, ''),
                'action'    => 'updated',
            ];
        }

        $post_id = wp_insert_post([
            'post_type'    => 'page',
            'post_status'  => 'draft',
            'post_title'   => sanitize_text_field($result['title']),
            'post_content' => wp_kses_post($result['content']),
        ], true);

        if (is_wp_error($post_id)) {
            return $post_id;
        }

        return [
            'post_id'   => $post_id,
            'edit_link' => get_edit_post_link($post_id, ''),
            'action'    => 'created',
        ];
    }
}
