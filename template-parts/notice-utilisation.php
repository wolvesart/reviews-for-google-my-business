<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

wgmbr_get_template_parts('template-parts/components/notice', [
    'title' => __("How to use a shortcode in WordPress?", 'reviews-for-google-my-business'),
    'body' => __("
<p>A shortcode is a small piece of code in brackets that allows you to display specific content on your site.</p>
<h4>It is very simple to use</h4>
<ol>
<li>Copy the shortcode</li>
<li>Open the page or post where you want to display your reviews</li>
<li>Paste the shortcode directly into the text editor</li>
<li>Publish or update your page</li>
</ol>
<p>The shortcode will automatically transform into visible content on your site! You can place it anywhere: in a page, a post, or even in a widget area depending on your theme.</p>
", 'reviews-for-google-my-business'),
]); ?>