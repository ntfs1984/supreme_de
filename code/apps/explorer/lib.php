<?php
function explorer_get_file_size($path) { // Функция возвращает реальный размер файла, даже если он больше двух гигабайт
	if (!file_exists($path)) return false;
	$size = filesize($path);
	if (!($file = fopen($path, 'rb'))) return false;
	if ($size >= 0) {
		if (fseek($file, 0, SEEK_END) === 0) {
			fclose($file);
			return $size;
		}
	}
	$size = PHP_INT_MAX - 1;
	if (fseek($file, PHP_INT_MAX - 1) !== 0) {
		fclose($file);
		return false;
	}
	$length = 1024 * 1024;
	while (!feof($file)) {
		$read = fread($file, $length);
		$size = bcadd($size, $length);
	}
	$size = bcsub($size, $length);
	$size = bcadd($size, strlen($read));
	fclose($file);
	return $size;
}
function cd($directory) {
	global $current_directory, $directory_index, $history_dir, $inotify_fd;
	//if ($directory=="") {$directory = "/";}
	echo "CHDIRring to $directory \n";
	if ($directory == "..") {
		if ($directory_index == 1) {
			$directory_index = 0;
			$current_directory = "/";
			return true;
		}
		$directory_index--;
		$current_directory = $history_dir[$directory_index];
		return true;
	}
	$directory_index++;
	$current_directory = $current_directory . "/" . $directory;
	$current_directory = str_replace("//", "/", $current_directory);
	//if ($current_directory=="") {$current_directory = "/";$directory_index = 0;}
	$history_dir[$directory_index] = $current_directory;
}
function perform_mime_apps() {
	// Сканируем /usr/share/applications и формируем массив для open with
	$scan = scandir("/usr/share/applications/");
	$n = 0;
	foreach ($scan as $file) {
		$ini = pif("/usr/share/applications/$file", array("Desktop Entry"));
		if (isset($ini["Desktop Entry"]["MimeType"])) {
			$mime = $ini["Desktop Entry"]["MimeType"];
			$name = $ini["Desktop Entry"]["Name"];
			$exec = $ini["Desktop Entry"]["Exec"];
			$icon = $ini["Desktop Entry"]["Icon"];
			if (substr_count($mime, ";") > 0) {
				$x = explode(";", $mime);
				for ($i = 0;$i <= count($x) - 1;$i++) {
					if (trim($x[$i]) != "") {
						$mimeapps[$n][trim($x[$i]) ]["name"] = $name;
						$mimeapps[$n][trim($x[$i]) ]["exec"] = $exec;
						$n++;
					}
				}
			}
			else {
				if ($mime != "") {
					$n++;
					$mimeapps[$n][trim($mime) ]["name"] = $name;
					$mimeapps[$n][trim($mime) ]["exec"] = $exec;
				}
			}
		}
	}
	return $mimeapps;
}

function compareByName($a, $b) {
	return strcmp($a['lowername'], $b['lowername']);
}

function compareByExt($a, $b) {
	return strcmp($a['extension'], $b['extension']);
}

function compareByType($a, $b) {
	return strcmp($a['type'], $b['type']);
}
function compareBySize($a, $b) {
	// Используем оператор <=> (spaceship operator) доступный в PHP 7+
	// Он возвращает -1, 0 или 1 в зависимости от сравнения
	return $a['size'] <=> $b['size'];
}
function compareByDate($a, $b) {
	// Используем оператор <=> (spaceship operator) доступный в PHP 7+
	// Он возвращает -1, 0 или 1 в зависимости от сравнения
	return $a['mtime'] <=> $b['mtime'];
}
function set_color_label($index, $color) {
	global $files_array1, $rightbox;
	$conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/explorer.conf");
	$fullpath = $files_array1[$index]["fullpath"];
	if (isset($conf["marked_blue_$fullpath"])) {
			$entry = "marked_blue_$fullpath";
		}
		if (isset($conf["marked_red_$fullpath"])) {
			$entry = "marked_red_$fullpath";
		}
		if (isset($conf["marked_green_$fullpath"])) {
			$entry = "marked_green_$fullpath";
		}
		if (isset($conf["marked_yellow_$fullpath"])) {
			$entry = "marked_yellow_$fullpath";
		}
		if (isset($conf["marked_magenta_$fullpath"])) {
			$entry = "marked_magenta_$fullpath";
		}
		if (isset($conf["marked_orange_$fullpath"])) {
			$entry = "marked_orange_$fullpath";
		}
	delete_parameter("/home/" . $_SERVER["USER"] . "/.config/explorer.conf", "$entry");
	if ($color != "none") {$entry = "marked_" . $color . "_" . $fullpath;write_parameter("/home/" . $_SERVER["USER"] . "/.config/explorer.conf", "$entry", "1");}
	
	
	draw_files($files_array1, $rightbox);
	return true;
}
function d2s($src, $dst) {
	$dst = "\"$dst\"";
	if (substr_count($src, "%u") > 0) {
		$src = str_replace("%u", '', $src);
	}
	if (substr_count($src, "%U") > 0) {
		$src = str_replace("%U", '', $src);
	}
	if (substr_count($src, "%f") > 0) {
		$src = str_replace("%f", '', $src);
	}
	if (substr_count($src, "%F") > 0) {
		$src = str_replace("%F", '', $src);
	}
	return $src . " " . $dst;
}
function is_image($filename) {
	$ext = pathinfo($filename, PATHINFO_EXTENSION);
	if (($ext == "jpg") or ($ext == "png") or ($ext == "bmp") or ($ext == "jpeg") or ($ext == "gif") or ($ext == "svg") or ($ext == "tiff")) {
		return true;
	}
	else {
		return false;
	}
}

