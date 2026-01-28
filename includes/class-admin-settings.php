<?php
/**
 * Admin Settings Class
 * 
 * Handles plugin settings page in WordPress admin
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class EHL_Admin_Settings {
    
    /**
     * Single instance of the class
     */
    private static $instance = null;
    
    /**
     * Settings option name
     */
    private $option_name = 'ehl_settings';
    
    /**
     * Get singleton instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        // Add settings page to WooCommerce menu
        add_action('admin_menu', array($this, 'add_settings_page'));
        
        // Register settings
        add_action('admin_init', array($this, 'register_settings'));
        
        // Enqueue admin styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_styles'));
    }
    
    /**
     * Add settings page under WooCommerce menu
     */
    public function add_settings_page() {
        add_submenu_page(
            'woocommerce',
            __('EHL Lottery Settings', 'ehl-lottery-wc'),
            __('EHL Lottery', 'ehl-lottery-wc'),
            'manage_options',
            'ehl-lottery-settings',
            array($this, 'render_settings_page')
        );
    }
    
    /**
     * Register plugin settings
     */
    public function register_settings() {
        register_setting(
            'ehl_settings_group',
            $this->option_name,
            array($this, 'sanitize_settings')
        );
        
        // Main settings section
        add_settings_section(
            'ehl_main_section',
            __('Main Configuration', 'ehl-lottery-wc'),
            array($this, 'main_section_callback'),
            'ehl-lottery-settings'
        );
        
        // User ID field
        add_settings_field(
            'user_id',
            __('User ID', 'ehl-lottery-wc'),
            array($this, 'user_id_callback'),
            'ehl-lottery-settings',
            'ehl_main_section'
        );
        
        // Key field
        add_settings_field(
            'key',
            __('API Key', 'ehl-lottery-wc'),
            array($this, 'key_callback'),
            'ehl-lottery-settings',
            'ehl_main_section'
        );
        
        // Show second toggle
        add_settings_field(
            'show_second_toggle',
            __('Show Second Toggle', 'ehl-lottery-wc'),
            array($this, 'show_second_toggle_callback'),
            'ehl-lottery-settings',
            'ehl_main_section'
        );
        
        // Advanced settings section
        add_settings_section(
            'ehl_advanced_section',
            __('Advanced Settings', 'ehl-lottery-wc'),
            array($this, 'advanced_section_callback'),
            'ehl-lottery-settings'
        );
        
        // Callback URL field
        add_settings_field(
            'callback_url',
            __('Callback URL', 'ehl-lottery-wc'),
            array($this, 'callback_url_callback'),
            'ehl-lottery-settings',
            'ehl_advanced_section'
        );
        
        // Callback Game Finished
        add_settings_field(
            'callback_game_finished',
            __('Callback Game Finished', 'ehl-lottery-wc'),
            array($this, 'callback_game_finished_callback'),
            'ehl-lottery-settings',
            'ehl_advanced_section'
        );
    }
    
    /**
     * Sanitize settings before saving
     */
    public function sanitize_settings($input) {
        $sanitized = array();
        
        $sanitized['user_id'] = sanitize_text_field($input['user_id'] ?? '');
        $sanitized['key'] = sanitize_text_field($input['key'] ?? '');
        $sanitized['show_second_toggle'] = isset($input['show_second_toggle']) ? true : false;
        $sanitized['callback_url'] = esc_url_raw($input['callback_url'] ?? '');
        $sanitized['callback_game_finished'] = sanitize_text_field($input['callback_game_finished'] ?? '');
        
        return $sanitized;
    }
    
    /**
     * Main section description
     */
    public function main_section_callback() {
        echo '<p>' . __('Configure the main settings for the lottery integration.', 'ehl-lottery-wc') . '</p>';
    }
    
    /**
     * Advanced section description
     */
    public function advanced_section_callback() {
        echo '<p>' . __('Optional advanced configuration settings.', 'ehl-lottery-wc') . '</p>';
    }
    
    /**
     * User ID field callback
     */
    public function user_id_callback() {
        $options = get_option($this->option_name);
        $value = $options['user_id'] ?? '';
        ?>
        <input type="text" name="<?php echo $this->option_name; ?>[user_id]" value="<?php echo esc_attr($value); ?>" class="regular-text" required />
        <p class="description"><?php _e('Your lottery system User ID', 'ehl-lottery-wc'); ?></p>
        <?php
    }
    
    /**
     * Key field callback
     */
    public function key_callback() {
        $options = get_option($this->option_name);
        $value = $options['key'] ?? '';
        ?>
        <input type="text" name="<?php echo $this->option_name; ?>[key]" value="<?php echo esc_attr($value); ?>" class="regular-text" required />
        <p class="description"><?php _e('Your lottery system API Key', 'ehl-lottery-wc'); ?></p>
        <?php
    }
    
    /**
     * Show second toggle field callback
     */
    public function show_second_toggle_callback() {
        $options = get_option($this->option_name);
        $checked = isset($options['show_second_toggle']) && $options['show_second_toggle'] ? 'checked' : '';
        ?>
        <label>
            <input type="checkbox" name="<?php echo $this->option_name; ?>[show_second_toggle]" value="1" <?php echo $checked; ?> />
            <?php _e('Enable second toggle option', 'ehl-lottery-wc'); ?>
        </label>
        <?php
    }
    
    /**
     * Callback URL field callback
     */
    public function callback_url_callback() {
        $options = get_option($this->option_name);
        $value = $options['callback_url'] ?? '';
        ?>
        <input type="url" name="<?php echo $this->option_name; ?>[callback_url]" value="<?php echo esc_attr($value); ?>" class="regular-text" />
        <p class="description"><?php _e('Optional callback URL (leave empty to use default)', 'ehl-lottery-wc'); ?></p>
        <?php
    }
    
    /**
     * Callback Game Finished field callback
     */
    public function callback_game_finished_callback() {
        $options = get_option($this->option_name);
        $value = $options['callback_game_finished'] ?? '';
        ?>
        <input type="text" name="<?php echo $this->option_name; ?>[callback_game_finished]" value="<?php echo esc_attr($value); ?>" class="regular-text" />
        <p class="description"><?php _e('Optional callback when game is finished', 'ehl-lottery-wc'); ?></p>
        <?php
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        // Check user capabilities
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // Show success message
        if (isset($_GET['settings-updated'])) {
            add_settings_error(
                'ehl_messages',
                'ehl_message',
                __('Settings saved successfully.', 'ehl-lottery-wc'),
                'updated'
            );
        }
        
        settings_errors('ehl_messages');
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <form action="options.php" method="post">
                <?php
                settings_fields('ehl_settings_group');
                do_settings_sections('ehl-lottery-settings');
                submit_button(__('Save Settings', 'ehl-lottery-wc'));
                ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Enqueue admin styles
     */
    public function enqueue_admin_styles($hook) {
        if ('woocommerce_page_ehl-lottery-settings' !== $hook) {
            return;
        }
        
        wp_enqueue_style(
            'ehl-admin-styles',
            EHL_PLUGIN_URL . 'assets/css/admin-styles.css',
            array(),
            EHL_VERSION
        );
    }
}