#!/usr/local/supreme/php/bin/php
<?php
use parallel\Runtime;
use parallel\Channel;
class Plugin
{
    public $code;
    public $child;
    private function init($path)
    {
        include $path;
    }
    public function add($path)
    {
        $this->init($path);
    }
}
global $current_screen_width;
global $current_screen_height;
global $conf_mtime, $css, $conf;
include "/usr/local/supreme/core/core.php";
include "/usr/local/supreme/core/gtk.php";
$_tr = load_translation("/usr/local/supreme/core/translations/supreme_panel.php");
date_default_timezone_set("Europe/Kiev");
ini_set("display_errors", 1);
//ini_set("log_errors", 1);
//ini_set("error_log", "/home/ntfs/php.log");
//error_reporting(E_ERROR | ~E_WARNING | E_PARSE);
gc_enable();
$conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/supreme.conf");
$_SERVER['LANG'] = $conf['supreme_language'];

function reload_css() {
	global $css, $css_provider, $style_context, $conf;
	$panel_color_accent = $conf["panel_color_accent"];
	$css = "
#h1 {font-size: 1.3em;font-weight: bold;}
#bold {font-weight: bold; text-decoration: underline;}
#comment {font-size: 1em;opacity: 1;color: @main_color;}
#box {padding: 2px;}
#panel_dark {opacity: 1;margin: 0;padding: 0;background: linear-gradient(0deg, rgba(0,0,0,0.7) 0%, rgba(10,10,10,0.7) 22%, rgba(20,20,20,0.7) 100%);}
#panel_light {opacity: 1;margin: 0;padding: 0;background: linear-gradient(0deg, rgba(150,150,150,0.7) 0%, rgba(160,160,160,0.7) 22%, rgba(180,180,180,0.7) 100%);}
#panel_colored {background: alpha($panel_color_accent, 0.5); box-shadow: inset 0 0 20px @fg_color;}
#panel_gradient {opacity: 1;margin: 0;padding: 0; background: @bg_color; box-shadow: inset 0 0 20px @fg_color;}
#panel_transparent {opacity: 1;margin: 0;padding: 0;background: none; border-radius: 0;}
#panel_fallback {background-color: @theme_fg_color; color: @theme_bg_color; border: 1px solid red;}
#box_for_menu {padding: 0px;}
#box_for_quicklaunch {}
#box_for_content {background: alpha(@selected_bg_color, 0.5); box-shadow: inset 0 0 20px @fg_color; border-radius: 10px; padding-left: 5px; padding-right: 5px;}
#box_for_content_fallback1 {background-color: @theme_bg_color; color: @theme_fg_color;}
#box_for_servlets {}
#box_for_tray {min-width: 100px;}
";
	$css_provider = new GtkCssProvider();
	$css_provider->load_from_data($css);
	$style_context = new GtkStyleContext();
	$style_context->add_provider_for_screen($css_provider, 600);
}