function is_video($filename) {
	$ext = pathinfo($filename, PATHINFO_EXTENSION);
	if (($ext == "mp4") or ($ext == "mov") or ($ext == "avi") or ($ext == "divx") or ($ext == "mpg") or ($ext == "mpeg") or ($ext == "mkv")) {
		return true;
	}
	else {
		return false;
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
		$results[] = $dir;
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
		global $copied_array, $current_directory, $copy_from_dir, $win, $progress_window, $rightbox, $size_label, $speed_label, $size_box, $single_bar, $single_file_label, $single_speed_label, $single_size_label, $emergency_cancel;
		$destination_base_path = $current_directory;
		$n = 0;
		$emergency_cancel = false;
		for ($i = 0;$i <= count($copied_array) - 1;$i++) {
			$n++;
			$files[$n]["source"] = $copied_array[$i];
			if (is_dir($copied_array[$i])) {
				$basedir = $copied_array[$i];
				$filesList = scanRecursiveDirectory($copied_array[$i]);
				foreach ($filesList as $file) {
					$files[$n]["source"] = $file;
					$x = str_replace($copy_from_dir, "", $file); // Получаем относительный путь
					$files[$n]["destination"] = $current_directory . $x;
					$n++;
				}
			}
			else {
				$basename = basename($copied_array[$i]);
				$files[$n]["destination"] = $current_directory . "/$basename";
				$n++;
			}
		}
		$progress_window = new GtkWindow();
		$progress_window->set_modal(true);
		$progress_window->set_size_request(450, 200);
		$progress_window->set_decorated(false);
		$progress_window->set_transient_for($win);
		$progress_window->set_position(4);
		$progress_window->set_icon_name("file-manager");
		$progress_box = new GtkBox(GtkOrientation::VERTICAL, 10); // Общий бокс
		$overall_box = new GtkBox(GtkOrientation::HORIZONTAL, 0); // Бокс для общего прогресса
		$single_box = new GtkBox(GtkOrientation::VERTICAL, 0); // Бокс для отдельного файла
		$progress_box->set_name("progress_box");
		$label = new GtkLabel("Общий прогресс\n");
		$progress_box->add($label);
		$overall_bar = new GtkProgressBar();
		$overall_bar->set_hexpand(true);
		$overall_box->add($overall_bar);
		$progress_box->add($overall_box);
		$label = new GtkLabel("\nПрогресс отдельного файла\n");
		$progress_box->add($label);
		$progress_box->add($single_box);
		$progress_window->add($progress_box);
		$speed_label = new GtkLabel("");
		$single_bar = new GtkProgressBar();
		$single_bar->set_hexpand(true);
		$single_box->add($single_bar);
		$single_file_label = new GtkLabel("");
		$single_size_label = new GtkLabel("");
		$single_speed_label = new GtkLabel("");
		$single_box->add($single_file_label);
		$single_box->add($single_size_label);
		$single_box->add($single_speed_label);
		$cancel = GtkButton::new_with_label("Прервать");
		$cancel->connect("clicked", function ($widget) {
			global $emergency_cancel, $progress_window;
			echo "Cancelling ... \n";
			$emergency_cancel = true;
			$progress_window->destroy();
			return false;
		});
		$progress_box->add($cancel);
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
		});
		$progress_window->show_all();
		$percent = 0;
		$win->realize();
		// Сначала создаем каталоги в пункте назначения
		echo "Создаем каталоги \n";
		for ($i = 1;$i <= count($files);$i++) {
			if (is_dir($files[$i]["source"])) {
				echo $files[$i]["source"] . " -> " . $files[$i]["destination"] . "\n";
				mkdir($files[$i]["destination"], 0755, true);
			}
		}
		$all = count($files);
		// Потом копируем туда файлы
		$max = round(count($files) / 50, 0);
		echo "Копируем файлы ($max)\n";
		for ($i = 1;$i <= count($files);$i++) {
			$dirname = pathinfo($files[$i]["source"]) ["dirname"];
			if (!is_dir($dirname)) {
				mkdir($dirname, 0755, true);
			}
			if (is_file($files[$i]["source"])) {
				$old = $percent;
				$percent = round($i / $all * 100);
				if ($emergency_cancel) {
					unset($files);
					echo "GOT cancel signal \n";
					$progress_window->destroy();
					//		$files_array1 = read_files($current_directory, "name");// Поменять на зависящее от конфига
					//		draw_files($files_array1, $rightbox);
					return false;
				}
				if ($old != $percent) {
					$overall_bar->set_fraction($percent / 100);
$gd = gdk_pixbuf_to_gd(GdkPixbuf::new_from_icon_theme("file-manager", 128));
$x = imagesx($gd);
$y = imagesx($gd);
imagesavealpha($gd, true);
imagesetthickness($gd, 10);
//imagettftext($gd, 28, 1, 13, round($y/2,0)+1, imagecolorallocatealpha($gd, 0, 0, 0, 0), "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf", "$percent"."%");
// imagettftext($gd, 28, 1, 12, round($y/2,0), imagecolorallocatealpha($gd, 255, 255, 255, 0), "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf", "$percent"."%");
imagefilledrectangle($gd,0,0,$percent,$y, imagecolorallocatealpha($gd, 0, 50, 200, 50));
$progress_window->set_icon(gd_to_pixbuf($gd));
					
					$x = "";
					for ($n = 1;$n <= round($percent / 10, 0);$n++) {
						$x .= "█";
					}
					$progress_window->set_title($x);
				}
				while (Gtk::events_pending()) {
					Gtk::main_iteration();
				}
				if (!$emergency_cancel) {
					copy_file_blockwise($files[$i]["source"], $files[$i]["destination"]);
				}
			}
		}
		$progress_window->destroy();
		// $files_array1 = read_files($current_directory, "name");// Поменять на зависящее от конфига
		return true;
		//			draw_files($files_array1, $rightbox);
		//		echo "Копирование завершено \n";
		// print_r($files);
		
	}
	function copy_file_blockwise(string $source_path, string $destination_path, int $block_size = 8192):
		bool {
			global $size_label, $speed_label, $size_box, $single_bar, $single_file_label, $single_speed_label, $single_size_label, $emergency_cancel;
			$dest_bytes = 0;
			$src_bytes = realFileSize($source_path);
			$started_time = time();
			$all = round($src_bytes / 100, 0);
			$xx = 0;
			$single_file_label->set_label("");
			$single_speed_label->set_label("");
			$single_size_label->set_label("");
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
				if ($emergency_cancel) {
					fclose($destination_handle);
					fclose($source_handle);
					return false;
				}
				$bytes_written = fwrite($destination_handle, $data);
				$dest_bytes = $dest_bytes + $bytes_written;
				$xx++;
				if (!isset($percent)) {$percent = 0;}
				$old = $percent;
				$percent = round($dest_bytes / $src_bytes * 100);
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
				if ($old != $percent) {
					//						$size_label = new GtkLabel("█");
					//						$size_label = new GtkLabel("$percent %");
					//						$size_box->add($size_label);
					//					$size_box->show_all();
					$single_bar->set_fraction($percent / 100);
					$dmb = round($dest_bytes / 1024 / 1024, 1);
					$srcmb = round($src_bytes / 1024 / 1024, 1);
					if (time() - $started_time > 2) {
						$single_file_label->set_label($destination_path);
						$single_size_label->set_label("$dmb Мб из $srcmb Мб записано");
					}
					$single_speed_label->set_label("$speed $unit");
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
		

function getDirectorySizeIterator($directory) {
    $size = 0;
    if (!is_dir($directory)) {
        return 0;
    }

    try {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            if ($item->isFile()) {
                $size += $item->getSize();
            }
        }
    } catch (UnexpectedValueException $e) {
        // Обработка ошибок, например, если каталог не существует или нет прав
        echo "Ошибка при сканировании каталога: " . $e->getMessage() . "\n";
        //return 0;
    }

    return $size;
}

/*
Пример использования:
$targetDirectory = './my_directory'; // Укажите путь к вашему каталогу

if (is_dir($targetDirectory)) {
    $totalSize = getDirectorySizeIterator($targetDirectory);
    echo "Общий размер файлов в каталоге '" . $targetDirectory . "' (Iterator): " . formatBytes($totalSize) . "\n";
} else {
    echo "Каталог '" . $targetDirectory . "' не найден.\n";
}
*/
// Вспомогательная функция для форматирования размера (та же, что и выше)
function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');

    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);

    $bytes /= (1 << (10 * $pow));

    return round($bytes, $precision) . ' ' . $units[$pow];
}

