#!/system/php/bin/php
<?php
//ini_set('display_errors',0);
global $win, $items, $current_dir, $rightbox, $log_string, $operations_box, $current_operation, $clicktime, $directory_index, $history_dir, $base_dir, $mimeicon;
global $selected_file, $selected_time;
global $css;
global $selected_files, $copied_files, $tmp_array, $is_prev_queue;
global $file_list; // Массив отображаемых и выбираемых файлов
global $openwith;
global $url_entry;
global $oldw;
$css = "
#selected_file {background-color: @selected_bg_color;color: @selected_fg_color;}
#normal_file {}
#top {border-bottom: 1px solid #f0f0f0;margin-bottom: 5px; padding: 10px;}
#left {border-right: 1px solid #f0f0f0;}
#right {background-color: @theme_selected_fg_color;}
#bottom {border-top: 1px solid #f0f0f0; padding: 5px;}
#main {padding: 5px;}
#red {color: red;font-weight: bold;}
#green {color: green;font-weight: bold;}
#log {opacity: 0.5;}
";
ob_implicit_flush();
$is_prev_queue = false;
function draw_prev($array) {
	global $img_index, $is_prev_queue;
	if ($is_prev_queue) {
		return true;
	}
	$is_prev_queue = true;
	if (!is_array($array)) {
		$is_prev_queue = false;
		return false;
	}
	for ($i = 0;$i <= 4;$i++) {
		$img_index--;
		if ($img_index < 0) {
			$is_prev_queue = false;
			return false;
		}
		if (is_object($array[$img_index]["widget"])) {
			$pixbuf = GdkPixbuf::new_from_file_at_scale($array[$img_index]["source"], 48, 48, true);
			//$pixbuf->scale_simple(32, 32, 1);
			$array[$img_index]["widget"]->set_from_pixbuf($pixbuf);
			$array[$img_index]["widget"]->show_all();
			unset($array[$img_index]["widget"]);

		}
	}
	$is_prev_queue = false;
	return true;
}

function cd($directory) {
	global $current_dir, $directory_index, $history_dir;
	if ($directory == "..") {
		if ($directory_index == 1) {
			$directory_index = 0;
			$current_dir = "/";
			return true;
		}
		$directory_index--;
		$current_dir = $history_dir[$directory_index];
		return true;
	}
	$directory_index++;
	$current_dir = $current_dir . "/" . $directory;
	$current_dir = str_replace("//", "/", $current_dir);
	$history_dir[$directory_index] = $current_dir;
}

