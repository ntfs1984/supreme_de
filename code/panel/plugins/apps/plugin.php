<?php
/**
 * Каждый плагин должен иметь класс с именем директории плагина, который наследует класс Plugin
 * В этом классе должна быть функция dock - ее вызывает главная панель с параметром - объектом GtkBox, куда плагин будет отрисовывать панельный контент
 * Переменные для работы плагина:
 * $location - место, куда будет выводиться плагин. menu - слева в районе меню, quicklaunch - чуть правее, content - в общей полосе панели задач, servlets - чуть правее, tray - справа где систрей
 */
class apps extends Plugin {
	private $appbutton, $css_provider, $style_context, $panel_button, $conf, $win;
	private $css = "
#puskbutton {color: white; font-family: sans; border: none; text-shadow: 0 0 3px @theme_fg_color; font-size: 2em;}
#puskbutton_open {color: white; font-family: sans; border: none; text-shadow: 0 0 3px @theme_fg_color; font-size: 2em; background-color: red;}
#puskbutton:hover {opacity: 0.6;}
#panel_item {font-weight: bold; font-size: 1.1em; color: @bg_color; border: none; background: none; text-shadow: 2px 2px 2px black; font-family: arial;padding: 2px;}
#panel_item:hover {font-weight: bold; font-size: 1.1em; color: @bg_color; border: none; background-color: @selected_bg_color; text-shadow: 2px 2px 2px black; font-family: arial;}
";
	public $location = "menu";
	public $width = 128;
	private $pwd;
	private $box, $apps = [], $SORT_BY_DATE = false, $SHOW_ALL = false, $scroll_window, $search, $sortby, $showall, $icon_vbox, $image;
	private $styles_loaded = false;

	private function get_user_home(): string {
		$user = $_SERVER["USER"] ?? getenv("USER") ?: "";
		if ($user !== "" && is_dir("/home/" . $user)) {
			return "/home/" . $user;
		}
		return getenv("HOME") ?: "/root";
	}

	private function get_config_path(): string {
		return $this->get_user_home() . "/.config/supreme.conf";
	}

	private function parse_desktop_file(string $filePath): array | false {
		if (!is_file($filePath) || !is_readable($filePath)) {
			return false;
		}
		$lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
		if (!is_array($lines)) {
			return false;
		}

		$result = [];
		$currentSection = "";

		foreach ($lines as $line) {
			$line = trim($line);
			if ($line === "" || str_starts_with($line, "#") || str_starts_with($line, ";")) {
				continue;
			}
			if (preg_match('/^\[(.+?)\]$/', $line, $matches)) {
				$currentSection = trim($matches[1]);
				if (!isset($result[$currentSection])) {
					$result[$currentSection] = [];
				}
				continue;
			}
			$pos = strpos($line, "=");
			if ($pos !== false && $currentSection !== "") {
				$key = trim(substr($line, 0, $pos));
				$value = trim(substr($line, $pos + 1));
				if ($key !== "") {
					$result[$currentSection][$key] = $value;
				}
			}
		}

		return $result;
	}

	private function convert_category(?string $category): string {
		if ($category === null || $category === "") {
			return "System";
		}

		$map = [
			"WebBrowser"       => "Internet",
			"FileTransfer"     => "Internet",
			"InstantMessaging" => "Internet",
			"AudioVideo"       => "Multimedia",
			"Graphics"         => "Multimedia",
			"Settings"         => "System",
			"Security"         => "System",
			"Building"         => "System",
			"Qt"               => "System",
			"GNOME"            => "System",
			"Network"          => "System",
			"System"           => "System",
			"Utility"          => "Utility",
			"TerminalEmulator" => "Utility",
			"Development"      => "Development",
		];

		foreach (explode(";", $category) as $part) {
			$part = trim($part);
			if ($part !== "" && isset($map[$part])) {
				return $map[$part];
			}
		}

		return "System";
	}

	private function trunc_str(string $string, int $max_chars): string {
		$string = trim($string);
		if (mb_strlen($string) > $max_chars) {
			$string = mb_substr($string, 0, $max_chars);
			$pos = mb_strrpos($string, " ");
			if ($pos === false) {
				return $string;
			}
			return mb_substr($string, 0, $pos);
		}
		return $string;
	}

	private function clean_exec(string $exec): string {
		$exec = preg_replace('/\s+%[fFuUdDnNickvm]/', "", $exec);
		return trim((string)$exec);
	}

