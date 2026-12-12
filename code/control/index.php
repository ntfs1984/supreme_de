#!/usr/local/supreme/php/bin/php
<?php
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

global $plugin_item, $rightbox, $selected, $conf, $window, $_tr;

$css = "
#bold_1 {font-weight: bold; font-size: 1.1em;}
#leftbox {background-color: white;}
#rightbox {padding: 10px; }
";

function GtkWindowDestroy($widget=NULL, $event=NULL)
{
	Gtk::main_quit();
}

include_once("/usr/local/supreme/core/core.php");
include_once("/usr/local/supreme/core/gtk.php");
$_tr = load_translation("/usr/local/supreme/core/translations/control_panel.php");
date_default_timezone_set("Europe/Kiev");
ini_set("display_errors", 1);
gc_enable();
$conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/supreme.conf");
$_SERVER['LANG'] = $conf['supreme_language'];
//$argv[1] = "keyboard";
Gtk::init();
$window = new GtkWindow(Gtk::WINDOW_TOPLEVEL);
$window->set_title(TRANSLATE("Control Panel"));
$window->set_default_size(800, 600);
$window->set_icon_name("applications-system");
$css_provider = new GtkCssProvider();
$css_provider->load_from_data($css);
$style_context = new GtkStyleContext();
$style_context->add_provider_for_screen($css_provider, 600);
$box = new GtkBox(GtkOrientation::HORIZONTAL, 0);
$leftbox = new GtkBox(GtkOrientation::VERTICAL, 0);
$rightbox = new GtkBox(GtkOrientation::VERTICAL, 0);
$leftbox->set_name("leftbox");
$rightbox->set_name("rightbox");
$leftbox->set_size_request(100,-1);
$rightbox->set_size_request(600,-1);
$box->set_homogeneous(false);
$leftbox->set_homogeneous(false);
$rightbox->set_homogeneous(false);
$leftbox->set_halign(4);
$rightbox->set_hexpand(false);

$box->add($leftbox);
$box->add($rightbox);

$listbox = new GtkListBox();

$scan = scandir("/usr/local/supreme/control/plugins/");
$a=0;
foreach ($scan as $file) {
	if (is_file("/usr/local/supreme/control/plugins/$file/plugin.php")) {
		$plugin_item[$file] = new Plugin();
		$plugin_item[$file]->add("/usr/local/supreme/control/plugins/$file/plugin.php");
		$plugin_item[$file]->child = new $file();
		$bbox = new GtkBox(GtkOrientation::HORIZONTAL, 3);
		$bbox->set_name($file);
		$plugin_name = $plugin_item[$file]->child->name;
		$name_label = new GtkLabel(TRANSLATE($plugin_name));
		$icon = GtkImage::new_from_icon_name($plugin_item[$file]->child->icon, 5);
		$bbox->add($icon);
		$bbox->add($name_label);
		$listbox->insert($bbox, $a);
		$z = $listbox->get_row_at_index($a);
		if (is_file("/usr/local/supreme/control/plugins/$file/.inactive")) {$bbox->set_sensitive(false);}
		// print_r($argv);
		if ((isset($argv[1])) and ($argv[1]==$file)) {$listbox->select_row($z);}
		$listbox->connect("row-selected", function ($listbox, $row) {
			global $plugin_item, $rightbox, $selected;
			$x = $row->get_children();
			$c = $x[0]->get_name();
			if ($c!=$selected) {
				$x = $rightbox->get_children();
				if (is_array($x)) {
					foreach ($x as &$value) {
						$value->destroy();
					}
				}	
				echo "Selected: $c \n";
				$plugin_item[$c]->child->show($rightbox);
				$selected = $c;
				return true;
			}
});
		
		
		$a++;
	}

}
$leftbox->add($listbox);
$window->add($box);
$window->show_all();
$window->connect("destroy", "GtkWindowDestroy");
cli_set_process_title("supreme_control_panel");
Gtk::main();
	



