#!/system/php/bin/php
<?php
global $current_directory; // Текущая директория для навигации
global $directory_index, $history_dir;
global $rightbox, $url_entry;
global $files_array1; // Глобальный массив считанных файлов (для первой панели)
global $img_array, $is_prev_queue, $img_index;
global $mime_apps, $open_apps;
include_once ("lib.php");
$is_prev_queue = false;
include_once ("/system/supreme/core/core.php");
Gtk::init();
function GtkWindowDestroy($widget = NULL, $event = NULL) {
	Gtk::main_quit();
}
// =================== Функция PROCESS_ACTIVATE обработки двойного щелчка на файле ==================================
function process_activate($index) {
	global $files_array1, $rightbox, $current_directory, $open_apps, $win;
	echo "[process_activate] \n";
	$conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/explorer.conf");
	if ($files_array1[$index]['type'] == 'directory') {
		cd($files_array1[$index]['realname']);
		for ($i = 0;$i <= count($files_array1) - 1;$i++) {
			unset($files_array1[$i]);
		}
		$files_array1 = read_files($current_directory, "name");
		draw_files($files_array1, $rightbox);
		return true;
	}
	if ($files_array1[$index]['type'] == 'file') { // Открываем как файл
		$mime = $files_array1[$index]["mime"];
		$fullpath = $files_array1[$index]["fullpath"];
		$default_app = $conf["override_mime_$mime"];
		if ($default_app!="") { // Если приложение по умолчанию установлено
			echo "Default app SET, so running \n";
			$src = $open_apps[$default_app]["exec"];
			$exec = d2s($src, $fullpath);
			execute($exec);
			return true;
		}
		$mimeapps = array();
		$mimeapps = perform_mime_apps();
		//print_r($mimeapps);
		for ($i = 0;$i <= count($mimeapps) - 1;$i++) {
			if (isset($mimeapps[$i]["$mime"])) {
				$exec = $mimeapps[$i]["$mime"]["exec"];break;
			}
		}
		
		if (isset($exec)) {
			$exec = d2s($exec, $fullpath);
			echo "Executing $exec ... \n";
			execute($exec);
			return true;
		}
		if (is_executable($fullpath)) {
			execute($fullpath);
			return true;
		}
		// Если файл не был открыт предыдущими способами - даем последнюю попытку, спрашиваем чем его запустить
		$app_window = new GtkWindow();
		$app_window->set_modal(true);
		$app_window->set_size_request(400, 200);
		$app_window->set_decorated(false);
		$app_window->set_transient_for($app_window);
		$app_window->set_position(4);
		$app_window->set_data("index", $index);
		$app_window->set_transient_for($win);
	//	$app_window->set_data("use_as_default","0");
		$app_box = new GtkBox(GtkOrientation::VERTICAL, 5);
		$app_box->set_name("main");
		$label = new GtkLabel("\nНеизвестный тип файла\n\n<b>Выберите программу, которой хотите открыть этот файл</b>\n");
		$label->set_use_markup(true);
		$app_box->add($label);
		$scrolled_app = new GtkScrolledWindow();
		$scrolled_app->set_policy(GtkPolicyType::AUTOMATIC, GtkPolicyType::AUTOMATIC);
		$scrolled_app->set_size_request(320,240);
		$app_flowbox = new GtkFlowBox();
		$app_flowbox->set_activate_on_single_click(true);
		ksort($open_apps);
		$n=0;
		foreach ($open_apps as $app) {
			$appname = $app["name"];
			if ($app["exec"]!="") {
				$button = new GtkBox(GtkOrientation::HORIZONTAL, 5);
				$image = GtkImage::new_from_icon_name($app["icon"],4);
				$image->set_pixel_size(16);
				$label = new GtkLabel("$appname");
				$label->set_valign(1);
				$button->add($image);
				$button->add($label);
				$app_flowbox->insert($button, $n);
				$child = $app_flowbox->get_child_at_index($n);
				$child->set_data("name",$appname);
				$n++;
			}
		}
		$app_flowbox->connect("child-activated", function ($widget, $child) {
				$appname = $child->get_data("name");
				$x = $child->get_parent()->get_parent()->get_parent()->get_parent()->get_parent();
				$x->set_data("application",$appname);
				});
		$scrolled_app->add($app_flowbox);
		$app_box->add($scrolled_app);
		$bboxes = new GtkBox(GtkOrientation::HORIZONTAL, 5);
		$button = GtkButton::new_with_label("Отменить");
		$button->connect("clicked", function ($widget) {
			$widget->get_parent()->get_parent()->get_parent()->destroy();			
		});
		$bboxes->add($button);
		$button = GtkButton::new_with_label("Открыть");
		$button->connect("clicked", function ($widget) {
			$x = $widget->get_parent()->get_parent()->get_parent(); // Получаем объект GtkWindow
			$appname = $x->get_data("application");
			$index = $x->get_data("index");
			$save = $x->get_data("use_as_default");
			$x->destroy();
			openwith($index, $appname, $save);
		});
		$bboxes->add($button);
		$app_box->add($bboxes);
		$app_window->add($app_box);
		$app_window->show_all();
		
		
	}
}
// =================== Функция READ_FILES чтения списка файлов из текущей директории ================================
function read_files($dir, $sort) {
	$conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/explorer.conf");
	$sort = $conf['sort_files_by'];
	$files = scandir($dir);
	$index = 0;
	// Читаем MIME типы в системе
	$fp = @fopen("/usr/share/mime/globs", "r");
	while (($buffer = fgets($fp, 4096)) !== false) {
		$x = explode(":", $buffer);
		if (isset($x[1])) {
			$y = explode("*.", $x[1]);
			if (isset($y[1])) {
				$mime_ext[trim($y[1]) ] = trim($x[0]);
			}
		}
	}
	fclose($fp);
	// Читаем иконки MIME типов в системе
	$c = file_get_contents("/usr/share/mime/packages/freedesktop.org.xml");
	$xml = simplexml_load_string($c);
	$json = json_encode($xml);
	$array = json_decode($json, TRUE);
	for ($i = 0;$i <= count($array['mime-type']) - 1;$i++) {
		$mime = $array['mime-type'][$i]['@attributes']['type'];
		if (array_key_exists("generic-icon", $array['mime-type'][$i])) {
			$icon = $array['mime-type'][$i]['generic-icon']['@attributes']['name'];
		}
		$mime_icon[$mime] = $icon;
	}
	unset($array);
	echo "icons readed in" . microtime(true) - $st . " mks \n";
	foreach ($files as & $value) {
		if (($value != ".") and ($value != "..")) {
			$array[$index]["lowername"] = mb_strtolower($value);
			$array[$index]["realname"] = $value;
			$array[$index]["directory"] = $dir;
			$array[$index]["mtime"] = filemtime($dir . "/" . $value);
			$array[$index]["fullpath"] = $dir . "/" . $value;
			$array[$index]["md5"] = md5($dir . "/" . $value);
			if (is_link($dir . "/" . $value)) {
				$array[$index]["symlink"] = true;
			}
			if (is_dir($dir . "/" . $value)) {
				$array[$index]["type"] = "directory";
				$array[$index]["icon"] = "folder";
				$array[$index]["size"] = 0;
			}
			else {
				$array[$index]["extension"] = pathinfo($dir . "/" . $value, PATHINFO_EXTENSION);
				if (isset($mime_ext[pathinfo($dir . "/" . $value, PATHINFO_EXTENSION) ])) {
					$array[$index]["mime"] = $mime_ext[pathinfo($dir . "/" . $value, PATHINFO_EXTENSION) ];
				}
				if (isset($array[$index]["mime"])) {
					$x = trim(str_replace("/", "-", $array[$index]["mime"]));
				}
				$array[$index]["icon"] = "$x";
				if ($x == "") {
					$array[$index]["icon"] = "sound";
				} // Fallback - иконка
				$array[$index]["type"] = "file";
				$array[$index]["size"] = explorer_get_file_size($dir . "/" . $value);
			}
			$index++;
		}
	}
	if ($sort == "name") {
		usort($array, 'compareByName');
		usort($array, 'compareByType');
	}
	if ($sort == "type") {
		usort($array, 'compareByType');
		usort($array, 'compareByType');
	}
	if ($sort == "date") {
		usort($array, 'compareByDate');
		usort($array, 'compareByType');
	}
	if ($sort == "size") {
		usort($array, 'compareBySize');
		usort($array, 'compareByType');
	}
	return $array;
}
// =============== Функция DRAW_FILES отображает файлы из массива =====================
function draw_files($array, $widget) {
	global $url_entry, $current_directory, $img_array, $img_index, $files_array1;
	$files_array1 = $array;
	$conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/explorer.conf");
//	print_r($conf);
	// Чистим предыдущие элементы нашего виджета
	$children = $widget->get_children();
	if (is_array($children)) {
		foreach ($children as & $value) {
			$value->destroy();
		}
	}
	$scrolled_window = new GtkScrolledWindow();
	$scrolled_window->set_policy(GtkPolicyType::AUTOMATIC, GtkPolicyType::AUTOMATIC);
	$scrolled_window->set_min_content_width(320);
	$scrolled_window->set_hexpand(true); // Умеем расширяться по мере расширения окна
	$scrolled_window->set_propagate_natural_width(false);
	$scrolled_window->set_propagate_natural_height(true);
	$scrolled_window->set_size_request(640,480);
	$iconview = new GtkIconView();
	$iconview->set_selection_model(3); //GtkSelectionMode::GTK_SELECTION_MULTIPLE
	$iconview->set_pixbuf_column(1);
	$iconview->set_text_column(0);
	$iconview->set_size_request(-1,-1);
	$iconview->set_hexpand(false);
	
	$store = new GtkListStore(GObject::TYPE_STRING, GDK::TYPE_PIXBUF);
	$iconview->set_model($store);
	$icon_theme = GtkIconTheme::get_default();


	$iconview->connect("button-press-event", function ($widget, $event) {
		$index = $widget->get_path_at_pos($event->button->x,$event->button->y);
		if (($event->type==5) and ($event->button->button==1)and($index!="")) { // Двойной щелчок на объекте
			process_activate($index);
			return false;
		}
		global $files_array1;
		//$x = $widget->get_selected_items(); // Через жопу, и так быть не должно, но оно возвращает список индексов
		print_r($event);
	});
	

	$iconview->connect("button-release-event", function ($widget, $event) {
		$index = $widget->get_path_at_pos($event->button->x,$event->button->y);
		global $files_array1;
		//$x = $widget->get_selected_items(); // Через жопу, и так быть не должно, но оно возвращает список индексов
		print_r($event);
		if (($event->type==7) and ($event->button->button==3)and($index!="")) { // Правая кнопка на объекте
			$widget->select_path($index);
			draw_context_menu_file($index);
			return false;
		}
		
		if (($event->type==7) and ($event->button->button==3)and($index=="")) { // Правая кнопка на пустоте
			draw_context_menu_empty();
			return false;
		}
	});

	$ics = $icon_theme->list_icons();
	//print_r($ics);
	$event_box = new GtkeventBox();
	$event_box->set_visible_window(true);
	$url_entry->set_text($current_directory);
	$img_index = 0;
	$icon_size = $conf["view_as"];
	for ($i = 0;$i <= count($array) - 1;$i++) {
		//echo "ICON: ".$icon_theme->has_icon($array[$i]["icon"])." (".$array[$i]["icon"].")\n";
		
		$thumb = false;
		if (($array[$i]["type"]=="file") and (is_image($array[$i]["fullpath"])) and (is_file($_SERVER['HOME'] . "/.cache/thumbnails/$icon_size/" . $array[$i]["md5"] . ".png"))) { // Если превьюха найдена
			$pixbuf = GdkPixbuf::new_from_file_at_scale($_SERVER['HOME'] . "/.cache/thumbnails/$icon_size/" . $array[$i]["md5"] . ".png", -1, -1, true);
			$thumb = true;
		} else  {
			$pixbuf = $icon_theme->load_icon($array[$i]["icon"] ,48);
		}

		$display_name = $array[$i]["realname"];
		$iter = $store->append(["$display_name",$pixbuf]);	
		if ((!$thumb)and(is_image($array[$i]["realname"]))) {
			echo "Perform thumb for $display_name and $icon_size\n";
			echo $_SERVER['HOME'] . "/.cache/thumbnails/$icon_size/" . $array[$i]["md5"] . ".png\n";
			
			$img_array[$img_index]["source"] = $array[$i]["fullpath"];
			$img_array[$img_index]["md5"] = $array[$i]["md5"];
			$img_array[$img_index]["size"] = $icon_size;
			$img_array[$img_index]["iter"] = $iter;
			$img_array[$img_index]["store"] = $store;
			$img_index++;
		}
		//$store->set_value($iter, 0, "test");
		//$pixbuf1 = GdkPixbuf::new_from_file_at_scale("/home/ntfs/Downloads/free-icon-battery-9138074.png", -1, -1, true);
		//$store->set_value($iter, 1, $pixbuf1);
		
		
		//$z = $iter->get_instance();
		//print_r($z);
		//echo "$display_name \n";
		/*
		$file_item_box = new GtkBox(GtkOrientation::VERTICAL, 1);
		$file_item_box->set_name("red");
		$file_item_box->set_vexpand(false);
		$file_item_box->set_homogeneous(false);
		$file_item_button = new GtkButton();
		$file_item_button->set_name("green");
		$file_item_button->set_vexpand(false);
		$file_item_button->set_relief(GtkReliefStyle::NONE);
		$image = GtkImage::new_from_icon_name($array[$i]["icon"], -1); // 6 - для нормального размера
		if ($conf["view_as"] == "small") {
			$image->set_pixel_size(48);
			$size = "normal";
		}
		if ($conf["view_as"] == "large") {
			$image->set_pixel_size(128);
			$size = "large";
		}
		if ($array[$i]["type"] == "file") {
			$ext = $array[$i]["extension"];
			if (($ext == "jpg") or ($ext == "bmp") or ($ext == "png")) {
				if (is_file($_SERVER['HOME'] . "/.cache/thumbnails/$size/" . $array[$i]["md5"] . ".png")) {
					$pixbuf = GdkPixbuf::new_from_file_at_scale($_SERVER['HOME'] . "/.cache/thumbnails/$size/" . $array[$i]["md5"] . ".png", -1, -1, true);
					$image->set_from_pixbuf($pixbuf);
				}
				else {
					$img_index++;
					$img_array[$img_index]["source"] = $array[$i]["fullpath"];
					$img_array[$img_index]["md5"] = $array[$i]["md5"];
					$img_array[$img_index]["widget"] = $image;
					$img_array[$img_index]["size"] = $size;
				}
			}
		}
		$display_name = $array[$i]["realname"];
		if (mb_strlen($display_name) > 32) {
			$first15 = mb_substr($display_name, 0, 25);
			$last15 = mb_substr($display_name, -7);
			$display_name = $first15 . ".." . $last15;
		}
		$display_name = substr_replace($display_name, "\n", 16, 0);
		$display_name = substr_replace($display_name, "\n", 32, 0);
		$label = new GtkLabel($display_name);
		//$file_item_box->add($image);
		//$file_item_box->add($label);
		//$file_item_button->add($file_item_box);
		$fullpath =  $array[$i]["fullpath"];
		if (isset($conf["marked_green_$fullpath"])) {
			$file_item_button->set_name("green");
		}
			if (isset($conf["marked_red_$fullpath"])) {
			$file_item_button->set_name("red");
		}
			if (isset($conf["marked_blue_$fullpath"])) {
			$file_item_button->set_name("blue");
		}
		
		$flowbox->insert($file_item_button, $i);
		$child = $flowbox->get_child_at_index($i);
		$child->set_name("$i");
		$child->set_hexpand(false);
		$child->set_vexpand(false);
		//$child->set_homogeneous(false);
		$file_item_button->connect("button-press-event", function ($widget, $event) {
			$index = $widget->get_parent()->get_name();
			$flowbox = $widget->get_parent()->get_parent();
			echo "FLOWBOX \n";
			print_r($event);
			if (($event->button->button == 1) and ($event->button->type == 5)) { // Двойной щелчок ЛКМ на объекте
				process_activate($index);
			}
			if (($event->button->button == 1) and ($event->button->type == 4)) { // Одинарный щелчок ЛКМ на объекте
				$child = $flowbox->get_child_at_index($index);
				$flowbox->unselect_all();
				$flowbox->select_child($child);
			}
			return true;
		});
		$file_item_button->connect("button-release-event", function ($widget, $event) {
			if ($event->button->button == 3) { // Одинарный щелчок ПКМ на объекте
				$flowbox = $widget->get_parent()->get_parent();
				$index = $widget->get_parent()->get_name();
				$child = $flowbox->get_child_at_index($index);
				$childs = $flowbox->get_selected_children();
				echo "CHILDS: ";
				print_r($childs);
				exit();
				$flowbox->select_child($child);
				draw_context_menu_file($index);
			}
			return true;
		});
		*/
	}
//	$iconview->select_all();
//	$event_box->set_above_child(false);
//	$event_box->connect("button-press-event", function ($widget, $event) {
//		if (($event->button->button == 1) and ($event->button->type == 4)) { // Одинарный щелчок ЛКМ на пустом месте
//			$children = $widget->get_children();
//			$children[0]->unselect_all();
//		}
//		echo "EVENTBOX \n";
		//print_r($event);
//		return false;
//	});
//	$event_box->connect("button-release-event", function ($widget, $event) {
		//	return false;
		//print_r($widget->get_name());
//		if ($event->button->button == 3) { // Одинарный щелчок ПКМ на пустом месте
//			draw_context_menu_empty();
//			return false;
//		}
//		return false;
//	});
	//$event_box->add($iconview);
	$scrolled_window->add($iconview);
	$iconview->show_all();
	$widget->add($scrolled_window);
	$widget->show_all();
	
	Gtk::timeout_add(250, function () {
		global $img_array;
		return draw_prev($img_array);
	});
	
}
// =================== Функция DRAW_CONTEXT_MENU_EMPTY отображает контекстно меню нажатия на пустом месте ================================
function draw_context_menu_empty() {
	$conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/explorer.conf");
	$sort = $conf['sort_files_by'];
	$menu = new GtkMenu();
	$menu_item = GtkMenuItem::new_with_label("Создать каталог");
	$menu->append($menu_item);
	$menu_item = GtkMenuItem::new_with_label("Создать файл");
	$menu->append($menu_item);
	$menu->append(new GtkSeparatorMenuItem());
	$menu_item = GtkMenuItem::new_with_label("Сортировать по");
	$menu_item->set_sensitive(false);
	$menu->append($menu_item);
	$menu_item = GtkMenuItem::new_with_label("Имени");
	if ($sort == "name") {
		$menu_item->set_name("bold");
	}
	$menu_item->connect("activate", function ($widget) {
		global $current_directory, $rightbox;
		echo "123";
		write_parameter("/home/" . $_SERVER["USER"] . "/.config/explorer.conf", "sort_files_by", "name");
		unset($files_array1);
		$files_array1 = read_files($current_directory, "name");
		draw_files($files_array1, $rightbox);
	});
	$menu->append($menu_item);
	$menu_item = GtkMenuItem::new_with_label("Типу");
	if ($sort == "type") {
		$menu_item->set_name("bold");
	}
	$menu_item->connect("activate", function ($widget) {
		global $current_directory, $rightbox;
		echo "123";
		write_parameter("/home/" . $_SERVER["USER"] . "/.config/explorer.conf", "sort_files_by", "type");
		unset($files_array1);
		$files_array1 = read_files($current_directory, "type");
		draw_files($files_array1, $rightbox);
	});
	$menu->append($menu_item);
	$menu_item = GtkMenuItem::new_with_label("Дате");
	$menu_item->connect("activate", function ($widget) {
		global $current_directory, $rightbox;
		echo "123";
		write_parameter("/home/" . $_SERVER["USER"] . "/.config/explorer.conf", "sort_files_by", "date");
		unset($files_array1);
		$files_array1 = read_files($current_directory, "date");
		draw_files($files_array1, $rightbox);
	});
	if ($sort == "date") {
		$menu_item->set_name("bold");
	}
	$menu->append($menu_item);
	$menu_item = GtkMenuItem::new_with_label("Размеру");
	$menu_item->connect("activate", function ($widget) {
		global $current_directory, $rightbox;
		echo "123";
		write_parameter("/home/" . $_SERVER["USER"] . "/.config/explorer.conf", "sort_files_by", "size");
		unset($files_array1);
		$files_array1 = read_files($current_directory, "size");
		draw_files($files_array1, $rightbox);
	});
	if ($sort == "size") {
		$menu_item->set_name("bold");
	}
	$menu->append($menu_item);
	$menu->append(new GtkSeparatorMenuItem());
	$menu_item = GtkMenuItem::new_with_label("Выделить все");
	$menu->append($menu_item);
	$menu_item = GtkMenuItem::new_with_label("Вставить");
	$menu->append($menu_item);
	$menu->append(new GtkSeparatorMenuItem());
	$menu_item = GtkMenuItem::new_with_label("Свойства каталога");
	$menu->append($menu_item);
	$menu->show_all();
	$menu->popup_at_pointer();
}
// =================== Функция DRAW_CONTEXT_MENU_FILE отображает контекстное меню нажатия на файле ================================
function draw_context_menu_file($index) {
	global $files_array1, $mime_apps;
	$fullpath =  $files_array1[$index]["fullpath"];
	print_r($mime_apps);
	$mime =  $files_array1[$index]["mime"];
	$conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/explorer.conf");
	$menu = new GtkMenu();
	$menu_item = GtkMenuItem::new_with_label("Открыть", FALSE);
	$menu_item->set_data("index", "$index");
	$menu_item->connect("activate", function ($widget) {
		$index = $widget->get_data("index");
		process_activate($index);
	});
	$menu->append($menu_item);
	$default_app = $conf["override_mime_$mime"];
	if ((is_array($mime_apps))and($mime!="")) {
		$menu_item = GtkMenuItem::new_with_label("Открыть с помощью", FALSE);
		$menu_item->set_sensitive(false);
		$menu->append($menu_item);
		for ($i = 1;$i <= count($mime_apps) - 1;$i++) {
			if(isset($mime_apps[$i][$mime])) {
				$menu_item = GtkMenuItem::new_with_label($mime_apps[$i][$mime]["name"], FALSE);
				if ($default_app == $mime_apps[$i][$mime]["name"]) {$menu_item->set_name("bold");}
				$menu->append($menu_item);
			}
			
		}
	$menu_item = GtkMenuItem::new_with_label("Выбрать программу", FALSE);
	$menu_item->set_data("mime", "$mime");
	$menu_item->set_data("index", "$index");
	$menu_item->connect("activate", function ($widget) {
		global $open_apps, $win;
		$mime = $widget->get_data("mime");
		$app_window = new GtkWindow();
		$app_window->set_modal(true);
		$app_window->set_size_request(400, 200);
		$app_window->set_decorated(false);
		$app_window->set_transient_for($app_window);
		$app_window->set_position(4);
		$app_window->set_data("index", $widget->get_data("index"));
		$app_window->set_transient_for($win);
		$app_window->set_data("use_as_default","0");
		$app_box = new GtkBox(GtkOrientation::VERTICAL, 5);
		$app_box->set_name("main");
		$label = new GtkLabel("\n<b>Выберите программу, которой хотите открыть этот файл</b>\n");
		$label->set_use_markup(true);
		$app_box->add($label);
		$scrolled_app = new GtkScrolledWindow();
		$scrolled_app->set_policy(GtkPolicyType::AUTOMATIC, GtkPolicyType::AUTOMATIC);
		$scrolled_app->set_size_request(320,240);
		$app_flowbox = new GtkFlowBox();
		$app_flowbox->set_activate_on_single_click(true);
		ksort($open_apps);
		$n=0;
		foreach ($open_apps as $app) {
			$appname = $app["name"];
			if ($app["exec"]!="") {
				$button = new GtkBox(GtkOrientation::HORIZONTAL, 5);
				$image = GtkImage::new_from_icon_name($app["icon"],4);
				$image->set_pixel_size(16);
				$label = new GtkLabel("$appname");
				$label->set_valign(1);
				$button->add($image);
				$button->add($label);
				$app_flowbox->insert($button, $n);
				$child = $app_flowbox->get_child_at_index($n);
				$child->set_data("name",$appname);
				$n++;
			}
		}
		$app_flowbox->connect("child-activated", function ($widget, $child) {
				$appname = $child->get_data("name");
				$x = $child->get_parent()->get_parent()->get_parent()->get_parent()->get_parent();
				$x->set_data("application",$appname);
				});
		$scrolled_app->add($app_flowbox);
		$app_box->add($scrolled_app);
		$bboxes = new GtkBox(GtkOrientation::HORIZONTAL, 5);
		$alwaysuse = GtkCheckButton::new_with_label("Всегда использовать для открытия файлов этого типа");
		$alwaysuse->connect("toggled", function ($widget) {
			$x = $widget->get_parent()->get_parent()->get_parent();
			$x->set_data("use_as_default","".$widget->get_active()."");
		});
		$bboxes->add($alwaysuse);
		$button = GtkButton::new_with_label("Отменить");
		$button->connect("clicked", function ($widget) {
			$widget->get_parent()->get_parent()->get_parent()->destroy();			
		});
		$bboxes->add($button);
		$button = GtkButton::new_with_label("Выбрать");
		$button->connect("clicked", function ($widget) {
			$x = $widget->get_parent()->get_parent()->get_parent(); // Получаем объект GtkWindow
			$appname = $x->get_data("application");
			$index = $x->get_data("index");
			$save = $x->get_data("use_as_default");
			$x->destroy();
			openwith($index, $appname, $save);
		});
		$bboxes->add($button);
		$app_box->add($bboxes);
		$app_window->add($app_box);
		$app_window->show_all();
	});
	$menu->append($menu_item);	
		
	}
	
	$menu->append(new GtkSeparatorMenuItem());
	$menu_colors = new GtkMenu();
	$menu_item = GtkMenuItem::new_with_label("Цветовые метки", TRUE);
	$menu_item->set_submenu($menu_colors);
	//$menu_item->set_sensitive(false);
	$menu->append($menu_item);
	$menu_item = GtkMenuItem::new_with_label("Пометить", TRUE);
	$menu_item->set_sensitive(false);
	$menu_colors->append($menu_item);
	$menu_item = GtkMenuItem::new_with_label("<span foreground=\"red\">█</span> Красным", TRUE);
	$menu_item->set_data("index", "$index");
	$menu_item->connect("activate", function ($widget) {
		$index = $widget->get_data("index");
		set_color_label($index,"red");
	});
	$menu_colors->append($menu_item);
	$menu_item = GtkMenuItem::new_with_label("<span foreground=\"green\">█</span> Зеленым", TRUE);
	$menu_item->set_data("index", "$index");
	$menu_item->connect("activate", function ($widget) {
		$index = $widget->get_data("index");
		set_color_label($index,"green");
	});
	$menu_colors->append($menu_item);
	$menu_item = GtkMenuItem::new_with_label("<span foreground=\"blue\">█</span> Синим", TRUE);
	$menu_item->set_data("index", "$index");
	$menu_colors->append($menu_item);
	$menu_item->connect("activate", function ($widget) {
		$index = $widget->get_data("index");
		set_color_label($index,"blue");
	});
	if ((isset($conf["marked_red_$fullpath"])) or (isset($conf["marked_green_$fullpath"])) or (isset($conf["marked_blue_$fullpath"])))	{
		$menu_item = GtkMenuItem::new_with_label("Убрать цветовую метку");
		$menu_item->set_data("index", "$index");
		$menu_item->connect("activate", function ($widget) {
			$index = $widget->get_data("index");
			set_color_label($index,"none");
		});
		$menu_colors->append($menu_item);
	}
	$menu->append(new GtkSeparatorMenuItem());
	$menu->show_all();
	$menu->popup_at_pointer();
}