	private function load_applications(): array {
		$home = $this->get_user_home();
		$dirs = [
			"/usr/share/applications",
			$home . "/.local/share/applications",
		];

		$files = [];
		foreach ($dirs as $dir) {
			if (is_dir($dir)) {
				$found = glob($dir . "/*.desktop");
				if (is_array($found)) {
					$files = array_merge($files, $found);
				}
			}
		}
		$files = array_values(array_unique($files));

		$stateFile = $home . "/.config/.apps_installed";
		$old_apps = [];
		if (is_file($stateFile) && is_readable($stateFile)) {
			$rawOld = (string)file_get_contents($stateFile);
			if ($rawOld !== "") {
				$old_apps = explode(";", $rawOld);
			}
		}
		@file_put_contents($stateFile, implode(";", $files));

		$apps = [];
		foreach ($files as $file) {
			$ini = $this->parse_desktop_file($file);
			if (!is_array($ini) || !isset($ini["Desktop Entry"])) {
				continue;
			}
			$entry = $ini["Desktop Entry"];
			if (isset($entry["NoDisplay"]) && strtolower($entry["NoDisplay"]) === "true") {
				continue;
			}
			$name = trim((string)($entry["Name"] ?? ""));
			if ($name === "") {
				continue;
			}

			$icon = trim((string)($entry["Icon"] ?? "application-x-executable"));
			if ($icon === "viber.png") {
				$icon = "viber";
			}

			$categoriesRaw = trim((string)($entry["Categories"] ?? ""));
			$ctime = @filectime($file);

			$apps[$file] = [
				"name"           => TRANSLATE($name),
				"comment"        => TRANSLATE(trim((string)($entry["Comment"] ?? ""))),
				"exec"           => $this->clean_exec((string)($entry["Exec"] ?? "")),
				"icon"           => $icon,
				"category"       => $this->convert_category($categoriesRaw),
				"categories_raw" => $categoriesRaw,
				"ctime"          => is_int($ctime) ? $ctime : 0,
				"is_new"         => !in_array($file, $old_apps, true),
			];
		}

		return $apps;
	}

	private function get_sorted_applications(): array {
		$list = $this->apps;
		if ($this->SORT_BY_DATE) {
			uasort($list, function ($a, $b) {
				if ($a["ctime"] === $b["ctime"]) {
					return strcmp($a["name"], $b["name"]);
				}
				return $b["ctime"] <=> $a["ctime"];
			});
		} else {
			uasort($list, function ($a, $b) {
				return strnatcasecmp($a["name"], $b["name"]);
			});
		}
		return $list;
	}

	private function clear_box_children($container): void {
		if (!is_object($container)) {
			return;
		}
		$children = $container->get_children();
		if (is_array($children)) {
			foreach ($children as $child) {
				$child->destroy();
			}
		}
	}

	private function rebuild_apps_grid(?string $searchText = null): void {
		if (!is_object($this->box)) {
			return;
		}
		$this->clear_box_children($this->box);

		$sorted = $this->get_sorted_applications();
		$query = $searchText !== null ? mb_strtolower(trim($searchText)) : "";

		foreach ($sorted as $desktopPath => $app) {
			$display = true;

			if (!$this->SHOW_ALL && in_array($app["category"], ["Settings", "System"], true)) {
				$display = false;
			}

			if ($query !== "") {
				$haystackName = mb_strtolower($app["name"]);
				$haystackComment = mb_strtolower($app["comment"]);
				$display = (mb_strpos($haystackName, $query) !== false)
					|| (mb_strpos($haystackComment, $query) !== false);
			}

			if (!$display) {
				continue;
			}

			$icon_vbox = new GtkBox(GtkOrientation::VERTICAL, 0);
			$image = GtkImage::new_from_icon_name($app["icon"], 5);
			$image->set_pixel_size(48);
			$icon_vbox->add($image);

			$name_label = new GtkLabel($this->trunc_str($app["name"], 20));
			$name_label->set_name($app["is_new"] ? "bold" : "name");
			$icon_vbox->add($name_label);

			$button = new GtkButton();
			$button->add($icon_vbox);
			$button->set_has_tooltip(true);
			$button->set_tooltip_text($app["comment"]);
			$button->set_relief(GtkReliefStyle::NONE);
			$button->set_name($desktopPath);

			$button->connect("button-release-event", function ($btn, $event) {
				$this->click_process($btn, $event);
			});

			$this->box->add($button);
		}

		$this->box->show_all();
	}

