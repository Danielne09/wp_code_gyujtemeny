<?php
/**
 * Ezzel be lehet állítani az admin felületre body mezőt az emailekhez és így a felhasználó tudja szerkeszteni
 */

add_action( 'init', function() {
    // Ensure WooCommerce and its mailer are available
    if ( ! function_exists('WC') || ! WC()->mailer() ) {
        return;
    }

    $all_emails = WC()->mailer()->get_emails();
    $admin_email_ids = ['new_order', 'cancelled_order', 'failed_order'];

    foreach ( $all_emails as $email ) {
        // Add the field to any email that is an instance of WC_Email
        // but is NOT one of the specified admin-only emails.
        if ( $email instanceof WC_Email && ! in_array( $email->id, $admin_email_ids, true ) ) {
            add_filter( 'woocommerce_settings_api_form_fields_' . $email->id, 'add_custom_email_body_field_to_settings', 10, 1 );
        }
    }
});


function add_custom_email_body_field_to_settings( $form_fields ) {
    $custom_field = [
        'email_body_text' => [
            'title'       => __( 'Main Email Content', 'woocommerce' ),
            'type'        => 'textarea',
            'description' => __( 'This content will be displayed between the email header and the order details table. You can use basic HTML for formatting.', 'woocommerce' ),
            'placeholder' => __( 'Enter the main body of your email here...', 'woocommerce' ),
            'default'     => '',
            'css'         => 'width:100%; height: 200px;',
            'desc_tip'    => true,
        ],
    ];

    // Find the position of 'additional_content' to insert our field before it
    $position = array_search( 'additional_content', array_keys( $form_fields ) );

    if ( false !== $position ) {
        return array_slice( $form_fields, 0, $position, true ) +
               $custom_field +
               array_slice( $form_fields, $position, null, true );
    }

    // Fallback: add to the end if 'additional_content' is not found
    return array_merge( $form_fields, $custom_field );
}


/**
 * Displays the custom email body text in the email template.
 */
add_action( 'woocommerce_email_before_order_table', function( $order, $sent_to_admin, $plain_text, $email ) {
    // Do not run for admin emails or plain text versions
    if ( $sent_to_admin || $plain_text ) {
        return;
    }
    
    $body_text = $email->get_option( 'email_body_text' );

    if ( ! empty( $body_text ) ) {
        // Wrap the content in a div with 30px top padding
        echo '<div style="padding-top: 30px;">';
        echo wp_kses_post( wpautop( wptexturize( $body_text ) ) );
        echo '</div>';
    }
}, 10, 4 );