function openwith($index, $appname, $save) {
	global $files_array1, $open_apps;
	$appexec = d2s($open_apps[$appname]["exec"],$files_array1[$index]["fullpath"]);
	execute("$appexec");
	if ($save==1) {
		$mime = $files_array1[$index]["mime"];
		$entry = "override_mime_$mime";
		echo "Saving $appname to DB for $mime \n";
		delete_parameter("/home/" . $_SERVER["USER"] . "/.config/explorer.conf","$entry");
		write_parameter("/home/" . $_SERVER["USER"] . "/.config/explorer.conf","$entry","$appname");
		}
}

include_once ("css.php");

			// Сканируем /usr/share/applications и формируем массив для open with
			$scan = scandir("/usr/share/applications/");
			$n = 0;
			foreach ($scan as $file) {
				$ini = pif("/usr/share/applications/$file", array("Desktop Entry"));
				$mime = $ini["Desktop Entry"]["MimeType"];
				$name = $ini["Desktop Entry"]["Name"];
				$exec = $ini["Desktop Entry"]["Exec"];
				$icon = $ini["Desktop Entry"]["Icon"];
				$no = $ini["Desktop Entry"]["NoDisplay"];
				if ($no=="true") {continue;}
				
				$open_apps[$name]["exec"] = $exec;
				$open_apps[$name]["icon"] = $icon;
				$open_apps[$name]["name"] = $name;
				if (substr_count($mime, ";") > 0) {
					$x = explode(";", $mime);
					for ($i = 0;$i <= count($x) - 1;$i++) {
						$n++;
						if ($x[$i] != "") {
							$mime_apps[$n][trim($x[$i]) ]["name"] = $name;
							$mime_apps[$n][trim($x[$i]) ]["exec"] = $exec;
							$mime_apps[$n][trim($x[$i]) ]["icon"] = $icon;
						}
					}
				}
				else {
					$n++;
					$mime_apps[$n][trim($mime) ]["name"] = $name;
					$mime_apps[$n][trim($mime) ]["exec"] = $exec;
					$mime_apps[$n][trim($mime) ]["icon"] = $icon;
				}
			}