	private function click_process($button, $event): void {
		$desktopPath = $button->get_name();
		$app = $this->apps[$desktopPath] ?? null;
		if (!is_array($app)) {
			$ini = $this->parse_desktop_file($desktopPath);
			if (!is_array($ini) || !isset($ini["Desktop Entry"])) {
				return;
			}
			$app = [
				"name"    => TRANSLATE(trim((string)($ini["Desktop Entry"]["Name"] ?? ""))),
				"icon"    => trim((string)($ini["Desktop Entry"]["Icon"] ?? "")),
				"exec"    => $this->clean_exec((string)($ini["Desktop Entry"]["Exec"] ?? "")),
			];
		}

		$exec = $app["exec"];
		$buttonNum = $event->button->button ?? 1;

		if ($buttonNum == 1) {
			$this->close_menu();
			if ($exec !== "") {
				execute($exec);
			}
			return;
		}

		if ($buttonNum == 3) {
			$dockDir = $this->get_user_home() . "/.config/dock";
			$dockFile = $dockDir . "/" . basename($desktopPath);

			$menu = new GtkMenu();
			if (!is_file($dockFile)) {
				$menu_item = GtkMenuItem::new_with_label(TRANSLATE("Add to dock items"));
				$menu_item->set_name($desktopPath);
				$menu_item->connect("activate", function ($widget) {
					$this->docking($widget);
				});
				$menu->append($menu_item);
				$menu->append(new GtkSeparatorMenuItem());
			}

			$sudo_item = GtkMenuItem::new_with_label(TRANSLATE("Run as administrator"));
			$sudo_item->set_name($desktopPath);
			$sudo_item->connect("activate", function ($widget) {
				$this->sudo($widget);
			});
			$menu->append($sudo_item);

			$menu->show_all();
			$menu->popup_at_pointer();
		}
	}

	private function docking($widget): void {
		$desktopPath = $widget->get_name();
		$app = $this->apps[$desktopPath] ?? null;
		if (!is_array($app)) {
			$ini = $this->parse_desktop_file($desktopPath);
			if (!is_array($ini) || !isset($ini["Desktop Entry"])) {
				return;
			}
			$app = [
				"name" => TRANSLATE(trim((string)($ini["Desktop Entry"]["Name"] ?? ""))),
				"icon" => trim((string)($ini["Desktop Entry"]["Icon"] ?? "")),
				"exec" => $this->clean_exec((string)($ini["Desktop Entry"]["Exec"] ?? "")),
			];
		}

		$dockDir = $this->get_user_home() . "/.config/dock";
		if (!is_dir($dockDir)) {
			@mkdir($dockDir, 0755, true);
		}

		$file = "[Item]\n";
		$file .= "Launcher=" . $desktopPath . "\n";
		$file .= "Icon=" . $app["icon"] . "\n";
		$file .= "Name=" . $app["name"] . "\n";
		$file .= "Exec=" . $app["exec"] . "\n";

		@file_put_contents($dockDir . "/" . basename($desktopPath), $file);
		$this->close_menu();
	}

	private function close_menu(): void {
		if (isset($this->win) && is_object($this->win)) {
			$this->win->destroy();
			unset($this->win);
		}
		if (is_object($this->appbutton)) {
			$this->appbutton->set_label("≡");
			$this->appbutton->set_tooltip_text(TRANSLATE("Applications and basic system actions"));
			$this->appbutton->set_name("puskbutton");
			$this->appbutton->show_all();
		}
	}

	private function sudo($widget): void {
		$desktopPath = $widget->get_name();
		$app = $this->apps[$desktopPath] ?? null;
		$execLine = is_array($app) ? $app["exec"] : "";
		if ($execLine === "") {
			$ini = $this->parse_desktop_file($desktopPath);
			$execLine = $this->clean_exec((string)($ini["Desktop Entry"]["Exec"] ?? ""));
		}

		$parts = preg_split('/\s+/', trim($execLine));
		$bin = strtolower(basename((string)($parts[0] ?? "")));
		$this->close_menu();

		if ($bin !== "") {
			$supreme = new Supreme();
			$cmd = "/usr/bin/pkexec env DISPLAY=\$DISPLAY XAUTHORITY=\$XAUTHORITY " . escapeshellarg($bin);
			$supreme->execute("sh -c " . escapeshellarg($cmd));
		}
	}