function check()
{
	global $window, $width, $height, $conf_mtime, $box_for_content, $conf, $bg_image;
	$old_mtime = $conf_mtime;
	$conf_mtime = filemtime("/home/".$_SERVER["USER"]."/.config/supreme.conf");
	if ($conf_mtime!=$old_mtime) {
		$conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/supreme.conf");
		
		if ($conf["performance_level"]!="0") {
		
		$bg_path = $conf["desktop_image"] ?? "";
		$src_gd = null;
		if ($bg_path && is_file($bg_path)) {
			$img_info = @getimagesize($bg_path);
			$img_type = $img_info[2] ?? 0;
			if ($img_type === IMAGETYPE_JPEG) {
				$src_gd = @imagecreatefromjpeg($bg_path);
			} elseif ($img_type === IMAGETYPE_PNG) {
				$src_gd = @imagecreatefrompng($bg_path);
			}
		}
		if ($src_gd) {
			$src_w = imagesx($src_gd);
			$src_h = imagesy($src_gd);
			$scr_w = max(1, (int)$width);
			$scr_h = max(1, (int)$height);

			$screen_gd = imagecreatetruecolor($scr_w, $scr_h);
			imagealphablending($screen_gd, false);
			imagesavealpha($screen_gd, true);
			$screen_gd = @imagescale($src_gd, $width, -1, IMG_BILINEAR_FIXED);
			@imagedestroy($src_gd);

			$strip_h = 38;
			$strip_y = ($conf["panel_position"] === "bottom") ? max(0, $scr_h - $strip_h) : 0;

			$small_w = max(16, (int)round($scr_w / 16));
			$small_h = max(4, (int)round($strip_h / 6));
			$small_gd = imagecreatetruecolor($small_w, $small_h);
			imagealphablending($small_gd, false);
			imagesavealpha($small_gd, true);
			imagecopyresampled($small_gd, $screen_gd, 0, 0, 0, $strip_y, $small_w, $small_h, $scr_w, $strip_h);
			@imagedestroy($screen_gd);

			for ($i = 0; $i < 20; $i++) {
				imagefilter($small_gd, IMG_FILTER_GAUSSIAN_BLUR);
			}

			$blur_gd = imagecreatetruecolor($scr_w, $strip_h);
			imagealphablending($blur_gd, false);
			imagesavealpha($blur_gd, true);
			imagecopyresampled($blur_gd, $small_gd, 0, 0, 0, 0, $scr_w, $strip_h, $small_w, $small_h);
			for ($i = 0; $i < 20; $i++) {
				imagefilter($blur_gd, IMG_FILTER_GAUSSIAN_BLUR);
			}
			imagefilter($blur_gd, IMG_FILTER_BRIGHTNESS, -25);

			imagealphablending($blur_gd, true);
			if (($conf["panel_color_mode"] ?? "") == "light") {
				$tint = imagecolorallocatealpha($blur_gd, 255, 255, 255, 40);
				imagefilledrectangle($blur_gd, 0, 0, $scr_w, $strip_h, $tint);
			}
			if (($conf["panel_color_mode"] ?? "") == "dark") {
				$tint = imagecolorallocatealpha($blur_gd, 80, 80, 80, 50);
				imagefilledrectangle($blur_gd, 0, 0, $scr_w, $strip_h, $tint);
			}
			
			if (($conf["panel_color_mode"] ?? "") == "colored") {
				$accent = $conf["panel_color_accent"];
				sscanf("$accent", "rgb(%d,%d,%d)", $r, $g, $b);
				$tint = imagecolorallocatealpha($blur_gd, $r, $g, $b, 40);
				imagefilledrectangle($blur_gd, 0, 0, $scr_w, $strip_h, $tint);
			}
			imagerectangle($blur_gd, 0, 0, $scr_w, $strip_h, $tint);
			$bg_pixbuf = gd_to_pixbuf($blur_gd);
			
			if ($bg_pixbuf && method_exists($bg_image, "set_from_pixbuf")) {
				$bg_image->set_from_pixbuf($bg_pixbuf);
				imagesavealpha($blur_gd, true);
			}

			@imagedestroy($small_gd);
			@imagedestroy($blur_gd);
		}
	}
	
	$window->set_name("panel_transparent");
		//reload_css();
		$panel_height = $window->get_size()["height"];
		if ($conf["panel_position"] == "top" ){
			$window->move(0, 0);
			$window->property_change(0,0,$panel_height,0,"_NET_WM_STRUT","CARDINAL");
		}
		if ($conf["panel_position"] == "bottom" ){
			$window->move(0, $height-$panel_height);
			$window->property_change(0,0,0,$panel_height,"_NET_WM_STRUT","CARDINAL");
		}
//		if ($conf["performance_level"]=="0") {$window->set_name("panel_fallback");$box_for_content->set_name("box_for_content_fallback");} else {$box_for_content->set_name("box_for_content");$window->set_name("panel_" . $conf["panel_color_mode"]);}
	}
}

Gtk::init();
$css = "
window.blur-win {
	background-color: rgba(25, 28, 34, 0.55);
	border: 1px solid red;
}
";
$position = $conf["panel_position"];
$window = new GtkWindow(Gtk::WINDOW_TOPLEVEL);
$window->set_name("panel_" . $conf["panel_color_mode"]);
$window->set_type_hint(6);
$x = $window->get_type_hint();
$window->set_title("supanel");
$win_screen = $window->get_screen();
$visual = $win_screen->get_rgba_visual();
$window->set_visual($visual);
$screen = new GdkWindow();
$z = $screen->get_default_root_window();

$provider = new GtkCssProvider();
$provider->load_from_data($css);
$window->get_style_context()->add_provider($provider, 600);
$window->get_style_context()->add_class("blur-win");

