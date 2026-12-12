<?php
class mixer extends Plugin {
	public $location = "servlets";
	public $width = 128;
	private $conf, $win, $tmt, $vol_val, $master_volume_tooltip, $css_provider, $style_context, $scalebox, $state, $default_sink, $sink_volume, $portbutton;
    private $css = "
	#menubutton {font-weight: bold; font-size: 1.1em; color: @bg_color; border: none; background: none; font-family: arial;padding: 2px; -gtk-icon-shadow: 2px 2px 2px @theme_fg_color;}
	#menubutton:hover {font-weight: bold; font-size: 1.1em; color: @bg_color; border: none; background-color: @selected_bg_color; font-family: arial; opacity: 1;}
	#window {border: 1px solid @fg_color;}
	#box {padding: 5px;}
	#b1 {background-color:red;}
	#b2 {background-color:green;}
	#transparent {opacity: 0;}
	#port {background: none; color: @theme_fg_color;}
	#port_selected {background: @theme_selected_bg_color; color: @theme_selected_fg_color;}
	#devbox {border-top: 1px solid @theme_fg_color;}
	";
	private $appbutton,$image, $icon_vbox;
	
	private function process_tooltip($m_v) {
		if ($m_v<20) {$this->master_volume_tooltip = "◼◻◻◻◻";}
		if (($m_v>=20)and($m_v<40)) {$this->master_volume_tooltip = "◼◼◻◻◻";}
		if (($m_v>=40)and($m_v<60)) {$this->master_volume_tooltip = "◼◼◼◻◻";}
		if (($m_v>=60)and($m_v<80)) {$this->master_volume_tooltip = "◼◼◼◼◻";}
		if ($m_v>80) {$this->master_volume_tooltip = "◼◼◼◼◼";}
		$this->appbutton->set_tooltip_text("Общая громкость\n".$this->master_volume_tooltip);
	}
	
	private function get_after_divider($text, $divider) {
		$x = explode($divider, $text);
		return $x[1];
	}
	
	private function pa() {
    $command = 'pactl list sinks';
    $output = shell_exec($command);
    if ($output === null) {
        return ['error' => 'Не удалось выполнить команду: ' . $command];
    }

    $lines = explode("\n", $output);
    $sinks = [];
    $current_sink = null;

    foreach ($lines as $line) {
        $line = trim($line);

        // Игнорируем пустые строки
        if (empty($line)) {
            continue;
        }

        // Находим начало описания нового "sink"
        if (strpos($line, 'Sink #') === 0) {
            $parts = explode(' ', $line);
            $sink_id = (int)str_replace('#', '', $parts[1]);
            $current_sink = [
                'id' => $sink_id,
                'properties' => []
            ];
            $sinks[] = &$current_sink; // Используем ссылку
            continue;
        }

        // Если находимся внутри описания "sink", парсим свойства
        if ($current_sink !== null) {
            // Проверяем, является ли строка свойством (начинается с табуляции)
            if (strpos($line, "\t") === 0) {
                // Разбиваем строку на ключ и значение
                $parts = explode(':', $line, 2);
                if (count($parts) == 2) {
                    $key = trim($parts[0]);
                    $value = trim($parts[1]);
                    
                    // Обрабатываем вложенные свойства, например, volume
                    if (strpos($key, 'Volume:') === 0) {
                        $volume_parts = explode('/', $value);
                        $current_sink['properties'][$key] = [
                            'left' => trim($volume_parts[0]),
                            'right' => trim($volume_parts[1]),
                            'balance' => trim($volume_parts[2]),
                            'mute' => trim($volume_parts[3])
                        ];
                    } else {
                        // Добавляем простое свойство
                        $current_sink['properties'][$key] = $value;
                    }
                }
            }
        }
    }

    return $sinks;
}
	
