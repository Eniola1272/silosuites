<?php
/** Native template import/edit proof, restricted to a separate local QA installation. */
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' || get_option('siteurl') !== 'http://127.0.0.1:4191') {
    throw new RuntimeException('Isolated native-card QA only.');
}
wp_set_current_user(1);
function shc_assert($ok, $message) { if (!$ok) throw new RuntimeException($message); }
$root = dirname(__DIR__);
$config = json_decode(file_get_contents($root . '/elementor/homepage-cards/release.json'), true);
$path = $root . '/elementor/homepage-cards/silosuites-homepage-property-cards-' . $config['version'] . '.json';
$home_before = [get_option('show_on_front'), get_option('page_on_front')];
$source = \Elementor\Plugin::$instance->templates_manager->get_source('local');
$result = $source->import_template(basename($path), $path);
shc_assert(!is_wp_error($result) && count($result) === 1, 'Real Elementor section import failed.');
$template_id = $result[0]['template_id'];
shc_assert(get_post_meta($template_id, '_elementor_template_type', true) === 'section', 'Saved section type.');
$doc = \Elementor\Plugin::$instance->documents->get($template_id);
$nodes = $doc->get_elements_data();
$counts = []; $images = [];
$inspect = function($items) use (&$inspect, &$counts, &$images) {
    foreach ($items as $node) {
        $kind = $node['widgetType'] ?? $node['elType'];
        $counts[$kind] = ($counts[$kind] ?? 0) + 1;
        shc_assert($kind !== 'shortcode' && $kind !== 'silosuites-booking', 'Cards must be native editable widgets.');
        if ($kind === 'image') {
            $image = $node['settings']['image'];
            shc_assert(get_post_type($image['id']) === 'attachment' && is_file(get_attached_file($image['id'])), 'Image must import into the Media Library: '.($node['settings']['_title']??'').'; id='.($image['id']??'missing').'; url='.($image['url']??'missing'));
            shc_assert(strpos($image['url'], 'http://127.0.0.1:4191/wp-content/uploads/') === 0, 'Image URL must be local after import.');
            $images[] = $image;
        }
        $inspect($node['elements']);
    }
};
$inspect($nodes);
shc_assert(($counts['image'] ?? 0) === 5 && ($counts['heading'] ?? 0) === 5 && ($counts['text-editor'] ?? 0) === 15 && ($counts['button'] ?? 0) === 10, 'Five complete native cards.');
$media_count = (int)wp_count_posts('attachment')->inherit;
$again = $source->import_template(basename($path), $path);
shc_assert(!is_wp_error($again) && (int)wp_count_posts('attachment')->inherit === $media_count, 'Repeat native import must reuse the images.');

$make_page = function($name, $content) {
    $id = wp_insert_post(['post_type'=>'page', 'post_status'=>'publish', 'post_title'=>$name]);
    update_post_meta($id, '_elementor_edit_mode', 'builder');
    update_post_meta($id, '_elementor_template_type', 'wp-page');
    update_post_meta($id, '_wp_page_template', 'elementor_canvas');
    \Elementor\Plugin::$instance->documents->get($id)->save(['elements'=>$content, 'settings'=>['hide_title'=>'yes']]);
    return ['id'=>$id, 'url'=>get_permalink($id)];
};
$pages = ['original'=>$make_page('Native homepage cards QA', $nodes)];
$edited = $nodes;
$edit = function(&$items) use (&$edit, $images) {
    foreach ($items as &$node) {
        $label = $node['settings']['_title'] ?? '';
        if ($label === 'Silo Suite 2 — editable title') { $node['settings']['title'] = 'Edited Silo Suite 2'; $node['settings']['title_color'] = '#123456'; }
        if ($label === 'Silo Suite 2 — editable published starting rate') $node['settings']['editor'] = '<p>Rates from $166</p>';
        if ($label === 'Silo Suite 2 — replace photo here') $node['settings']['image'] = $images[0];
        if ($label === 'Silo Suite 2 — live availability (keep property class)') $node['settings']['background_color'] = '#123456';
        if ($label === 'Silo Suite 1 — editable view-suite link') $node['settings']['link']['url'] = '/client-edited-suite-link/';
        $edit($node['elements']);
        if ($label === 'All five property cards — reorder here') $node['elements'] = array_reverse($node['elements']);
    }
};
$edit($edited); $pages['edited'] = $make_page('Edited native homepage cards QA', $edited);
$saved = json_decode(get_post_meta($pages['edited']['id'], '_elementor_data', true), true);
shc_assert(strpos(wp_json_encode($saved), 'Edited Silo Suite 2') !== false && strpos(wp_json_encode($saved), 'Rates from $166') !== false, 'Native edits must persist through Elementor save.');
delete_transient('ssb_discovery_cooldown');
$metadata = \SiloSuites\Booking\refresh_metadata();
shc_assert(!is_wp_error($metadata) && count($metadata) === 5, 'Synthetic provider metadata.');
$mapping = ['silo-1'=>'143824','silo-2'=>'143823','silo-3'=>'143826','silo-4'=>'143825','dairy'=>'603415'];
shc_assert(\SiloSuites\Booking\save_mapping($mapping) === true, 'Five individual mappings.');
$routes = [];
foreach ($mapping as $slug=>$provider_id) {
    $page = wp_insert_post(['post_type'=>'page', 'post_status'=>'publish', 'post_title'=>'QA destination '.$slug, 'post_content'=>'[silosuites_booking property="'.$slug.'"]']);
    $routes[$slug] = $page;
}
shc_assert(\SiloSuites\Booking\save_page_routes($routes) === true, 'Mapped property destinations.');
shc_assert($home_before === [get_option('show_on_front'), get_option('page_on_front')], 'Original homepage settings untouched.');
\Elementor\Plugin::$instance->files_manager->clear_cache();
$report = ['version'=>$config['version'], 'wordpress'=>get_bloginfo('version'), 'elementor'=>ELEMENTOR_VERSION, 'template_id'=>$template_id, 'native_counts'=>$counts, 'local_images'=>count($images), 'repeat_media_reuse'=>true, 'native_edit_save'=>true, 'homepage_unchanged'=>true, 'pages'=>$pages, 'routes'=>$routes, 'providers'=>'synthetic only'];
file_put_contents($root.'/test-results/homepage-cards-elementor.json', wp_json_encode($report, JSON_PRETTY_PRINT));
echo wp_json_encode($report);
