<?php
/**
 *
 * Plugin Name: Custom Forms
 * Plugin URI:  https://wordpress.org/plugins/
 * Description: Custom Forms with Admin management.
 * Version:     1.0
 * Author:      Prashant
 */

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Invalid request.' );
}

register_activation_hook(__FILE__, 'custom_forms_create_table');

function custom_forms_create_table() {

    global $wpdb;
	$table = $wpdb->prefix . 'custom_forms_entries';
    $charset = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100),
        email VARCHAR(100),
        message TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) $charset";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

function custom_forms_enqueue_styles() {
    wp_enqueue_style('custom-forms-css', plugin_dir_url(__FILE__) . 'css/style.css');
}
add_action('wp_enqueue_scripts', 'custom_forms_enqueue_styles');


  // Frontend Shortcode Form and submission
add_action('wp_loaded', 'handle_custom_form_submission');
function handle_custom_form_submission() {
    if (isset($_POST['form_submit']) && isset($_POST['custom_form_nonce']) &&
        wp_verify_nonce($_POST['custom_form_nonce'], 'custom_form_submit')) {
        global $wpdb;
        $table = $wpdb->prefix . 'custom_forms_entries';
        
        $result = $wpdb->insert(
            $table,
            [
                'name'    => sanitize_text_field($_POST['name']),
                'email'   => sanitize_email($_POST['email']),
                'message' => sanitize_textarea_field($_POST['message']),
            ],
            ['%s', '%s', '%s']
        );
        if ($result) {
            wp_redirect(add_query_arg('form_success', '1', get_permalink()));
            exit;
        }
    }
}

function custom_forms_shortcode() {
    $success = isset($_GET['form_success']) && $_GET['form_success'] === '1';
    
    ob_start(); ?>
    
    <div class="custom-form-wrapper">
        <?php if ($success): ?>
            <p style="color: green;"><strong>Form submitted successfully!</strong></p>
        <?php endif; ?>

        <form method="post" action="">
            <?php wp_nonce_field('custom_form_submit', 'custom_form_nonce'); ?>

            <p><input type="text" name="name" required placeholder="Your Name"></p>
            <p><input type="email" name="email" required placeholder="Your Email"></p>
            <p><textarea name="message" required placeholder="Message"></textarea></p>
            <p><button type="submit" name="form_submit">Submit</button></p>
        </form>
    </div>

    <?php
    return ob_get_clean();
}
add_shortcode('custom_forms', 'custom_forms_shortcode');




  // Admin Menu Page
add_action('admin_menu', 'custom_forms_admin_menu');
function custom_forms_admin_menu() {
    add_menu_page(
        'Form Entries',
        'Form Entries',
        'manage_options',
        'custom_forms-entries',
        'custom_forms_admin_page'
    );
}


  // Admin Page – List Submissions 
function custom_forms_admin_page() {
    global $wpdb;
    $table = $wpdb->prefix . 'custom_forms_entries';
    $results = $wpdb->get_results("SELECT * FROM $table ORDER BY id ASC");
    ?>

    <div class="wrap">
        <div style="display:flex; align-items:center; justify-content:space-between;">
        <h1 style="margin:32px 64px">Form Submissions</h1> 
        <a href="<?php echo esc_url(admin_url('admin-post.php?action=export_custom_forms_csv&_wpnonce=' . wp_create_nonce('export_custom_forms_csv'))
           ); ?>"  class="page-title-action" style="margin-right:120px">Export CSV</a>
    </div>
        <table class="widefat striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Message</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($results): foreach ($results as $row): ?>
                    <tr>
                        <td><?php echo $row->id; ?></td>
                        <td><?php echo esc_html($row->name); ?></td>
                        <td><?php echo esc_html($row->email); ?></td>
                        <td><?php echo esc_html($row->message); ?></td>
                        <td><?php echo $row->created_at; ?></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="5">No entries found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

<?php }



add_action('admin_post_export_custom_forms_csv', 'export_custom_forms_csv');

function export_custom_forms_csv() {

    if (!current_user_can('manage_options')) {
        wp_die('Unauthorized');
    }

    if (!isset($_GET['_wpnonce']) || !wp_verify_nonce($_GET['_wpnonce'], 'export_custom_forms_csv')) {
        wp_die('Invalid nonce');
    }

    global $wpdb;
    $table = $wpdb->prefix . 'custom_forms_entries';

    $results = $wpdb->get_results("SELECT * FROM $table ORDER BY id ASC", ARRAY_A);

    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=form-submissions-' . date('Y-m-d') . '.csv');

    $output = fopen('php://output', 'w');

    // CSV column headers
    fputcsv($output, ['ID', 'Name', 'Email', 'Message', 'Date']);

    if (!empty($results)) {
        foreach ($results as $row) {
            fputcsv($output, [
                $row['id'],
                $row['name'],
                $row['email'],
                $row['message'],
                $row['created_at'],
            ]);
        }
    }

    fclose($output);
    exit;
}