	private function toggle_sort_by($widget): void {
		$this->SORT_BY_DATE = (bool)$widget->get_active();
		write_parameter($this->get_config_path(), "apps_sort_by_date", $this->SORT_BY_DATE ? "1" : "0");
		$query = is_object($this->search) ? $this->search->get_text() : null;
		$this->rebuild_apps_grid($query);
	}

	private function toggle_show_all($widget): void {
		$this->SHOW_ALL = (bool)$widget->get_active();
		write_parameter($this->get_config_path(), "apps_show_all", $this->SHOW_ALL ? "1" : "0");
		$query = is_object($this->search) ? $this->search->get_text() : null;
		$this->rebuild_apps_grid($query);
	}

	private function trigger_session_power(string $action): void {
		$dbus = new Ldbus(DBUS_BUS_SESSION);
		$dbus->message_new_method_call("org.supreme.Session", "/org/supreme/Session", "org.supreme.Session", "Power");
		$dbus->message_append_args(DBUS_TYPE_STRING, $action);
		$dbus->connection_send();
	}

	private function append_system_actions_to_menu(GtkMenu $menu): void {
		$actions = [
			[
				"label"  => TRANSLATE("Control panel"),
				"icon"   => "system-settings",
				"action" => function () {
					execute("/usr/local/supreme/control/index.php");
				},
			],
			[
				"label"  => TRANSLATE("Search"),
				"icon"   => "preferences-system-search",
				"action" => function () {
					execute("/usr/local/supreme/utils/finder.php");
				},
			],
			[
				"label"  => TRANSLATE("Logout"),
				"icon"   => "system-log-out",
				"action" => function () {
					$this->trigger_session_power("logout");
				},
			],
			[
				"label"  => TRANSLATE("Reboot"),
				"icon"   => "system-reboot",
				"action" => function () {
					execute("sudo shutdown -r now > /dev/null &");
				},
			],
			[
				"label"  => TRANSLATE("Shutdown"),
				"icon"   => "system-shutdown",
				"action" => function () {
					execute("sudo shutdown -h now > /dev/null &");
				},
			],
		];

		$menu->append(new GtkSeparatorMenuItem());
		foreach ($actions as $item) {
			$box = new GtkBox(GtkOrientation::HORIZONTAL, 5);
			$image = GtkImage::new_from_icon_name($item["icon"], 5);
			$label = new GtkLabel($item["label"]);
			$box->add($image);
			$box->add($label);

			$menu_item = new GtkMenuItem();
			$menu_item->add($box);
			$cb = $item["action"];
			$menu_item->connect("activate", function () use ($cb) {
				$cb();
			});
			$menu->append($menu_item);
		}
	}

