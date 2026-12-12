#!/usr/local/supreme/php/bin/php
<?php
$item = $argv[1];
//$item = "/home/ntfs/.config/dock/chromium.desktop";

$css = "
#win {padding: 10px;}
";

global $scroll, $flowbox, $entry, $icons, $name, $icon;
echo "$item ! \n";
include "/usr/local/supreme/core/core.php";
include "/usr/local/supreme/core/gtk.php";
$_tr = load_translation("/usr/local/supreme/core/translations/supreme_panel.php");
$conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/supreme.conf");
$_SERVER['LANG'] = $conf['supreme_language'];

Gtk::init();
$icon_exists = [];
// Callback for when window is closed
function GtkWindowDestroy($widget=NULL, $event=NULL)
{
	Gtk::main_quit();
}
$ini = pif("$item", array("Item"));
$launcher = $ini["Item"]["Launcher"];
$ini1 = pif($ini["Item"]["Launcher"], array("Desktop Entry"));


if ((isset($ini["Item"]["Icon"]))and($ini["Item"]["Icon"]!="")) {
$icon = $ini["Item"]["Icon"];
} else {
$icon = $ini1["Desktop Entry"]["Icon"];
}

if ((isset($ini["Item"]["Name"]))and($ini["Item"]["Name"]!="")) {
$name = $ini["Item"]["Name"];
} else {
$name = $ini1["Desktop Entry"]["Name"];
}

if ((isset($ini["Item"]["Exec"]))and($ini["Item"]["Exec"]!="")) {
$exec = $ini["Item"]["Exec"];
} else {
$exec = $ini1["Desktop Entry"]["Exec"];
}

print_r($ini);
//$name = $ini["Item"]

$screen = new GdkWindow();
$z = $screen->get_default_root_window();
$css_provider = new GtkCssProvider();
$css_provider->load_from_data($css);
$style_context = new GtkStyleContext();
$style_context->add_provider_for_screen($css_provider, 600);

// Create a window
$win = new GtkWindow();
$win->set_title(TRANSLATE("Properties of item")." $name");
cli_set_process_title("/usr/local/supreme/panel/plugins/dock/item_property.php $item");
$win->set_role("item_property.php");
$win->set_icon_name("applications-all");
$win->set_default_size(-1, -1);
$win->set_vexpand(true);
$iconbox = new GtkBox(GtkOrientation::VERTICAL,20);

$entrybox = new GtkBox(GtkOrientation::VERTICAL,5);
$entrybox->set_halign(3);
$entry = new GtkEntry();
$entry->set_vexpand(false);
$entry->set_text($name);
$entry->set_size_request(100,-1);
//$label = new GtkLabel("<b>Название элемента</b><br>");
//$label->set_use_markup(true);
//$entrybox->add($label);
$entrybox->add($entry);

$app_box = new GtkBox(GtkOrientation::HORIZONTAL,5);
$appentry = new GtkEntry();
$appentry->set_text($exec);
$cb = GtkButton::new_from_icon_name("folder",2);
$cb->connect("clicked",function($button) {
	global $win;
	$parent = $button->get_parent();
	$entry = $parent->get_children()[0];
	print_r($children);
	$ok_b = TRANSLATE("Ok");
	$c_b = TRANSLATE("Cancel");
	$dialog = new GtkFileChooserDialog(TRANSLATE("Choose a file"), $button, GtkFileChooserAction::OPEN, ["$c_b", GtkResponseType::CANCEL, "$ok_b", GtkResponseType::OK]);
	$result = $dialog->run();
	if($result == GtkResponseType::OK) {
	$file = $dialog->get_filenames()[0];
	$entry->set_text($file);
	}
	
		$dialog->destroy();
});

$app_box->add($appentry);
$app_box->add($cb);
$entrybox->add($app_box);



$iconbox->add($entrybox);
$usediconbox = new GtkBox(GtkOrientation::HORIZONTAL,5);
$usediconbox->set_halign(3);
$img = GtkImage::new_from_icon_name($icon, -1);
$img->set_pixel_size(64);
$button_i = new GtkButton();
$button_i->set_image($img);
$button_i->connect("clicked",function($button) {
	global $scroll;
	$scroll->set_size_request(420, 420);
	print_r($scroll->is_visible());
	if ($scroll->is_visible()) {$scroll->hide();} else {$scroll->show();}
	});

$usediconbox->add($button_i);
$iconbox->add($usediconbox);

$flowbox = new GtkFlowBox(GtkOrientation::HORIZONTAL,5);
$scroll = new GtkScrolledWindow();
$scroll->set_policy(GtkPolicyType::AUTOMATIC, GtkPolicyType::AUTOMATIC);
$scroll->set_size_request(-1, -1);
$scroll->set_vexpand(false);
$flowbox->set_max_children_per_line(6);
$flowbox->set_min_children_per_line(6);
$flowbox->set_size_request(420, 420);
$iconbox->add($scroll);
$win->add($iconbox);
$icon_theme = GtkIconTheme::get_default();
$icons = $icon_theme->list_icons();
//print_r($icons);
$n = 0;
$iconbox->set_homogeneous(false);
$flowbox->set_homogeneous(false);
ksort($icons);
foreach ($icons as $key => $value) {
		$size = $icon_theme->get_icon_sizes($value, -1);
		if ($size!=64) {continue;}
		$button = GtkImage::new_from_icon_name($value, 64);
		$icons[$n] = $value;
		$button->set_pixel_size(64);
		$flowbox->add($button);
		$n++;
		if ($n==4096) {break;}	
//echo "$value,";
}

$scroll->add($flowbox);
//$scroll->show_all();
$toolsbox = new GtkBox(GtkOrientation::HORIZONTAL,5);
$toolsbox->set_halign(3);
$cancel = GtkButton::new_with_label(TRANSLATE("Close"));
$apply = GtkButton::new_with_label(TRANSLATE("Apply"));
$apply->connect("clicked",function($button) {
	echo "App";
	global $flowbox, $entry, $icon, $icons, $launcher, $item, $button_i, $appentry;
	$new_icon = $icon;
	$new_name = $entry->get_text();
	$new_exec = $appentry->get_text();
	$c = $flowbox->get_selected_children()[0];
	if ($c) {
		$i = $c->get_index();
		$new_icon = $icons[$i];
	}
	file_put_contents($item,"[Item]\nLauncher=$launcher\nName=$new_name\nIcon=$new_icon\nExec=$new_exec\n");
	touch("/home/".$_SERVER["USER"]."/.config/dock/");
	$img = GtkImage::new_from_icon_name($new_icon, -1);
	$img->set_pixel_size(64);
	$button_i->set_image($img);
	});
$cancel->connect("clicked",function($button) {
	Gtk::main_quit();
});
$toolsbox->add($cancel);
$toolsbox->add($apply);
$iconbox->add($toolsbox);
$iconbox->set_name("win");
$win->show_all();
$scroll->hide();
// Connect "close" event with callback
$win->connect("destroy", "GtkWindowDestroy");

// Show window


// Start
Gtk::main();
