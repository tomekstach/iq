<?php
/**
 * Plugin Name: IQ Vision Store Locator Sync
 * Description: Synchronizuje dane adresowe profilu użytkownika ze Store Locatorem (WPSL).
 *              Obsługuje edycję przez front-end (Profile Builder) oraz edycję przez CMS WordPress (admin).
 * Version:     1.1.0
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
    // Store 1
    $existing_store_id = (int) get_user_meta($user_id, 'wpsl_store_id', true);
    $store_exists      = $existing_store_id
    && get_post($existing_store_id)
    && get_post_type($existing_store_id) === 'wpsl_stores';

    // Store 2
    $existing_store_id_2 = (int) get_user_meta($user_id, 'wpsl_store_id_2', true);
    $store_exists_2      = $existing_store_id_2
    && get_post($existing_store_id_2)
    && get_post_type($existing_store_id_2) === 'wpsl_stores';

    // Store 3
    $existing_store_id_3 = (int) get_user_meta($user_id, 'wpsl_store_id_3', true);
    $store_exists_3      = $existing_store_id_3
    && get_post($existing_store_id_3)
    && get_post_type($existing_store_id_3) === 'wpsl_stores';

    // Store 4
    $existing_store_id_4 = (int) get_user_meta($user_id, 'wpsl_store_id_4', true);
    $store_exists_4      = $existing_store_id_4
    && get_post($existing_store_id_4)
    && get_post_type($existing_store_id_4) === 'wpsl_stores';

    // Store 5
    $existing_store_id_5 = (int) get_user_meta($user_id, 'wpsl_store_id_5', true);
    $store_exists_5      = $existing_store_id_5
    && get_post($existing_store_id_5)
    && get_post_type($existing_store_id_5) === 'wpsl_stores';

    // Zgoda odznaczona – usuń lokalizację jeśli istnieje.
    if (empty($data['zgoda_salon'])) {
        if ($store_exists) {
            wp_delete_post($existing_store_id, true);
            delete_user_meta($user_id, 'wpsl_store_id');
            delete_transient('wpsl_autoload_stores');
        }
        if ($store_exists_2) {
            wp_delete_post($existing_store_id_2, true);
            delete_user_meta($user_id, 'wpsl_store_id_2');
            delete_transient('wpsl_autoload_stores');
        }
        if ($store_exists_3) {
            wp_delete_post($existing_store_id_3, true);
            delete_user_meta($user_id, 'wpsl_store_id_3');
            delete_transient('wpsl_autoload_stores');
        }
        if ($store_exists_4) {
            wp_delete_post($existing_store_id_4, true);
            delete_user_meta($user_id, 'wpsl_store_id_4');
            delete_transient('wpsl_autoload_stores');
        }
        if ($store_exists_5) {
            wp_delete_post($existing_store_id_5, true);
            delete_user_meta($user_id, 'wpsl_store_id_5');
            delete_transient('wpsl_autoload_stores');
        }
        return;
    }

    $store_name = sanitize_text_field($data['first_name'] ?? '');
    $address    = sanitize_text_field($data['ulica'] ?? '');
    $city       = sanitize_text_field($data['miasto'] ?? '');
    $zip        = sanitize_text_field($data['kod'] ?? '');

    // Store 2
    $store_name_2 = sanitize_text_field($data['first_name'] ?? '');
    $address_2    = sanitize_text_field($data['ulica_2'] ?? '');
    $city_2       = sanitize_text_field($data['miasto_2'] ?? '');
    $zip_2        = sanitize_text_field($data['kod_2'] ?? '');

    // Store 3
    $store_name_3 = sanitize_text_field($data['first_name'] ?? '');
    $address_3    = sanitize_text_field($data['ulica_3'] ?? '');
    $city_3       = sanitize_text_field($data['miasto_3'] ?? '');
    $zip_3        = sanitize_text_field($data['kod_3'] ?? '');

    // Store 4
    $store_name_4 = sanitize_text_field($data['first_name'] ?? '');
    $address_4    = sanitize_text_field($data['ulica_4'] ?? '');
    $city_4       = sanitize_text_field($data['miasto_4'] ?? '');
    $zip_4        = sanitize_text_field($data['kod_4'] ?? '');

    // Store 5
    $store_name_5 = sanitize_text_field($data['first_name'] ?? '');
    $address_5    = sanitize_text_field($data['ulica_5'] ?? '');
    $city_5       = sanitize_text_field($data['miasto_5'] ?? '');
    $zip_5        = sanitize_text_field($data['kod_5'] ?? '');

    if (empty($address) || empty($city)) {
        return;
    }

    // Store 1
    if (! empty($address) && ! empty($city) && ! empty($zip)) {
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
    } elseif ($store_exists) {
        wp_delete_post($existing_store_id, true);
        delete_user_meta($user_id, 'wpsl_store_id');
        delete_transient('wpsl_autoload_stores');
    }

    // Store 2
    if (! empty($address_2) && ! empty($city_2) && ! empty($zip_2)) {
        if ($store_exists_2) {
            wp_update_post([
                'ID'          => $existing_store_id_2,
                'post_title'  => $store_name_2,
                'post_status' => 'publish',
            ]);
            $store_id_2 = $existing_store_id_2;
        } else {

            $store_id_2 = wp_insert_post([
                'post_title'  => $store_name_2,
                'post_status' => 'publish',
                'post_type'   => 'wpsl_stores',
                'post_author' => $user_id,
            ]);

            if (! $store_id_2 || is_wp_error($store_id_2)) {
                return;
            }

            update_user_meta($user_id, 'wpsl_store_id_2', $store_id_2);
        }

        update_post_meta($store_id_2, 'wpsl_address', $address_2);
        update_post_meta($store_id_2, 'wpsl_city', $city_2);
        update_post_meta($store_id_2, 'wpsl_zip', $zip_2);
        update_post_meta($store_id_2, 'wpsl_country', 'Poland');
        update_post_meta($store_id_2, 'wpsl_country_iso', 'PL');

        if (function_exists('wpsl_call_geocode_api')) {
            $geocode_address_2 = implode(', ', array_filter([$address_2, $city_2, $zip_2, 'Poland']));
            $response_2        = wpsl_call_geocode_api($geocode_address_2);

            if (! is_wp_error($response_2) && isset($response_2['body'])) {
                $geo_data_2 = json_decode($response_2['body'], true);

                if (isset($geo_data_2['status']) && $geo_data_2['status'] === 'OK') {
                    $location_2 = $geo_data_2['results'][0]['geometry']['location'];
                    update_post_meta($store_id_2, 'wpsl_lat', round((float) $location_2['lat'], 6));
                    update_post_meta($store_id_2, 'wpsl_lng', round((float) $location_2['lng'], 6));

                    foreach ($geo_data_2['results'][0]['address_components'] as $component) {
                        if (in_array('country', $component['types'], true)) {
                            update_post_meta($store_id_2, 'wpsl_country_iso', $component['short_name']);
                            break;
                        }
                    }
                }
            }
        }
    } elseif ($store_exists_2) {
        wp_delete_post($existing_store_id_2, true);
        delete_user_meta($user_id, 'wpsl_store_id_2');
        delete_transient('wpsl_autoload_stores');
    }

    // Store 3
    if (! empty($address_3) && ! empty($city_3) && ! empty($zip_3)) {
        if ($store_exists_3) {
            wp_update_post([
                'ID'          => $existing_store_id_3,
                'post_title'  => $store_name_3,
                'post_status' => 'publish',
            ]);
            $store_id_3 = $existing_store_id_3;
        } else {

            $store_id_3 = wp_insert_post([
                'post_title'  => $store_name_3,
                'post_status' => 'publish',
                'post_type'   => 'wpsl_stores',
                'post_author' => $user_id,
            ]);

            if (! $store_id_3 || is_wp_error($store_id_3)) {
                return;
            }

            update_user_meta($user_id, 'wpsl_store_id_3', $store_id_3);
        }

        update_post_meta($store_id_3, 'wpsl_address', $address_3);
        update_post_meta($store_id_3, 'wpsl_city', $city_3);
        update_post_meta($store_id_3, 'wpsl_zip', $zip_3);
        update_post_meta($store_id_3, 'wpsl_country', 'Poland');
        update_post_meta($store_id_3, 'wpsl_country_iso', 'PL');

        if (function_exists('wpsl_call_geocode_api')) {
            $geocode_address_3 = implode(', ', array_filter([$address_3, $city_3, $zip_3, 'Poland']));
            $response_3        = wpsl_call_geocode_api($geocode_address_3);

            if (! is_wp_error($response_3) && isset($response_3['body'])) {
                $geo_data_3 = json_decode($response_3['body'], true);

                if (isset($geo_data_3['status']) && $geo_data_3['status'] === 'OK') {
                    $location_3 = $geo_data_3['results'][0]['geometry']['location'];
                    update_post_meta($store_id_3, 'wpsl_lat', round((float) $location_3['lat'], 6));
                    update_post_meta($store_id_3, 'wpsl_lng', round((float) $location_3['lng'], 6));

                    foreach ($geo_data_3['results'][0]['address_components'] as $component) {
                        if (in_array('country', $component['types'], true)) {
                            update_post_meta($store_id_3, 'wpsl_country_iso', $component['short_name']);
                            break;
                        }
                    }
                }
            }
        }
    } elseif ($store_exists_3) {
        wp_delete_post($existing_store_id_3, true);
        delete_user_meta($user_id, 'wpsl_store_id_3');
        delete_transient('wpsl_autoload_stores');
    }

    // Store 4
    if (! empty($address_4) && ! empty($city_4) && ! empty($zip_4)) {
        if ($store_exists_4) {
            wp_update_post([
                'ID'          => $existing_store_id_4,
                'post_title'  => $store_name_4,
                'post_status' => 'publish',
            ]);
            $store_id_4 = $existing_store_id_4;
        } else {

            $store_id_4 = wp_insert_post([
                'post_title'  => $store_name_4,
                'post_status' => 'publish',
                'post_type'   => 'wpsl_stores',
                'post_author' => $user_id,
            ]);

            if (! $store_id_4 || is_wp_error($store_id_4)) {
                return;
            }

            update_user_meta($user_id, 'wpsl_store_id_4', $store_id_4);
        }

        update_post_meta($store_id_4, 'wpsl_address', $address_4);
        update_post_meta($store_id_4, 'wpsl_city', $city_4);
        update_post_meta($store_id_4, 'wpsl_zip', $zip_4);
        update_post_meta($store_id_4, 'wpsl_country', 'Poland');
        update_post_meta($store_id_4, 'wpsl_country_iso', 'PL');

        if (function_exists('wpsl_call_geocode_api')) {

            // Store 4
            $geocode_address_4 = implode(', ', array_filter([$address_4, $city_4, $zip_4, 'Poland']));
            $response_4        = wpsl_call_geocode_api($geocode_address_4);

            if (! is_wp_error($response_4) && isset($response_4['body'])) {
                $geo_data_4 = json_decode($response_4['body'], true);

                if (isset($geo_data_4['status']) && $geo_data_4['status'] === 'OK') {
                    $location_4 = $geo_data_4['results'][0]['geometry']['location'];
                    update_post_meta($store_id_4, 'wpsl_lat', round((float) $location_4['lat'], 6));
                    update_post_meta($store_id_4, 'wpsl_lng', round((float) $location_4['lng'], 6));

                    foreach ($geo_data_4['results'][0]['address_components'] as $component) {
                        if (in_array('country', $component['types'], true)) {
                            update_post_meta($store_id_4, 'wpsl_country_iso', $component['short_name']);
                            break;
                        }
                    }
                }
            }
        }
    } elseif ($store_exists_4) {
        wp_delete_post($existing_store_id_4, true);
        delete_user_meta($user_id, 'wpsl_store_id_4');
        delete_transient('wpsl_autoload_stores');
    }

    // Store 5
    if (! empty($address_5) && ! empty($city_5) && ! empty($zip_5)) {
        if ($store_exists_5) {
            wp_update_post([
                'ID'          => $existing_store_id_5,
                'post_title'  => $store_name_5,
                'post_status' => 'publish',
            ]);
            $store_id_5 = $existing_store_id_5;
        } else {
            $store_id_5 = wp_insert_post([
                'post_title'  => $store_name_5,
                'post_status' => 'publish',
                'post_type'   => 'wpsl_stores',
                'post_author' => $user_id,
            ]);

            if (! $store_id_5 || is_wp_error($store_id_5)) {
                return;
            }

            update_user_meta($user_id, 'wpsl_store_id_5', $store_id_5);
        }

        update_post_meta($store_id_5, 'wpsl_address', $address_5);
        update_post_meta($store_id_5, 'wpsl_city', $city_5);
        update_post_meta($store_id_5, 'wpsl_zip', $zip_5);
        update_post_meta($store_id_5, 'wpsl_country', 'Poland');
        update_post_meta($store_id_5, 'wpsl_country_iso', 'PL');

        if (function_exists('wpsl_call_geocode_api')) {
            $geocode_address_5 = implode(', ', array_filter([$address_5, $city_5, $zip_5, 'Poland']));
            $response_5        = wpsl_call_geocode_api($geocode_address_5);

            if (! is_wp_error($response_5) && isset($response_5['body'])) {
                $geo_data_5 = json_decode($response_5['body'], true);

                if (isset($geo_data_5['status']) && $geo_data_5['status'] === 'OK') {
                    $location_5 = $geo_data_5['results'][0]['geometry']['location'];
                    update_post_meta($store_id_5, 'wpsl_lat', round((float) $location_5['lat'], 6));
                    update_post_meta($store_id_5, 'wpsl_lng', round((float) $location_5['lng'], 6));

                    foreach ($geo_data_5['results'][0]['address_components'] as $component) {
                        if (in_array('country', $component['types'], true)) {
                            update_post_meta($store_id_5, 'wpsl_country_iso', $component['short_name']);
                            break;
                        }
                    }
                }
            }
        }
    } elseif ($store_exists_5) {
        wp_delete_post($existing_store_id_5, true);
        delete_user_meta($user_id, 'wpsl_store_id_5');
        delete_transient('wpsl_autoload_stores');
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
        'ulica_2'     => isset($_POST['ulica_2']) ? sanitize_text_field(wp_unslash($_POST['ulica_2'])) : '',
        'miasto_2'    => isset($_POST['miasto_2']) ? sanitize_text_field(wp_unslash($_POST['miasto_2'])) : '',
        'kod_2'       => isset($_POST['kod_2']) ? sanitize_text_field(wp_unslash($_POST['kod_2'])) : '',
        'ulica_3'     => isset($_POST['ulica_3']) ? sanitize_text_field(wp_unslash($_POST['ulica_3'])) : '',
        'miasto_3'    => isset($_POST['miasto_3']) ? sanitize_text_field(wp_unslash($_POST['miasto_3'])) : '',
        'kod_3'       => isset($_POST['kod_3']) ? sanitize_text_field(wp_unslash($_POST['kod_3'])) : '',
        'ulica_4'     => isset($_POST['ulica_4']) ? sanitize_text_field(wp_unslash($_POST['ulica_4'])) : '',
        'miasto_4'    => isset($_POST['miasto_4']) ? sanitize_text_field(wp_unslash($_POST['miasto_4'])) : '',
        'kod_4'       => isset($_POST['kod_4']) ? sanitize_text_field(wp_unslash($_POST['kod_4'])) : '',
        'ulica_5'     => isset($_POST['ulica_5']) ? sanitize_text_field(wp_unslash($_POST['ulica_5'])) : '',
        'miasto_5'    => isset($_POST['miasto_5']) ? sanitize_text_field(wp_unslash($_POST['miasto_5'])) : '',
        'kod_5'       => isset($_POST['kod_5']) ? sanitize_text_field(wp_unslash($_POST['kod_5'])) : '',
    ];

    iqvision_sync_store_from_user_data($user_id, $data);
}, 20);
