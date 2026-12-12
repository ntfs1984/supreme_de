<?php
/**
Каждый плагин должен иметь класс с именем директории плагина, который наследует класс Plugin
В этом классе должна быть функция dock - ее вызывает главная панель с параметром - объектом GtkBox, вкуда плагин будет отрисовывать панельный контент
Переменные для работы плагина:
$location - место, куда будет выводиться плагин. menu - слева в районе меню, quicklaunch - чуть правее, content - в общей полосе панели задач, servlets - чуть правее, tray - справа где систрей


**/

class tray extends Plugin
{
private $css_provider, $style_context, $main_tray_box, $item, $TRAY_ITEM, $SERVICES, $conf, $conf_updated, $refresh_queue, $in_queue, $last_updated;
public $location = "tray";
public $width = 128;
private $dbus;
private $queue = false;
private $ignored_service;
private $sni_list;
private $css = "
#tray_item {background: none; border: none;}
#tray_item:hover {background: none; border: none;}
#message {color: #ff0000;}
";

private function apply_effects($gd, $width, $height) {

imagesetinterpolation($gd,IMG_GAUSSIAN);
imageantialias($gd, true);
if ($this->conf['performance_level']!=0) {
if ($this->conf['systray_icon_color']=="grayscale") {echo "GD: grayscaling\n"; imagefilter($gd, IMG_FILTER_GRAYSCALE);}
if ($this->conf['systray_icon_color']=="bw") {echo "GD: bwing\n";imagefilter($gd, IMG_FILTER_GRAYSCALE);imagefilter($gd, IMG_FILTER_CONTRAST,-155);}
if ($this->conf['systray_icon_color']=="movie") {echo "GD: moving\n";imagefilter($gd, IMG_FILTER_EDGEDETECT);}
if ($this->conf['systray_icon_shadow']=="1") {
$original = imagecreatetruecolor($width, $height);
imagealphablending($original, true);
imagesavealpha($original, true);
$t = imagecolorallocatealpha($original, 0, 0, 0, 127);
imagefill($original, 0, 0, $t);
imagecopy($original, $gd, 0, 0, 0, 0, $width, $height);
$shadow = imagecreatetruecolor($width, $height);
imagealphablending($shadow, true);
imagesavealpha($shadow, true);
$t1 = imagecolorallocatealpha($shadow, 0, 0, 0, 127);
imagefill($shadow, 0, 0, $t1);
imagecopy($shadow, $gd, 0, 0, 0, 0, $width, $height);
imagefilter($shadow, IMG_FILTER_GRAYSCALE);
imagefilter($shadow, IMG_FILTER_BRIGHTNESS,-150);
$result = imagecreatetruecolor($width+2, $height+2);
imagealphablending($result, true);
imagesavealpha($result, true);
$t2 = imagecolorallocatealpha($result, 0, 0, 0, 127);
imagefill($result, 0, 0, $t2);
imagecopy($result, $shadow , 2, 2, 0, 0, $width, $height);
imagecopy($result, $original , 0, 0, 0, 0, $width, $height);
$gd = $result;
imagedestroy($result);
imagedestroy($original);
imagedestroy($shadow);
}
}	
return $gd;	
}

private function new_png_from_pixmap($width,$height,$array)
{
	$pix = $array;
	$n = 0;
	$gd = imagecreatetruecolor($width, $height);
	imagesavealpha($gd, true);
	$trans_colour = imagecolorallocatealpha($gd, 0, 0, 0, 127);
	imagefill($gd, 0, 0, $trans_colour);
	for ($y = 0; $y <= $height-1; $y++) {
		for ($x = 0; $x <= $width-1; $x++) {
			$a = $pix[$n];
			$r = $pix[$n+1];
			$g = $pix[$n+2];
			$b = $pix[$n+3];
			$n = $n+4;
			$a = round($a/2);
			if ($a>127) {$a = 127;}
			$a=127-$a;
			$color = imagecolorallocatealpha($gd,$r,$g,$b,$a);
			imagesetpixel($gd, $x, $y, $color);
		}
		
	}
	$gd = $this->apply_effects($gd, $width, $height);
	ob_start();
	imagepng($gd);	
	$image_data = ob_get_clean(); // Это бинарные данные PNG
	imagedestroy($gd);
	$size = strlen(bin2hex($image_data))/2;
	$pixbuf = GdkPixbuf::new_from_bytes($image_data, $size*2);
	return $pixbuf;
}


private function dbus_read_item_data($item, $debug = false) {
	$dbus = new Ldbus(DBUS_BUS_SESSION);
	$dbus->message_new_method_call($item,"/StatusNotifierItem","org.freedesktop.DBus.Properties","Get"); 
	$dbus->message_append_args(DBUS_TYPE_STRING,"org.kde.StatusNotifierItem");
	$dbus->message_append_args(DBUS_TYPE_STRING,"IconPixmap");
	$message = $dbus->connection_send_with_reply_and_block();
	$array_iconpixbuf = json_decode($message, true);
	$dbus->message_unref(DBUS_INCOMING);
	$dbus->message_unref(DBUS_OUTGOING);
	$dbus->message_new_method_call($item,"/StatusNotifierItem","org.freedesktop.DBus.Properties","Get"); 
	$dbus->message_append_args(DBUS_TYPE_STRING,"org.kde.StatusNotifierItem");
	$dbus->message_append_args(DBUS_TYPE_STRING,"Title");
	$message = $dbus->connection_send_with_reply_and_block();
	$array_title = json_decode($message, true);
	// Валидация значений
	if ($array_iconpixbuf["message_type"]!=2) {echo "$item -> Seems not a SNI object \n"; $dbus->close();return false;}
	if (!is_array($array_iconpixbuf)) {echo "$item -> Unknown problem \n"; $dbus->close();return false;}
	//print_r($array_iconpixbuf);
	if (!is_numeric($array_iconpixbuf["arguments"][0]["value"][0][0])) {echo "$item -> Not a IconPixbuf \n"; $dbus->close();return false;}
	/*
	if (!is_array($array_iconpixbuf["arguments"][0]["value"][0])) {echo "$item -> Not a IconPixbuf \n"; $dbus->close();return false;}
	if (!is_numeric($array_iconpixbuf["arguments"][0]["value"][0][0])) {echo "$item -> Not have width\height \n"; $dbus->close();return false;}
	*/
	$array = [];
	$array["icon"]["width"] = $array_iconpixbuf["arguments"][0]["value"][0][0];
	$array["icon"]["height"] = $array_iconpixbuf["arguments"][0]["value"][0][1];
	$array["icon"]["argb"] = $array_iconpixbuf["arguments"][0]["value"][0][2];
	$array["title"] = $array_title["arguments"][0]["value"];
	$dbus->close();
	unset($dbus);
	return $array;
}

// Функция получает список SNI-сервисов
private function get_list_of_sni() {
//	echo "get_list_of_sni started\n";
	$array = [];
	$dbus = new Ldbus(DBUS_BUS_SESSION);
	// Получаем список активных сервисов
	$dbus->message_new_method_call("org.freedesktop.DBus","/org/freedesktop/DBus","org.freedesktop.DBus","ListNames");
	$x = json_decode($dbus->connection_send_with_reply_and_block(), true);
	if (!is_array($x)) {echo "$x \n";$dbus->close();return null;}
	$services = $x["arguments"][0];
	echo count($services)." elements to check\n";
	$dbus->message_unref(DBUS_INCOMING);
	$dbus->message_unref(DBUS_OUTGOING);
	// Пробегаемся по introspect каждого
	for ($i = 0; $i <= count($services)-1; $i++) {
		$service = $services[$i];
		if ($service=="") {continue;}
		if ((substr($service,0,1)!=":")or(!is_numeric(substr($service,1,1)))) {continue;}
		$data = null;
//		echo " Checking introspect for $service: ";
		$dbus->message_new_method_call($service,"/","org.freedesktop.DBus.Introspectable","Introspect");
		$data = $dbus->connection_send_with_reply_and_block();
		
		/*
		$dbus->message_new_method_call($service,"/","org.freedesktop.DBus.Introspectable","Introspect");
		$dbus->connection_send();
		$start_time = microtime(true);
		while(true) {
//			if (microtime(true) - $start_time >= 0.2)  {break;} // Выходим по таймауту в 0.2 с
			echo ".";
			if ($dbus->connection_pop_message()) {
				$data = $dbus->message_get_all();
				break;
			}
		}
		*/
	//	$dbus->message_unref(DBUS_INCOMING);
	//	$dbus->message_unref(DBUS_OUTGOING);
		if (isset($data)) {$data_array = json_decode($data,true);} else {continue;}
		if (is_array($data_array["arguments"][0])) {continue;}
		if ((is_array($data_array)) and ($data_array["message_type"]==2) and (substr_count($data_array["arguments"][0],"StatusNotifierItem")>0)) {
			$array[$service] = true;
//			echo " [ YES ]\n";
		} else {
//			echo " [ NO ]\n";
		}
		
	}
$dbus->close();
//echo "get_list_of_sni ended\n";
return $array;
}

private function get_service_status($service) {
if (isset($this->SERVICES[$service])) {return $this->SERVICES[$service];} else {return false;}
}

private function set_service_status($service, $status) {
$this->SERVICES[$service]=$status;
}

private function delete_not_exist() {
	foreach ($this->TRAY_ITEM as $key => $value) {
		// Если запись из уже нарисованных иконок трея, не совпадает с актуальной записью в d-bus, значит иконка была удалена
		if (!isset($this->sni_list[$key])) {
//			echo "----- Deleting icon for $key ----- \n";
			$this->delete_icon($key);
		}

	}
}


private function delete_icon($service) {
	unset($this->SERVICES[$service]);
	$xx = $this->TRAY_ITEM[$service]["tray_box"]->get_children();
	foreach ($xx as &$value) {
		$value->destroy();
	}
	$this->TRAY_ITEM[$service]["tray_box"]->destroy();
	$this->TRAY_ITEM[$service]["tray_button"]->destroy();
	unset($this->TRAY_ITEM[$service]);
}

private function draw_icon($service, $title, $pixbuf, $tooltip) {
	// Если иконка уже существует, то просто заменяем на ней иконку и тултип
	if (is_object($this->TRAY_ITEM[$service]["tray_button"])) {
		echo "draw icon UPDATE for $service \n";
		$xx = $this->TRAY_ITEM[$service]["tray_box"]->get_children();
		$xx[0]->destroy();
//		$pixbuf = $this->new_png_from_pixmap($pixmap);
		$img = GtkImage::new_from_pixbuf($pixbuf);
		$img->set_size_request(30, 30);
		$this->TRAY_ITEM[$service]["tray_box"]->add($img);
		$this->TRAY_ITEM[$service]["tray_button"]->set_tooltip_text($title);
		$this->TRAY_ITEM[$service]["tray_button"]->show_all();
		$this->TRAY_ITEM[$service]["tray_button"]->set_size_request(30, 30);
		$this->TRAY_ITEM[$service]["tray_button"]->set_has_tooltip(true);
		$this->TRAY_ITEM[$service]["tray_button"]->set_name("tray_item");
		return;
	}
	echo "draw icon INSERT for $service \n";
	$this->TRAY_ITEM[$service]["Title"]	= $title;
	//$pixbuf = $this->new_png_from_pixmap($pixmap);
	$img = GtkImage::new_from_pixbuf($pixbuf);
	$img->set_size_request(30, 30);
	$this->TRAY_ITEM[$service]["tray_button"] = new GtkButton();
	$this->TRAY_ITEM[$service]["tray_button"]->set_relief(GtkReliefStyle::NONE);
	$this->TRAY_ITEM[$service]["tray_box"] = new GtkBox(GtkOrientation::HORIZONTAL);
	$this->TRAY_ITEM[$service]["tray_box"]->set_size_request(30, 30);
	$this->TRAY_ITEM[$service]["tray_button"]->set_size_request(30, 30);
	$this->TRAY_ITEM[$service]["tray_button"]->set_has_tooltip(true);
	$this->TRAY_ITEM[$service]["tray_button"]->set_tooltip_text($title);
	$this->TRAY_ITEM[$service]["tray_button"]->set_name("tray_item");
	$this->TRAY_ITEM[$service]["tray_button"]->set_data("service", $service);
	$n = $this->TRAY_ITEM[$service]["tray_button"]->connect("button-release-event",function($button, $event) {
		$service = $button->get_data("service");
		echo "SRV: $service \n";
		$connect = $this->TRAY_ITEM[$service]["connect"];
		echo "Connect: $connect \n";
		print_r($button->get_children());
		$this->popup($button, $event);
		return false;
		});
	$this->TRAY_ITEM[$service]["connect"] = $n;
	$this->TRAY_ITEM[$service]["tray_box"]->add($img);
	$this->TRAY_ITEM[$service]["tray_button"]->add($this->TRAY_ITEM[$service]["tray_box"]);
	$this->main_tray_box->add($this->TRAY_ITEM[$service]["tray_button"]);
	//$this->TRAY_ITEM[$service]["tray_button"]->show();
	//$this->TRAY_ITEM[$service]["tray_box"]->show();
	//$img->show();
	$this->main_tray_box->show_all();
	unset($pixbuf);
	unset($img);
}