function GtkWindowDestroy($widget = NULL, $event = NULL) {
	Gtk::main_quit();
}
function pif($file, $includes = null) {
	if (!is_file($file)) {
		return false;
	}
	$c = file($file);
	$min_section = 10;
	for ($i = 0;$i <= count($c) - 1;$i++) {
		$str = $c[$i];
		if (($str[0] == '[') && ($str[strlen($str) - 2] == ']')) {
			preg_match('/\[(.*?)\]/', $c[$i], $x);
			if (isset($includes)) {
				if (in_array($x[1], $includes)) {
					$section = trim($x[1]);
				}
				else {
					$section = "EMPTY";
				}
			}
			if (!isset($includes)) {
				$section = trim($x[1]);
			}
		}
		else {
			if (substr_count($c[$i], '=') > 0) {
				$x = explode("=", $c[$i]);
				if ($x[0] != "") {
					$ARR[$section][trim($x[0]) ] = trim($x[1]);
				}
			}
		}
	}
	return $ARR;
}
function get_extension_icon($ext) {
	switch ($ext) {
		case "img":
			return "x-content-blank-dvd";
		break;
		case "txt":
			return "text-plain";
		break;
		case "jpg":
			return "image-jpeg";
		break;
		case "php":
			return "source-php";
		break;
		case "sh":
			return "shellscript";
		break;
	}
	return "application-x-chm";
}
function isHiddenFile(string $filename):
	bool {
		return !empty($filename) && substr($filename, 0, 1) === '.';
	}
	function open_file($filename) {
		global $mime_extensions, $openwith, $selected_file, $current_dir;
		$fullpath = $current_dir . "/" . $filename;
		if (is_dir($filename)) {
			echo "Chdirring to $filename... \n";
			chdir("$filename");
			cd($filename);
			draw_items();
			$selected_file = "";
			return 0;
		}
		$ext = pathinfo($fullpath, PATHINFO_EXTENSION);
		$opens = $openwith[$ext];
		$x = "'" . $fullpath;
		$fullpath = $x . "'";
		if (is_array($opens)) { // Если opens содержит хотя бы один элемент - значит можем открывать файл другой программой
			$exec = $opens[0]["exec"];
			if (substr_count($exec, "%u") > 0) {
				$exec = str_replace("%u", $fullpath, $exec);
			}
			if (substr_count($exec, "%U") > 0) {
				$exec = str_replace("%U", $fullpath, $exec);
			}
			if (substr_count($exec, "%f") > 0) {
				$exec = str_replace("%f", $fullpath, $exec);
			}
			if (substr_count($exec, "%F") > 0) {
				$exec = str_replace("%F", $fullpath, $exec);
			}
			echo "EXEC: $exec \n";
			if (is_file("/tmp/.supreme_run")) { // Если такой файл существует - значит либо менеджер сессий не работает, либо уже обслуживает pkexec, поэтому запускаем классическим способом
				exec($exec . " > /dev/null &");
				return 0;
			}
			else {
				file_put_contents("/tmp/.supreme_run", "$exec"); // Сессионный запуск через промежуточный файл. Просто пишем туда имя программы, а session.php его видит и запускает
				return 0;
			}
		}
		if (is_executable($fullpath)) {
			if (is_file("/tmp/.supreme_run")) { // Если такой файл существует - значит либо менеджер сессий не работает, либо уже обслуживает pkexec, поэтому запускаем классическим способом
				exec($fullpath . " > /dev/null &");
				return 0;
			}
			else {
				file_put_contents("/tmp/.supreme_run", "$fullpath"); // Сессионный запуск через промежуточный файл. Просто пишем туда имя программы, а session.php его видит и запускает
				return 0;
			}
		}
	}
	function open_with($data) {
		global $current_dir;
		$x = explode("||", $data);
		$filename = trim($x[0]);
		$fullpath = $current_dir . "/" . $filename;
		$exec = trim($x[1]);
		if (substr_count($exec, "%u") > 0) {
			$exec = str_replace("%u", $fullpath, $exec);
		}
		if (substr_count($exec, "%U") > 0) {
			$exec = str_replace("%U", $fullpath, $exec);
		}
		if (substr_count($exec, "%f") > 0) {
			$exec = str_replace("%f", $fullpath, $exec);
		}
		if (substr_count($exec, "%F") > 0) {
			$exec = str_replace("%F", $fullpath, $exec);
		}
		if (is_file("/tmp/.supreme_run")) { // Если такой файл существует - значит либо менеджер сессий не работает, либо уже обслуживает pkexec, поэтому запускаем классическим способом
			exec($exec . " > /dev/null &");
			return 0;
		}
		else {
			file_put_contents("/tmp/.supreme_run", "$exec"); // Сессионный запуск через промежуточный файл. Просто пишем туда имя программы, а session.php его видит и запускает
			return 0;
		}
	}
	function print_operation() {
		global $operations_box, $operation;
		if ($operation != "") {
			$children = $operations_box->get_children();
			if (is_array($children)) {
				foreach ($children as & $value) {
					$value->destroy();
				}
			}
			$label = new GtkLabel($operation);
			$operations_box->add($label);
			$operations_box->show_all();
		}
	}

	function scanRecursiveDirectory(string $dir, array & $results = []):
		array {
			global $log_string;
			// Убедимся, что директория существует и доступна для чтения
			if (!is_dir($dir) || !is_readable($dir)) {
				// Можно добавить логгирование или выбросить исключение при необходимости
				echo "Директория не существует или недоступна для чтения: " . $dir . " \n";
				return []; // Возвращаем пустой массив, если директория недоступна
				
			}
			$items = scandir($dir);
			if ($items === false) {
				// Обработка ошибки scandir, если она произошла
				// error_log("Ошибка при сканировании директории: " . $dir);
				return [];
			}
			foreach ($items as $item) {
				// Пропускаем специальные записи . и ..
				if ($item === '.' || $item === '..') {
					continue;
				}
				$path = $dir . DIRECTORY_SEPARATOR . $item; // Формируем полный путь
				if (is_file($path)) {
					// Если это файл, добавляем его в массив результатов
					$results[] = $path;
				}
				elseif (is_dir($path)) {
					$results[] = $path;
					$log_string->set_text("Сканирование вложенных директорий $path...");
					while (Gtk::events_pending()) {
						Gtk::main_iteration();
					}
					// Если это директория, рекурсивно вызываем функцию для нее
					scanRecursiveDirectory($path, $results);
				}
			}
			return $results;
		}
		function perform_copy_files() {
			global $copied_files, $current_dir, $base_dir, $win, $progress_window, $rightbox, $size_label, $speed_label, $size_box;
			$destination_base_path = $current_dir;
			$n = 0;
			for ($i = 0;$i <= count($copied_files) - 1;$i++) {
				$n++;
				$files[$n]["source"] = $copied_files[$i];
				if (is_dir($copied_files[$i])) {
					$basedir = $copied_files[$i];
					$filesList = scanRecursiveDirectory($copied_files[$i]);
					foreach ($filesList as $file) {
						$files[$n]["source"] = $file;
						$x = str_replace($base_dir, "", $file); // Получаем относительный путь
						$files[$n]["destination"] = $current_dir . $x;
						$n++;
					}

				}

			}

			$progress_window = new GtkWindow();
			$progress_window->set_modal(true);
			$progress_window->set_size_request(400, 200);
			$progress_window->set_decorated(false);
			$progress_window->set_transient_for($win);
			$progress_window->set_position(4);
			$progress_box = new GtkBox(GtkOrientation::VERTICAL, 0); // Общий бокс
			$size_box = new GtkBox(GtkOrientation::HORIZONTAL, 0); // Общий бокс
			$all_box = new GtkBox(GtkOrientation::HORIZONTAL, 0); // Общий бокс
			$progress_box->add($all_box);
			$progress_box->add($size_box);
			$progress_window->add($progress_box);
			$speed_label = new GtkLabel("");
			$size_box->add($speed_label);
			$pos = $win->get_position();
			$size = $win->get_size();
			$p_x = $size["width"] / 2;
			$p_y = $size["height"] / 2;
			$new_x = $pos["x"] + $p_x - 150;
			$new_y = $pos["y"] + $p_y - 50;
			$progress_window->move($new_x, $new_y);
			$win->connect("configure-event", function ($widget) { // connect menu to event activate
				global $progress_window, $win;
				$pos = $win->get_position();
				$size = $win->get_size();
				$p_x = $size["width"] / 2;
				$p_y = $size["height"] / 2;
				$new_x = $pos["x"] + $p_x - 150;
				$new_y = $pos["y"] + $p_y - 50;
				$progress_window->move($new_x, $new_y);
				echo "Movement ! \n";
				print_r($pos);
			});
			$progress_window->show_all();
			$win->realize();

			// Сначала создаем каталоги в пункте назначения
			echo "Создаем каталоги \n";
			for ($i = 0;$i <= count($files);$i++) {
				if (is_dir($files[$i]["source"])) {
					echo $files[$i]["source"] . " -> " . $files[$i]["destination"] . "\n";
					mkdir($files[$i]["destination"], 0755, true);
				}
			}

			$all = count($files);
			echo "Копируем файлы \n";
			// Потом копируем туда файлы
			$max = round(count($files)/50,0);
			for ($i = 0;$i <= count($files);$i++) {
				if (is_file($files[$i]["source"])) {
					$percent = round($i / $all * 100);
					if ($i%$max==1) {
					$all_label = new GtkLabel("█");
					$all_box->add($all_label);
					$all_box->show_all();
					}
					while (Gtk::events_pending()) {
						Gtk::main_iteration();
					}
					//copy($files[$i]["source"], $files[$i]["destination"]);
					copy_file_blockwise($files[$i]["source"], $files[$i]["destination"]);

				}
			}
			$progress_window->destroy();
			draw_items();
	//		echo "Копирование завершено \n";
			// print_r($files);
			
		}

		function realFileSize($path) {
			if (!file_exists($path)) return false;

			$size = filesize($path);

			if (!($file = fopen($path, 'rb'))) return false;

			if ($size >= 0) { //Check if it really is a small file (< 2 GB)
				if (fseek($file, 0, SEEK_END) === 0) { //It really is a small file
					fclose($file);
					return $size;
				}
			}

			//Quickly jump the first 2 GB with fseek. After that fseek is not working on 32 bit php (it uses int internally)
			$size = PHP_INT_MAX - 1;
			if (fseek($file, PHP_INT_MAX - 1) !== 0) {
				fclose($file);
				return false;
			}

			$length = 1024 * 1024;
			while (!feof($file)) { //Read the file until end
				$read = fread($file, $length);
				$size = bcadd($size, $length);
			}
			$size = bcsub($size, $length);
			$size = bcadd($size, strlen($read));

			fclose($file);
			return $size;
		}

		function copy_file_blockwise(string $source_path, string $destination_path, int $block_size = 8192):
			bool {
				global $size_label, $speed_label, $size_box;
				$dest_bytes = 0;
				$src_bytes = realFileSize($source_path);
				$all = round($src_bytes/100,0);
				$xx = 0;
				// --- Проверка на существование и читаемость исходного файла ---
				if (!file_exists($source_path)) {
					error_log("Ошибка: Исходный файл не существует: " . $source_path);
					return false;
				}
				if (!is_readable($source_path)) {
					error_log("Ошибка: Исходный файл недоступен для чтения: " . $source_path);
					return false;
				}
				// --- Открытие исходного файла для чтения ---
				// Режим 'r' - только для чтения
				$source_handle = fopen($source_path, 'r');
				if ($source_handle === false) {
					// fopen() сам может выдавать предупреждения/ошибки, но явное логирование полезно
					error_log("Ошибка: Не удалось открыть исходный файл для чтения: " . $source_path);
					return false;
				}
				// --- Открытие или создание файла назначения для записи ---
				// Режим 'w' - открыть для записи; очистить содержимое или создать, если не существует
				$destination_handle = fopen($destination_path, 'w');
				if ($destination_handle === false) {
					// Не удалось открыть файл назначения, закрываем исходный
					error_log("Ошибка: Не удалось открыть файл назначения для записи: " . $destination_path);
					fclose($source_handle);
					return false;
				}
				$success = true; // Флаг успешности операции
				// --- Поблочное чтение и запись ---
				// Читаем блоки из исходного файла, пока не достигнем конца
				while (!feof($source_handle)) {
					// Читаем блок данных из исходного файла
					$data = fread($source_handle, $block_size);
					// Проверяем на ошибки чтения
					if ($data === false) {
						error_log("Ошибка: Ошибка чтения из исходного файла: " . $source_path);
						$success = false; // Устанавливаем флаг ошибки
						break; // Прерываем цикл
						
					}
					// fread может вернуть пустую строку, если достигнут конец файла или файл пуст
					if ($data === '') {
						continue; // Если данных нет, просто продолжаем (или можно было бы break, но feof надежнее)
						
					}
					// Записываем прочитанный блок данных в файл назначения
					$time = microtime(true);
					$bytes_written = fwrite($destination_handle, $data);
					$dest_bytes = $dest_bytes + $bytes_written;
					$xx++;
					$percent = round($dest_bytes / $src_bytes * 100);
					if ($all%$xx == 1) {
						$size_label = new GtkLabel("█");
						$size_box->add($size_label);
						$size_box->show_all();
						while (Gtk::events_pending()) {
							Gtk::main_iteration();
						}
					}
					$gone = microtime(true) - $time;
					$speed = (8 / 1024) / ($gone / 1000000);
					if ($speed > 1024 * 1024 * 1024) {
						$speed = $speed / 1024 / 1024 / 1024;
						$unit = "Гб\c";
					}
					elseif ($speed > 1024 * 1024) {
						$speed = $speed / 1024 / 1024;
						$unit = "Мб\c";
					}
					elseif ($speed > 1024) {
						$speed = $speed / 1024;
						$unit = "Кб\c";
					}
					$speed = round($speed, 1);

					if ($dest_bytes % 1024 == 1) {
						$speed_label->set_text("$speed $unit");
						while (Gtk::events_pending()) {
							Gtk::main_iteration();
						}
					}

					// Проверяем на ошибки записи или неполную запись блока
					// fwrite возвращает количество записанных байт или false при ошибке
					if ($bytes_written === false || $bytes_written < strlen($data)) {
						error_log("Ошибка: Ошибка записи в файл назначения или неполная запись: " . $destination_path);
						// Дополнительно можно проверить, заполнен ли диск: disk_free_space('/')
						$success = false; // Устанавливаем флаг ошибки
						break; // Прерываем цикл
						
					}
				}
				// --- Закрытие файлов ---
				// Важно закрыть оба файла, независимо от того, была ошибка или нет
				fclose($destination_handle);
				fclose($source_handle);
				// --- Возвращаем результат ---
				// Результат определяется значением флага $success
				if (!$success) {
					// Если была ошибка, удаляем не полностью скопированный файл назначения (опционально)
					if (file_exists($destination_path)) {
						// @unlink() чтобы подавить предупреждение, если не удалилось
						@unlink($destination_path);
					}
					return false;
				}
				return true; // Все прошло успешно
				
			}
			function draw_items() {
				// Общие настройки
				$run_thumbs = true;
				$run_thumbs_limit_size = 100000;
				$run_thumbs_limit_count = 800;
				global $win, $items, $rightbox, $selected_file, $file_list, $current_dir, $url_entry, $log_string;
				global $openwith, $img_array, $img_index, $mimeicon;
				global $mime_extensions;
				$children = $rightbox->get_children();
				if (is_array($children)) {
					foreach ($children as & $value) {
						$value->destroy();
					}
				}
				$url_entry->set_text($current_dir);
				$win_height = $win->get_size() ["height"];
				$win_width = $win->get_size() ["width"];
				$items = round($win_width / 150, 0); // Количество иконок в строке
				echo "Setting for $win_width x $win_height - $items icons per line \n";
				$files = scandir("$current_dir");
				$event_box = new GtkeventBox();
				$files_box = new GtkBox(GtkOrientation::VERTICAL, 1);
				$files_box->set_hexpand(true);
				$files_box->set_vexpand(true);
				$files_box->set_homogeneous(true);
				$item = 0;
				$x = - 1;
				$y = 0;
				$scrolled_window = new GtkScrolledWindow();
				$scrolled_window->set_policy(GtkPolicyType::AUTOMATIC, GtkPolicyType::AUTOMATIC);
				$files_box->set_focus_on_click(true);
				$files_box->add($scrolled_window);
				$flow_box = new GtkGrid();
				$flow_box->set_row_spacing(5);
				$flow_box->set_column_spacing(5);
				$n = 0;
				$img = 0;
				foreach ($files as & $value) {
					if (($value == ".") or ($value == "..")) {
						unset($files[$n]);
					}
					$n++;
				}
				$img_index = 0;
				foreach ($files as & $value) {
					$item++;
					$x++;
					if ($item % $items == 0) {
						$x = 0;
						$y = $y + 1;
					}
					$fullpath = "$current_dir/$value";
					$ext = pathinfo($fullpath, PATHINFO_EXTENSION);
					$mime = $mime_extensions[$ext];
					$file_button = new GtkButton();
					$file_button->set_relief(GtkReliefStyle::NONE);
					$file_button->set_name("normal_file");
					$file_box = new GtkBox(GtkOrientation::VERTICAL, 1);
					$file_list[$item]["button"] = $file_button;
					$file_list[$item]["filename"] = $value;
					$file_list[$item]["selected"] = false;
					if (is_dir("$fullpath")) {
						$icon = "folder";
					}
					else {
					//	$icon = get_extension_icon($ext);
					$icon = $mimeicon[$mime];
					if ($icon == "" ) {$icon = "application-x-chm";}
					//echo "EXT: $ext, MIME: $mime, ICON: $icon\n";
					}
					unset($image);
					if (!isset($image)) {
						$image = GtkImage::new_from_icon_name("$icon", 6);
					}
					//$image->set_pixel_size(32);
					//$image->set_size_request(32, 32);
					$image->set_name($item);
					if (($ext == "jpg") or ($ext == "bmp") or ($ext == "png")) {
						$img_index++;
						$img_array[$img_index]["source"] = $fullpath;
						$img_array[$img_index]["widget"] = $image;
					}
					$display_name = $value;
					if (mb_strlen($display_name) > 32) {
						$first15 = mb_substr($display_name, 0, 25);
						$last15 = mb_substr($display_name, -7);
						$display_name = $first15 . ".." . $last15;
						$display_name = substr_replace($display_name, "\n", 16, 0);
					} else {
					$display_name = substr_replace($display_name, "\n", 16, 0);
					$display_name = substr_replace($display_name, "\n", 32, 0);
					}

					$label = new GtkLabel("$display_name");
					$label->set_use_markup(true);
					$label->set_name($value);
					if ($value == "root") {
						$file_box->set_name("red");
					}
					if ($value == "Music") {
						$file_box->set_name("green");
					}
					if (isHiddenFile($value)) {
						$label->set_opacity(0.5);
					}
					$file_box->add($image);
					$file_box->add($label);
					/*
					while (Gtk::events_pending()) {
					Gtk::main_iteration();
					}
					*/
					$file_button->connect("button-release-event", function ($widget, $event) // Обработчики нажатия на файл
					{
						global $selected_file, $file_list, $clicktime, $history_dir, $current_dir;
						global $openwith;
						$button = $event->button->state;
						echo "Code = $button \n";
						$child_box = $widget->get_children();
						$childs = $child_box[0]->get_children();
						$item = $childs[0]->get_name();
						$filename = $childs[1]->get_name();
						$ext = pathinfo($filename, PATHINFO_EXTENSION);
						$mime = $mime_extensions[$ext];
						echo "ITEM num = $item\n";
						if ($button == 1040) { // Правая кнопка
							/*
							// Снимаем селекты со всех файлов, если есть
							for ($i = 1;$i <= count($file_list);$i++) {
								$file_list[$i]["button"]->set_name("normal_file");
								$file_list[$i]["selected"] = false;
							}
							*/
							// А теперь выделяем нажатый
							$file_list[$item]["button"]->set_name("selected_file");
							$file_list[$item]["selected"] = true;
							$menu = new GtkMenu();
							$menu_item = GtkMenuItem::new_with_label("Открыть");
							$menu_item->set_name($filename);
							$menu->append($menu_item);
							$menu_item->connect("activate", function ($widget) { // connect menu to event activate
								$filename = $widget->get_name();
								open_file($filename);
							});
							if ((isset($openwith[$ext][0]["name"])) and (!is_dir($filename))) {
								$menu_item = GtkMenuItem::new_with_label($openwith[$ext][0]["name"]);
								$menu_item->set_sensitive(false);
								$menu->append($menu_item);
							}
							$menu->append(new GtkSeparatorMenuItem());
							$menu_item = GtkMenuItem::new_with_label("Открыть с помощью");
							$menu_item->set_sensitive(false);
							$menu->append($menu_item);
							//echo "MIME TYPES ($mime): \n";
							for ($i = 0;$i <= count($openwith) - 1;$i++) {
								if (isset($openwith[$ext][$i]["name"])) {
									$menu_item = GtkMenuItem::new_with_label($openwith[$ext][$i]["name"]);
									$menu_item->set_name("$filename||" . $openwith[$ext][$i]["exec"]); // Передаем имя файла и exec в одной строке
									$menu_item->connect("activate", function ($widget) { // connect menu to event activate
										global $selected_file;
										$selected_file = "";
										$filename = $widget->get_name();
										open_with($filename);
									});
									$menu->append($menu_item);
								}
							}
							$menu->append(new GtkSeparatorMenuItem());
							$menu->append($menu_item = GtkMenuItem::new_with_label("Вырезать"));
							$menu_item = GtkMenuItem::new_with_label("Копировать");
							$menu_item->connect("activate", function ($widget) { // connect menu to event activate
								global $selected_files, $copied_files, $file_list, $base_dir, $current_dir;
								$base_dir = $current_dir;
								$n = 0;
								for ($i = 0;$i <= count($file_list) - 1;$i++) {
									if ($file_list[$i]["selected"] == true) {
										$copied_files[$n] = getcwd() . "/" . $file_list[$i]["filename"];
										$n++;
									}
								}
							});
							$menu->append($menu_item);
							$menu->append($menu_item = GtkMenuItem::new_with_label("Удалить"));
							$menu->append(new GtkSeparatorMenuItem());
							$menu->append($menu_item = GtkMenuItem::new_with_label("Маркировать цветом"));
							$menu->append($menu_item = GtkMenuItem::new_with_label("Сделать фоном рабочего стола"));
							$menu->append($menu_item = GtkMenuItem::new_with_label("Добавить в докбар"));
							$menu->show_all();
							$menu->popup_at_pointer();
						}
						if ($button == 276) { // Нажатие левой кнопки с зажатым ctrl
							echo "Ctrl+Left button pressed\n";
							$file_list[$item]["button"]->set_name("selected_file");
							$file_list[$item]["selected"] = true;
							$selected_file = "";
						}
						if ($button == 273) { // Нажатие левой кнопки с зажатым shift
							echo "Shift+Left button pressed\n";
						}
						if ($button == 272) { // Нажатие просто левой кнопки
							$period = microtime(true) - $clicktime;
							$clicktime = microtime(true);
							// Снимаем селекты со всех файлов, если есть
							for ($i = 1;$i <= count($file_list);$i++) {
								$file_list[$i]["button"]->set_name("normal_file");
								$file_list[$i]["selected"] = false;
							}
							// А теперь выделяем нажатый
							$file_list[$item]["button"]->set_name("selected_file");
							$file_list[$item]["selected"] = true;
							//			print_r($file_list[2]);
							
						}
						if (($filename == $selected_file) and ($period < 1.00)) { // Эмуляция даблклика
							echo "FILENAME: $filename \n";
							if (is_dir($current_dir . "/" . $filename)) {
								echo "Chdirring to $filename... \n";
								//chdir(realpath("$filename"));
								cd($filename);
								//							print_r($history_dir);
								draw_items();
								$selected_file = "";
								return true;
							}
							else {
								open_file($filename);
								$selected_file = "";
								return true;
							}
						}
						$selected_file = $filename;
						return true;
					});
					$file_button->add($file_box);
					$flow_box->attach($file_button, $x, $y, 1, 1);
				}
				Gtk::timeout_add(250, function () {
					global $img_array;
					return draw_prev($img_array);
				});
				if ($img == $run_thumbs_limit_count) {
					$log_string->set_text("Количество изображений в директории выше лимита, во избежание падения быстродействия, предпросмотр сформирован только для $run_thumbs_limit_count файлов.");
				}
				$scrolled_window->add($flow_box);
				$event_box->connect("button-release-event", function ($widget, $event) { // Контекстное меню для нажатия на пустом месте
					global $copied_files, $file_list;
					$button = $event->button->state;
					if ($button == 272) { // Нажатие просто левой кнопки
						for ($i = 1;$i <= count($file_list);$i++) {
							$file_list[$i]["button"]->set_name("normal_file");
							$file_list[$i]["selected"] = false;
						}
					}
					if ($button == 1040) { // Правая кнопка
						$menu = new GtkMenu();
						if (is_array($copied_files)) {
							$number = count($copied_files);
							$menu_item = GtkMenuItem::new_with_label("Вставить ($number объектов)");
							$menu_item->set_name($filename);
							$menu->append($menu_item);
							$menu_item->connect("activate", function ($widget) { // connect menu to event activate
								$filename = $widget->get_name();
								perform_copy_files();
							});
						}
						$menu->show_all();
						$menu->popup_at_pointer();
					}
				});
				$event_box->add($files_box);
				$rightbox->add($event_box);
				$rightbox->show_all();
				//	print_r($file_list);
				
			}
			Gtk::init();
			// Сканируем /usr/share/applications и формируем массив для open with
			$scan = scandir("/usr/share/applications/");
			$n = 0;
			foreach ($scan as $file) {
				$ini = pif("/usr/share/applications/$file", array("Desktop Entry"));
				$mime = $ini["Desktop Entry"]["MimeType"];
				$name = $ini["Desktop Entry"]["Name"];
				$exec = $ini["Desktop Entry"]["Exec"];
				$icon = $ini["Desktop Entry"]["Icon"];
				if (substr_count($mime, ";") > 0) {
					$x = explode(";", $mime);
					for ($i = 0;$i <= count($x) - 1;$i++) {
						$n++;
						if ($x[$i] != "") {
							$mimeapps[$n][trim($x[$i]) ]["name"] = $name;
							$mimeapps[$n][trim($x[$i]) ]["exec"] = $exec;
						}
					}
				}
				else {
					$n++;
					$mimeapps[$n][trim($mime) ]["name"] = $name;
					$mimeapps[$n][trim($mime) ]["exec"] = $exec;
				}
			}
			$fp = @fopen("/usr/share/mime/globs", "r");
			while (($buffer = fgets($fp, 4096)) !== false) {
				$x = explode(":", $buffer);
				$y = explode("*.", $x[1]);
				$mime = trim($x[0]);
				$ext = trim($y[1]);
				$mime_extensions[trim($y[1])] = trim($x[0]);
				$n = 0;
				for ($i = 0;$i <= count($mimeapps) - 1;$i++) {
					if (isset($mimeapps[$i][$mime]["name"])) {
						$openwith[$ext][$n]["name"] = $mimeapps[$i][$mime]["name"];
						$openwith[$ext][$n]["exec"] = $mimeapps[$i][$mime]["exec"];
						$n++;
					}
				}
			}
			fclose($fp);
			
			$fp = @fopen("/usr/share/mime/generic-icons", "r");
			while (($buffer = fgets($fp, 4096)) !== false) {
				$x = explode(":", $buffer);
				$mime = trim($x[0]);
				$icon = trim($x[1]);
				//echo "$mime: $icon \n";
				$mimeicon["$mime"] = $icon;
				//$mime_extensions[trim($y[1])] = trim($x[0]);
			}
			fclose($fp);
			print_r($mimeicon);
			$css_provider = new GtkCssProvider();
			$css_provider = new GtkCssProvider();
			$css_provider->load_from_data($css);
			$style_context = new GtkStyleContext();
			$style_context->add_provider_for_screen($css_provider, 600);
			$screen = new GdkWindow();
			$z = $screen->get_default_root_window();
			$width = $z->get_width();
			$height = $z->get_height();
			$win = new GtkWindow(Gtk::WINDOW_TOPLEVEL);
			$win->set_default_size(1280, 800);
			$win->set_icon_name("folder");
			//$win->set_type_hint(1);
			$win->set_hexpand(true);
			$win->set_resizable(true);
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
			$rightbox->set_homogeneous(true);
			$leftbox->set_halign(4);
			$rightbox->set_hexpand(true);
			$label = new GtkLabel("Файл Правка Итд ");
			$topbox->add($label);
			$up_button = new GtkButton();
			$up_button->set_image(GtkImage::new_from_icon_name("up", 2));
			$up_button->connect("clicked", function ($widget) { // connect menu to event activate
				global $current_dir;
				if ($current_dir != "/") {
					cd("..");
					draw_items("");
				}
			});
			$topbox->add($up_button);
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
			//$draw = new GtkDrawingArea();
			//$mainbox->add($draw);
			$win->add($mainbox);
			$win->show_all();
			$current_dir = $_SERVER['HOME'];
			// Заполняем массив истории директорий относительно текущей home папки
			$x = explode("/", $current_dir);
			$directory_index = 0;
			// $history_dir[0] = "/";
			for ($i = 1;$i <= count($x) - 1;$i++) { // Начинаем с единицы, т.е. первый / (root) игнорируем
				$directory_index++;
				$dir = $dir . "/" . $x[$i];
				$history_dir[$directory_index] = $dir;
			}
			echo "DIR: $dir \n";
			// $current_dir = "/home/ntfs/Documents";
			chdir($current_dir);
			//draw_items();
			$win->connect("configure-event", function ($widget) {
				global $win, $oldw;
				$win_height = $win->get_size() ["height"];
				$win_width = $win->get_size() ["width"];
				if (($win_height * $win_width) != $oldw) {
					draw_items();
				}
				$oldw = $win_height * $win_width;
			});
			// Gtk::timeout_add(100, function () {print_operation();return true;});
			$win->connect("destroy", "GtkWindowDestroy");
			Gtk::main();
			