$width = $z->get_width();
$height = $z->get_height();
$current_screen_width = $width;
$current_screen_height = $height;
$window->get_style_context()->add_class("panel_fallback");
//reload_css();
$window->set_size_request($width, 38);
$window->set_default_size($width, 38);
$window->set_decorated(false);
$window->set_keep_above(true);
// $window->set_opacity(0.1);
$window->set_resizable(false);
$bg_image = new GtkImage();


$box = new GtkBox(GtkOrientation::HORIZONTAL);
$box->set_spacing(0);
$box_for_menu = new GtkBox(GtkOrientation::HORIZONTAL);
$box_for_quicklaunch = new GtkBox(GtkOrientation::HORIZONTAL);
$box_for_content = new GtkBox(GtkOrientation::HORIZONTAL);
$box_for_tray = new GtkBox(GtkOrientation::HORIZONTAL);
$box_for_servlets = new GtkBox(GtkOrientation::HORIZONTAL);
$box_for_menu->set_name("box_for_menu");
$box_for_quicklaunch->set_name("box_for_quicklaunch");
$box_for_content->set_name("box_for_content");
$box_for_content->set_size_request(100, 38);
$box_for_servlets->set_name("box_for_servlets");
$box_for_tray->set_name("box_for_tray");
$box_for_menu->set_halign(GtkAlign::START);
$box_for_quicklaunch->set_halign(GtkAlign::START);
$box_for_content->set_halign(GtkAlign::CENTER);
$box_for_content->set_hexpand(true);
$box_for_servlets->set_halign(GtkAlign::END);
$box_for_tray->set_halign(GtkAlign::END);
$box_for_tray->set_valign(GtkAlign::CENTER);
$box_for_tray->set_spacing(0);
$box->add($box_for_menu);
$box->add($box_for_quicklaunch);
$box->add($box_for_content);
$box->add($box_for_servlets);
$box->add($box_for_tray);
$num_menu_plugins = 0;
$num_quicklaunch_plugins = 0;
$num_content_plugins = 0;
$num_servlets_plugins = 0;
$num_tray_plugins = 0;
$item_width = 26; // Ширина плагина в пикселях для расширения поля вывода
$scan = scandir("/usr/local/supreme/panel/plugins/");
$mem = memory_get_usage();
foreach ($scan as $file) {
    // Если плагин найден, то выводим его
    if (is_file("/usr/local/supreme/panel/plugins/$file/plugin.php")) {
		$second_thread[$file] = new Runtime();
        $second_thread_channel[$file] = Channel::make("test_channel_$file", 1);
        $plugin_item = new Plugin();
        $plugin_item->add("/usr/local/supreme/panel/plugins/$file/plugin.php");
        $plugin_item->child = new $file();
        $oldmem = $mem;
        $mem = memory_get_usage();
        $dif = round(($mem-$oldmem)/1024,2);
 //       echo "[MEM] There is $dif kb used by plugin $file\n";
        $location = $plugin_item->child->location;
        switch ($location) {
            case "menu":
                $plugin_item->child->dock($box_for_menu);
                $num_menu_plugins++;
                break;
            case "quicklaunch":
                $plugin_item->child->dock($box_for_quicklaunch);
                $num_quicklaunch_plugins++;
                break;
            case "taskbar":
                $plugin_item->child->dock($box_for_content);
                $num_content_plugins++;
                break;
            case "servlets":
                $plugin_item->child->dock($box_for_servlets);
                $num_servlets_plugins++;
                break;
            case "tray":
                $plugin_item->child->dock($box_for_tray);
                $num_tray_plugins++;
                break;
        }
    }
}

$overlay = new GtkOverlay();
$overlay->add($bg_image);
$overlay->add_overlay($box);
$window->add($overlay);

$window->add($box);
$window->connect("destroy", function () {
    Gtk::main_quit();
});
$window->show_all();
$panel_height = $window->get_size()["height"];
if ($position == "top" ){
$window->move(0, 0);
$window->property_change(0,0,$panel_height,0,"_NET_WM_STRUT","CARDINAL");
}

if ($position == "bottom" ){
$window->move(0, $height-$panel_height);
$window->property_change(0,0,0,$panel_height,"_NET_WM_STRUT","CARDINAL");
}
cli_set_process_title("supreme_task_panel");
Gtk::timeout_add(250, function () {
check();
return true;
});
Gtk::main();
