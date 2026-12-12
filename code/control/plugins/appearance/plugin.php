<?php
class appearance extends Plugin {
	public $name = "Appearance";
	public $icon = "preferences-desktop-theme-global";
	private $css = "
#bold_1 {font-weight: bold; font-size: 1.1em;}
#op50 {opacity: 0.2;font-size: 1.5em;text-shadow: 0 0 3px @theme_fg_color;}
#comment {opacity: 0.8;font-size: 0.8em;}
";
	private $themes, $icons, $fonts, $settings, $panel, $desktop, $icon_files, $icon_dirs, $icon_image, $icons_names, $notebook;
	// ------- Блок системных функций - все вспомогательные функции добавлять в этот блок
	private function check_image($path, $image) {
		if (!is_dir($path)) {
			return false;
		}
//		echo "Scanning at $path \n";
		$fileContent = file_get_contents("$path/index.theme");
		$lines = explode(PHP_EOL, $fileContent);
		foreach ($lines as $line) {
			$trimmedLine = trim($line);
			if (strpos($trimmedLine, "Directories" . '=') === 0) {
				$dirs_raw = explode(",", $trimmedLine);
				break;
			}
		}
		$n = 0;
		foreach ($dirs_raw as $dir) {
			//echo "Scanning at $path/$dir";
			if (is_file("$path/$dir/$image.png")) {
				return "$path/$dir/$image.png";
			}
			if (is_file("$path/$dir/$image.svg")) {
				return "$path/$dir/$image.svg";
			}
		}
		echo "UNF, no $image found in $path \n";
		return false;
	}
	private function parse_color($raw, $gd) {
		// Converts CSS # or rgb to php-gd color
		$raw = str_replace("white", "#FFFFFF", $raw);
		$raw = str_replace("black", "#000000", $raw);
		$raw = str_replace("red", "#FF0000", $raw);
		$raw = str_replace("green", "#00FF00", $raw);
		$raw = str_replace("blue", "#0000FF", $raw);
		if (substr_count($raw, "#") > 0) {
			// Если это HTML color
			$x = explode(";", explode("#", $raw) [1]) [0];
			$hex = ltrim($x, "#");
			$r = hexdec(substr($hex, 0, 2));
			$g = hexdec(substr($hex, 2, 2));
			$b = hexdec(substr($hex, 4, 2));
			return imagecolorallocate($gd, $r, $g, $b);
		}
		if (substr_count($raw, "rgb") > 0) {
			// Если это RGB color
			$x = explode("(", $raw) [1];
			$r = explode(",", $x) [0];
			$g = explode(",", $x) [1];
			$b = explode(",", $x) [2];
			return imagecolorallocate($gd, $r, $g, $b);
		}
	}
	// ------- Блок callback-функций - сюда добавлять все функции обработчиков кнопок
	private function apply_icon($icon_name) {
		//    write_g_conf("Settings", "gtk-icon-theme-name", "$icon_name");
		//    write_lx_conf("GTK", "sNet/IconThemeName", "$icon_name");
		write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf", "icon_theme", "$icon_name");
	}
	private function apply_theme($theme_name) {
		// Applying choosed theme
		global $current_gtk_theme;
		global $db; // dark mode button
		global $lb;
		global $b3;
		global $dark_warn;
		$current_gtk_theme = $theme_name;
		if (is_file("/usr/share/themes/$current_gtk_theme/gtk-3.0/gtk-dark.css") or $current_gtk_theme == "Adwaita") {
			// Trick because adwaita can be dark, but don't have gtk-dark.css
			$db->set_sensitive(true);
			$b3->set_sensitive(true);
			if (isset($dark_warn)) {
				$dark_warn->set_visible(false);
			}
		}
		else {
			$db->set_sensitive(false);
			$b3->set_sensitive(false);
			$this->change_color_mode("default");
			$lb->set_active(true);
			if (isset($dark_warn)) {
				$dark_warn->set_visible(true);
			}
		}
		write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf", "gtk_theme", "$theme_name");
	}
	private function change_wb_layout($layout) {
		global $current_wb_layout;
		if ($current_wb_layout != $layout) {
			// Костыль, из-за того что ебанный ГТК, дергает функцию при каждом toggled, как установке так и снятии
			$current_wb_layout = $layout;
			if ($layout == "menu:minimize,maximize,close") {
				write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf", "button_layout", "menu:minimize,maximize,close");
				//      write_g_conf("Settings", "gtk-decoration-layout", "$layout");
				//      exec("dconf write /org/gnome/desktop/wm/preferences/button-layout \"'menu:minimize,maximize,close'\"");
				
			}
			if ($layout == "close,minimize,maximize:menu") {
				write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf", "button_layout", "close,minimize,maximize:menu");
				//         write_g_conf("Settings", "gtk-decoration-layout", "$layout");
				//        exec("dconf write /org/gnome/desktop/wm/preferences/button-layout \"'close,minimize,maximize:menu'\"" );
				
			}
		}
	}
	private function change_color_mode($mode) {
		global $current_color_mode, $window;
		if ($current_color_mode != $mode) {
			// Костыль, из-за того что ебанный ГТК, дергает функцию при каждом toggled, как установке так и снятии
			$current_color_mode = $mode;
			if ($mode == "default") {
				write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf", "dark_mode", "0");
			}
			if ($mode == "dark") {
				write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf", "dark_mode", "1");
			}
			if ($mode == "adaptive") {
				write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf", "dark_mode", "2");
			}
		}
		// $window->show_all();
		
	}
	private function apply_gtk_font($font) {
		echo "Applying gtk font: $font \n";
		//    write_g_conf("Settings", "gtk-font-name", "$font");
		//    write_lx_conf("GTK", "sGtk/FontName", "$font");
		write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf", "main_font", "$font");
	}
	private function apply_wm_font($font) {
		echo "Applying new wm font: $font \n";
		// exec("dconf write /org/gnome/desktop/wm/preferences/titlebar-font \"'$font'\"");
		write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf", "wm_font", "$font");
	}
	private function change_hinting($hinting) {
		echo "Applying new hinting: $hinting \n";
		// exec("dconf write /org/gnome/desktop/wm/preferences/titlebar-font \"'$font'\"");
		write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf", "font_hinting", "$hinting");
	}
	public function show($contentbox) {
		global $db; // dark mode button
		global $lb; // light mode button
		global $b3; // light mode button
		$contentbox->set_hexpand(true);
		$this->themes = new GtkBox(GtkOrientation::VERTICAL, 5);
		$this->themes->set_hexpand(true);
		$this->themes->set_homogeneous(false);
		$this->icons = new GtkBox(GtkOrientation::VERTICAL, 5);
		$this->icons->set_hexpand(true);
		$this->icons->set_homogeneous(false);
		$this->fonts = new GtkBox(GtkOrientation::VERTICAL, 10);
		$this->settings = new GtkBox(GtkOrientation::VERTICAL, 5);
		$this->dock = new GtkBox(GtkOrientation::VERTICAL, 5);
		$this->desktop = new GtkBox(GtkOrientation::VERTICAL, 5);
		$this->desktop->set_hexpand(true);
		$this->desktop->set_homogeneous(false);
		$css_provider = new GtkCssProvider();
		$css_provider->load_from_data($this->css);
		$style_context = new GtkStyleContext();
		$style_context->add_provider_for_screen($css_provider, 600);
		$this->notebook = new GtkNotebook();
		$this->notebook->set_hexpand(true);
		// add page 1
		$this->notebook->append_page($this->themes, new GtkLabel(TRANSLATE("Widget theme")));
		$this->notebook->append_page($this->icons, new GtkLabel(TRANSLATE("Icon theme")));
		$this->notebook->append_page($this->fonts, new GtkLabel(TRANSLATE("Fonts")));
		$this->notebook->append_page($this->settings, new GtkLabel(TRANSLATE("Theme settings")));
		$this->notebook->append_page($this->dock, new GtkLabel(TRANSLATE("Panel and dockbar")));
		$this->notebook->append_page($this->desktop, new GtkLabel(TRANSLATE("Desktop")));
		$contentbox->add($this->notebook);
		$this->notebook->show_all();
		$this->notebook->set_current_page(0);
		$this->notebook->connect("switch-page", function ($from, $nt, $to) {
			$to = $this->notebook->get_current_page();
		});
		$label = new GtkLabel("\n".TRANSLATE("Choose widgets theme")."\n");
		$label->set_name("bold_1");
		$this->themes->add($label);
		$themes_scroll_window = new GtkScrolledWindow();
		$themes_scroll_window->set_policy(GtkPolicyType::AUTOMATIC, GtkPolicyType::AUTOMATIC);
		$themes_scroll_window->set_max_content_height(400);
		$themes_scroll_window->set_vexpand(true);
		$themes_scroll_window->set_max_content_width(-1);
		$themes_scroll_window->set_size_request(-1, 400);
		$themes_listbox = new GtkListBox();
		$themes_listbox->set_name("listbox");
		$conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/supreme.conf");
		// ========================================== Блок вкладки ТЕМЫ =======================================================
		$scan = scandir("/usr/share/themes");
		// $current_gtk_theme = read_g_conf("Settings", "gtk-theme-name");
		$current_gtk_theme = $conf["gtk_theme"];
		$a = 0;
		foreach ($scan as $file) {
			if (is_dir("/usr/share/themes/$file") and is_file("/usr/share/themes/$file/gtk-3.0/gtk.css")) {
				$img = imagecreatetruecolor(32, 32);
				$bg_color = imagecolorallocate($img, 128, 128, 128);
				$fg_color = imagecolorallocate($img, 64, 64, 64);
				$wm_border = imagecolorallocate($img, 64, 64, 64);
				$wm_bg = imagecolorallocate($img, 64, 64, 64);
				$sel_bg = imagecolorallocate($img, 64, 64, 128);
				$sel_fg = imagecolorallocate($img, 200, 200, 200);
				if ($f = fopen("/usr/share/themes/$file/gtk-3.0/gtk.css", "r")) {
					while (!feof($f)) {
						$line = fgets($f);
						if (substr_count($line, "@") < 2) {
							// Только если в строке меньше двух собачек, т.е. цвет не ссылочный - начинаем обработку
							if (substr_count($line, " theme_bg_color ") > 0) {
								$x = explode("theme_bg_color", $line);
								$bg_color = $this->parse_color($x[1], $img);
							}
							if (substr_count($line, " theme_fg_color ") > 0) {
								$x = explode("theme_fg_color", $line);
								$fg_color = $this->parse_color($x[1], $img);
							}
							if (substr_count($line, " bg_color ") > 0) {
								$x = explode(" ", $line);
								$bg_color = $this->parse_color($x[2], $img);
							}
							if (substr_count($line, " fg_color ") > 0) {
								$x = explode(" ", $line);
								$fg_color = $this->parse_color($x[2], $img);
							}
							if (substr_count($line, " wm_border ") > 0) {
								$x = explode(" ", $line);
								$wm_border = $this->parse_color($x[2], $img);
							}
							if (substr_count($line, " wm_bg ") > 0) {
								$x = explode(" ", $line);
								$wm_bg = $this->parse_color($x[2], $img);
							}
							if (substr_count($line, " selected_bg_color ") > 0) {
								$x = explode(" ", $line);
								$sel_bg = $this->parse_color($x[2], $img);
							}
							if (substr_count($line, " selected_fg_color ") > 0) {
								$x = explode(" ", $line);
								$sel_fg = $this->parse_color($x[2], $img);
							}
						}
					}
					fclose($f);
				}
				$box = new GtkBox(GtkOrientation::HORIZONTAL);
				$box->set_name("listboxel");
				$box->set_spacing(10);
				// Создаем превьюху для темы
				imagefill($img, 0, 0, $bg_color);
				imagerectangle($img, 0, 0, 31, 31, $wm_border);
				imagefilledrectangle($img, 3, 10, 11, 24, $sel_bg);
				imagestring($img, 4, 4, 10, "A", $sel_fg);
				imagestring($img, 4, 4, 10, " BC", $fg_color);
				imagefilledrectangle($img, 1, 1, 30, 5, $wm_bg);
				//imageline($img, 1, 1, 31, 1, $wm_bg);
				//imageline($img, 1, 2, 31, 2, $wm_bg);
				$pixbuf = gd_to_pixbuf($img);
				//imagepng($img, "/dev/shm/tmp.png");
				//$pixbuf = GdkPixbuf::new_from_file("/dev/shm/tmp.png");
				$img = new GtkImage();
				$img->set_from_pixbuf($pixbuf);
				$img->set_pixel_size(0);
				$box->add($img);
				$label = new GtkLabel("$file");
				$box->add($label);
				if (is_file("/usr/share/themes/$file/gtk-3.0/gtk-dark.css") or $file == "Adwaita") {
					$label = new GtkLabel("◐");
					$label->set_name("op50");
					$label->set_has_tooltip(true);
					$label->set_tooltip_text(TRANSLATE("Theme has light and dark variants"));
					$box->add($label);
				}
				$themes_listbox->insert($box, $a);
				$f = $themes_listbox->get_row_at_index($a);
				if ($file == $current_gtk_theme) {
					$themes_listbox->select_row($f);
				}
				$a++;
			}
		}
		$themes_listbox->connect("row-activated", function ($themes_listbox, $row) {
			$x = $row->get_children();
			$z = $x[0]->get_children();
			$c = $z[1]->get_text();
			$this->apply_theme($c);
		});
		$themes_scroll_window->add($themes_listbox);
		$this->themes->add($themes_scroll_window);
		$label = new GtkLabel("\n".TRANSLATE("Choose icons theme")."\n");
		$label->set_name("bold_1");
		$this->icons->add($label);
		// ===========================Иконки====================================
		$icons_scroll_window = new GtkScrolledWindow();
		$icons_scroll_window->set_policy(GtkPolicyType::AUTOMATIC, GtkPolicyType::AUTOMATIC);
		$icons_scroll_window->set_max_content_height(400);
		$icons_scroll_window->set_vexpand(true);
		$icons_scroll_window->set_size_request(-1, 400);
		//$icons_scroll_window->set_vexpand(true);
		$icons_listbox = new GtkListBox();
		$icons_listbox->set_name("listbox");
		$scan = scandir("/usr/share/icons");
		// $current_icon_theme = read_g_conf("Settings", "gtk-icon-theme-name");
		$current_icon_theme = $conf["icon_theme"];
		$a = 0;
		foreach ($scan as $file) {
			if (is_dir("/usr/share/icons/$file") and is_file("/usr/share/icons/$file/index.theme")) {
				$box = new GtkBox(GtkOrientation::HORIZONTAL, 10);
				$box->set_spacing(10);
				$box->set_size_request(-1, 42);
				$box->set_hexpand(true);
				//$box->set_homogeneous(true);
				$img = 0;
				$squarebox = new GtkBox(GtkOrientation::VERTICAL, 1);
				
				$horiz_box = new GtkBox(GtkOrientation::HORIZONTAL, 1);
				if ($this->check_image("/usr/share/icons/$file", "folder")) {
					$f = $this->check_image("/usr/share/icons/$file", "folder");
					$pixbuf = GdkPixbuf::new_from_file_at_scale("$f", 16, 16, true);
					$image = GtkImage::new_from_pixbuf($pixbuf);
					$horiz_box->add($image);
					$img++;
				}
				if ($this->check_image("/usr/share/icons/$file", "printer")) {
					$f = $this->check_image("/usr/share/icons/$file", "printer");
					$pixbuf = GdkPixbuf::new_from_file_at_scale("$f", 16, 16, true);
					$image = GtkImage::new_from_pixbuf($pixbuf);
					$horiz_box->add($image);
					$img++;
				}
				$squarebox->add($horiz_box);
				
				$horiz_box = new GtkBox(GtkOrientation::HORIZONTAL, 1);
				if ($this->check_image("/usr/share/icons/$file", "chromium-browser")) {
					$f = $this->check_image("/usr/share/icons/$file", "chromium-browser");
					$pixbuf = GdkPixbuf::new_from_file_at_scale("$f", 16, 16, true);
					$image = GtkImage::new_from_pixbuf($pixbuf);
					$horiz_box->add($image);
					$img++;
				}
				elseif ($this->check_image("/usr/share/icons/$file", "firefox")) {
					$f = $this->check_image("/usr/share/icons/$file", "firefox");
					$pixbuf = GdkPixbuf::new_from_file_at_scale("$f", 16, 16, true);
					$image = GtkImage::new_from_pixbuf($pixbuf);
					$horiz_box->add($image);
					$img++;
				}
				if ($this->check_image("/usr/share/icons/$file", "telegram")) {
					$f = $this->check_image("/usr/share/icons/$file", "telegram");
					$pixbuf = GdkPixbuf::new_from_file_at_scale("$f", 16, 16, true);
					$image = GtkImage::new_from_pixbuf($pixbuf);
					$horiz_box->add($image);
					$img++;
				}
				elseif ($this->check_image("/usr/share/icons/$file", "preferences-system")) {
					$f = $this->check_image("/usr/share/icons/$file", "preferences-system");
					$pixbuf = GdkPixbuf::new_from_file_at_scale("$f", 16, 16, true);
					$image = GtkImage::new_from_pixbuf($pixbuf);
					$horiz_box->add($image);
					$img++;
				}
				$squarebox->add($horiz_box);
				if ($img>1) {
					$box_for_text = new GtkBox(GtkOrientation::HORIZONTAL, 1);
					$label = new GtkLabel("$file");
					//$box_for_text->set_halign(3);
					$box_for_text->add($label);
					$box->add($squarebox);
					$box->add($box_for_text);
					$box->show_all();
					$icons_listbox->insert($box, $a);
					$f = $icons_listbox->get_row_at_index($a);
					if ($file == $current_icon_theme) {
						$icons_listbox->select_row($f);
					}
				}
				$a++;
			}
		}
		$icons_listbox->connect("row-activated", function ($icons_listbox, $row) {
			$x = $row->get_children();
			$z = $x[0]->get_children();
			$y = $z[1]->get_children();
			$c = $y[0]->get_text();
			$this->apply_icon($c);
		});
		$icons_scroll_window->add($icons_listbox);
		$this->icons->add($icons_scroll_window);
		// ================ Шрифты
		$label = new GtkLabel("\n".TRANSLATE("System fonts")."\n");
		$label->set_name("bold_1");
		$this->fonts->add($label);
		$current_gtk_font = $conf["main_font"];
		$current_wm_font = $conf["wm_font"];
		$fontbox1 = new GtkBox(GtkOrientation::HORIZONTAL, 6);
		$label = new GtkLabel(TRANSLATE("Main font"));
		$fontbox1->add($label);
		$gtkfont_chooser = new GtkFontButton();
		$gtkfont_chooser->set_title(TRANSLATE("Choose main font"));
		$fontbox1->add($gtkfont_chooser, 2, 2, 1, 1);
		$gtkfont_chooser->set_font("$current_gtk_font");
		$gtkfont_chooser->connect("font-set", function ($gtkfont_chooser) {
			$this->apply_gtk_font($gtkfont_chooser->get_font());
		});
		$this->fonts->add($fontbox1);
		$fontbox2 = new GtkBox(GtkOrientation::HORIZONTAL, 6);
		$label = new GtkLabel(TRANSLATE("Window label"));
		$fontbox2->add($label);
		$wmfont_chooser = new GtkFontButton("123");
		$wmfont_chooser->set_title(TRANSLATE("Choose font of window label"));
		$fontbox2->add($wmfont_chooser);
		$wmfont_chooser->set_font("$current_wm_font");
		$wmfont_chooser->connect("font-set", function ($wmfont_chooser) {
			$this->apply_wm_font($wmfont_chooser->get_font());
		});
		$this->fonts->add($fontbox2);
		$label = new GtkLabel("\n".TRANSLATE("Additional settings")."\n");
		$label->set_name("bold_1");
		$this->fonts->add($label);
		// $fonts_grid->attach($label, 2, 6, 1, 1);
		$rgbfontbutton = GtkCheckButton::new_with_label(TRANSLATE("Enable font hinting"));
		$rgbfontbutton->connect("toggled", function ($rgbfontbutton) {
			$this->change_hinting($rgbfontbutton->get_active());
		});
		$this->fonts->add($rgbfontbutton);
		if ($conf["font_hinting"] == "1") {
			$rgbfontbutton->set_active(true);
		}
		if ($conf["performance_level"] < 1) {
			$label = new GtkLabel(TRANSLATE("This option is inactive, because performance balance is set for speed"));
			$rgbfontbutton->set_active(false);
			$rgbfontbutton->set_sensitive(false);
			$label->set_xalign(0);
			$label->set_name("comment");
			$this->fonts->add($label);
			$label = new GtkLabel(TRANSLATE("Want to change this balance?")." <a href='#'><b>".TRANSLATE("Press here")."</b></a>\n\n");
			$label->set_use_markup(true);
			$label->set_name("comment");
			$label->set_xalign(0);
			$label->connect("button-press-event", function ($widget) { // при нажатии ссылки закрываем нахуй это окно, запускаем в фоне такое же, и выходим с панели управления
				global $window;
				$window->destroy();
				exec("/usr/local/supreme/control/index.php performance > /dev/null &");
				exit();
			});
			$this->fonts->add($label);
		}
		$label = new GtkLabel("\n".TRANSLATE("Color mode")."\n");
		$label->set_name("bold_1");
		$this->settings->add($label);
		$x = $conf["dark_mode"];
		$lb = GtkRadioButton::new_with_label(TRANSLATE("Theme default"));
		$db = GtkRadioButton::new_with_label(TRANSLATE("Prefer dark"));
		$db->join_group($lb);
		$b3 = GtkRadioButton::new_with_label(TRANSLATE("Adaptive"));
		$b3->join_group($lb);
		$this->settings->add($label);
		$colorbox = new GtkBox(GtkOrientation::HORIZONTAL);
		$colorbox->add($lb);
		$colorbox->add($db);
		$colorbox->add($b3);
		//$colorbox->set_xalign(1);
		$this->settings->add($colorbox);
		// $b3->set_sensitive(false); // Пока демон не написан - будет неактивно
		if ($x == 0) {
			$current_color_mode = "default";
			$lb->set_active(true);
		}
		if ($x == 1) {
			$current_color_mode = "dark";
			$db->set_active(true);
		}
		if ($x == 2) {
			$current_color_mode = "adaptive";
			$b3->set_active(true);
		}
		if (is_file("/usr/share/themes/$current_gtk_theme/gtk-3.0/gtk-dark.css") or $current_gtk_theme == "Adwaita") {
			$db->set_sensitive(true);
			$b3->set_sensitive(true);
		}
		else {
			$db->set_sensitive(false);
			$b3->set_sensitive(false);
			$dark_warn = new GtkLabel(TRANSLATE("Current theme doesn't supports dark mode"));
			$dark_warn->set_name("comment");
			$dark_warn->set_xalign(0);
			$this->change_color_mode("default");
			$lb->set_active(true);
		}
		$lb->connect("toggled", function ($lb) {
			$this->change_color_mode("default");
		});
		$db->connect("toggled", function ($db) {
			$this->change_color_mode("dark");
		});
		$b3->connect("toggled", function ($b3) {
			$this->change_color_mode("adaptive");
		});
		// $this->appearance->add($settings_grid);
		$label = new GtkLabel(""); // Новая линия
		$this->settings->add($label);
		$label = new GtkLabel("\n".TRANSLATE("Window buttons position")."\n");
		$label->set_name("bold_1");
		$this->settings->add($label);
		// Кнопки окна
		// $current_wb_layout = read_g_conf("Settings", "gtk-decoration-layout");
		$current_wb_layout = $conf["button_layout"];
		$wmbox = new GtkBox(GtkOrientation::HORIZONTAL);
		$b1 = GtkRadioButton::new_with_label(TRANSLATE("Left"));
		$b2 = GtkRadioButton::new_with_label(TRANSLATE("Right"));
		$b2->join_group($b1);
		$b1->connect("toggled", function ($b1) {
			$this->change_wb_layout("close,minimize,maximize:menu");
		});
		$b2->connect("toggled", function ($b2) {
			$this->change_wb_layout("menu:minimize,maximize,close");
		});
		if ($current_wb_layout == "menu:minimize,maximize,close") {
			$b2->set_active(true);
		}
		if ($current_wb_layout == "close,minimize,maximize:menu") {
			$b1->set_active(true);
		}
		$wmbox->add($b1);
		$wmbox->add($b2);
		$this->settings->add($wmbox);
		
		// ============================ Стиль панели
		$label = new GtkLabel("\n".TRANSLATE("Panel background")."\n");
		$label->set_name("bold_1");
		$this->dock->add($label);
		$label = new GtkLabel("\n".TRANSLATE("Gradient is based on system theme and may look strange")."\n");
		$label->set_name("comment");
		$this->dock->add($label);
		$stylebox = new GtkBox(GtkOrientation::HORIZONTAL, 5);
		$stylebox->set_name("box");
		$comb1 = new GtkRadioButton(NULL);
		$light = GtkRadioButton::new_with_label(TRANSLATE("Light"));
		$light->join_group($comb1);
		$stylebox->add($light);
		$dark = GtkRadioButton::new_with_label(TRANSLATE("Dark"));
		$dark->join_group($comb1);
		$stylebox->add($dark);
		/*
		$gradient = GtkRadioButton::new_with_label(TRANSLATE("Gradient"));
		$gradient->join_group($comb1);
		$stylebox->add($gradient);
		$transparent = GtkRadioButton::new_with_label(TRANSLATE("Transparent"));
		$transparent->join_group($comb1);
		$stylebox->add($transparent);
		*/
		$colored = GtkRadioButton::new_with_label(TRANSLATE("Color accent"));
		$colored->join_group($comb1);
		$stylebox->add($colored);
		
		if ($conf['panel_color_mode']=="light") {$light->set_active(true);}
		if ($conf['panel_color_mode']=="dark") {$dark->set_active(true);}
	//	if ($conf['panel_color_mode']=="gradient") {$gradient->set_active(true);}
	//	if ($conf['panel_color_mode']=="transparent") {$transparent->set_active(true);}
		if ($conf['panel_color_mode']=="colored") {$colored->set_active(true);
			$rgba = $conf["panel_color_accent"];
			$gdk = GdkRGBA::parse($rgba);
			}
		
		$light->connect("clicked", function ($button) {
            write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","panel_color_mode","light");
            file_put_contents("/dev/shm/.ctrl_panel_restyle","");
        });
       	$dark->connect("clicked", function ($button) {
            write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","panel_color_mode","dark");
            file_put_contents("/dev/shm/.ctrl_panel_restyle","");
        });
        /*
        $gradient->connect("clicked", function ($button) {
            write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","panel_color_mode","gradient");
            file_put_contents("/dev/shm/.ctrl_panel_restyle","");
        });
        $transparent->connect("clicked", function ($button) {
            write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","panel_color_mode","transparent");
            file_put_contents("/dev/shm/.ctrl_panel_restyle","");
        });
        */
        $colored->connect("clicked", function ($button) {
			if ($button->get_active()==0) {return false;}
			$gtk_cb = new GtkColorChooserDialog(TRANSLATE("Choose color accent of panel"));
				$gtk_cb->connect("response", function ($cb, $bc) {
					if ($bc==-5) {
					$color = $cb->get_rgba()->to_string();
						write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","panel_color_mode","colored");
						write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","panel_color_accent","$color");
						}
						if ($bc==-6) {
						$cb->destroy();
						}
						
						
					});
			$gtk_cb->show_all();
            
        });

		
		
		$this->dock->add($stylebox);
		
		
		
		//$label = new GtkLabel("\n".TRANSLATE("Фон докбара")."\n");
		
		//$gtk_cd = new GtkColorChooserDialog("Цвет");
		//$gtk_cd->show();
		
		
		$label = new GtkLabel("\n".TRANSLATE("Choose desktop background"));
		$label->set_name("bold_1");
		$this->desktop->add($label);
		$label = new GtkLabel(TRANSLATE("There are displayed JPG and PNG images from ~/Pictures")."\n\n");
		$label->set_name("comment");
		$this->desktop->add($label);
		$scan = scandir("/home/" . $_SERVER["USER"] . "/Pictures/");
		$a = 0;
		$desktop_scroll_window = new GtkScrolledWindow();
		$desktop_scroll_window->set_policy(GtkPolicyType::AUTOMATIC, GtkPolicyType::AUTOMATIC);
		$desktop_scroll_window->set_max_content_height(400);
		$desktop_scroll_window->set_vexpand(true);
		$desktop_scroll_window->set_size_request(-1, 400);
		//$icons_scroll_window->set_vexpand(true);
		$desktop_listbox = new GtkListBox();
		$desktop_listbox->set_name("listbox");
		$flowbox = new GtkFlowBox();
		//	$notebook->append_page($flowbox, new GtkLabel("Рабочий стол"));
		$flowbox->set_max_children_per_line(5);
		$flowbox->set_hexpand(true);
		$flowbox->set_selection_mode(1);
		$current_wallapaper = $conf['desktop_image'];
		foreach ($scan as $file) {
			if (($file == ".") or ($file == "..")) {
				continue;
			}
			$source_file = "/home/" . $_SERVER["USER"] . "/Pictures/$file";
			$md5 = md5($source_file);
			if (is_file($_SERVER['HOME'] . "/.cache/thumbnails/normal/$md5.png")) {
				$source_file = $_SERVER['HOME'] . "/.cache/thumbnails/normal/$md5.png";
			}
			if (is_file($_SERVER['HOME'] . "/.cache/thumbnails/large/$md5.png")) {
				$source_file = $_SERVER['HOME'] . "/.cache/thumbnails/large/$md5.png";
			}
			$pixbuf = GdkPixbuf::new_from_file_at_scale($source_file, 100, -1, true);
			$image = GtkImage::new_from_pixbuf($pixbuf);
			$wallpaper = "/home/" . $_SERVER["USER"] . "/Pictures/$file";
			$button = new GtkBox(GtkOrientation::HORIZONTAL, 10);
			$button->add($image);
			$label = new GtkLabel($file);
			$button->add($label);
			$button->set_data("path", $file);
			$desktop_listbox->insert($button, $a);
			if ($wallpaper == $current_wallapaper) {
				$f = $desktop_listbox->get_row_at_index($a);
				$desktop_listbox->select_row($f);
			}
			$a++;
		}
		$desktop_listbox->connect("row-activated", function ($listbox, $row) {
			$wallpaper = $row->get_children() [0]->get_children() [1]->get_label();
			write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf", "desktop_image", "/home/" . $_SERVER["USER"] . "/Pictures/$wallpaper");
		});
		$desktop_scroll_window->add($desktop_listbox);
		$this->desktop->add($desktop_scroll_window);
		$contentbox->show_all();
	}
}
?>
