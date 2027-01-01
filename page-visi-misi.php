<?php
/**
 * Template Name: Visi, Misi Madrasah (Tailwind)
 * Description: Tata letak modern Tailwind CSS untuk halaman Visi & Misi MTsN 1 Blitar.
 */
get_header();

if ( function_exists( 'mtsn1_render_visi_misi_markup' ) ) {
    mtsn1_render_visi_misi_markup( get_queried_object_id() ?: get_the_ID() );
}

get_footer();
