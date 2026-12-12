<?php
class lang extends Plugin {
	private $timer, $css_provider, $style_context, $panel_button, $supreme, $icon_vbox, $image, $draw_mode, $bbox, $watch_mode, $conf, $conf_updated, $perf_multiplier;
	private $css = "
	#panel_font {font-weight: bold; font-size: 1.1em; color: @bg_color; border: none; background: none; text-shadow: 2px 2px 2px black; font-family: arial;-gtk-icon-shadow: 1px 1px 3px @theme_fg_color;}
	#panel_font:hover {font-weight: bold; font-size: 1.1em; color: @bg_color; border: none; background-color: @selected_bg_color; text-shadow: 2px 2px 2px black; font-family: arial;}
	";
	public $location = "tray";
	public $width = 128;
	private $win_lang, $current_lang, $active_window, $win, $lang;
	private function set_lang($widget) {
		$x = $widget->get_name();
		$this->supreme->set_current_layout($x);
	}
	private function next_lang() {
		$lang = $this->supreme->get_current_layout(false);
		$z = $this->supreme->print_layouts(false);
		$number = count($z) - 1;
		$current = $z[$lang];
		$current++;
		if ($current > $number) {
			$current = 0;
		}
		$this->supreme->set_current_layout($current);
	}
	private function draw_menu() {
		$z = $this->supreme->print_layouts(false);
		$menu = new GtkMenu();
		foreach ($z as $key => $val) {
			// echo "$key -> $val \n";
			$menu->append($menu_item = GtkMenuItem::new_with_label("$key"));
			$menu_item->set_name($val);
			$menu_item->connect("activate", function ($widget) {
				$this->set_lang($widget);
			});
		}
		$menu->append(new GtkSeparatorMenuItem());
		$menu->append($menu_item = GtkMenuItem::new_with_label("Настроить языковые раскладки"));
		$menu_item->connect("activate", function ($widget) {
			exec("/usr/local/supreme/php/bin/php /usr/local/supreme/control/index.php lang > /dev/null &");
		});
		$menu->show_all();
		$menu->popup_at_pointer();
	}
	private function draw_lang($lang) {
		$x = $this->icon_vbox->get_children();
		if (is_array($x)) {
			foreach ($x as & $value) {
				$value->destroy();
			}
		}
		if ($this->draw_mode == "code") { // Как код языка
			$label = new GtkLabel("$lang");
			$label->set_name("panel_font");
			$this->icon_vbox->add($label);
			$this->icon_vbox->show_all();
			$this->bbox->show();
			return 1;
		}
		if ($this->draw_mode == "flag") { // Как флаг
			$this->image = new GtkImage();
			$this->image->set_from_file("/usr/local/supreme/panel/plugins/lang/flags/" . strtolower($lang) . ".png");
			$this->icon_vbox->add($this->image);
			$this->icon_vbox->show_all();
			$this->bbox->show();
			return 1;
		}
		if ($this->draw_mode == "") { // Не отображать
			$this->bbox->hide();
			return 1;
		}
	}
	private function refresh() {
		$old_conf_updated = $this->conf_updated;
		clearstatcache();
		$this->conf_updated = filemtime("/home/" . $_SERVER["USER"] . "/.config/supreme.conf");
		if ($old_conf_updated != $this->conf_updated) {
			$this->conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/supreme.conf");
			$this->draw_mode = $this->conf["layout_draw_mode"];
			$this->watch_mode = $this->conf["layout_watch"];
			if (!isset($this->draw_mode)) {
				$this->draw_mode = "code";
			}
			$lang = $this->supreme->get_current_layout(true);
			$this->draw_lang($lang);
		}
		$lang = $this->supreme->get_current_layout(true);
		$raw_lang = $this->supreme->get_current_layout(false);
		$z = $this->supreme->print_layouts(false);
		$number = count($z) - 1;
		$current = $z[$raw_lang];
		$xid = $this->supreme->GetActiveWindow("xid");
		if (($xid != $this->active_window) and ($this->watch_mode == "1")) { // Окно поменялось
			$this->active_window = $xid;
			$this->supreme->set_current_layout($this->win_lang[$xid]);
			$lang = $this->supreme->get_current_layout(true);
			$this->draw_lang($lang);
			return 1;
		}
		if ($lang != $this->current_lang) { // Только если раскладка поменялась - перерисовываем
			$this->draw_lang($lang);
			$this->current_lang = $lang;
			$this->win_lang[$xid] = $current;
		}
	}
	public function dock($box) {
		$this->css_provider = new GtkCssProvider();
		$this->css_provider->load_from_data($this->css);
		$this->style_context = new GtkStyleContext();
		$this->style_context->add_provider_for_screen($this->css_provider, 600);
		$this->conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/supreme.conf");
		$this->perf_multiplier = 150;
		if ($this->conf["performance_level"] == 1) {
			$this->perf_multiplier = 500;
		}
		if ($this->conf["performance_level"] == 0) {
			$this->perf_multiplier = 1000;
		}
		$this->draw_mode = $conf["layout_draw_mode"];
		$this->watch_mode = $conf["layout_watch"];
		if (!isset($this->draw_mode)) {
			$this->draw_mode = "code";
		}
		$this->supreme = new Supreme();
		$this->icon_vbox = new GtkBox(GtkOrientation::VERTICAL, 0);
		$this->icon_vbox->set_valign(3);
		$this->lang = new GtkButton();
		$this->lang->set_name("panel_font");
		$this->lang->set_relief(GtkReliefStyle::NONE);
		$this->lang->connect("button-release-event", function ($button, $event) {
			if ($event->button->button == 1) {
				$this->next_lang();
			}
			if ($event->button->button == 3) {
				$this->draw_menu();
			}
		});
		$this->lang->add($this->icon_vbox);
		$this->bbox = new GtkBox(GtkOrientation::HORIZONTAL);
		$this->bbox->set_spacing(5);
		$this->bbox->add($this->lang);
		$this->supreme->set_current_layout(0);
		Gtk::timeout_add($this->perf_multiplier * 2, function () {
			$this->refresh();
			return true;
		});
		$box->add($this->bbox);
	}
}
?>
