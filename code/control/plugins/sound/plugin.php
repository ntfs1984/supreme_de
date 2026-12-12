<?php
class sound extends Plugin {
	public $dockbox;
	public $name = "Sound";
	public $icon = "audio-speakers";
	private $conf, $win, $tmt, $vol_val, $master_volume_tooltip, $css_provider, $style_context;
	private $dev, $port;
    private $css = "
	#menubutton {color: white; font-family: sans; border: none;}
	#menubutton:hover {opacity: 0.6;background: none; color: #AACCFF;}
	#window {border: 1px solid @fg_color;}
	#bold {font-weight: bold;font-size: 1.1em;}
	#running {background-color: @selected_bg_color;}
	#portbox {margin-left: 20px;}
	#devbox_normal {margin-bottom: 20px;padding: 10px;}
	#devbox_running {margin-bottom: 20px;background-color: @selected_bg_color; padding: 10px;color: @selected_fg_color}
	
	";
	
	private function switch_out($widget) {
		$x = $widget->get_name();
		$y = $widget->get_active();
		
	
		if ($y==true) {
			$sink = trim(explode("~",$x)[0]);
			$port = trim(explode("~",$x)[1]);
			$num = trim(explode("~",$x)[2]);
			echo "$sink $port $num\n";
			exec("pactl set-default-sink $sink");
			exec("pactl set-sink-port $num $port");
		}
		return true;
	}
	
	
	private function get_after_divider($text, $divider) {
		$x = explode($divider, $text);
		$x[1] = str_replace('"',"",$x[1]);
		return $x[1];
	}
	
	private function get_volume($sink) {
		echo "SINK: $sink \n";
		exec("pactl get-sink-volume $sink", $c);
		// Теперь парсим конченный вывод pactl volume
		if ((substr_count($c[0],"front-left:")>0) and (substr_count($c[0],"front-right:")>0)) { // Если в строке есть обе колонки, значит перед нами классическое стерео
			$c[0] = str_replace("%","",$c[0]);
			$z = explode(",",$c[0]);
			$vol1 = trim(explode("/",$z[0])[1]);
			$vol2 = trim(explode("/",$z[0])[1]);
			$vol = ($vol1+$vol2)/2;
			return $vol;
		}
	}
	
	private function get_ports($sink) {
		echo "SINK: $sink \n";
		exec("pactl get-sink-volume $sink", $c);
		// Теперь парсим конченный вывод pactl volume
		if ((substr_count($c[0],"front-left:")>0) and (substr_count($c[0],"front-right:")>0)) { // Если в строке есть обе колонки, значит перед нами классическое стерео
			$c[0] = str_replace("%","",$c[0]);
			$z = explode(",",$c[0]);
			$vol1 = trim(explode("/",$z[0])[1]);
			$vol2 = trim(explode("/",$z[0])[1]);
			$vol = ($vol1+$vol2)/2;
			return $vol;
		}
	}


	
	private function pa_parser()	{
		$inps = 0; $outs = 0;
		exec("pactl list", $c);
		for ($i = 0; $i <= count($c)-1; $i++) {
			if (substr_count($c[$i],"Sink #")) {$inps++;$device[$inps]["type"]="Output";$device[$inps]["number"]=$this->get_after_divider($c[$i],"Sink #");}
			if (substr_count($c[$i],"Source #")) {$inps++;$device[$inps]["type"]="Input";}
			if (substr_count($c[$i],"Card #")) {$inps++;$device[$inps]["type"]="Card";}
			if (substr_count($c[$i],"Description: ")) {$device[$inps]["desc"]=$this->get_after_divider($c[$i],"Description: ");}	
			if (substr_count($c[$i],"State: ")) {$device[$inps]["state"]=$this->get_after_divider($c[$i],"State: ");}	
			if (substr_count($c[$i],"Mute: ")) {$device[$inps]["muted"]=$this->get_after_divider($c[$i],"Mute: ");}	
			if (substr_count($c[$i],"alsa.card_name =")) {$device[$inps]["name"]=str_replace('"', "", $this->get_after_divider($c[$i],"alsa.card_name ="));}	
			if (substr_count($c[$i],"device.icon_name: ")) {$device[$inps]["icon"]=$this->get_after_divider($c[$i],"device.icon_name: ");}	
		//	if (substr_count($c[$i],"device.icon_name: ")) {$device[$inps]["icon"]=$this->get_after_divider($c[$i],"Description: ");}	
			if (substr_count($c[$i],"Name: ")) {$device[$inps]["device"]=$this->get_after_divider($c[$i],"Name: ");}	
		}
		
		return $device;
		}
		
		
	private function sink_parser()	{
		$index = 0; $what="";
		$df = exec("pactl get-default-sink");		
		exec("pactl list sinks", $c);
		for ($i = 0; $i <= count($c)-1; $i++) {
			if (substr_count($c[$i],"Sink #")) {$what="";$index++;$device[$index]["number"]=$this->get_after_divider($c[$i],"Sink #");}
			if (substr_count($c[$i],"State: ")) {$what="";$device[$index]["state"]=$this->get_after_divider($c[$i],"State: ");}
			if (substr_count($c[$i],"Name: ")) {$what="";$device[$index]["generic"]=$this->get_after_divider($c[$i],"Name: ");
				if ($this->get_after_divider($c[$i],"Name: ")==$df) {$device[$index]["default"]="true";}
				}
			if (substr_count($c[$i],"alsa.card_name =")) {$what = ""; $device[$index]["name"]=str_replace('"', "", $this->get_after_divider($c[$i],"alsa.card_name ="));}	
			if (substr_count($c[$i],"device.icon_name = ")) {$what=""; $device[$index]["icon"]=$this->get_after_divider($c[$i],"device.icon_name = ");}	
			if (substr_count($c[$i],"Ports:")) {$what = "port";$sub=0;continue;}
			if (substr_count($c[$i],"Active Port:")) {$what = "";$device[$index]["active_port"]=$this->get_after_divider($c[$i],"Active Port: ");continue;}
			if ($what=="port") {$sub++;$device[$index]['port'][$sub]["name"] = trim(explode(":",$c[$i])[0]);$device[$index]['port'][$sub]["description"] = trim(explode(":",explode("(",$c[$i])[0])[1]);}
			
		}
		print_r($device);
		return $device;
		}
		
