<?php
class lang extends Plugin {
	public $dockbox;
	public $name = "Language and layouts";
	public $icon = "config-language";
	private $css = "
#bold_1 {font-weight: bold; font-size: 1.1em;}
#op50 {opacity: 0.2;}
#test1 {background-color: red;}
#test2 {background-color: green;}
#comment {opacity: 0.8;font-size: 0.9em;}
#dialog {padding: 5px;}
";
private $supreme, $del_button, $dialog, $layouts_list_box, $selected_lang, $lang_to_delete, $watch_win;
private function toggle_switch($appe) {
	  write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","layout_draw_mode","$appe");
	  file_put_contents("/dev/shm/.ctrl_lang_reload","");
}

private function toggle_hotkey($appe) {
	  write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","layout_key","$appe");
//	  file_put_contents("/dev/shm/.ctrl_lang_reload","");
}

private function toggle_watch($winwatch) {
$mode = $winwatch->get_active();
write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","layout_watch","$mode");
file_put_contents("/dev/shm/.ctrl_lang_reload","");
}

	public function show($contentbox) {
		global $conf, $layouts_r, $_tr;
		echo "================== CONF ==================== \n";
		//print_r($conf);
		$css_provider = new GtkCssProvider();
        $css_provider->load_from_data($this->css);
        $style_context = new GtkStyleContext();
        $this->supreme = new Supreme();
        $style_context->add_provider_for_screen($css_provider, 600);
		$this->lang = new GtkBox(GtkOrientation::VERTICAL,10);
		$this->lang->set_homogeneous(false);
		$label = new GtkLabel(TRANSLATE("Layouts"));
		$label->set_name("bold_1");
		$this->lang->add($label);
		$s = false; // Грязный трюк
		$c = file("/usr/share/X11/xkb/rules/evdev.lst");		
		for ($i = 0; $i <= count($c)-1; $i++) {
			if ($s) {
				$z = explode(" ",trim($c[$i]));
				$x = str_replace($z[0],"",$c[$i]);
				$y = str_replace("  ","",$x);
				if (($z[0]!="")and($z[0]!="!")and($z[0]!="custom")) {$layouts[$z[0]] = trim($y);$layouts_r[trim($y)] = $z[0];}
				}
		if (substr_count($c[$i], "! ")>0) {
		if (substr_count($c[$i], "! layout")>0) {$s = true;echo "YEAH";} else {$s = false;echo "NO";}
			}
		}
		
		$layouts_box = new GtkBox(GtkOrientation::HORIZONTAL, 5);
		$layouts_box->set_homogeneous(false);
		$layouts_box->set_vexpand(false);
		$layouts_scroll_window = new GtkScrolledWindow();
        $layouts_scroll_window->set_policy(GtkPolicyType::AUTOMATIC,GtkPolicyType::AUTOMATIC);
        $layouts_scroll_window->set_max_content_height(200);
        $layouts_scroll_window->set_size_request(250, 200);
		$this->layouts_listbox = new GtkListBox();
		$this->layouts_listbox ->set_size_request(250, 200);
		$layouts_scroll_window->set_hexpand(false);
	//	print_r($layouts_r);
		
		$a=0;
		foreach ($layouts as $key => $val) {
			$label = new GtkLabel("$val");
			$bbox = new GtkBox(GtkOrientation::HORIZONTAL, 10);
			$bbox->set_size_request(100, -1);
			$icon = GtkImage::new_from_file("/usr/local//supreme/panel/plugins/lang/flags/$key".".png",5);
			$bbox->add($icon);
			$bbox->set_name($key);
			$bbox->add($label);
			$this->layouts_listbox->insert($bbox, $a);
			$this->layouts_listbox->connect("row-selected", function ($listbox, $row) {
			$x = $this->layouts_listbox->get_selected_row();
			$this->selected_lang = $row->get_children()[0]->get_name();
});
			$a++;
		}
		$this->layouts_listbox->set_activate_on_single_click(true);
		$layouts_scroll_window->add($this->layouts_listbox );
		$this->dialog = new GtkDialog();
		$this->dialog->set_default_response(1);
		// $t = $this->dialog->add_button("Добавить", 1);
		$x = $this->dialog->get_content_area();
		$t = GtkButton::new_with_label(TRANSLATE("Add"));
		$t->connect("button-release-event", function($a, $b) {
			global $layouts_r;
			//print_r($layouts_r);
			// Формируем список раскладок для вызова setxkbmap
		$z = $this->supreme->print_layouts(true);
//		echo "Selected: $this->selected_lang \n";
		$setxkb = "";
		foreach ($z as $key => $val) {
			$setxkb .= $layouts_r[$val].",";
			//echo $layouts_r[$val]." \n";
		}
		$setxkb .= $this->selected_lang;
		echo "String is: $setxkb \n";
	//	print_r($z);
		//exec("setxkbmap -model pc104 -layout $setxkb -option grp:ctrl_shift_toggle");
		write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","layout_list","$setxkb");
		file_put_contents("/dev/shm/.ctrl_lang_reload","");
		$this->dialog->hide();
		
});
		
		$x->set_name("dialog");
		$x->add($layouts_scroll_window);
		$x->add($t);

		$this->add_button = GtkButton::new_with_label(TRANSLATE("Add layout"));
		$this->add_button->set_valign(true);
		$this->add_button->connect("button-release-event", function ($button, $event) {
            $this->dialog->show_all();
        });
		
		$layouts_box->add($this->add_button);
		$layouts_scroll_window->set_visible(false);
		$z = $this->supreme->print_layouts(false);
		$listbox = new GtkListBox();
		$a=0;
		foreach ($z as $key => $val) {
			$bbox = new GtkBox(GtkOrientation::HORIZONTAL, 10);
			$lang = $layouts_r[$key];
			$label = new GtkLabel("$key");
			$icon = GtkImage::new_from_file("/usr/local/supreme/panel/plugins/lang/flags/".strtolower($lang).".png",5);
			$bbox->add($icon);
			$bbox->add($label);
			$bbox->set_name($key);
			$listbox->insert($bbox, $a);
			$listbox->connect("row-selected", function ($listbox, $row) {
			$x = $listbox->get_selected_row();
			$z = $row->get_children()[0]->get_name();
			$this->del_button->set_label("Удалить $z");
			$this->lang_to_delete = $z;
			$this->del_button->set_sensitive(true);
			
			
});
			
		}	
		$layouts_box->add($listbox);
		$this->lang->add($layouts_box);
		$this->del_button = GtkButton::new_with_label("Удалить");
		$this->del_button->set_sensitive(false);
		$this->del_button->set_valign(true);
		$this->del_button->connect("button-release-event", function($a, $b) {
		global $layouts_r;
		$lang = $layouts_r[$this->lang_to_delete];
	//	print_r($layouts_r);
			// Формируем список раскладок для вызова setxkbmap
		$z = $this->supreme->print_layouts(true);
		$setxkb = "";
		foreach ($z as $key => $val) {
			if($layouts_r[$val]!=$lang) {$setxkb .= $layouts_r[$val].",";}
			//echo $layouts_r[$val]." \n";
		}
		$setxkb = trim($setxkb,",");
		echo "String is: $setxkb \n";
	//	print_r($z);
//		exec("setxkbmap -model pc104 -layout $setxkb -option grp:ctrl_shift_toggle");
		write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","layout_list","$setxkb");
		file_put_contents("/dev/shm/.ctrl_lang_reload","");
		$this->dialog->hide();
		
});
		$layouts_box->add($this->del_button);
		$label = new GtkLabel("\n".TRANSLATE("Hotkey to change layout"));
		$label->set_name("bold_1");
		$this->lang->add($label);
		$keybox = new GtkBox(GtkOrientation::HORIZONTAL, 5);
		$comb = new GtkRadioButton(NULL);
		
		$ctrl_shift = GtkRadioButton::new_with_label("CTRL+SHIFT");
		$ctrl_shift->join_group($comb);
		$keybox->add($ctrl_shift);
		$alt_shift = GtkRadioButton::new_with_label("ALT+SHIFT");
		$alt_shift->join_group($comb);
		$keybox->add($alt_shift);
		$alt_space = GtkRadioButton::new_with_label("ALT+SPACE");
		$alt_space->join_group($comb);
		$keybox->add($alt_space);
		$caps = GtkRadioButton::new_with_label("CapsLock");
		$caps->join_group($comb);
		$keybox->add($caps);
		$win_space = GtkRadioButton::new_with_label("WIN+SPACE");
		$win_space->join_group($comb);
		$keybox->add($win_space);
		$win = GtkRadioButton::new_with_label("WIN");
		$win->join_group($comb);
		$keybox->add($win);
		
		if ($conf['layout_key']=="ctrl_shift_toggle") {$ctrl_shift->set_active(true);}
		if ($conf['layout_key']=="alt_shift_toggle") {$alt_shift->set_active(true);}
		if ($conf['layout_key']=="alt_space_toggle") {$alt_space->set_active(true);}
		if ($conf['layout_key']=="caps_toggle") {$caps->set_active(true);}
		if ($conf['layout_key']=="win_space_toggle") {$win_space->set_active(true);}
		if ($conf['layout_key']=="win_switch") {$win->set_active(true);}
		
		$ctrl_shift->connect("clicked", function ($button) {
            $this->toggle_hotkey("ctrl_shift_toggle");
        });
        
        $alt_shift->connect("clicked", function ($button) {
            $this->toggle_hotkey("alt_shift_toggle");
        });
        
        $alt_space->connect("clicked", function ($button) {
            $this->toggle_hotkey("alt_space_toggle");
        });
        
        $caps->connect("clicked", function ($button) {
            $this->toggle_hotkey("caps_toggle");
        });
        
        $win_space->connect("clicked", function ($button) {
            $this->toggle_hotkey("win_space_toggle");
        });
        
        $win->connect("clicked", function ($button) {
            $this->toggle_hotkey("win_switch");
        });
		
		
		
		$this->lang->add($keybox);
		
		$label = new GtkLabel("\n".TRANSLATE("Visualization on panel"));
		$label->set_name("bold_1");
		$this->lang->add($label);
		$appebox = new GtkBox(GtkOrientation::HORIZONTAL, 5);
		$appe = new GtkRadioButton(NULL);
		$none = GtkRadioButton::new_with_label(TRANSLATE("Don't show"));
		$none->join_group($appe);
		$appebox->add($none);
		
		$letrs = GtkRadioButton::new_with_label(TRANSLATE("As language code"));
		$letrs->join_group($appe);
		$appebox->add($letrs);
				
		$flag = GtkRadioButton::new_with_label(TRANSLATE("As country flag"));
		$flag->join_group($appe);
		$appebox->add($flag);
				
		if ($conf['layout_draw_mode']=="flag") {$flag->set_active(true);}
		if ($conf['layout_draw_mode']=="code") {$letrs->set_active(true);}
		if ($conf['layout_draw_mode']=="") {$none->set_active(true);}
		
		$none->connect("toggled", function ($appe) {
            $this->toggle_switch("");return 0;
        });
        
        $flag->connect("toggled", function ($appe) {
            $this->toggle_switch("flag");return 0;
        });
        
        $letrs->connect("toggled", function ($appe) {
            $this->toggle_switch("code");return 0;
        });
		
		$this->lang->add($appebox);
		$label = new GtkLabel(TRANSLATE("Additional settings")."\n");
		$label->set_name("bold_1");
		$this->lang->add($label);
		$this->watch_win = GtkCheckButton::new_with_label(TRANSLATE("Remember layout for each window"));
		$this->watch_win->set_has_tooltip(true);
        $this->watch_win->set_tooltip_text("When you return to previously used application - layout will be switched to used on this application before");
		$this->lang->add($this->watch_win);
        $this->watch_win->connect("toggled", function ($winwatch) {
            $this->toggle_watch($winwatch);return 0;
        });
		if ($conf['layout_watch']=="1") {$this->watch_win->set_active(true);}
		
		$label = new GtkLabel("\n".TRANSLATE("System language"));
		$label->set_name("bold_1");
		$this->lang->add($label);
		$label = new GtkLabel(TRANSLATE("Some applications might require restart to apply new language", $_tr, $conf['supreme_language']));
		$label->set_name("comment");
		$this->lang->add($label);
		$s_langbox = new GtkBox(GtkOrientation::HORIZONTAL, 5);
		$s_lang = new GtkRadioButton(NULL);
	
		$l_ru = GtkRadioButton::new_with_label("Русский");
		$l_ru->join_group($s_lang);
		$s_langbox->add($l_ru);
				
		$l_en = GtkRadioButton::new_with_label("English");
		$l_en->join_group($s_lang);
		$s_langbox->add($l_en);
		
		$l_en->connect("clicked", function ($button) {
            write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","supreme_language","en_US.UTF-8");
        });
        
        $l_ru->connect("clicked", function ($button) {
            write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","supreme_language","ru_RU.UTF-8");
        });
		
		if ($conf['supreme_language']=="en_US.UTF-8") {$l_en->set_active(true);}
		if ($conf['supreme_language']=="ru_RU.UTF-8") {$l_ru->set_active(true);}
		
		$this->lang->add($s_langbox);
		
		
		$contentbox->add($this->lang);
		$contentbox->show_all();
	}
}
?>
