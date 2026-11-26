<?php
if(!defined('WP_CLI')||wp_get_environment_type()!=='local'||get_option('siteurl')!=='http://127.0.0.1:4190')throw new Exception('Local QA only');
wp_set_current_user(1);
function ssc_assert($yes,$message){if(!$yes)throw new Exception($message);}
$before_home=get_option('page_on_front');$before_show=get_option('show_on_front');
$templates=\SiloSuites\DesignImporter\import_design();ssc_assert(!is_wp_error($templates)&&count($templates)===7,'Seven current templates');
$attachments=wp_count_posts('attachment')->inherit;$library=wp_count_posts('elementor_library')->publish;
$again=\SiloSuites\DesignImporter\import_design();ssc_assert($again===$templates&&$attachments===wp_count_posts('attachment')->inherit&&$library===wp_count_posts('elementor_library')->publish,'Idempotent import');
ssc_assert($before_home===get_option('page_on_front')&&$before_show===get_option('show_on_front'),'Original homepage settings untouched');
$pages=[];
foreach($templates as $key=>$id){
 $content=json_decode(get_post_meta($id,'_elementor_data',true),true);ssc_assert(is_array($content),'Native imported data');
 $page=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'QA '.$key,'post_name'=>'qa-'.$key]);
 update_post_meta($page,'_elementor_edit_mode','builder');update_post_meta($page,'_elementor_template_type','wp-page');update_post_meta($page,'_wp_page_template','elementor_header_footer');
 $doc=\Elementor\Plugin::$instance->documents->get($page);ssc_assert($doc!==null,'Real Elementor page document');$doc->save(['elements'=>$content,'settings'=>['hide_title'=>'yes']]);
 $pages[$key]=['id'=>$page,'url'=>get_permalink($page)];
}
$key='property-silo-2';$doc=\Elementor\Plugin::$instance->documents->get($pages[$key]['id']);$data=$doc->get_elements_data();$popups=0;$types=[];
$walk=function(&$nodes)use(&$walk,&$popups,&$types){foreach($nodes as &$node){$kind=$node['widgetType']??'container';$types[$kind]=($types[$kind]??0)+1;if(strpos($node['settings']['css_classes']??'','ssc-popup-source')!==false)$popups++;if(($node['settings']['_title']??'')==='Amenities popup heading'){$node['settings']['title']='Amenities saved in Elementor';$node['settings']['title_color']='#123456';}$walk($node['elements']);}};$walk($data);ssc_assert($popups===4&&($types['icon-list']??0)>=7,'Native editable popup and icon content');$doc->save(['elements'=>$data]);ssc_assert(strpos(get_post_meta($pages[$key]['id'],'_elementor_data',true),'Amenities saved in Elementor')!==false,'Popup edit persists');
delete_transient('ssb_discovery_cooldown');$rows=\SiloSuites\Booking\refresh_metadata();ssc_assert(!is_wp_error($rows)&&count($rows)===5,'Provider metadata through plugin');
$map=['silo-1'=>'143824','silo-2'=>'143823','silo-3'=>'143826','silo-4'=>'143825','dairy'=>'603415'];ssc_assert(\SiloSuites\Booking\save_mapping($map)===true,'Property mapping');
$routes=['suites'=>$pages['booking-search']['id'],'checkout'=>$pages['booking-checkout']['id']];foreach($map as $slug=>$id)$routes[$slug]=$pages['property-'.$slug]['id'];ssc_assert(\SiloSuites\Booking\save_page_routes($routes)===true,'Selected staging routes');
$bad=$routes;$bad['silo-1']=$routes['silo-2'];ssc_assert(is_wp_error(\SiloSuites\Booking\save_page_routes($bad))&&get_option('ssb_page_routes')===$routes,'Duplicate route does not overwrite settings');wp_set_current_user(0);ssc_assert(is_wp_error(\SiloSuites\Booking\save_page_routes($routes)),'Route permission');wp_set_current_user(1);
// Match card images to local verified media without inserting synthetic descriptions.
$manifest=json_decode(file_get_contents('/Users/mac/Pictures/projects/silosuites/elementor/current-media-manifest.json'),true);
foreach($map as $slug=>$id){$content=get_page_by_path($slug,OBJECT,'ss_property');foreach($manifest as $asset)if($asset['filename']==='properties-'.$slug.'-photo-1.jpg'){$found=get_posts(['post_type'=>'attachment','post_status'=>'inherit','fields'=>'ids','posts_per_page'=>1,'meta_key'=>'_ssdi_source_sha256','meta_value'=>$asset['sha256']]);if($found)set_post_thumbnail($content->ID,$found[0]);}}
$homeForm=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'QA original homepage search insertion','post_name'=>'qa-home-search','post_content'=>'[silosuites_search_form]<div class="ss-quick-silo-2"><a href="'.esc_url($pages['property-silo-2']['url']).'">Check availability for Silo Suite 2</a></div>']);$pages['homepage-search-only']=['id'=>$homeForm,'url'=>get_permalink($homeForm)];
\Elementor\Plugin::$instance->files_manager->clear_cache();deactivate_plugins('silosuites-design-importer/silosuites-design-importer.php');
file_put_contents('/Users/mac/Pictures/projects/silosuites/test-results/current-staging-pages.json',wp_json_encode($pages));
echo wp_json_encode(['templates'=>7,'native_popups'=>$popups,'native_widget_types'=>$types,'import_repeat'=>'passed','popup_edit'=>'saved','routing_permissions'=>'passed','original_home_settings'=>'unchanged','importer'=>'deactivated','wordpress'=>get_bloginfo('version'),'elementor'=>ELEMENTOR_VERSION]);
