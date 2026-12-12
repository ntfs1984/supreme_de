<?php
class keyboard extends Plugin {
	public $dockbox;
	public $name = "Keyboard hotkeys";
	public $icon = "keyboard";
	private $key_box, $conf; 
	private $keycodes = [
    // Первый ряд (QWERTY)
    'q' => 24,
    'w' => 25,
    'e' => 26,
    'r' => 27,
    't' => 28,
    'y' => 29,
    'u' => 30,
    'i' => 31,
    'o' => 32,
    'p' => 33,

    // Второй ряд (ASDFGH...)
    'a' => 38,
    's' => 39,
    'd' => 40,
    'f' => 41,
    'g' => 42,
    'h' => 43,
    'j' => 44,
    'k' => 45,
    'l' => 46,

    // Третий ряд (ZXCVB...)
    'z' => 52,
    'x' => 53,
    'c' => 54,
    'v' => 55,
    'b' => 56,
    'n' => 57,
    'm' => 58,
    'PrtScr' => 107,
    'VolMute' => 121,
    'VolUp' => 123,
    'VolDn' => 122,
	];
	private function gdk_to_human($keyval, $state) {
//		$arr[0] = "None";
//		$arr[1] = "None";
		if ($state=="1") {$arr[0] = "Shift+";}
		if ($state=="8") {$arr[0] = "Alt+";}
		if ($state=="4") {$arr[0] = "Ctrl+";}
		if ($state=="67108928") {$arr[0] = "Win+";}
		echo "KK: $keyval\n";
		$a = array_flip($this->keycodes);
		if (isset($a[$keyval])) {$arr[1] = $a[$keyval];} else
		{
			$arr[1] = "X:$keyval";
		}
		if ($state=="") {$state=0;$arr[0]="";}
		$arr[2] = $state;
		$arr[3] = $keyval;
		print_r($arr);
		return $arr;
	}
	
	private function draw_h_key($text, $entryname) {
		$box = new GtkBox(GtkOrientation::HORIZONTAL,5);
		$box->set_hexpand(true);
		$box->set_homogeneous(true);
		$label = new GtkLabel(TRANSLATE("$text"));
		$box->add($label);
		$prtscr_entry = new GtkEntry("");
		$value = $this->conf["$entryname"];
		$arr = $this->gdk_to_human(explode("+", $value)[1], explode("+", $value)[0]);
		$prtscr_entry->set_text($arr[0].$arr[1]);
		$prtscr_entry->set_editable(false);
		$label->set_halign(1);
		$prtscr_entry->set_halign(2);
		$prtscr_entry->set_size_request(50,-1);
		$prtscr_entry->set_hexpand(false);
		$prtscr_entry->set_data("entryname",$entryname);
		$box->add($prtscr_entry);
		$prtscr_entry->connect("key-press-event",function($widget, $event) {
			$arr = $this->gdk_to_human($event->key->keycode, $event->key->state);
			$widget->set_text($arr[0].$arr[1]);
			$entryname = $widget->get_data("entryname");
			write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf", "$entryname", $event->key->state."+".$event->key->keycode);
			return true;
		});
		return $box;
	}
	
	public function show($contentbox) {
		$this->conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/supreme.conf");
		$this->key_box = new GtkBox(GtkOrientation::VERTICAL);
		$label = new GtkLabel("Multimedia keys");
		$label->set_name("bold_1");
		$this->key_box->add($label);
		

		$this->key_box->add($this->draw_h_key("Volume +","hotkey_volume_up"));		
		$this->key_box->add($this->draw_h_key("Volume -","hotkey_volume_down"));
		$this->key_box->add($this->draw_h_key("Volume mute","hotkey_volume_mute"));
		
		
		$label = new GtkLabel("Screenshot keys");
		$label->set_name("bold_1");
		$this->key_box->add($label);
		
		$this->key_box->add($this->draw_h_key("Fullscreen screenshot","hotkey_full_screenshot"));
		$this->key_box->add($this->draw_h_key("Selective screenshot","hotkey_selective_screenshot"));	
		$this->key_box->add($this->draw_h_key("5 sec-delayed screenshot","hotkey_delayed_screenshot"));		
		
		$label = new GtkLabel("Utility keys");
		$label->set_name("bold_1");
		$this->key_box->add($label);
		
		$this->key_box->add($this->draw_h_key("'Run' dialog","hotkey_executor"));
		$this->key_box->add($this->draw_h_key("'Finder' dialog","hotkey_finder"));	
		

		
		
		$label = new GtkLabel("Layout keys");
		$label->set_name("bold_1");
		$this->key_box->add($label);
		
		$label = new GtkLabel(TRANSLATE("To change language layout hotkeys, ")." <a href='#'><b>".TRANSLATE("press here")."</b></a>\n\n");
        $label->set_use_markup(true);
        $label->connect("button-press-event", function($widget) { // при нажатии ссылки закрываем нахуй это окно, запускаем в фоне такое же, и выходим с панели управления
			global $window;
			$window->destroy();
			exec("/usr/local/supreme/control/index.php lang > /dev/null &");
			exit();
			});
        $this->key_box->add($label);
		
		$contentbox->add($this->key_box);
		$contentbox->show_all();
	}
}
?>
