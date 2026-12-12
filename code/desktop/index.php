#!/usr/local/supreme/php/bin/php
<?php
global $panel_restarted, $panel_stop, $under_check, $CONF_MTIME, $desktop_image;
include_once ("/usr/local/supreme/core/core.php");
$panel_restarted = 0;
$panel_stop = false;
// Initialize
Gtk::init();

// Callback for when window is closed
function GtkWindowDestroy($widget=NULL, $event=NULL)
{
	Gtk::main_quit();
}

$css = "#desktop {background: linear-gradient(127deg, rgba(2,0,36,1) 0%, rgba(9,9,121,1) 35%, rgba(0,212,255,1) 100%);}";

// Create a window
$win = new GtkWindow();
$screen = new GdkWindow();
$z = $screen->get_default_root_window();
$width = $z->get_width();
$height = $z->get_height();
$win->set_default_size($width, $height);
$win->set_decorated(false);
$win->set_type_hint(7);
$css_provider = new GtkCssProvider();
$css_provider->load_from_data($css);
$style_context = new GtkStyleContext();
$style_context->add_provider_for_screen($css_provider, 600);
$box1 = new GtkBox(GtkOrientation::VERTICAL,0);
$conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/supreme.conf");
$image = $conf["desktop_image"];
$pixbuf = GdkPixbuf::new_from_file_at_scale($image, 2560, -1, true);
$desktop_image = GtkImage::new_from_pixbuf($pixbuf);
$box1->add($desktop_image);
$win->add($box1);
// $win->set_name("desktop");
// Connect "close" event with callback
$win->connect("destroy", "GtkWindowDestroy");
// Show window
$win->show_all();
$autoruns = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/supreme.autorun");
for ($i = 0;$i <= 512;$i++) {
	if (isset($autoruns["$i"."_cmdline"])) {
		$cmd = $autoruns["$i"."_cmdline"];
		$name = $autoruns["$i"."_name"];
		$param = $autoruns["$i"."_param"];
		exec("/usr/local/supreme/utils/runner.php \"$cmd\" \"$param\" > /dev/null &");
		usleep(10000);
	}
}

Gtk::timeout_add(1000, function () {
	global $CONF_MTIME, $desktop_image;
	clearstatcache();
		if ($CONF_MTIME!=filemtime("/home/".$_SERVER["USER"]."/.config/supreme.conf")) {
			$CONF_MTIME = filemtime("/home/".$_SERVER["USER"]."/.config/supreme.conf");
			$conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/supreme.conf");
			$image = $conf["desktop_image"];
			$pixbuf = GdkPixbuf::new_from_file_at_scale($image, 2560, -1, true);
			//$image = GtkImage::new_from_pixbuf($pixbuf);
			$desktop_image->set_from_pixbuf($pixbuf);
			$desktop_image->show_all();
			echo "CONF CHANGED, new image is $image \n";
		}
	return true;
	});

Gtk::main();
?>