	private function pa_parser()	{
		/*
		$inps = 0; $outs = 0;
		exec("pactl list", $c);
	//	print_r($c);
		for ($i = 0; $i <= count($c)-1; $i++) {
			if (substr_count($c[$i],"Sink #")) {$inps++;$device[$inps]["type"]="Output";}
			if (substr_count($c[$i],"Source #")) {$inps++;$device[$inps]["type"]="Input";}
			if (substr_count($c[$i],"Card #")) {$inps++;$device[$inps]["type"]="Card";}
			if (substr_count($c[$i],"Description: ")) {$device[$inps]["desc"]=$this->get_after_divider($c[$i],"Description: ");}	
			if (substr_count($c[$i],"State: ")) {$device[$inps]["state"]=$this->get_after_divider($c[$i],"State: ");}	
			if (substr_count($c[$i],"Mute: ")) {$device[$inps]["muted"]=$this->get_after_divider($c[$i],"Mute: ");}	
			if (substr_count($c[$i],"alsa.card_name =")) {$device[$inps]["name"]=str_replace('"', "", $this->get_after_divider($c[$i],"alsa.card_name ="));}	
			if (substr_count($c[$i],"device.icon_name: ")) {$device[$inps]["icon"]=$this->get_after_divider($c[$i],"device.icon_name: ");}	
		//	if (substr_count($c[$i],"device.icon_name: ")) {$device[$inps]["icon"]=$this->get_after_divider($c[$i],"Description: ");}	
			if (substr_count($c[$i],"Name: ")) {$device[$inps]["device"]=$this->get_after_divider($c[$i],"Name: ");}	
			if (substr_count($c[$i],"Volume: ")) {$device[$inps]["volume"]=$this->get_after_divider($c[$i],"Volume: ");}	
			if (substr_count($c[$i],"Ports: ")) {$device[$inps]["ports"]=$this->get_after_divider($c[$i],"Ports: ");}	
		}
		*/
		$x = exec("pactl -f json list");
		$y = exec("pactl -f json info");
		$xx = json_decode($x,true);
		$yy = json_decode($y,true);
		for ($i = 0; $i <= count($xx["sinks"])-1; $i++) {
				$device["outputs"][$xx["sinks"][$i]["name"]]["description"] = $xx["sinks"][$i]["description"];
				$device["outputs"][$xx["sinks"][$i]["name"]]["mute"] = $xx["sinks"][$i]["mute"];
				// $device["outputs"][$xx["sinks"][$i]["name"]]["master_volume"] = $xx["sinks"][$i]["base_volume"]["value_percent"];
				$fl = $xx["sinks"][$i]["volume"]["front-left"]["value_percent"];
				$fl = str_replace("%","",$fl);
				$fr = $xx["sinks"][$i]["volume"]["front-right"]["value_percent"];
				$fr = str_replace("%","",$fr);
				$device["outputs"][$xx["sinks"][$i]["name"]]["volume"] = round(($fl+$fr)/2,0);
				
				$device["outputs"][$xx["sinks"][$i]["name"]]["generic_name"] = $xx["sinks"][$i]["properties"]["alsa.card_name"];
				$device["outputs"][$xx["sinks"][$i]["name"]]["extended_name"] = $xx["sinks"][$i]["properties"]["device.product.name"];
				$device["outputs"][$xx["sinks"][$i]["name"]]["profile"] = $xx["sinks"][$i]["properties"]["device.profile.description"];
				$device["outputs"][$xx["sinks"][$i]["name"]]["icon"] = $xx["sinks"][$i]["properties"]["device.icon_name"];
				$device["outputs"][$xx["sinks"][$i]["name"]]["active_port"] = $xx["sinks"][$i]["active_port"];
				for ($i1 = 0; $i1 <= count($xx["sinks"][$i]["ports"])-1; $i1++) {
					$device["outputs"][$xx["sinks"][$i]["name"]]["port"][$i1]["name"] = $xx["sinks"][$i]["ports"][$i1]["description"];
					$device["outputs"][$xx["sinks"][$i]["name"]]["port"][$i1]["generic_name"] = $xx["sinks"][$i]["ports"][$i1]["name"];
					$device["outputs"][$xx["sinks"][$i]["name"]]["port"][$i1]["avail"] = $xx["sinks"][$i]["ports"][$i1]["availability"];
				}
			if ($xx["sinks"][$i]["name"] == $yy["default_sink_name"]) {
				$device["default_output"] = $yy["default_sink_name"];
			}
		}
		
		for ($i = 0; $i <= count($xx["sources"])-1; $i++) {
				$device["inputs"][$xx["sources"][$i]["name"]]["description"] = $xx["sources"][$i]["description"];
				$device["inputs"][$xx["sources"][$i]["name"]]["mute"] = $xx["sources"][$i]["mute"];
				$device["inputs"][$xx["sources"][$i]["name"]]["master_volume"] = $xx["sources"][$i]["base_volume"]["value_percent"];
				$device["inputs"][$xx["sources"][$i]["name"]]["generic_name"] = $xx["sources"][$i]["properties"]["alsa.card_name"];
				$device["inputs"][$xx["sources"][$i]["name"]]["extended_name"] = $xx["sources"][$i]["properties"]["device.product.name"];
				$device["inputs"][$xx["sources"][$i]["name"]]["profile"] = $xx["sources"][$i]["properties"]["device.profile.description"];
				$device["inputs"][$xx["sources"][$i]["name"]]["icon"] = $xx["sources"][$i]["properties"]["device.icon_name"];
				$device["inputs"][$xx["sources"][$i]["name"]]["active_port"] = $xx["sources"][$i]["active_port"];
				for ($i1 = 0; $i1 <= count($xx["sources"][$i]["ports"])-1; $i1++) {
					$device["inputs"][$xx["sources"][$i]["name"]]["port"][$i1]["name"] = $xx["sources"][$i]["ports"][$i1]["description"];
					$device["inputs"][$xx["sources"][$i]["name"]]["port"][$i1]["generic_name"] = $xx["sources"][$i]["ports"][$i1]["name"];
					$device["inputs"][$xx["sources"][$i]["name"]]["port"][$i1]["avail"] = $xx["sources"][$i]["ports"][$i1]["availability"];
				}
			if ($xx["sources"][$i]["name"] == $yy["default_source_name"]) {
				$device["default_input"] = $yy["default_source_name"];
			}
		}
		
		/*
		print_r($device["sources"]);
		print_r($device["cards"]);
		print_r($device["sinks"]);
		print_r($device["cards"]);
		print_r($device);
		*/
		return $device;
		
		}
	
	
	private function show_controls($widget)
	{
		global $va, $state;
		$this->state = $this->pa_parser();
		exec("pactl -f json get-sink-volume @DEFAULT_SINK@", $vol);
		print_r($vol);
		//exit();
		global $current_screen_width;
		global $current_screen_height;
		$toplevel = $widget->get_parent();
		$widgetx = $toplevel->get_allocation()["x"];
		$widgety = $toplevel->get_allocation()["y"];
		$this->win = new GtkWindow(Gtk::WINDOW_TOPLEVEL);
		$this->win->set_type_hint(6);
		$this->win->set_size_request(-1,-1);
		$this->win->set_modal(true);
		$this->win->set_position(2);
        $allbox = new GtkBox(GtkOrientation::VERTICAL);
        $allbox->set_homogeneous(true);
        $allbox->set_name("box");
        $portsb = new GtkRadioButton();
        $n=0;
        $label = new GtkLabel("<b>Output</b>");
        $label->set_use_markup(true);
		$allbox->add($label);
		$va = new GtkAdjustment(0, 1, 110, 5, 10, 10);
		$scale = new GtkScale(GtkOrientation::HORIZONTAL, $va, false);
		$allbox->add($scale);
		$va->connect("value-changed", function ($adj) {
			$this->sink_volume = round($adj->get_value(),0);
			exec("pactl set-sink-volume @DEFAULT_SINK@ ".$this->sink_volume."%");
			if ($this->sink_volume>25) {$this->image->set_from_icon_name("audio-volume-low-symbolic", 3);}
			if (($this->sink_volume>=25)or($this->sink_volume<75)) {$this->image->set_from_icon_name("audio-volume-medium-symbolic", 3);}
			if ($this->sink_volume>=75) {$this->image->set_from_icon_name("audio-volume-high-symbolic", 3);}
			//$this->state = $this->pa_parser();
		});
        foreach ($this->state["outputs"] as $id => $value) {
			$devbox = new GtkBox(GtkOrientation::HORIZONTAL,10);
			$card_name = $this->state["outputs"][$id]["generic_name"];
			$card_id = $this->state["outputs"][$id]["name"];
			$icon = $this->state["outputs"][$id]["icon"];
			$label = new GtkLabel("$card_name");
			$image = GtkImage::new_from_icon_name("audio-card-symbolic", 1);
			$devbox->add($image);
			$devbox->add($label);
			$devbox->set_halign(1);
	//		$allbox->add($devbox);
			for ($i = 0; $i <= count($this->state["outputs"][$id]["port"])-1; $i++) {
				$this->portbutton[$n] = new GtkButton();
				$this->portbutton[$n]->set_relief(GtkReliefStyle::NONE);
				$portbox = new GtkBox(GtkOrientation::HORIZONTAL,10);
				$portbox->set_name("portbox");
				$name = $this->state["outputs"][$id]["port"][$i]["name"];
				$generic_name = $this->state["outputs"][$id]["port"][$i]["generic_name"];
				$icon = "audio-speakers-symbolic";
				if (str_contains($generic_name,"analog-output-lineout")) {$icon = "audio-speakers-symbolic";}
				if (str_contains($generic_name,"analog-output-headphones")) {$icon = "audio-headphones-symbolic";}
				if (str_contains($generic_name,"hdmi-output")) {$icon = "video-display-symbolic";}
				$image = GtkImage::new_from_icon_name("$icon", 1);
				$button = GtkRadioButton::new_with_label("$name on $card_name");
			//	$button->join_group($portsb);
				$this->portbutton[$n]->set_data("device",$id);
				$this->portbutton[$n]->set_data("port",$this->state["outputs"][$id]["port"][$i]["generic_name"]);
				$label = new GtkLabel("$name on $card_name");
				$portbox->add($image);
				$portbox->add($label);
			//	$portbox->add($button);
				$portbox->set_halign(1);
				$portbox->show_all();
				$this->portbutton[$n]->add($portbox);
				$allbox->add($this->portbutton[$n]);
				$allbox->show();
				if (($this->state["outputs"][$id]["port"][$i]["generic_name"] == $this->state["outputs"][$id]["active_port"]) and ($id==$this->state["default_output"])) {
				$this->sink_volume = $this->state["outputs"][$id]["volume"];
				$this->sink_volume = str_replace("%","",$this->sink_volume);
				$va->set_value($this->sink_volume);
				$this->portbutton[$n]->set_name("port_selected");
		//		$button->set_active(true);
				} else {
					//$button->set_active(false);
					$this->portbutton[$n]->set_name("port");
					}
				$this->portbutton[$n]->connect("clicked", function ($button) {
					
					for ($i = 0; $i <= count($this->portbutton)-1; $i++) {
						$this->portbutton[$i]->set_name("port");
					}
					$button->set_name("port_selected");
					//if ($button->get_active()) {
						$device = $button->get_data("device");
						$port = $button->get_data("port");
						exec("pactl set-default-sink $device");
						exec("pactl set-sink-port $device $port");
						exec("pactl set-sink-volume $device ".$this->sink_volume."%");
						//$this->state = $this->pa_parser();
					//}
					//}
				});
				
			$n++;	
			}
			print_r($this->portbutton);
		}
		$menubutton = new GtkButton();
		$menubutton->set_relief(GtkReliefStyle::NONE);
		$menubutton->set_label("Открыть звуковые настройки");
		$menubutton->connect("clicked", function($widget) { // connect menu to event activate
					exec("/usr/local/supreme/control/index.php sound > /dev/null &");		
				});
		$allbox->add($menubutton);	
        $this->win->add($allbox);
        $this->win->connect("realize", function($widget) { // connect menu to event activate
			$gdk = $widget->get_window();
			$gdk->set_events(GdkEventMask::FOCUS_CHANGE_MASK);
		});
		
		$this->win->connect("focus-out-event", function($widget) { // connect menu to event activate
			$this->win->destroy();
			unset($this->win);
			write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","audio_output_volume",$this->vol_val);
			return false;
		});
        $this->win->show_all();
        $this->win->present();
    }
	
