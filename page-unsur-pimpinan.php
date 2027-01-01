<?php
/**
 * Template Name: Unsur Pimpinan Madrasah (Tailwind)
 * Description: Tata letak piramida modern Tailwind CSS untuk halaman Unsur Pimpinan MTsN 1 Blitar.
 */
get_header();

if ( function_exists( 'mtsn1_render_unsur_pimpinan_markup' ) ) {
    mtsn1_render_unsur_pimpinan_markup( get_queried_object_id() ?: get_the_ID() );
}

get_footer();