	private function popup($item, $event) {		
		$display = new GdkDisplay();
		$x=$display->get_mouse_positionX();
		$y=$display->get_mouse_positionY();
		$label = $item->get_data("service");
			if ($event->button->button == 1) {
				$this->dbus->gvariant_new_ii("(ii)",0,0);
				$x = $this->dbus->call_method("$label","/StatusNotifierItem","org.kde.StatusNotifierItem","Activate");
				$this->dbus->gvariant_free();
				//$dbus->close();
				unset($display);
				unset($dbus);
				return false;
			}
			if ($event->button->button == 3) {
				$dbus = new Ldbus(DBUS_BUS_SESSION);
				$dbus->message_new_method_call("$label","/StatusNotifierItem","org.kde.StatusNotifierItem","ContextMenu"); 
				// Методу передадим две переменных типа DBUS_TYPE_INT32
				$dbus->message_append_args(DBUS_TYPE_INT32,$x);
				$dbus->message_append_args(DBUS_TYPE_INT32,$y);
				$dbus->connection_send();
				unset($display);
				$dbus->message_unref(DBUS_INCOMING);
				$dbus->message_unref(DBUS_OUTGOING);
				$dbus->close();
				unset($dbus);
				return false;
			}
	}

public function dock($box) {
global $second_thread_channel;
$channel = $second_thread_channel["tray"];
$this->$thread_function = function ($var) use ($channel) {
$dbus = new Ldbus(DBUS_BUS_SESSION);
$rule = "type='signal',interface='org.kde.StatusNotifierItem',member='NewIcon'";
$dbus->add_match($rule);
$rule = "type='signal',interface='org.kde.StatusNotifierItem',member='NewTitle'";
$dbus->add_match($rule);
$rule = "type='signal',interface='org.freedesktop.DBus',member='NameOwnerChanged'";
$dbus->add_match($rule);
while(true) {
	usleep(25000);
	$out = [];
	if ($dbus->connection_pop_message()) {
		$message = json_decode($dbus->message_get_all(),true);
		if ($message["member"]=="NewIcon") {
			$out["NewIcon"] = $dbus->message_get_sender();
		}
		
		if ($message["member"]=="NewTitle") {
			$out["NewTitle"] = $dbus->message_get_sender();
		}
		
		if ($message["member"]=="NameOwnerChanged") {
			$out["NameOwnerChanged"] = $message;
		}
		
		$dbus->message_unref(DBUS_INCOMING);
		$dbus->message_unref(DBUS_OUTGOING);
	}
	$channel->send($out);
}

};
global $second_thread, $test, $second_thread_channel, $clientSocket, $serverSocket, $main_tray_box;
$this->css_provider = new GtkCssProvider();
$this->css_provider->load_from_data($this->css);
$this->style_context = new GtkStyleContext();
$this->style_context->add_provider_for_screen($this->css_provider, 600);
$this->main_tray_box = new GtkBox(GtkOrientation::HORIZONTAL);
$this->main_tray_box->set_halign(GtkAlign::END);
$this->main_tray_box->set_spacing(0);
$valid = true;
$main_tray_box = $this->main_tray_box;
$this->refresh_queue = false;

//$panel_thread1 = new Runtime();
//$param[1] = 123; // Int
//$param[2] = "Какое-то сообщение"; // String
$param = [];
$args[0] = $param;
$second_thread["tray"]->run($this->$thread_function, $args);

Gtk::timeout_add(350, function () {
	global $second_thread_channel;
	$response = $second_thread_channel["tray"]->recv();

	// Если второй поток прислал, что иконка или титл поменялся - перерисовываем иконку	
	if ((isset($response["NewIcon"])) or (isset($response["NewTitle"]))) {
		$this->conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/supreme.conf");
		echo "[NewIcon \ NewTitle received]\n";
		$service = $response["NewIcon"];
		$data = $this->dbus_read_item_data($service);
		if (is_numeric($data["icon"]["width"])) {
			echo "Refresing new icon for $service \n";
			$pixbuf = $this->new_png_from_pixmap($data["icon"]["width"], $data["icon"]["height"], $data["icon"]["argb"]);
			$title = $data["title"];
			$this->draw_icon($service, $title, $pixbuf, "");
		} else {echo "Error reading GetAll\n";}
		
	}	
	// Если второй поток прислал, что состояние шины поменялось - перерисовываем заново иконки		
	if (isset($response["NameOwnerChanged"])) {
		$this->refresh_queue = true;
	}
	return true;
	});


Gtk::timeout_add(1000, function () { // Функция для перерисовки трея по "очереди", чтобы избежать миганий
	if (time()<$this->last_updated+2) {echo "Too frequesntly \n";$this->refresh_queue = false;return true;}
	$this->last_updated = time();
	if ($this->in_queue) {return true;}
	if (!$this->refresh_queue) {return true;}
	$this->in_queue = true;
	$old_sni = $this->sni_list;
	$this->sni_list = $this->get_list_of_sni();
	// Обновляем элементы трея.
	// Поскольку функция $this->draw_icon сама проверяет, добавлять или обновлять элемент - специальных действий делать не надо
	foreach ($this->sni_list as $key => $value) {
//		if (isset($this->TRAY_ITEM[$key])) {continue;} // Если треевый элемент для этого SNI существует, тогда просто пропускаем. Иконки меняются по 
		$data = $this->dbus_read_item_data($key);
		$pixbuf = $this->new_png_from_pixmap($data["icon"]["width"], $data["icon"]["height"], $data["icon"]["argb"]);
		$title = $data["title"];
		echo "+++++ Drawing icon for $title ($key) ++++++ \n";
		$this->draw_icon($key, $title, $pixbuf, "");
	}
	
	$this->delete_not_exist();	
	
	
	
	$this->refresh_queue = false;
	$this->in_queue = false;
	return true;
});

Gtk::timeout_add(400, function () {
$old_conf_updated = $this->conf_updated;
clearstatcache();
$this->conf_updated = filemtime("/home/" . $_SERVER["USER"] . "/.config/supreme.conf");	
	if ($old_conf_updated != $this->conf_updated) {
		echo "[Changeconf received]\n";
		$this->conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/supreme.conf");
		$this->refresh_queue = true;
	}
return true;
});

$box->add($this->main_tray_box);
$box->show_all();
}
}
?>