	public function show($contentbox) {
		$this->css_provider = new GtkCssProvider();
		$this->css_provider->load_from_data($this->css);
		$this->style_context = new GtkStyleContext();
		$this->style_context->add_provider_for_screen($this->css_provider, 600);
		$allbox = new GtkBox(GtkOrientation::VERTICAL);
		// $c = $this->pa_parser();
		$c = $this->sink_parser();
		$label = new GtkLabel("Устройства воспроизведения/вывода");
		$label->set_name("bold");
		$allbox->add($label);
		$port = new GtkRadioButton();
		for ($i = 1; $i <= count($c); $i++) {		
	
			$devbox = new GtkBox(GtkOrientation::VERTICAL);
			if (isset($c[$i]["default"])) {$devbox->set_name("devbox_running");} else $devbox->set_name("devbox_normal");
			$devbox->set_spacing(5);
			$label = new GtkLabel($c[$i]["name"]);
			if ($c[$i]["icon"]=="audio-card-pci") {$icon = "audio-card-symbolic";}
			$namebox = new GtkBox(GtkOrientation::HORIZONTAL);
			$image = GtkImage::new_from_icon_name($icon, 5);
		//	$image->set_pixel_size(24);
			$namebox->add($image);
			$namebox->add($label);
			$devbox->add($namebox);
			
			for ($n = 1; $n <= count($c[$i]["port"]); $n++) {
				$portbox = new GtkBox(GtkOrientation::HORIZONTAL);
				$portbox->set_spacing(5);
				$portbox->set_name("portbox");
				if ($c[$i]["port"][$n]["name"]=="analog-output-lineout") {$icon = "audio-speakers-symbolic";}
				if ($c[$i]["port"][$n]["name"]=="analog-output-headphones") {$icon = "audio-headphones-symbolic";}
				if ($c[$i]["port"][$n]["name"]=="hdmi-output-0") {$icon = "video-display-symbolic";}
				$label = new GtkLabel($c[$i]["port"][$n]["description"]);
				$image = GtkImage::new_from_icon_name($icon, 4);
				$ntscrl = new GtkRadioButton();
				$ntscrl->set_name($c[$i]["generic"]."~".$c[$i]["port"][$n]["name"]."~".$c[$i]["number"]);
				$ntscrl->connect("toggled",function($ntscrl) {$this->switch_out($ntscrl);});
				$ntscrl->join_group($port);
				if ($c[$i]["port"][$n]["name"]==$c[$i]["active_port"]) {$ntscrl->set_active(true);}
				$portbox->add($ntscrl);
				
				$portbox->add($image);
				$portbox->add($label);
				$devbox->add($portbox);
				}
			$allbox->add($devbox);
		
			
			
		}
		$label = new GtkLabel("Устройства записи/ввода");
		$label->set_name("bold");
		$allbox->add($label);	
	$contentbox->add($allbox);
	$contentbox->show_all();

	}
}
?>