	private function activate_full(): void {
		global $current_screen_height;

		$css = "
#name {font-size: 1em;}
#bold {font-size: 1em;font-weight: bold; text-decoration: underline;}
#comment {font-size: 0.8em;opacity: 0.7;color: gray;}
#box {padding: 30px;}
#menubox {padding: 10px; border-bottom: 1px solid rgba(100,100,100,0.1); opacity: 0.5;}
#menubox:hover {background-color: red;}
#cplbox {padding: 10px; border-top: 1px solid rgba(100,100,100,0.1); opacity: 0.7;}
#excl_box {opacity: 0.2;}
#win {opacity: 0.1;margin: 0;padding: 0;background: @fg_color; box-shadow: inset 0 0 300px @bg_color; border-radius: 0;}
#test {}
#test:hover {font-weight: bold;}
";

		$this->conf = read_config_to_array($this->get_config_path());
		$this->pwd = $_SERVER["PWD"] ?? getcwd();
		$this->apps = $this->load_applications();

		$this->win = new GtkWindow();
		$this->win->set_type_hint(3);
		$this->win->set_default_size(710, 600);

		if (($this->conf["panel_position"] ?? "") === "top") {
			$this->win->move(5, 30);
		} else {
			$screenH = (int)($current_screen_height ?? 768);
			$this->win->move(5, max(0, $screenH - 630));
		}

		$this->win->activate();
		$this->win->set_events(16384);

		$css_provider = new GtkCssProvider();
		$css_provider->load_from_data($css);
		$style_context = new GtkStyleContext();
		$style_context->add_provider_for_screen($css_provider, 600);

		$menubox = new GtkBox(GtkOrientation::HORIZONTAL);
		$menubox->set_name("menubox");
		$menubox->set_spacing(10);

		$this->search = new GtkEntry();
		$this->search->set_placeholder_text("🔍 " . TRANSLATE("Search"));
		$this->search->set_name("symbola");

		$this->SHOW_ALL = (($this->conf["apps_show_all"] ?? "0") === "1");
		$this->showall = GtkCheckButton::new_with_label(TRANSLATE("All applications"));
		$this->showall->set_active($this->SHOW_ALL);
		$this->showall->connect("toggled", function ($showall) {
			$this->toggle_show_all($showall);
		});

		$this->SORT_BY_DATE = (($this->conf["apps_sort_by_date"] ?? "0") === "1");
		$this->sortby = GtkCheckButton::new_with_label(TRANSLATE("New first"));
		$this->sortby->set_has_tooltip(true);
		$this->sortby->set_tooltip_text(TRANSLATE("If turned off - applications will sort in alphabet order"));
		$this->sortby->set_active($this->SORT_BY_DATE);
		$this->sortby->connect("toggled", function ($sortby) {
			$this->toggle_sort_by($sortby);
		});

		$this->search->connect("changed", function ($search) {
			$text = $search->get_text();
			$isSearchActive = ($text !== "");
			$this->showall->set_sensitive(!$isSearchActive);
			$this->sortby->set_sensitive(!$isSearchActive);
			$this->rebuild_apps_grid($text);
		});

		$menubox->add($this->search);
		$menubox->add($this->showall);
		$menubox->add($this->sortby);

		$this->scroll_window = new GtkScrolledWindow();
		$this->scroll_window->set_policy(2, GtkPolicyType::AUTOMATIC);
		$this->scroll_window->set_max_content_height(500);
		$this->scroll_window->set_size_request(800, 500);
		$this->scroll_window->set_hexpand(false);
		$this->scroll_window->set_valign(GtkAlign::START);

		$this->box = new GtkFlowBox();
		$this->box->set_name("box");
		$this->box->set_max_children_per_line(4);
		$this->box->set_min_children_per_line(4);
		$this->box->set_row_spacing(5);
		$this->box->set_column_spacing(5);
		$this->box->set_selection_mode(GtkSelectionMode::NONE);
		$this->box->set_homogeneous(false);
		$this->box->set_valign(GtkAlign::START);

		$this->rebuild_apps_grid();
		$this->scroll_window->add($this->box);

		$cplbox = new GtkBox(GtkOrientation::HORIZONTAL);
		$cplbox->set_name("cplbox");
		$cplbox->set_spacing(20);

		$fullButtons = [
			[
				"label"  => " " . TRANSLATE("Control panel"),
				"icon"   => "system-settings",
				"action" => function () {
					$this->close_menu();
					execute("/usr/local/supreme/control/index.php > /dev/null &");
				},
			],
			[
				"label"  => TRANSLATE("Logout"),
				"icon"   => "system-log-out",
				"action" => function () {
					$this->trigger_session_power("logout");
					$this->close_menu();
				},
			],
			[
				"label"  => TRANSLATE("Shutdown"),
				"icon"   => "system-shutdown",
				"action" => function () {
					execute("sudo shutdown -h now > /dev/null &");
					$this->close_menu();
				},
			],
			[
				"label"  => TRANSLATE("Reboot"),
				"icon"   => "system-reboot",
				"action" => function () {
					execute("sudo shutdown -r now > /dev/null &");
					$this->close_menu();
				},
			],
		];

		foreach ($fullButtons as $btnData) {
			$icon_vbox = new GtkBox(GtkOrientation::HORIZONTAL, 0);
			$image = GtkImage::new_from_icon_name($btnData["icon"], 5);
			$image->set_pixel_size(24);
			$name_label = new GtkLabel($btnData["label"]);
			$icon_vbox->add($image);
			$icon_vbox->add($name_label);

			$button1 = new GtkButton();
			$button1->add($icon_vbox);
			$cb = $btnData["action"];
			$button1->connect("clicked", function () use ($cb) {
				$cb();
				return false;
			});
			$cplbox->add($button1);
		}

		$overallbox = new GtkBox(GtkOrientation::VERTICAL);
		$overallbox->add($menubox);
		$overallbox->add($this->scroll_window);
		$overallbox->add($cplbox);

		$this->win->add($overallbox);
		$this->win->show_all();
		$this->win->activate_focus();
		$this->win->present();
	}

