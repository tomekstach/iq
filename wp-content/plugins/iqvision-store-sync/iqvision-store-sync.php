<?php
/**
 * Plugin Name: IQ Vision Store Locator Sync
 * Description: Synchronizuje dane adresowe profilu użytkownika ze Store Locatorem (WPSL).
 *              Obsługuje edycję przez front-end (Profile Builder) oraz edycję przez CMS WordPress (admin).
 * Version:     1.0.0
 * Author:      AstoSoft Tomasz Stach
 * Text Domain: iqvision-store-sync
 */

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Wspólna logika synchronizacji danych adresowych użytkownika ze Store Locatorem.
 *
 * @param int   $user_id  ID użytkownika.
 * @param array $data     Tablica z kluczami: zgoda_salon, first_name, ulica, miasto, kod.
 */
function iqvision_sync_store_from_user_data(int $user_id, array $data): void
{
    $existing_store_id = (int) get_user_meta($user_id, 'wpsl_store_id', true);
    $store_exists      = $existing_store_id
    && get_post($existing_store_id)
    && get_post_type($existing_store_id) === 'wpsl_stores';

    // Zgoda odznaczona – usuń lokalizację jeśli istnieje.
    if (empty($data['zgoda_salon'])) {
        if ($store_exists) {
            wp_delete_post($existing_store_id, true);
            delete_user_meta($user_id, 'wpsl_store_id');
            delete_transient('wpsl_autoload_stores');
        }
        return;
    }

    $store_name = sanitize_text_field($data['first_name'] ?? '');
    $address    = sanitize_text_field($data['ulica'] ?? '');
    $city       = sanitize_text_field($data['miasto'] ?? '');
    $zip        = sanitize_text_field($data['kod'] ?? '');

    if (empty($address) || empty($city)) {
        return;
    }

    if ($store_exists) {
        wp_update_post([
            'ID'          => $existing_store_id,
            'post_title'  => $store_name,
            'post_status' => 'publish',
        ]);
        $store_id = $existing_store_id;
    } else {
        $store_id = wp_insert_post([
            'post_title'  => $store_name,
            'post_status' => 'publish',
            'post_type'   => 'wpsl_stores',
            'post_author' => $user_id,
        ]);

        if (! $store_id || is_wp_error($store_id)) {
            return;
        }

        update_user_meta($user_id, 'wpsl_store_id', $store_id);
    }

    update_post_meta($store_id, 'wpsl_address', $address);
    update_post_meta($store_id, 'wpsl_city', $city);
    update_post_meta($store_id, 'wpsl_zip', $zip);
    update_post_meta($store_id, 'wpsl_country', 'Poland');
    update_post_meta($store_id, 'wpsl_country_iso', 'PL');

    if (function_exists('wpsl_call_geocode_api')) {
        $geocode_address = implode(', ', array_filter([$address, $city, $zip, 'Poland']));
        $response        = wpsl_call_geocode_api($geocode_address);

        if (! is_wp_error($response) && isset($response['body'])) {
            $geo_data = json_decode($response['body'], true);

            if (isset($geo_data['status']) && $geo_data['status'] === 'OK') {
                $location = $geo_data['results'][0]['geometry']['location'];
                update_post_meta($store_id, 'wpsl_lat', round((float) $location['lat'], 6));
                update_post_meta($store_id, 'wpsl_lng', round((float) $location['lng'], 6));

                foreach ($geo_data['results'][0]['address_components'] as $component) {
                    if (in_array('country', $component['types'], true)) {
                        update_post_meta($store_id, 'wpsl_country_iso', $component['short_name']);
                        break;
                    }
                }
            }
        }
    }

    delete_transient('wpsl_autoload_stores');
}

/**
 * Front-end: Profile Builder – edycja profilu przez użytkownika.
 *
 * Hook: wppb_edit_profile_success( $request, $form_name, $user_id )
 */
add_action('wppb_edit_profile_success', function ($request, $form_name, $user_id) {
    iqvision_sync_store_from_user_data((int) $user_id, (array) $request);
}, 20, 3);

/**
 * Admin WP: edycja profilu innego użytkownika przez administratora.
 *
 * Hook `edit_user_profile_update` odpala się wyłącznie przy zapisie
 * profilu innego użytkownika (nie własnego) z poziomu WP Admin.
 */
add_action('edit_user_profile_update', function (int $user_id) {
    if (! current_user_can('edit_user', $user_id)) {
        return;
    }

    // Weryfikacja nonce formularza edycji profilu w WP Admin.
    $nonce = isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';
    if (! wp_verify_nonce($nonce, 'update-user_' . $user_id)) {
        return;
    }

    $data = [
        'zgoda_salon' => ! empty($_POST['zgoda_salon']) ? $_POST['zgoda_salon'] : '',
        'first_name'  => isset($_POST['first_name']) ? sanitize_text_field(wp_unslash($_POST['first_name'])) : '',
        'ulica'       => isset($_POST['ulica']) ? sanitize_text_field(wp_unslash($_POST['ulica'])) : '',
        'miasto'      => isset($_POST['miasto']) ? sanitize_text_field(wp_unslash($_POST['miasto'])) : '',
        'kod'         => isset($_POST['kod']) ? sanitize_text_field(wp_unslash($_POST['kod'])) : '',
    ];

    iqvision_sync_store_from_user_data($user_id, $data);
}, 20);
