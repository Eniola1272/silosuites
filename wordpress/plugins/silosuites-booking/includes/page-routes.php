<?php
namespace SiloSuites\Booking;
defined('ABSPATH') || exit;

/** Route widgets to the selected staging pages without changing existing page slugs. */
function route_keys() { return array_merge(['suites','checkout'],array_keys(properties())); }
function routed_url($key,$fallback) {
    $id=(int)(get_option('ssb_page_routes',[])[$key]??0);
    if($id && get_post_type($id)==='page' && in_array(get_post_status($id),['publish','private'],true))return get_permalink($id);
    return home_url($fallback);
}
function suites_url() { return routed_url('suites','/our-silo-suites/'); }
function save_page_routes($input) {
    if(!current_user_can('manage_options'))return new \WP_Error('ssb_forbidden','Administrator permission is required.');
    if(!is_array($input))return new \WP_Error('ssb_routes','Choose valid WordPress pages.');
    $safe=[];$used=[];
    foreach(route_keys() as $key){
        $value=$input[$key]??'0';
        if(!is_scalar($value)||!preg_match('/^[0-9]+$/D',(string)$value))return new \WP_Error('ssb_routes','Choose valid WordPress pages.');
        $id=(int)$value;
        if($id && (get_post_type($id)!=='page'||!in_array(get_post_status($id),['publish','private'],true)||in_array($id,$used,true)))return new \WP_Error('ssb_routes','Choose a different published or private page for each destination. Drafts cannot be used as booking destinations.');
        if($id)$used[]=$id;$safe[$key]=$id;
    }
    update_option('ssb_page_routes',$safe,false);return true;
}
add_action('admin_post_ssb_page_routes',function(){
    if(!current_user_can('manage_options'))wp_die('Administrator permission is required.','',['response'=>403]);
    check_admin_referer('ssb_page_routes');
    $result=save_page_routes(isset($_POST['routes'])?wp_unslash($_POST['routes']):[]);
    set_transient('ssb_notice_'.get_current_user_id(),is_wp_error($result)?$result->get_error_message():'Booking page destinations saved.',120);
    wp_safe_redirect(admin_url('tools.php?page=silosuites-booking'));exit;
});
function page_routes_form(){
    $routes=get_option('ssb_page_routes',[]);
    echo '<h2>Booking page destinations</h2><p>Select the staging pages containing the new templates. This keeps card links, search and checkout on the same WordPress site without replacing original pages. Leave a selector empty to use the original canonical URL.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ssb_page_routes">';
    wp_nonce_field('ssb_page_routes');echo '<table class="form-table">';
    foreach(['suites'=>'Our suites / results','checkout'=>'Checkout review']+properties() as $key=>$label){
        echo '<tr><th><label for="ssb-route-'.esc_attr($key).'">'.esc_html($label).'</label></th><td>';
        wp_dropdown_pages(['name'=>'routes['.$key.']','id'=>'ssb-route-'.$key,'selected'=>(int)($routes[$key]??0),'show_option_none'=>'Use canonical URL','option_none_value'=>'0','post_status'=>['publish','private']]);echo '</td></tr>';
    }
    echo '</table>';submit_button('Save booking page destinations');echo '</form>';
}