function draw_about_dir() {
	global $win, $current_directory;
	$about_window = new GtkWindow();
	$about_window->set_modal(true);
	$about_window->set_size_request(320, 240);
	//$about_window->set_decorated(false);
	$about_window->set_transient_for($win);
	$about_window->set_position(4);
	$about_box = new GtkBox(GtkOrientation::VERTICAL, 10); // Общий бокс
	$label = new GtkLabel($current_directory);
	$label->set_name("bold");
	$about_box->add($label);
	$x = stat($current_directory);
	print_r($x);
	
    $totalSize = getDirectorySizeIterator($current_directory);
    $label = new GtkLabel("Размер директории: $totalSize");
    $about_box->add($label);

	
	$about_window->add($about_box);
	$about_window->show_all();
	
}

function check_marked($fullpath, $conf, $pixbuf)
{
	$color = 0;
		if (isset($conf["marked_green_$fullpath"])) {
			$color = "green";
		}
			if (isset($conf["marked_red_$fullpath"])) {
			$color = "red";
		}
			if (isset($conf["marked_blue_$fullpath"])) {
			$color = "blue";
		}
		if (isset($conf["marked_yellow_$fullpath"])) {
			$color = "yellow";
		}
		if (isset($conf["marked_magenta_$fullpath"])) {
			$color = "magenta";
		}
		if (isset($conf["marked_orange_$fullpath"])) {
			$color = "orange";
		}
	if ($color==0) {return $pixbuf;}
	$px = $pixbuf->save_to_buffer("png");
			$gd = imagecreatefromstring(base64_decode($px));
			$x = imagesx($gd);
			$y = imagesx($gd);
			imagealphablending($gd, true);
			imagesavealpha($gd, true);
			imageantialias($gd, true);
			imagesetinterpolation($gd, IMG_NEAREST_NEIGHBOUR);
			$trans_color = imagecolorallocatealpha($gd, 0, 0, 0, 127);
			imagecolortransparent($gd, $trans_color);
			
			switch ($color) {
				case "red":
					imagettftext($gd, round($x/2), 0, $x/2-4, round($y/2,0)+1, imagecolorallocatealpha($gd, 0, 0, 0, 50), "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf", "✔");
					imagettftext($gd, round($x/2), 0, $x/2-5, round($y/2,0), imagecolorallocatealpha($gd, 255, 0, 0, 50), "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf", "✔");
					break;
				case "green": 
					imagettftext($gd, round($x/2), 0, $x/2-4, round($y/2,0)+1, imagecolorallocatealpha($gd, 0, 0, 0, 50), "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf", "✔");
					imagettftext($gd, round($x/2), 0, $x/2-5, round($y/2,0), imagecolorallocatealpha($gd, 0, 255, 0, 50), "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf", "✔");
					break;
				case "blue": 
					imagettftext($gd, round($x/2), 0, $x/2-4, round($y/2,0)+1, imagecolorallocatealpha($gd, 0, 0, 0, 50), "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf", "✔");
					imagettftext($gd, round($x/2), 0, $x/2-5, round($y/2,0), imagecolorallocatealpha($gd, 0, 0, 255, 50), "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf", "✔");
					break;
				case "yellow": 
					imagettftext($gd, round($x/2), 0, $x/2-4, round($y/2,0)+1, imagecolorallocatealpha($gd, 0, 0, 0, 50), "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf", "✔");
					imagettftext($gd, round($x/2), 0, $x/2-5, round($y/2,0), imagecolorallocatealpha($gd, 255, 255, 0, 10), "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf", "✔");
					break;
				case "magenta": 
					imagettftext($gd, round($x/2), 0, $x/2-4, round($y/2,0)+1, imagecolorallocatealpha($gd, 0, 0, 0, 50), "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf", "✔");
					imagettftext($gd, round($x/2), 0, $x/2-5, round($y/2,0), imagecolorallocatealpha($gd, 255, 0, 255, 50), "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf", "✔");
					break;
				case "orange": 
					imagettftext($gd, round($x/2), 0, $x/2-4, round($y/2,0)+1, imagecolorallocatealpha($gd, 0, 0, 0, 50), "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf", "✔");
					imagettftext($gd, round($x/2), 0, $x/2-5, round($y/2,0), imagecolorallocatealpha($gd, 255, 150, 0, 50), "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf", "✔");
					break;			
			}
			
			
			ob_start();
			imagepng($gd);
			$image_data = ob_get_clean(); // Это бинарные данные PNG
			imagedestroy($gd);
			$size = strlen(bin2hex($image_data))/2;
			$pixbuf = GdkPixbuf::new_from_bytes($image_data, $size*2);
			return $pixbuf;
	
	
}

