#!/usr/local/supreme/php/bin/php
<?php
use parallel\Runtime;
use parallel\Channel;
global $current_directory; // Текущая директория для навигации
global $directory_index, $history_dir;
global $rightbox, $url_entry;
global $files_array1; // Глобальный массив считанных файлов (для первой панели)
global $img_array, $is_prev_queue, $img_index;
global $mime_apps, $open_apps;
global $info_box;
global $selected_array, $copy_from_dir;
global $dir_modify_time;
global $mime_icon, $mime_ext;
global $places_modify_time;
global $places_label;
global $stat_string;
global $pixel_size;
global $desc_eventbox, $desc_label, $desc_edit_box, $desc_entry; // Новые глобальные переменные для комментариев
global $conf;

include_once ("lib.php");
$is_prev_queue = false;
ini_set("display_error", 0);
//ini_set("error_reporting",0);
include_once ("/usr/local/supreme/core/core.php");
include_once ("/usr/local/supreme/core/gtk.php");
Gtk::init();
function GtkWindowDestroy($widget = NULL, $event = NULL) {
	Gtk::main_quit();
}
$thread_function = function ($args) {
	$start_time = hrtime(true);
	$working_directory = $args[0];
	$images = $args[1];
	include_once ("lib.php");
	for ($i = 1;$i <= count($images);$i++) {
		$source = $images[$i]["source"];
		$md5 = $images[$i]["md5"];
		$size = $images[$i]["size"];
		if ($size == "normal") {
			$pixels = 48;
		}
		else {
			$pixels = 128;
		}
		$ext = pathinfo($source, PATHINFO_EXTENSION);
		unset($src);
		switch ($ext) {
			case "png":
				$src = imagecreatefrompng($source);
			break;
			case "jpg":
				$src = imagecreatefromjpeg($source);
			break;
		}
		if ((isset($src)) and (is_object($src))) {
			list($width, $height) = getimagesize($source);
			$image = file_get_contents($source);
			$dest = imagecreatetruecolor($pixels, $pixels);
			$trans_colour = imagecolorallocatealpha($dest, 0, 0, 0, 127);
			imagefill($dest, 0, 0, $trans_colour);
			imagesavealpha($dest, true);
			imagealphablending($dest, true);
			imagecopyresized($dest, $src, 0, 0, 0, 0, $pixels, $pixels, $width, $height);
			imagerectangle($dest, 0, 0, $pixels - 1, $pixels - 1, imagecolorallocatealpha($dest, 0, 0, 0, 100));
			ob_start();
			imagepng($dest);
			$image_data = ob_get_clean(); // Это бинарные данные PNG
			imagedestroy($dest);
			$psize = strlen(bin2hex($image_data)) / 2;
			$pixbuf = GdkPixbuf::new_from_bytes($image_data, $psize * 2);
		}
		if (!isset($src)) {
			$pixbuf = GdkPixbuf::new_from_file_at_scale($source, $pixels, $pixels, true);
		}
		if (is_video($source)) {
			echo "It's video ! \n";
			exec("ffmpeg -ss 00:00:5 -i " . $source . " -frames:v 1 -an -vf 'thumbnail,scale=$pixels:$pixels:force_original_aspect_ratio=decrease,pad=$pixels:$pixels:-1:-1:ffffff,setsar=1' -update 1 -y /dev/shm/$md5.png 1>/dev/null");
			$pixbuf = GdkPixbuf::new_from_file_at_scale("/dev/shm/$md5.png", $pixels, $pixels, false);
		}
		if (!is_dir($_SERVER['HOME'] . "/.cache/thumbnails/$size")) {
			mkdir($_SERVER['HOME'] . "/.cache/thumbnails/$size",0755,true);
		}
		$prev_file = $_SERVER['HOME'] . "/.cache/thumbnails/$size/" . $md5 . ".png";
		if (is_object($pixbuf)) {
			$result = $pixbuf->save($prev_file, "png");
		}
		else {
			$result = false;
		}
		if (!$result) {
			$icon_theme = GtkIconTheme::get_default();
			$pixbuf = $icon_theme->load_icon("inode-symlink", $pixels);
			$result = $pixbuf->save($prev_file, "png");
		}
	}
	$time = (hrtime(true) - $start_time) / 1000000;
	echo "Preview done in $time ms \n";
	touch($working_directory);
	exit();
};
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
		if ($default_app != "") { // Если приложение по умолчанию установлено
			$src = $open_apps[$default_app]["exec"];
			$exec = d2s($src, $fullpath);
			execute($exec);
			return true;
		}
		$mimeapps = array();
		$mimeapps = perform_mime_apps();
		for ($i = 0;$i <= count($mimeapps) - 1;$i++) {
			if (isset($mimeapps[$i]["$mime"])) {
				$exec = $mimeapps[$i]["$mime"]["exec"];
				break;
			}
		}
		if (isset($exec)) {
			$exec = d2s($exec, $fullpath);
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
		$app_window->set_position(3);
		$app_window->set_data("index", $index);
		$app_window->set_transient_for($win);
		$app_box = new GtkBox(GtkOrientation::VERTICAL, 5);
		$app_box->set_name("main");
		$label = new GtkLabel("\nНеизвестный тип файла\n\n<b>Выберите программу, которой хотите открыть этот файл</b>\n");
		$label->set_use_markup(true);
		$app_box->add($label);
		$scrolled_app = new GtkScrolledWindow();
		$scrolled_app->set_policy(GtkPolicyType::AUTOMATIC, GtkPolicyType::AUTOMATIC);
		$scrolled_app->set_size_request(320, 240);
		$app_flowbox = new GtkFlowBox();
		$app_flowbox->set_activate_on_single_click(true);
		ksort($open_apps);
		$n = 0;
		foreach ($open_apps as $app) {
			$appname = $app["name"];
			if ($app["exec"] != "") {
				$button = new GtkBox(GtkOrientation::HORIZONTAL, 5);
				$image = GtkImage::new_from_icon_name($app["icon"], 4);
				$image->set_pixel_size(16);
				$label = new GtkLabel("$appname");
				$label->set_valign(1);
				$button->add($image);
				$button->add($label);
				$app_flowbox->insert($button, $n);
				$child = $app_flowbox->get_child_at_index($n);
				$child->set_data("name", $appname);
				$n++;
			}
		}
		$app_flowbox->connect("child-activated", function ($widget, $child) {
			$appname = $child->get_data("name");
			$x = $child->get_parent()->get_parent()->get_parent()->get_parent()->get_parent();
			$x->set_data("application", $appname);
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
// =================== Функция CHECK_INODE определяет изменения в текущей директории ================================
function check_directory_update() {
	global $dir_modify_time, $current_directory;
	clearstatcache();
	$time = filemtime($current_directory);
	if ($dir_modify_time != $time) {
		$files_array1 = read_files($current_directory, "name");
		draw_files($files_array1);
		while (Gtk::events_pending()) {
			Gtk::main_iteration();
		}
	}
}
// =================== Функция parseDescriptionFile читает и парсит файл описания папки ================================
function parseDescriptionFile($filePath) {
    $descriptions = [];

    if (!is_file($filePath) || !is_readable($filePath)) {
        return $descriptions;
    }

    // Читаем файл построчно, игнорируя пустые строки
    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $line = trim($line);
        
        // Пропускаем комментарии (если они есть) или пустые строки после trim
        if (empty($line) || str_starts_with($line, ';') || str_starts_with($line, '#')) {
            continue;
        }

        // Разбиваем строку по первому пробелу или табуляции
        $parts = preg_split('/\s+/', $line, 2);

        if (count($parts) === 2) {
            $key = $parts[0];
            $value = $parts[1];
            
            // Сохраняем в массив
            $descriptions[$key] = $value;
        }
    }

    return $descriptions;
}

// =================== Функция saveDescriptionFile записывает изменения в файл ================================
function saveDescriptionFile($filePath, $key, $value) {
    $descriptions = [];
    if (is_file($filePath) && is_readable($filePath)) {
        $descriptions = parseDescriptionFile($filePath);
    }
    
    $value = trim($value);
    if (empty($value)) {
        unset($descriptions[$key]); // Если пусто, удаляем комментарий
    } else {
        $descriptions[$key] = $value;
    }
    
    if (empty($descriptions)) {
        // Если комментариев не осталось вообще, удаляем файл, чтобы не мусорить
        @unlink($filePath);
        return;
    }

    $out = "";
    foreach ($descriptions as $k => $v) {
        $out .= "$k $v\n";
    }
    file_put_contents($filePath, $out);
}

// =================== Функция READ_FILES чтения списка файлов из текущей директории ================================
function read_files($dir, $sort) {
	global $dir_modify_time;
	global $mime_ext;
	//$log_string->set_label("Чтение файлов ...");
	//$log_string->show();
	$start_time = hrtime(true);
	$conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/explorer.conf");
	$sort = $conf['sort_files_by'];
	if ($dir == NULL) {
		$dir = getcwd();
	}
	$dir_modify_time = filemtime($dir);
	$files = scandir($dir);
	$index = 0;
	unset($array);
	foreach ($files as & $value) {
		if (($value != ".") and ($value != "..")) {
			if (($conf['show_hidden_files'] != '1') and (is_hidden($dir . "/" . $value))) {
				continue;
			}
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
				} else {
					$array[$index]["mime"] = "default";
				}
				$array[$index]["icon"] = "$x";
				if ($x == "") {
					$array[$index]["icon"] = "sound";
				} // Fallback - иконка
				$array[$index]["type"] = "file";
				$array[$index]["extension"] = pathinfo($array[$index]["fullpath"], PATHINFO_EXTENSION);
				$array[$index]["size"] = explorer_get_file_size($dir . "/" . $value);
			}
			$index++;
		}
	}
	if (is_array($array)) {
		switch ($sort) {
			case "name":
				usort($array, 'compareByName');
				usort($array, 'compareByType');
			break;
			case "type":
				usort($array, 'compareByExt');
				usort($array, 'compareByType');
			break;
			case "date":
				usort($array, 'compareByDate');
				usort($array, 'compareByType');
			break;
			case "size":
				usort($array, 'compareBySize');
				usort($array, 'compareByType');
			break;
		}
	}
	$time = (hrtime(true) - $start_time) / 1000000;
	echo "Files readed in $time ms \n";
	return $array;
}
// =============== Функция DRAW_FILES отображает файлы из массива =====================
function draw_files($array) {
	global $url_entry, $current_directory, $files_array1, $log_string, $files_surface, $r1, $thread_function, $places_label, $stat_string, $pixel_size;
	global $desc_label, $desc_eventbox, $desc_edit_box; // Подключаем виджеты комментариев

	if (!is_array($array)) {
		$array = array();
	}
	$files_array1 = $array;
	//$log_string->set_label("Отображение файлов ...");
	//$log_string->show();
	//		while (Gtk::events_pending()) {
	//		Gtk::main_iteration();
	//	}
	if (is_object($places_label[$current_directory])) {
		foreach ($places_label as $key => $value) {
			$value->set_name("");
			//echo "$ \n";
			
		}
		$places_label[$current_directory]->set_name("places_selected");
	}
	$conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/explorer.conf");
	$icon_size = $conf["view_as"];
	if ($icon_size == "normal") {
		$pixel_size = 48;
	}
	else {
		$pixel_size = 128;
	}
	$files_surface["iconview"]->set_item_width($pixel_size);
	$files_surface["iconview"]->set_size_request(-1, -1);
	$files_surface["liststore"]->clear();
	$files_surface["iconview"]->grab_focus();
	if (isset($files_surface["selection-changed"])) {
		$files_surface["iconview"]->handler_disconnect($files_surface["selection-changed"]);
	}
	$files_surface["selection-changed"] = $files_surface["iconview"]->connect("selection-changed", function ($widget) {
		global $files_array1, $selected_array, $stat_string;
		$x = $widget->get_selected_items();
		$n = 0;
		$selected_array = [];
		foreach ($x as & $value) {
			$selected_array[$n] = $files_array1[$value];
			$n++;
		}
	// Действия при выделении файла или файлов
	if (is_array($selected_array)) {	
		echo count($selected_array);
			if (count($selected_array)==1) {
				if ($selected_array[0]["type"]=="file") { // Если выделенный файл - файл
					if ($selected_array[0]["size"]>1024) {$size = round($selected_array[0]["size"]/1024,2)." Kb";}
					if ($selected_array[0]["size"]>1048576) {$size = round($selected_array[0]["size"]/1048576,2)." Mb";}
					if ($selected_array[0]["size"]>(1048576*1024)) {$size = round($selected_array[0]["size"]/(1048576*1024),2)." Gb";}
					$stat_string->set_label($selected_array[0]["mime"].", ".$size);
				
				}
			
			
			}
	}
	
	});
	if (isset($files_surface["button-press-event"])) {
		$files_surface["iconview"]->handler_disconnect($files_surface["button-press-event"]);
	}
	$files_surface["button-press-event"] = $files_surface["iconview"]->connect("button-press-event", function ($widget, $event) {
		$index = $widget->get_path_at_pos($event->button->x, $event->button->y);
		if (($event->type == 5) and ($event->button->button == 1) and ($index != "")) { // Двойной щелчок на объекте
			process_activate($index);
			return false;
		}
	});
	if (isset($files_surface["button-release-event"])) {
		$files_surface["iconview"]->handler_disconnect($files_surface["button-release-event"]);
	}
	$files_surface["button-release-event"] = $files_surface["iconview"]->connect("button-release-event", function ($widget, $event) {
		$index = $widget->get_path_at_pos($event->button->x, $event->button->y);
		//$x = $widget->get_selected_items(); // Через жопу, и так быть не должно, но оно возвращает список индексов
		//print_r($event);
		if (($event->type == 7) and ($event->button->button == 3) and ($index != "")) { // Правая кнопка на объекте
			//$widget->select_path($index);
			draw_context_menu_file($index, $widget);
			return false;
		}
		if (($event->type == 7) and ($event->button->button == 3) and ($index == "")) { // Правая кнопка на пустоте
			draw_context_menu_empty($widget);
			return false;
		}
	});
	if (isset($files_surface["drag-data-get"])) {
		$files_surface["iconview"]->handler_disconnect($files_surface["drag-data-get"]);
	}
	$files_surface["drag-data-get"] = $files_surface["iconview"]->connect_after("drag-data-get", function ($widget, $context, $event) {
		global $files_array1;
		$x = $widget->get_selected_items();
		$array = array();
		foreach ($x as & $value) {
			//$selected_array[$n] = $files_array1[$value];
			$array[] = "file://" . $files_array1[$value]["fullpath"];
		}
		$event->set_uris($array);
	});
	$icon_theme = GtkIconTheme::get_default();
	$url_entry->set_text($current_directory);
	$img_index = 0;
	$allsize = 0;
	$description = "";

    // Читаем описание текущего каталога
	if (is_file("$current_directory/descript.ion")) {
		$data = parseDescriptionFile("$current_directory/descript.ion");
		if (isset($data["."])) {
			$description = $data["."];
		}
	}

    // Сбрасываем интерфейс редактирования описания в стандартный просмотр
    if (is_object($desc_edit_box)) {
        $desc_edit_box->hide();
        $desc_eventbox->show();
        
        if (trim($description) !== "") {
            $desc_label->set_markup("<b><span foreground='red'>" . htmlspecialchars($description) . "</span></b>");
        } else {
            $desc_label->set_markup("<i><span foreground='gray'>[ Добавить комментарий ]</span></i>");
        }
    }

	for ($i = 0;$i <= count($array) - 1;$i++) {
		$display_name = $array[$i]["realname"];
		$thumb = true;
		if ($array[$i]['type'] != "directory") {
			$allsize = $allsize + $array[$i]["size"];
		}
		if (($conf['create_image_previews'] == 1) or ($conf['create_video_previews'] == 1)) { // Если превьюхи включены в настройках, то действуем
			if ((is_image($array[$i]["fullpath"])) and ($conf['create_image_previews'] == 1)) { // Если это изображение и настройки превью изображения включены
				if (is_file($_SERVER['HOME'] . "/.cache/thumbnails/$icon_size/" . $array[$i]["md5"] . ".png")) { // Если превьюха найдена
					$pixbuf = GdkPixbuf::new_from_file_at_scale($_SERVER['HOME'] . "/.cache/thumbnails/$icon_size/" . $array[$i]["md5"] . ".png", -1, -1, true); // Создаем пиксбуф
					
				}
				else {
					$thumb = false;
				}
			}
			if ((is_video($array[$i]["fullpath"])) and ($conf['create_video_previews'] == 1)) { // Если это видео и настройки превью изображения включены
				if (is_file($_SERVER['HOME'] . "/.cache/thumbnails/$icon_size/" . $array[$i]["md5"] . ".png")) { // Если превьюха найдена
					$pixbuf = GdkPixbuf::new_from_file_at_scale($_SERVER['HOME'] . "/.cache/thumbnails/$icon_size/" . $array[$i]["md5"] . ".png", -1, -1, true); // Создаем пиксбуф
					
				}
				else {
					$thumb = false;
				}
			}
		}
		if (!isset($pixbuf)) { // Если превьюха не сформирована ранее, то отображаем иконку
			if ($icon_theme->has_icon($array[$i]["icon"])) {
				$pixbuf = $icon_theme->load_icon($array[$i]["icon"], $pixel_size);
			}
			else {
				$pixbuf = $icon_theme->load_icon("application-blank", $pixel_size);
			}
		}
		$pixbuf = check_marked($array[$i]["fullpath"], $conf, $pixbuf);
		if (is_link($array[$i]["fullpath"])) {
			$pixbuf = add_symlink($pixbuf, $pixel_size);
		}
		if ((mb_strlen($display_name) > 20) and ($conf['truncate_file_names'] == '1')) {
			$first16 = mb_substr($display_name, 0, 16);
			$last3 = mb_substr($display_name, -3);
			$display_name = "$first16...$last3";
		}
		$iter = $files_surface["liststore"]->append(["$display_name", $pixbuf]);
		unset($pixbuf);
		if ((!$thumb) and ($conf['limit_preview_size'] == 1) and ($array[$i]["size"] > 1040000)) {
			$thumb = true;
		}
		if (!$thumb) {
			$img_index++;
			$img_array[$img_index]["source"] = $array[$i]["fullpath"];
			$img_array[$img_index]["md5"] = $array[$i]["md5"];
			$img_array[$img_index]["size"] = $icon_size;
		}
		//	$files_surface["iconview"]->show();
		
	}
	$allsize = round($allsize / 1024 / 1024, 2);
	$stat_string->set_use_markup(true);
	$stat_string->set_label("$i объект(ов) общим размером $allsize мб");
	if (isset($img_array)) {
		if (($conf['create_image_previews'] == '1') or ($conf['create_video_previews'] == '1')) $img_index++;
		$param[0] = $current_directory;
		$param[1] = $img_array;
		$args[0] = $param;
		$log_string->set_label("Создается предпросмотр изображений...");
		$r1->run($thread_function, $args);
		unset($img_array);
	}
	$log_string->set_label("");
	$log_string->show();
}
// =================== Функция DRAW_CONTEXT_MENU_EMPTY отображает контекстно меню нажатия на пустом месте ================================
function draw_context_menu_empty($flowbox) {
	global $copied_array;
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
	$menu->attach_to_widget($flowbox);
	$menu->append(new GtkSeparatorMenuItem());
	$menu_item = GtkMenuItem::new_with_label("Выделить все");
	$menu_item->connect("activate", function ($widget) {
		$iconbox = $widget->get_parent()->get_attach_widget();
		$iconbox->select_all();
	});
	$menu->append($menu_item);
	if (is_array($copied_array)) {
		$num = count($copied_array);
		$menu_item = GtkMenuItem::new_with_label("Вставить $num элементов");
		$menu_item->connect("activate", function ($widget) { // connect menu to event activate
			global $rightbox, $current_directory;
			$filename = $widget->get_name();
			perform_copy_files();
			$files_array1 = read_files($current_directory, "name");
			draw_files($files_array1, $rightbox);
		});
		$menu->append($menu_item);
	}
	$menu->append(new GtkSeparatorMenuItem());
	$menu_item = GtkMenuItem::new_with_label("Свойства каталога");
	$menu_item->connect("activate", function ($widget) { // connect menu to event activate
		global $rightbox, $current_directory;
		draw_about_dir();
	});
	$menu->append($menu_item);
	$menu->show_all();
	$menu->popup_at_pointer();
}
// =================== Функция REFRESH_BLOCK_DEVICES обновляет содержимое колонки с устройствами ================================
function refresh_block_devices($x) {
	global $block_devices_box;
	$mounts = [];
	$children = $block_devices_box->get_children();
	if (is_array($children)) {
		foreach ($children as & $value) {
			$value->destroy();
		}
	}
	for ($i = 0;$i <= count($x["blockdevices"]) - 1;$i++) {
		$blockdevices = $x["blockdevices"][$i];
		if (!is_array($blockdevices["children"])) {
			$blockdevices["children"] = array();
		}
		for ($ii = 0;$ii <= count($blockdevices["children"]) - 1;$ii++) {
			$children = $blockdevices["children"][$ii];
			$name = $blockdevices["children"][$ii]["name"];
			$mount = $blockdevices["children"][$ii]["mountpoint"];
			$mounts["$mount"] = true;
			$label = $blockdevices["children"][$ii]["label"];
			$partlabel = $blockdevices["children"][$ii]["partlabel"];
			$uuid = $blockdevices["children"][$ii]["uuid"];
			$vendor = $blockdevices["vendor"];
			$model = $blockdevices["model"];
			$capacity = $blockdevices["children"][$ii]["size"];
			$hotplug = $blockdevices["children"][$ii]["hotplug"];
			if (isset($blockdevices["children"][$ii]["fsuse%"])) {
				$size = str_replace("%", "", $blockdevices["children"][$ii]["fsuse%"]);
			}
			else {
				$size = NULL;
			}
			$tooltip = "Раздел устройства $model\n\n";
			$tooltip .= "Системное имя: $name\n";
			if (isset($label)) {$tooltip .= "Метка: $label\n";}
			$tooltip .= "Размер: $capacity\n";
			if ($mount != "") {
				$tooltip .= "Занято: $size %\nЛокальный путь: $mount\n";
			}
			else {
				$tooltip .= "Не подключен\n";
			}
			$display_name = "$name";
			$display_name = "$capacity $vendor $model";
			if ($partlabel != "") {
				$display_name = $partlabel;
			}
			if ($label != "") {
				$display_name = $label;
			}
			//if (!isset($label)) {$name = "$vendor $model";}
			if ($name == "") {
				$display_name = "$capacity $vendor $model";
			}
			$button = new GtkButton();
			$hbox = new GtkBox(GtkOrientation::HORIZONTAL, 5);
			$box = new GtkBox(GtkOrientation::VERTICAL, 0);
			$hbox->set_valign(3);
			$box->set_valign(3);
			$gtk_label = new GtkLabel("$display_name");
			$gtk_label->set_halign(1);
			$box->add($gtk_label);
			if (is_numeric($size)) {
				$overall_bar = new GtkProgressBar();
				$overall_bar->set_size_request(10, -1);
				$overall_bar->set_hexpand(true);
				$overall_bar->set_fraction($size / 100);
				$box->add($overall_bar);
			}
			$image = "drive-harddisk-symbolic";
			if ($hotplug) {$image = "drive-removable-media-usb-symbolic";}
			if ($mount=="/") {$image = "drive-harddisk-ieee1394-symbolic";}
			$image = GtkImage::new_from_icon_name("$image",1);
			$hbox->add($image);
			$hbox->add($box);
			$button->add($hbox);
			$button->set_has_tooltip(true);
			$button->set_relief(GtkReliefStyle::NONE);
			if ($mount != "") {
				$button->set_data("path", $mount);
				if (!is_readable($mount)) { // В папку нельзя зайти
					$button->set_sensitive(false);
					$tooltip .= "Закрыта для чтения\n";
				}
				$button->connect("clicked", function ($widget) { // connect menu to event activate
					global $current_directory, $rightbox, $files_array1;
					unset($files_array);
					$path = $widget->get_data("path");
					$current_directory = $path;
					chdir($current_directory);
					$files_array1 = read_files($current_directory, "name");
					draw_files($files_array1, $rightbox);
				});
			}
			else { // Вызываем команду монтирования
				$button->set_data("uuid", $uuid);
				$button->set_data("label", $label);
				$button->connect("clicked", function ($widget) { // connect menu to event activate
					global $current_directory, $rightbox, $files_array1;
					unset($files_array);
					$uuid = $widget->get_data("uuid");
					$label = $widget->get_data("label");
					if ($label != "") {
						$mountpoint = $label;
					}
					else {
						$mountpoint = $uuid;
					}
					if (!is_dir("/$mountpoint")) {
						mkdir("/$mountpoint", 755, true);
					}
					exec("/usr/bin/pkexec --disable-internal-agent /bin/mount -o umask=0000 -m -U $uuid /media/" . $_SERVER["USER"] . "/$mountpoint");
					//exec("/usr/bin/pkexec --disable-internal-agent /bin/mount -U $uuid /media/" . $_SERVER["USER"] . "/$mountpoint");
					$current_directory = "/media/" . $_SERVER["USER"] . "/$mountpoint";
					chdir($current_directory);
					$files_array1 = read_files($current_directory, "name");
					draw_files($files_array1, $rightbox);
				});
			}
			$button->set_tooltip_text($tooltip);
			$block_devices_box->add($button);
		}
	}
	// Удаление неиспользуемых директорий
	$files = scandir("/media/" . $_SERVER["USER"]."/");
	foreach ($files as & $value) {
		if (($value==".") or ($value == "..")) {continue;}
		$checking_path = "/media/" . $_SERVER["USER"]."/$value";
		echo "Checking if mounted: $checking_path ... ";
	//	if (isset($mounts["$checking_path"])) {echo "[ YES ]\n";} else {echo "[ NO ]\n";rmdir("$checking_path");}

	}
	
	$block_devices_box->show_all();
}
// =================== Функция DRAW_CONTEXT_MENU_FILE отображает контекстное меню нажатия на файле ================================
function draw_context_menu_file($index, $iconview) {
	global $files_array1, $mime_apps;
	$fullpath = $files_array1[$index]["fullpath"];
	$selected = array();
	$selected = $iconview->get_selected_items();
	if ((is_array($selected)) and (count($selected) < 2)) {
		$iconview->unselect_all();
	}
	$iconview->select_path($index);
	$mime = $files_array1[$index]["mime"];
	$conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/explorer.conf");
	$menu = new GtkMenu();
	$menu_item = GtkMenuItem::new_with_label("Открыть", false);
	$menu_item->set_data("index", "$index");
	$menu_item->connect("activate", function ($widget) {
		$index = $widget->get_data("index");
		process_activate($index);
	});
	$menu->append($menu_item);
	$default_app = $conf["override_mime_$mime"];
	if ((is_array($mime_apps)) and ($mime != "") and (is_array($selected)) and (count($selected) == 1)) {
		$menu_item = GtkMenuItem::new_with_label("Открыть с помощью", false);
		$menu_item->set_sensitive(false);
		$menu->append($menu_item);
		for ($i = 1;$i <= count($mime_apps) - 1;$i++) {
			if (isset($mime_apps[$i][$mime])) {
				$menu_item = GtkMenuItem::new_with_label($mime_apps[$i][$mime]["name"], false);
				$menu_item->set_data("app", $mime_apps[$i][$mime]["exec"]);
				$menu_item->set_data("fullpath", $fullpath);
				if ($default_app == $mime_apps[$i][$mime]["name"]) {
					$menu_item->set_name("bold");
				}
				$menu_item->connect("activate", function ($widget) {
					$app = $widget->get_data("app");
					$fullpath = $widget->get_data("fullpath");
					echo "Opening with $app $fullpath \n";
					$exec = d2s($app, $fullpath);
					execute($exec);
					//process_activate($index);
					
				});
				$menu->append($menu_item);
			}
		}
		$menu_item = GtkMenuItem::new_with_label("Выбрать программу", false);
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
			$app_window->set_data("use_as_default", "0");
			$app_box = new GtkBox(GtkOrientation::VERTICAL, 5);
			$app_box->set_name("main");
			$label = new GtkLabel("\n<b>Выберите программу, которой хотите открыть этот файл</b>\n");
			$label->set_use_markup(true);
			$app_box->add($label);
			$scrolled_app = new GtkScrolledWindow();
			$scrolled_app->set_policy(GtkPolicyType::AUTOMATIC, GtkPolicyType::AUTOMATIC);
			$scrolled_app->set_size_request(320, 240);
			$app_flowbox = new GtkFlowBox();
			$app_flowbox->set_activate_on_single_click(true);
			ksort($open_apps);
			$n = 0;
			foreach ($open_apps as $app) {
				$appname = $app["name"];
				if ($app["exec"] != "") {
					$button = new GtkBox(GtkOrientation::HORIZONTAL, 5);
					$image = GtkImage::new_from_icon_name($app["icon"], 4);
					$image->set_pixel_size(16);
					$label = new GtkLabel("$appname");
					$label->set_valign(1);
					$button->add($image);
					$button->add($label);
					$app_flowbox->insert($button, $n);
					$child = $app_flowbox->get_child_at_index($n);
					$child->set_data("name", $appname);
					$n++;
				}
			}
			$app_flowbox->connect("child-activated", function ($widget, $child) {
				$appname = $child->get_data("name");
				$x = $child->get_parent()->get_parent()->get_parent()->get_parent()->get_parent();
				$x->set_data("application", $appname);
			});
			$scrolled_app->add($app_flowbox);
			$app_box->add($scrolled_app);
			$bboxes = new GtkBox(GtkOrientation::HORIZONTAL, 5);
			$alwaysuse = GtkCheckButton::new_with_label("Всегда использовать для открытия файлов этого типа");
			$alwaysuse->connect("toggled", function ($widget) {
				$x = $widget->get_parent()->get_parent()->get_parent();
				$x->set_data("use_as_default", "" . $widget->get_active() . "");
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
	$menu_item = GtkMenuItem::new_with_label("Вырезать", false);
	$menu_item->connect("activate", function ($widget) {
		global $selected_array, $copied_array, $log_string, $copy_from_dir, $current_directory;
		$copy_from_dir = $current_directory;
		$n = 0;
		for ($i = 0;$i <= count($selected_array) - 1;$i++) {
			$copied_array[$n] = $selected_array[$i]["fullpath"];
			$n++;
		}
		$log_string->set_label(count($selected_array) . " вырезано.");
	});
	$menu->append($menu_item);
	$menu_item = GtkMenuItem::new_with_label("Копировать", false);
	$menu_item->connect("activate", function ($widget) {
		global $selected_array, $copied_array, $log_string, $copy_from_dir, $current_directory;
		$copy_from_dir = $current_directory;
		$n = 0;
		for ($i = 0;$i <= count($selected_array) - 1;$i++) {
			$copied_array[$n] = $selected_array[$i]["fullpath"];
			$n++;
		}
		$log_string->set_label(count($selected_array) . " скопировано");
	});
	$menu->append($menu_item);
	//	if (count($selected)<1) {
	$menu_item = GtkMenuItem::new_with_label("Переименовать", false);
	$menu_item->set_data("index", $index);
	$menu_item->connect("activate", function ($widget) {
		global $files_array1;
		$index = $widget->get_data("index");
		$dialog = new GtkDialog();
		$entry = new GtkEntry();
		$filename = $files_array1[$index]["realname"];
		$area = $dialog->get_content_area();
		$area->add($entry);
		$entry->show_all();
		$dialog->add_button(TRANSLATE("Apply"), 1);
		$dialog->add_button(TRANSLATE("Close"), 2);
		$dialog->set_default_response(1);
		$dialog->set_vexpand(true);
		$dialog->set_size_request(-1, 100);
		$entry->set_name("dialog_entry");
		$entry->set_text($filename);
		$entry->connect("activate", function ($widget) {
			$parent = $widget->get_parent()->get_parent();
			$parent->response(1);
		});
		$dialog->set_title(TRANSLATE("New temporary name"));
		$responce = $dialog->run();
		if ($responce == 1) {
			$name = $entry->get_text();
			rename($files_array1[$index]["fullpath"], $files_array1[$index]["directory"] . "/$name");
			print_r($files_array1[$index]);
			$dialog->destroy();
		}
		if ($responce == 2) {
			$dialog->destroy();
		}
	});
	$menu->append($menu_item);
	//	}
	$menu_item = GtkMenuItem::new_with_label("Удалить", false);
	$menu_item->connect("activate", function ($widget) {
		$dialog = GtkMessageDialog::new_with_markup($widget, GtkDialogFlags::MODAL, GtkMessageType::ERROR, GtkButtonsType::YES_NO, "Вы уверены, что хотите удалить?");
		$dialog->connect("response", function ($widget, $r) {
			global $selected_array, $log_string;
			print_r($r);
			if ($r == - 8) { // Нажатие кнопки Yes
				$widget->destroy();
				$dialog = GtkMessageDialog::new_with_markup($widget, GtkDialogFlags::MODAL, GtkMessageType::ERROR, GtkButtonsType::CANCEL, "Файлы удаляются, ждите");
				$dialog->show_all();
				for ($i = 0;$i <= count($selected_array) - 1;$i++) {
					//echo "rm ".$selected_array[$i]["fullpath"]."\n";
					$log_string->set_label("Удаляется " . $selected_array[$i]["fullpath"]);
					$log_string->show();
					if (is_dir($selected_array[$i]["fullpath"])) {
						recursivelyDeleteFiles($selected_array[$i]["fullpath"]);
					}
					if (is_file($selected_array[$i]["fullpath"])) {
						unlink($selected_array[$i]["fullpath"]);
					}
				}
				$dialog->destroy();
				return true;
			}
			if ($r == - 9) { // Нажатие кнопки Yes
				$widget->destroy();
				return true;
			}
		});
		$dialog->show_all();
	});
	$menu->append($menu_item);
	if (is_dir($fullpath)) {
		$menu_item = GtkMenuItem::new_with_label("Добавить в Места", false);
		$menu_item->set_data("fullpath", $fullpath);
		$menu_item->connect("activate", function ($widget) {
			$fullpath = $widget->get_data("fullpath");
			$f = fopen("/home/" . $_SERVER["USER"] . "/.config/gtk-3.0/bookmarks", "a+");
			fwrite($f, "file://$fullpath\n");
			fclose($f);
		});
		$menu->append($menu_item);
	}
	//$menu_item = GtkMenuItem::new_with_label("Добавить в докбар", false);
	$menu->append($menu_item);
	$menu->append(new GtkSeparatorMenuItem());
	$menu_colors = new GtkMenu();
	$menu_item = GtkMenuItem::new_with_label("Цветовые метки", true);
	$menu_item->set_submenu($menu_colors);
	//$menu_item->set_sensitive(false);
	$menu->append($menu_item);
	$menu_item = GtkMenuItem::new_with_label("Пометить", true);
	$menu_item->set_sensitive(false);
	$menu_colors->append($menu_item);
	$menu_item = GtkMenuItem::new_with_label("<span foreground=\"red\">█</span> Красным", true);
	$menu_item->set_data("index", "$index");
	$menu_item->connect("activate", function ($widget) {
		$index = $widget->get_data("index");
		set_color_label($index, "red");
	});
	$menu_colors->append($menu_item);
	$menu_item = GtkMenuItem::new_with_label("<span foreground=\"green\">█</span> Зеленым", true);
	$menu_item->set_data("index", "$index");
	$menu_item->connect("activate", function ($widget) {
		$index = $widget->get_data("index");
		set_color_label($index, "green");
	});
	$menu_colors->append($menu_item);
	$menu_item = GtkMenuItem::new_with_label("<span foreground=\"blue\">█</span> Синим", true);
	$menu_item->set_data("index", "$index");
	$menu_colors->append($menu_item);
	$menu_item->connect("activate", function ($widget) {
		$index = $widget->get_data("index");
		set_color_label($index, "blue");
	});
	$menu_item = GtkMenuItem::new_with_label("<span foreground=\"yellow\">█</span> Желтым", true);
	$menu_item->set_data("index", "$index");
	$menu_colors->append($menu_item);
	$menu_item->connect("activate", function ($widget) {
		$index = $widget->get_data("index");
		set_color_label($index, "yellow");
	});
	$menu_item = GtkMenuItem::new_with_label("<span foreground=\"magenta\">█</span> Фиолетовым", true);
	$menu_item->set_data("index", "$index");
	$menu_colors->append($menu_item);
	$menu_item->connect("activate", function ($widget) {
		$index = $widget->get_data("index");
		set_color_label($index, "magenta");
	});
	$menu_item = GtkMenuItem::new_with_label("<span foreground=\"orange\">█</span> Оранжевым", true);
	$menu_item->set_data("index", "$index");
	$menu_colors->append($menu_item);
	$menu_item->connect("activate", function ($widget) {
		$index = $widget->get_data("index");
		set_color_label($index, "orange");
	});
	if ((isset($conf["marked_red_$fullpath"])) or (isset($conf["marked_green_$fullpath"])) or (isset($conf["marked_blue_$fullpath"])) or (isset($conf["marked_yellow_$fullpath"])) or (isset($conf["marked_magenta_$fullpath"])) or (isset($conf["marked_orange_$fullpath"]))) {
		$menu_item = GtkMenuItem::new_with_label("Убрать цветовую метку");
		$menu_item->set_data("index", "$index");
		$menu_item->connect("activate", function ($widget) {
			$index = $widget->get_data("index");
			set_color_label($index, "none");
		});
		$menu_colors->append($menu_item);
	}
	print_r($fullpath);
//	exit();
	if (is_file($fullpath)) {
		$menu_item = GtkMenuItem::new_with_label("Свойства файла", false);
		$menu_item->set_data("fullpath", $fullpath);
		$menu_item->connect("activate", function ($widget) {
			$fullpath = $widget->get_data("fullpath");
			execute("/usr/local/supreme/apps/explorer/properties.php $fullpath");

		});
		$menu->append($menu_item);
	}
	$menu->show_all();
	$menu->popup_at_pointer();
}

function select_file_by_name($target_name) {
    global $files_array1, $files_surface;
    
    if (!is_array($files_array1)) return false;

    foreach ($files_array1 as $index => $file) {
        if ($file['realname'] === $target_name) {
            // Выделяем элемент на уровне интерфейса
            $files_surface["iconview"]->select_path((string)$index);
            return true;
        }
    }
    return false;
}

function openwith($index, $appname, $save) {
	global $files_array1, $open_apps;
	$appexec = d2s($open_apps[$appname]["exec"], $files_array1[$index]["fullpath"]);
	execute("$appexec");
	if ($save == 1) {
		$mime = $files_array1[$index]["mime"];
		$entry = "override_mime_$mime";
		echo "Saving $appname to DB for $mime \n";
		delete_parameter("/home/" . $_SERVER["USER"] . "/.config/explorer.conf", "$entry");
		write_parameter("/home/" . $_SERVER["USER"] . "/.config/explorer.conf", "$entry", "$appname");
	}
}
function refresh_places() {
	global $leftbox, $placesbox, $places_label, $current_directory;
	$children = $placesbox->get_children();
	if (is_array($children)) {
		foreach ($children as & $value) {
			$value->destroy();
		}
	}
	$hbox = new GtkBox(GtkOrientation::HORIZONTAL, 5);
	// Домашняя директория
	$button = new GtkButton();
	$button->set_relief(GtkReliefStyle::NONE);
	$image = GtkImage::new_from_icon_name("gtk-home", 1);
	$places_label["/home/" . $_SERVER["USER"]] = new GtkLabel("Домашний каталог");
	if ($current_directory == "/home/" . $_SERVER["USER"]) {
		$places_label["/home/" . $_SERVER["USER"]]->set_name("places_selected");
	}
	$hbox->add($image);
	$hbox->add($places_label["/home/" . $_SERVER["USER"]]);
	$button->add($hbox);
	$placesbox->add($button);
	// Документы
	$button->connect("clicked", function ($widget) { // connect menu to event activate
		global $current_directory, $rightbox, $files_array1;
		unset($files_array);
		$current_directory = "/home/" . $_SERVER["USER"];
		chdir($current_directory);
		$files_array1 = read_files($current_directory, "name");
		draw_files($files_array1, $rightbox);
	});
	$xdg = parse_ini_file("/home/" . $_SERVER["USER"] . "/.config/user-dirs.dirs");
	foreach ($xdg as $key => $value) {
		$path = str_replace('$HOME', "/home/" . $_SERVER["USER"], $value);
		$icon = "";
		if ($key == "XDG_DOWNLOAD_DIR") {
			$icon = "folder-download-symbolic";
		}
		if ($key == "XDG_DOCUMENTS_DIR") {
			$icon = "folder-documents-symbolic";
		}
		if ($key == "XDG_MUSIC_DIR") {
			$icon = "folder-music-symbolic";
		}
		if ($key == "XDG_PICTURES_DIR") {
			$icon = "folder-pictures-symbolic";
		}
		if ($key == "XDG_DESKTOP_DIR") {
			$icon = "folder-desktop-symbolic";
		}
		if ($key == "XDG_VIDEOS_DIR") {
			$icon = "folder-videos-symbolic";
		}
		if ($icon == "") {
			continue;
		}
		if (!is_dir($path)) {
			continue;
		}
		$name = basename($path);
		$hbox = new GtkBox(GtkOrientation::HORIZONTAL, 5);
		$places_label[$path] = new GtkLabel("$name");
		if ($current_directory == $path) {
			$places_label[$path]->set_name("places_selected");
		}
		$image = GtkImage::new_from_icon_name("$icon", 1);
		$hbox->add($image);
		$hbox->add($places_label[$path]);
		$button = new GtkButton();
		$button->set_data("path", $path);
		$button->set_relief(GtkReliefStyle::NONE);
		$button->add($hbox);
		$button->connect("clicked", function ($widget) { // connect menu to event activate
			$path = $widget->get_data("path");
			global $current_directory, $rightbox, $files_array1;
			unset($files_array);
			$current_directory = $path;
			chdir($current_directory);
			$files_array1 = read_files($current_directory, "name");
			draw_files($files_array1, $rightbox);
		});
		$placesbox->add($button);
	}
	// gtk3 bookmarks\Избранное/Места
	// $scan = scandir("/home/".$_SERVER["USER"]."/.config/dock/");
	if (is_file("/home/" . $_SERVER["USER"] . "/.config/gtk-3.0/bookmarks")) {
		$f = file_get_contents("/home/" . $_SERVER["USER"] . "/.config/gtk-3.0/bookmarks");
		$z = explode("\n", $f);
		for ($i = 0;$i <= count($z);$i++) {
			if (is_string($z[$i])) {
				$path = explode("file://", $z[$i]) [1];
				if ($path == "") {
					$path = "\/\/\/";
				}
				if (is_dir($path)) {
					$name = basename($path);
					$hbox = new GtkBox(GtkOrientation::HORIZONTAL, 5);
					$places_label[$path] = new GtkLabel("$name");
					$image = GtkImage::new_from_icon_name("folder", 1);
					$hbox->add($image);
					$hbox->add($places_label[$path]);
					$button = new GtkButton();
					$button->set_data("path", $path);
					$button->connect("clicked", function ($widget) { // connect menu to event activate
						$path = $widget->get_data("path");
						global $current_directory, $rightbox, $files_array1;
						unset($files_array);
						$current_directory = $path;
						chdir($current_directory);
						$files_array1 = read_files($current_directory, "name");
						draw_files($files_array1, $rightbox);
					});
					$button->set_relief(GtkReliefStyle::NONE);
					$button->add($hbox);
					$placesbox->add($button);
				}
			}
		}
		$x = json_decode(shell_exec("findmnt -t fuse.sshfs -J"), true); // Получаем список подключенных точек монтирования
		if (is_array($x) && isset($x["filesystems"])) {
			foreach ($x["filesystems"] as $item) {
				$source = $item["source"];
				$target = $item["target"];
				$hbox = new GtkBox(GtkOrientation::HORIZONTAL, 5);
				$places_label[$target] = new GtkLabel("$source");
				$image = GtkImage::new_from_icon_name("folder-remote-symbolic", 1);
				$hbox->add($image);
				$hbox->add($places_label[$target]);
				$button = new GtkButton();
				$button->set_relief(GtkReliefStyle::NONE);
				$button->add($hbox);
				$button->set_data("path", $target);
				$button->connect("clicked", function ($widget) { // connect menu to event activate
					$path = $widget->get_data("path");
					global $current_directory, $rightbox, $files_array1;
					unset($files_array);
					$current_directory = $path;
					chdir($current_directory);
					$files_array1 = read_files($current_directory, "name");
					draw_files($files_array1, $rightbox);
				});
				$placesbox->add($button);
			}
		}
		//print_r($x);
		$placesbox->show_all();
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
	if ($no == "true") {
		continue;
	}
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
$r1 = new Runtime(); // Второй поток для IO-операций
$screen = new GdkWindow();
$z = $screen->get_default_root_window();
$width = $z->get_width();
$height = $z->get_height();
$css_provider = new GtkCssProvider();
$css_provider->load_from_data($css);
$style_context = new GtkStyleContext();
$style_context->add_provider_for_screen($css_provider, 600);
$win->set_default_size($width/2, $height/2);
$win->connect("destroy", "GtkWindowDestroy");
$win->set_hexpand(true);
$win->set_position(3);
$win->set_resizable(true);
$win->set_icon_name("file-manager");
$win->set_title("Файловый менеджер");
$win->set_role("TEST");
$conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/explorer.conf");
$mainbox = new GtkBox(GtkOrientation::VERTICAL, 0); // Общий бокс
$mainbox->set_name("main");
$topbox = new GtkBox(GtkOrientation::HORIZONTAL, 5); // Верхний бокс
$topbox->set_size_request(-1, 10);
$topbox->set_homogeneous(false);
$centerbox = new GtkBox(GtkOrientation::HORIZONTAL, 0); // Общий бокс
$leftbox = new GtkBox(GtkOrientation::VERTICAL, 10); // Левый бокс с менюхами
// ============= Виджет, куда выводится список файлов
$rightbox = new GtkScrolledWindow();
$rightbox->set_policy(GtkPolicyType::AUTOMATIC, GtkPolicyType::AUTOMATIC);
$rightbox->set_hexpand(true); // Умеем расширяться по мере расширения окна
$rightbox->set_vexpand(true);
$rightbox->set_size_request(-1, -1);
$files_surface["iconview"] = new GtkIconView();
$files_surface["iconview"]->set_size_request(-1, -1);
$files_surface["iconview"]->set_activate_on_single_click(false);
$files_surface["iconview"]->set_vexpand(true);
$files_surface["iconview"]->set_hexpand(true);
$files_surface["liststore"] = new GtkListStore(GObject::TYPE_STRING, GObject::TYPE_PIXBUF);
$files_surface["iconview"]->set_model($files_surface["liststore"]);
$files_surface["iconview"]->set_pixbuf_column(1);
$files_surface["iconview"]->set_text_column(0);
$files_surface["iconview"]->set_selection_mode(3);
$files_surface["iconview"]->set_item_padding(0);
$files_surface["iconview"]->set_item_width($pixel_size * 2);
$files_surface["iconview"]->set_margin(10);
$files_surface["iconview"]->set_column_spacing(0);
$files_surface["iconview"]->set_row_spacing(0);
$files_surface["iconview"]->enable_model_drag_source("text/uri-list", 0, 0);
$rightbox->add($files_surface["iconview"]);
// =============
$bottombox = new GtkBox(GtkOrientation::VERTICAL, 0);
$bottombox->set_size_request(-1, 50);
$info_box = new GtkBox(GtkOrientation::HORIZONTAL, 0);
$bottombox->add($info_box);
$leftbox->set_name("leftbox");
$leftbox->set_size_request(100, -1);
//$rightbox->set_size_request(600, -1);
$centerbox->set_homogeneous(false);
$leftbox->set_homogeneous(false);
$leftbox->set_hexpand(false);
$leftbox->set_halign(4);
// Кнопка мелкими иконками
$view_small_button = new GtkButton();
$view_small_button->set_name("toolbuttons");
$view_small_button->set_image(GtkImage::new_from_icon_name("view-compact-symbolic", 1));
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
$view_large_button->set_image(GtkImage::new_from_icon_name("view-grid-symbolic", 2));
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
$view_table_button->set_image(GtkImage::new_from_icon_name("view-list-compact-symbolic", 2));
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
// Кнопка настроек
$settings_button = new GtkButton();
$settings_button->set_image(GtkImage::new_from_icon_name("dialog-object-properties-symbolic", 2));
$settings_button->set_has_tooltip(true);
$settings_button->set_tooltip_text("Открыть настройки");
$settings_button->connect("clicked", function ($widget) { // connect menu to event activate
	execute("/usr/local/supreme/control/index.php filemanager");
});
$topbox->add($settings_button);
// Кнопка .. (вверх)
$up_button = new GtkButton();
$up_button->set_image(GtkImage::new_from_icon_name("up", 2));
$up_button->connect("clicked", function ($widget) { // connect menu to event activate
	global $current_directory, $rightbox, $files_array1;
	if ($current_directory != "/") {
		// Изящный переход на уровень вверх: разбиваем текущий путь по слешам и удаляем последний элемент
		$c = explode("/", $current_directory);
		print_r($c);
		$count = count($c);
		unset($c[$count-1]);
		echo "count = $count \n";
		$x = implode("/", $c);
		if ($count==2) {$x = "/";}
		echo "New path is $x \n";
		cd("$x");
		$current_directory = $x;
		unset($array);
		$files_array1 = read_files($current_directory, "name");
		draw_files($files_array1, $rightbox);
	}
});
$topbox->add($up_button);
$url_entry = new GtkEntry();
$url_entry->set_hexpand(true);
$url_entry->connect("activate", function ($widget) {
	global $current_directory, $rightbox, $files_array1;
	$path = $widget->get_text();
	if (!is_dir($path)) {
		return false;
	}
	$current_directory = $path;
	unset($files_array);
	chdir($current_directory);
	$files_array1 = read_files($current_directory, "name");
	draw_files($files_array1, $rightbox);
});
$topbox->add($url_entry);
$topbox->set_name("top");
$leftbox->set_name("left");
// Бокс с ФСами
$label = new GtkLabel("Устройства");
$label->set_name("bold");
$leftbox->add($label);
$x = json_decode(shell_exec("lsblk -n -o NAME,SIZE,FSTYPE,MOUNTPOINT,LABEL,FSUSE%,HOTPLUG,MODEL,VENDOR,UUID,PARTLABEL -J"), true);
$c = "";
$block_devices_box = new GtkBox(GtkOrientation::VERTICAL, 5);
$leftbox->add($block_devices_box);
refresh_block_devices($x);
Gtk::timeout_add(1000, function () {
	global $old_block_devices_state, $block_devices_state, $mount_state, $old_mount_state;
	$old_block_devices_state = $block_devices_state;
	$old_mount_state = $mount_state;
	$block_devices_state = json_decode(shell_exec("lsblk -n -o NAME,SIZE,FSTYPE,MOUNTPOINT,LABEL,FSUSE%,HOTPLUG,MODEL,VENDOR,UUID,PARTLABEL -J"), true);
	$mount_state = json_decode(shell_exec("findmnt -t fuse.sshfs -J"), true);
	if (($block_devices_state != $old_block_devices_state) or ($old_mount_state != $mount_state)) {
		refresh_block_devices($block_devices_state);
		touch("/home/" . $_SERVER["USER"] . "/.config/gtk-3.0/bookmarks");
	}
	return true;
});
$label = new GtkLabel("Места");
$label->set_name("bold");
$leftbox->add($label);
$placesbox = new GtkBox(GtkOrientation::VERTICAL, 5);
$leftbox->add($placesbox);
refresh_places();
Gtk::timeout_add(1000, function () { // Слежка за "местами"
	global $places_modify_time;
	clearstatcache();
	if ($places_modify_time != filemtime("/home/" . $_SERVER["USER"] . "/.config/gtk-3.0/bookmarks")) {
		$places_modify_time = filemtime("/home/" . $_SERVER["USER"] . "/.config/gtk-3.0/bookmarks");
		refresh_places();
	}
	return true;
});
$rightbox->set_name("right");
$rightbox->set_vexpand(true);

// === Настройка статус-панели и виджетов для комментариев в bottombox ===
$bottombox->set_name("bottom");

if ($conf["show_folder_desc"]=="1") {
	// EventBox для кликов по тексту комментария
	$desc_eventbox = new GtkEventBox();
	$desc_label = new GtkLabel("");
	$desc_label->set_use_markup(true);
	$desc_eventbox->add($desc_label);

	// Контейнер редактирования комментария
	$desc_edit_box = new GtkBox(GtkOrientation::HORIZONTAL, 5);
	$desc_entry = new GtkEntry();
	$desc_save_btn = GtkButton::new_with_label("Сохранить");
	$desc_edit_box->add($desc_entry);
	$desc_edit_box->add($desc_save_btn);
}
// Бокс, который объединяет подписи комментария и файлы в одну строчку
$stat_box = new GtkBox(GtkOrientation::HORIZONTAL, 15);
if ($conf["show_folder_desc"]=="1") {
	$stat_box->add($desc_eventbox);
	$stat_box->add($desc_edit_box);
}
$stat_string = new GtkLabel("");
$stat_string->set_name("log");
$stat_box->add($stat_string);
$stat_box->set_halign(3);

$bottombox->add($stat_box);

$log_string = new GtkLabel("");
$log_string->set_name("log");
$bottombox->add($log_string);

if ($conf["show_folder_desc"]=="1") {
	// === Подключение сигналов и событий для работы с descript.ion ===
	// Открытие текстового редактора по клику
	$desc_eventbox->connect("button-press-event", function($widget, $event) {
		global $current_directory, $desc_entry, $desc_edit_box;
		$data = parseDescriptionFile("$current_directory/descript.ion");
		$text = isset($data["."]) ? $data["."] : "";
		
		$desc_entry->set_text($text);
		$widget->hide();
		$desc_edit_box->show_all();
		$desc_entry->grab_focus();
	});

	// Действие при сохранении (по кнопке или Enter)
	$save_action = function() {
		global $current_directory, $desc_entry, $desc_edit_box, $desc_eventbox, $desc_label;
		$new_text = $desc_entry->get_text();
		
		saveDescriptionFile("$current_directory/descript.ion", ".", $new_text);
		
		if (trim($new_text) === "") {
			$desc_label->set_markup("<i><span foreground='gray'>[ Добавить комментарий ]</span></i>");
		} else {
			$desc_label->set_markup("<b><span foreground='red'>" . htmlspecialchars($new_text) . "</span></b>");
		}
		
		$desc_edit_box->hide();
		$desc_eventbox->show();
	};

	$desc_save_btn->connect("clicked", $save_action);
	$desc_entry->connect("activate", $save_action);
}
// ========================================================================

$mainbox->add($topbox);
$centerbox->add($leftbox);
$centerbox->add($rightbox);
$mainbox->add($centerbox);
$mainbox->add($bottombox);
$win->add($mainbox);
$win->show_all();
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
$array = json_decode($json, true);
for ($i = 0;$i <= count($array['mime-type']) - 1;$i++) {
	$mime = $array['mime-type'][$i]['@attributes']['type'];
	if (array_key_exists("generic-icon", $array['mime-type'][$i])) {
		$icon = $array['mime-type'][$i]['generic-icon']['@attributes']['name'];
	}
	$mime_icon[$mime] = $icon;
}
$current_directory = $_SERVER['HOME'];
// Заполняем массив истории директорий относительно текущей home папки
$x = explode("/", $current_directory);
$directory_index = 0;
$dir = "";
for ($i = 1;$i <= count($x) - 1;$i++) { // Начинаем с единицы, т.е. первый / (root) игнорируем
	$directory_index++;
	$dir = $dir . "/" . $x[$i];
	$history_dir[$directory_index] = $dir;
}
chdir($current_directory);
Gtk::timeout_add(1000, function () {
	check_directory_update();
	return true;
});

if (isset($argv[1])) {
	if (is_dir($argv[1])) {
		$current_directory = $argv[1];
		chdir($current_directory);
	}
		
	if (is_file($argv[1])) {
		$current_directory = dirname($argv[1]);
		chdir($current_directory);
		$s_file = basename($argv[1]);
	}	
	
}

$options = getopt("", ["select:"]);

if (isset($options['select'])) {
    $target_path = $options['select'];
}

$files_array1 = read_files($current_directory, "name");
draw_files($files_array1);
if (isset($s_file)) {
	select_file_by_name($s_file);
	unset($s_file);
}

Gtk::main();
