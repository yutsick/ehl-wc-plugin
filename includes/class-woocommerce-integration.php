<?php
/**
 * WooCommerce Integration Class
 * 
 * Handles integration with WooCommerce hooks and order data
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class EHL_WooCommerce_Integration {
    
    /**
     * Single instance of the class
     */
    private static $instance = null;
    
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
        // Hook into WooCommerce order success
        add_action('woocommerce_thankyou', array($this, 'handle_order_success'), 10, 1);
        
        // Additional hooks for custom checkouts
        add_action('woocommerce_payment_complete', array($this, 'handle_payment_complete'), 10, 1);
        add_action('woocommerce_order_status_processing', array($this, 'handle_order_processing'), 10, 1);
        add_action('woocommerce_order_status_completed', array($this, 'handle_order_completed'), 10, 1);
    }
    
    /**
     * Handle order success on thank you page
     * 
     * @param int $order_id Order ID
     */
    public function handle_order_success($order_id) {
        if (!$order_id) {
            return;
        }
        
        // Check if lottery should be triggered
        if (!$this->should_trigger_lottery($order_id)) {
            return;
        }
        
        // Mark lottery as triggered for this order
        $this->mark_lottery_triggered($order_id);
        
        // Get order data
        $order_data = $this->get_order_data($order_id);
        
        // Store order data in transient for frontend to use
        set_transient('ehl_order_data_' . $order_id, $order_data, HOUR_IN_SECONDS);
        
        // Set flag that lottery should be displayed
        set_transient('ehl_show_lottery_' . $order_id, true, HOUR_IN_SECONDS);
    }
    
    /**
     * Handle payment complete hook
     * 
     * @param int $order_id Order ID
     */
    public function handle_payment_complete($order_id) {
        $this->handle_order_success($order_id);
    }
    
    /**
     * Handle order processing hook
     * 
     * @param int $order_id Order ID
     */
    public function handle_order_processing($order_id) {
        $this->handle_order_success($order_id);
    }
    
    /**
     * Handle order completed hook
     * 
     * @param int $order_id Order ID
     */
    public function handle_order_completed($order_id) {
        $this->handle_order_success($order_id);
    }
    
    /**
     * Check if lottery should be triggered for this order
     * 
     * @param int $order_id Order ID
     * @return bool
     */
    private function should_trigger_lottery($order_id) {
        // Check if already triggered
        if (get_post_meta($order_id, '_ehl_lottery_triggered', true)) {
            return false;
        }
        
        // Get order
        $order = wc_get_order($order_id);
        if (!$order) {
            return false;
        }
        
        // Check if order is paid
        if (!$order->is_paid()) {
            return false;
        }
        
        // Allow filtering
        return apply_filters('ehl_should_trigger_lottery', true, $order_id, $order);
    }
    
    /**
     * Mark lottery as triggered for order
     * 
     * @param int $order_id Order ID
     */
    private function mark_lottery_triggered($order_id) {
        update_post_meta($order_id, '_ehl_lottery_triggered', true);
    }
    
    /**
     * Get order data for lottery
     * 
     * @param int $order_id Order ID
     * @return array Order data
     */
    public function get_order_data($order_id) {
        $order = wc_get_order($order_id);
        
        if (!$order) {
            return array();
        }
        
        // Get customer phone with country code
        $phone = $this->format_phone_number($order->get_billing_phone());
        
        // Get customer number (user ID or guest identifier)
        $customer_no = $order->get_customer_id();
        if (!$customer_no) {
            $customer_no = 'guest_' . $order_id;
        }
        
        $data = array(
            'email' => $order->get_billing_email(),
            'phone' => $phone,
            'winamount' => $order->get_total(),
            'customerOrderRef' => $order->get_order_number(),
            'customerNo' => $customer_no,
            'orderId' => $order_id,
        );
        
        // Allow filtering of order data
        return apply_filters('ehl_order_data', $data, $order);
    }
    
    /**
     * Format phone number to international format
     * 
     * @param string $phone Phone number
     * @return string Formatted phone number
     */
    private function format_phone_number($phone) {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // If phone doesn't start with country code, add default (adjust as needed)
        if (strlen($phone) > 0 && substr($phone, 0, 2) !== '46') {
            // Add Swedish country code by default (change as needed)
            $phone = '46' . ltrim($phone, '0');
        }
        
        return $phone;
    }
    
    /**
     * Check if current page is order received page
     * 
     * @return bool
     */
    public function is_order_received_page() {
        return is_wc_endpoint_url('order-received');
    }
    
    /**
     * Get current order ID from URL
     * 
     * @return int|null Order ID or null
     */
    public function get_current_order_id() {
        global $wp;
        
        if (!$this->is_order_received_page()) {
            return null;
        }
        
        $order_id = absint($wp->query_vars['order-received']);
        
        return $order_id ? $order_id : null;
    }
}