function is_hidden(string $filename): bool
{
    $basename = basename($filename);
    return (str_starts_with($basename, '.') && $basename !== '.' && $basename !== '..');
}

function recursivelyDeleteFiles($dir) {
    // Проверяем, существует ли директория и является ли она директорией
    if (!file_exists($dir) || !is_dir($dir)) {
        echo "Ошибка: Директория '$dir' не существует или не является директорией.\n";
        return false;
    }

    // Открываем директорию
    $items = scandir($dir);

    foreach ($items as $item) {
        // Пропускаем . и ..
        if ($item === '.' || $item === '..') {
            continue;
        }

        $path = $dir . DIRECTORY_SEPARATOR . $item;

        // Если это директория, вызываем функцию рекурсивно
        if (is_dir($path)) {
            echo "Вход в директорию: " . $path . "\n";
            recursivelyDeleteFiles($path);
        }
        // Если это файл, удаляем его
        else if (is_file($path)) {
            if (unlink($path)) {
                echo "Удален файл: " . $path . "\n";
            } else {
                echo "Ошибка при удалении файла: " . $path . "\n";
            }
        }
    }

    // После удаления всех файлов и поддиректорий, удаляем саму директорию
    if (rmdir($dir)) {
        echo "Удалена директория: " . $dir . "\n";
        return true;
    } else {
        echo "Ошибка при удалении директории: " . $dir . "\n";
        return false;
    }
}