$win = new GtkWindow();
$css_provider = new GtkCssProvider();
$css_provider = new GtkCssProvider();
$css_provider->load_from_data($css);
$style_context = new GtkStyleContext();
$style_context->add_provider_for_screen($css_provider, 600);
$win->set_default_size(800, 600);
$win->connect("destroy", "GtkWindowDestroy");
$win->set_hexpand(true);
$win->set_resizable(true);
$win->set_icon_name("folder");
$win->set_title("Файловый менеджер");
$mainbox = new GtkBox(GtkOrientation::VERTICAL, 0); // Общий бокс
$mainbox->set_name("main");
$topbox = new GtkBox(GtkOrientation::HORIZONTAL, 0); // Верхний бокс
$topbox->set_size_request(-1, 10);
$topbox->set_homogeneous(false);
$centerbox = new GtkBox(GtkOrientation::HORIZONTAL, 0); // Общий бокс
$leftbox = new GtkBox(GtkOrientation::VERTICAL, 0); // Левый бокс с менюхами
$rightbox = new GtkBox(GtkOrientation::VERTICAL, 0); // Правый бокс с файлами
$bottombox = new GtkBox(GtkOrientation::VERTICAL, 0); // Верхний бокс
$bottombox->set_size_request(-1, 50);
$operations_box = new GtkBox(GtkOrientation::HORIZONTAL, 0);
$bottombox->add($operations_box);
$leftbox->set_name("leftbox");
$rightbox->set_name("rightbox");
$leftbox->set_size_request(100, -1);
$rightbox->set_size_request(600, -1);
$centerbox->set_homogeneous(false);
$leftbox->set_homogeneous(false);
$rightbox->set_homogeneous(false);
$leftbox->set_halign(4);
$rightbox->set_hexpand(true);
$rightbox->set_vexpand(false);
$label = new GtkLabel("Файл Правка Итд ");
$topbox->add($label);
// Кнопка .. (вверх)
$up_button = new GtkButton();
$up_button->set_image(GtkImage::new_from_icon_name("up", 2));
$up_button->connect("clicked", function ($widget) { // connect menu to event activate
	global $current_directory, $rightbox, $files_array1;
	if ($current_directory != "/") {
		cd("..");
		unset($array);
		$files_array1 = read_files($current_directory, "name");
		draw_files($files_array1, $rightbox);
	}
});
$topbox->add($up_button);
// Кнопка мелкими иконками
$view_small_button = new GtkButton();
$view_small_button->set_image(GtkImage::new_from_icon_name("view-group", 2));
$view_small_button->set_has_tooltip(true);
$view_small_button->set_tooltip_text("Отображение маленькими иконками");
$view_small_button->connect("clicked", function ($widget) { // connect menu to event activate
	global $current_directory, $rightbox, $files_array1;
	write_parameter("/home/" . $_SERVER["USER"] . "/.config/explorer.conf", "view_as", "normal");
	$files_array1 = read_files($current_directory, "name");
	draw_files($files_array1, $rightbox);
});
$topbox->add($view_small_button);
// Кнопка крупными иконками
$view_large_button = new GtkButton();
$view_large_button->set_image(GtkImage::new_from_icon_name("view-list-icons", 2));
$view_large_button->set_has_tooltip(true);
$view_large_button->set_tooltip_text("Отображение большими иконками");
$view_large_button->connect("clicked", function ($widget) { // connect menu to event activate
	global $current_directory, $rightbox, $files_array1;
	write_parameter("/home/" . $_SERVER["USER"] . "/.config/explorer.conf", "view_as", "large");
	unset($array);
	$files_array1 = read_files($current_directory, "name");
	draw_files($files_array1, $rightbox);
});
$topbox->add($view_large_button);
// Кнопка таблицей
$view_table_button = new GtkButton();
$view_table_button->set_image(GtkImage::new_from_icon_name("view-list-details", 2));
$view_table_button->set_has_tooltip(true);
$view_table_button->set_tooltip_text("Отображение списком с деталями");
$view_table_button->connect("clicked", function ($widget) { // connect menu to event activate
	global $current_directory, $rightbox, $files_array1;
	write_parameter("/home/" . $_SERVER["USER"] . "/.config/explorer.conf", "view_as", "table");
	unset($array);
	$files_array1 = read_files($current_directory, "name");
	draw_files($files_array1, $rightbox);
});
$topbox->add($view_table_button);
$url_entry = new GtkEntry();
$url_entry->set_hexpand(true);
$topbox->add($url_entry);
$topbox->set_name("top");
$leftbox->set_name("left");
$rightbox->set_name("right");
$bottombox->set_name("bottom");
$log_string = new GtkLabel("");
$log_string->set_name("log");
$bottombox->add($log_string);
$mainbox->add($topbox);
$centerbox->add($leftbox);
$centerbox->add($rightbox);
$mainbox->add($centerbox);
$mainbox->add($bottombox);
$win->add($mainbox);
$win->show_all();
$current_directory = $_SERVER['HOME'];
// Заполняем массив истории директорий относительно текущей home папки
$x = explode("/", $current_directory);
$directory_index = 0;
// $history_dir[0] = "/";
for ($i = 1;$i <= count($x) - 1;$i++) { // Начинаем с единицы, т.е. первый / (root) игнорируем
	$directory_index++;
	$dir = $dir . "/" . $x[$i];
	$history_dir[$directory_index] = $dir;
}
echo "DIR: $dir \n";
// $current_dir = "/home/ntfs/Documents";
chdir($current_directory);
$files_array1 = read_files($current_directory, "name");
draw_files($files_array1, $rightbox);
Gtk::main();