	private function activate_simple(): void {
		$this->apps = $this->load_applications();
		$categories = new GtkMenu();

		$categoryMeta = [
			"System"      => [TRANSLATE("System"),               "applications-system"],
			"Settings"    => [TRANSLATE("System"),               "applications-system"],
			"Utility"     => [TRANSLATE("Utilities"),            "applications-utilities"],
			"Development" => [TRANSLATE("Development"),          "applications-development"],
			"Internet"    => [TRANSLATE("Network and Internet"), "applications-webapps"],
			"Multimedia"  => [TRANSLATE("Multimedia"),           "applications-multimedia"],
		];

		$menu_item = [];
		$sub_category = [];
		$is_set = [];

		foreach ($this->apps as $desktopPath => $app) {
			$rawParts = array_filter(array_map("trim", explode(";", $app["categories_raw"])));
			if (empty($rawParts)) {
				$rawParts = [$app["category"]];
			}

			foreach ($rawParts as $rawCat) {
				$mappedCat = $this->convert_category($rawCat);
				$catTitle = $categoryMeta[$mappedCat][0] ?? TRANSLATE($mappedCat);
				$catIcon = $categoryMeta[$mappedCat][1] ?? "applications-system";

				if (isset($is_set[$desktopPath][$catTitle])) {
					continue;
				}
				$is_set[$desktopPath][$catTitle] = true;

				if (!isset($menu_item[$catTitle])) {
					$cat_box = new GtkBox(GtkOrientation::HORIZONTAL, 5);
					$cat_image = GtkImage::new_from_icon_name($catIcon, 5);
					$cat_label = new GtkLabel($catTitle);
					$cat_box->add($cat_image);
					$cat_box->add($cat_label);

					$parentItem = new GtkMenuItem();
					$parentItem->add($cat_box);
					$categories->append($parentItem);

					$subMenu = new GtkMenu();
					$parentItem->set_submenu($subMenu);

					$menu_item[$catTitle] = $parentItem;
					$sub_category[$catTitle] = $subMenu;
				}

				$box = new GtkBox(GtkOrientation::HORIZONTAL, 5);
				$image = GtkImage::new_from_icon_name($app["icon"], 3);
				$image->set_size_request(24, 24);
				$image->set_pixel_size(24);
				$label = new GtkLabel($app["name"]);
				$box->add($image);
				$box->add($label);
				$box->set_has_tooltip(true);
				$box->set_tooltip_text($app["comment"]);

				$sub_item = new GtkMenuItem();
				$sub_item->add($box);
				$execCmd = $app["exec"];
				$sub_item->connect("activate", function () use ($execCmd) {
					if ($execCmd !== "") {
						execute($execCmd);
					}
				});
				$sub_category[$catTitle]->append($sub_item);
			}
		}

		$this->append_system_actions_to_menu($categories);
		$categories->show_all();
		$categories->popup_at_pointer();
	}

	private function should_use_full_menu(): bool {
		$model = $this->conf["app_menu_model"] ?? "";
		$perf = (string)($this->conf["performance_level"] ?? "0");
		return ($model === "full") && ($perf !== "0");
	}

	public function dock($box): void {
		$this->conf = read_config_to_array($this->get_config_path());

		if (!$this->styles_loaded) {
			$this->css_provider = new GtkCssProvider();
			$this->css_provider->load_from_data($this->css);
			$this->style_context = new GtkStyleContext();
			$this->style_context->add_provider_for_screen($this->css_provider, 600);
			$this->styles_loaded = true;
		}

		$this->appbutton = new GtkButton();
		$this->icon_vbox = new GtkBox(GtkOrientation::VERTICAL, 0);
		$this->image = GtkImage::new_from_icon_name("codeblocks", 5);
		$this->icon_vbox->add($this->image);
		$this->appbutton->add($this->icon_vbox);
		$this->appbutton->set_name("puskbutton");
		$this->appbutton->set_has_tooltip(true);
		$this->appbutton->set_tooltip_text(TRANSLATE("Applications and basic system actions"));
		$this->appbutton->set_relief(GtkReliefStyle::NONE);

		$this->appbutton->connect("button-release-event", function () {
			$this->conf = read_config_to_array($this->get_config_path());
			if ($this->should_use_full_menu()) {
				if (isset($this->win) && is_object($this->win)) {
					$this->clear_box_children($this->win);
					$this->close_menu();
				} else {
					$this->appbutton->set_label("✗");
					$this->appbutton->set_tooltip_text(TRANSLATE("Close menu"));
					$this->appbutton->set_name("puskbutton_open");
					$this->activate_full();
				}
			} else {
				$this->activate_simple();
			}
		});

		$box->add($this->appbutton);
	}
}
?>