function add_symlink($pixbuf, $pixels)
{
	$px = $pixbuf->save_to_buffer("png");
	/*
	$src = imagecreatefrompng("/usr/local/supreme/assets/symlink.png");
	imagealphablending($src, true);
	imagesavealpha($src, true);
	imageantialias($src, true);
	list($width, $height) = getimagesize("/usr/local/supreme/assets/symlink.png");
	*/
	$gd = imagecreatefromstring(base64_decode($px));
	imagettftext($gd, 12, 0, 2, 16, imagecolorallocatealpha($gd, 255, 255, 255, 0), "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf", "↶");
	imagettftext($gd, 12, 0, 1, 15, imagecolorallocatealpha($gd, 0, 0, 0, 0), "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf", "↶");
	$x = imagesx($gd);
	$y = imagesx($gd);
	imagealphablending($gd, true);
	imagesavealpha($gd, true);
	imageantialias($gd, true);
	imagesetinterpolation($gd, IMG_NEAREST_NEIGHBOUR);
	/*$trans_color = imagecolorallocatealpha($gd, 0, 0, 0, 127);
	imagecolortransparent($gd, $trans_color);
	imagecopyresized($gd, $src, 0, 0, 0, 0, $pixels/3, $pixels/3, $width, $height);
	*/
	ob_start();
	imagepng($gd);
	$image_data = ob_get_clean(); // Это бинарные данные PNG
	imagedestroy($gd);
	$size = strlen(bin2hex($image_data))/2;
	$pixbuf = GdkPixbuf::new_from_bytes($image_data, $size*2);
	return $pixbuf;
	
	
}



?>