	private function scroll_controls($widget, $event) {
		exec("pactl get-sink-volume @DEFAULT_SINK@ | grep -Po '\d+(?=%)' | head -n 1", $vol);
		$volume = $vol[0];
//		print_r($vol[0]);
		if ($event->button->axes==1) { // Вниз
			$volume = $volume-1;
			if ($volume<0) {$volume = 0; return;}
			echo "Down \n";
		} else { // Вверх
			echo "Up \n";
			$volume = $volume+1;
			if ($volume>150) {$volume = 150; return;}
		} 
		
		
		$this->sink_volume = $volume;
		if (($this->sink_volume<25)and($this->sink_volume>0)) {$this->image->set_from_icon_name("audio-volume-low-symbolic", 3);}
		if (($this->sink_volume>=25)or($this->sink_volume<75)) {$this->image->set_from_icon_name("audio-volume-medium-symbolic", 3);}
		if ($this->sink_volume>=75) {$this->image->set_from_icon_name("audio-volume-high-symbolic", 3);}
		if ($this->sink_volume==0) {$this->image->set_from_icon_name("audio-volume-muted-symbolic", 3);}
		exec("pactl set-sink-volume @DEFAULT_SINK@ ".$this->sink_volume."%");
	//	print_r($event);
	}
	
	public function dock($box) {
		$this->conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/supreme.conf");
		if ($this->conf["audio_show_mixer"]=="1") {
			$this->css_provider = new GtkCssProvider();
			$this->css_provider->load_from_data($this->css);
			$this->style_context = new GtkStyleContext();
			$this->style_context->add_provider_for_screen($this->css_provider, 600);
			$this->appbutton = new GtkButton();
			$this->icon_vbox = new GtkBox(GtkOrientation::VERTICAL, 0);
		//	$gtk_image = GtkImage::new_from_icon_name("audio-volume-high-symbolic", 3);
			//$gd = gtk_img_to_gd($gtk_image);
			
			$this->image = GtkImage::new_from_icon_name("audio-volume-high-symbolic", 3);
		//	$this->image->set_pixel_size(24);
			$this->icon_vbox->add($this->image);
			$this->appbutton->add($this->icon_vbox);
			$this->appbutton->set_valign(3);
			$this->appbutton->set_has_tooltip(true);
			$this->appbutton->set_name("menubutton");
			$m_v = $this->conf["audio_output_volume"];
			$this->process_tooltip($m_v);
			// $this->appbutton->set_tooltip_text($this->master_volume_tooltip);
			$this->appbutton->set_relief(GtkReliefStyle::NONE);
			$this->appbutton->add_events(2097152);
			$this->appbutton->connect("button-release-event",function($widget) {$this->show_controls($widget);});
			$this->appbutton->connect("scroll-event",function($widget, $event) {$this->scroll_controls($widget, $event);});
			$box->add($this->appbutton);
			}
	}
}
?>
