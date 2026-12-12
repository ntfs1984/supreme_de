#!/usr/local/supreme/php/bin/php
<?php

// 1. Инициализация графической системы
Gtk::init();

// 2. Создаем главное окно
$window = new GtkWindow();
$window->set_title("Поиск файлов");
$window->set_default_size(700, 500);
$window->set_position(1); // GTK_WIN_POS_CENTER
$window->set_icon_name("preferences-system-search");

$window->connect('destroy', function() {
    Gtk::main_quit();
});

// Главный вертикальный контейнер
$main_box = new GtkBox(GtkOrientation::VERTICAL, 10);
$main_box->set_margin_start(15);
$main_box->set_margin_end(15);
$main_box->set_margin_top(15);
$main_box->set_margin_bottom(15);

// --- БЛОК 1: Маска файла ---
$lbl_mask = new GtkLabel("Маска имени файла (например, *.php):");
$lbl_mask->set_xalign(0.0);
$main_box->pack_start($lbl_mask, false, false, 0);

$entry_mask = new GtkEntry();
$entry_mask->set_placeholder_text("*.php, *.txt, config.* ...");
$main_box->pack_start($entry_mask, false, false, 0);

// --- БЛОК 2: Путь поиска ---
$lbl_path = new GtkLabel("Путь поиска (пусто — текущая директория):");
$lbl_path->set_xalign(0.0);
$main_box->pack_start($lbl_path, false, false, 0);

$entry_path = new GtkEntry();
$entry_path->set_placeholder_text("Оставьте пустым или укажите путь...");
$homeDir = getenv('HOME') ?? ($_SERVER['HOMEDRIVE'] . $_SERVER['HOMEPATH']);
$entry_path->set_text($homeDir);
$main_box->pack_start($entry_path, false, false, 0);

// --- БЛОК 3: Кнопка "Найти" ---
$btn_search = new GtkButton();
$btn_search->set_label("Найти");
$main_box->pack_start($btn_search, false, false, 5);


// --- БЛОК 4: Создание таблицы (TreeView) ---

// Создаем представление таблицы
$tree_view = new GtkTreeView($list_store);

// Определяем типы данных для колонок в модели
$list_store = new GtkListStore(Gobject::TYPE_STRING, Gobject::TYPE_STRING, Gobject::TYPE_STRING);

$tree_view->set_model($list_store);

// Настраиваем отрисовщик текста для ячеек
$renderer = new GtkCellRendererText();

// Колонка 2: Полный путь
$col_path = new GtkTreeViewColumn("Найденный файл", $renderer, "text", 0);
$col_path->set_resizable(true);
$tree_view->append_column($col_path);

// Колонка 3: Размер файла
$col_size = new GtkTreeViewColumn("Размер файла", $renderer, "text", 1);
$col_size->set_resizable(true);
$tree_view->append_column($col_size);

// Колонка 4: Дата изменения
$col_date = new GtkTreeViewColumn("Дата изменения", $renderer, "text", 2);
$col_date->set_resizable(true);
$tree_view->append_column($col_date);

// Контейнер прокрутки для таблицы
$scroll = new GtkScrolledWindow();
$scroll->set_policy(GtkPolicyType::AUTOMATIC, GtkPolicyType::AUTOMATIC);
$scroll->add($tree_view);

$main_box->pack_start($scroll, true, true, 0);


// --- ОБРАБОТКА КЛИКА ПО СТРОКЕ (Двойной клик) ---
$tree_view->connect('row-activated', function($view, $path, $column) use ($list_store) {
    $iter = $list_store->get_iter($path);
    if ($iter) {
        $file_name = $list_store->get_value($iter, 0);
        $full_path = $list_store->get_value($iter, 1);
        
        echo "Двойной клик по файлу: {$file_name}" . PHP_EOL;
        echo "Полный путь: {$full_path}" . PHP_EOL;
    }
});


// --- ОБРАБОТКА ПРАВОЙ КНОПКИ МЫШИ (Контекстное меню) ---
$context_menu = null;

$tree_view->connect('button-release-event', function($view, $event) use ($list_store, &$context_menu) {
    if ($event->button->button === 3) {
        $x = $event->button->x;
        $y = $event->button->y;

        $cell_info = $view->get_path_at_pos($x, $y);
        
        if ($cell_info && is_array($cell_info[0])) {
            $string_path = implode(':', $cell_info[0]);

            $selection = $view->get_selection();
            $selection->select_path($string_path);

            $iter = $list_store->get_iter($string_path);
            
            if ($iter) {
                $full_path = $list_store->get_value($iter, 0);

                $context_menu = new GtkMenu();

                $menu_item = GtkMenuItem::new_with_label("Показать в файловом менеджере");
                $menu_item->connect('activate', function() use ($full_path) {
					exec("/usr/local/supreme/apps/explorer/index.php $full_path &");
                    echo "Контекстное меню -> Показать для файла: " . $full_path . PHP_EOL;
                });
				$context_menu->append($menu_item);
				
				
				if (is_executable($full_path)) {
					$menu_item = GtkMenuItem::new_with_label("Запустить");
					$menu_item->connect('activate', function() use ($full_path) {
						exec("$full_path &");
						echo "Контекстное меню -> Показать для файла: " . $full_path . PHP_EOL;
					});
					$context_menu->append($menu_item);
				}

                $menu_item = GtkMenuItem::new_with_label("Свойства");
                $menu_item->connect('activate', function() use ($full_path) {
					exec("/usr/local/supreme/apps/explorer/properties.php $full_path &");
                    echo "Контекстное меню -> Показать для файла: " . $full_path . PHP_EOL;
                });
				$context_menu->append($menu_item);
				
                
                $context_menu->show_all();
                
                // Передаем текущее GdkEvent, чтобы меню захватило устройство ввода 
                // и не закрывалось при отпускании кнопки
                $context_menu->popup_at_pointer($event);
                return false;
            }
        }
        return true; 
    }
    return false;
});


// --- РЕКУРСИВНАЯ ФУНКЦИЯ ПОИСКА С ЗАПИСЬЮ В ТАБЛИЦУ ---
function search_files_recursive($dir, $mask, $list_store, &$counter) {
    $dir = rtrim($dir, DIRECTORY_SEPARATOR);
    $handle = @opendir($dir);
    
    if (!$handle) {
        return;
    }

    while (($item = readdir($handle)) !== false) {
        if ($item === '.' || $item === '..') {
            continue;
        }

        $full_path = $dir . DIRECTORY_SEPARATOR . $item;

        if (is_dir($full_path)) {
            search_files_recursive($full_path, $mask, $list_store, $counter);
        } else {
            if (fnmatch($mask, $item, FNM_CASEFOLD)) {
                $counter++;
                if (is_file($full_path)) {
					$fsize = filesize($full_path);
					$fsize_kb = round($fsize/1024,1)." Kb";
				} else {
					$fsize_kb = "";
				}
                $lastModified = date("d.m.Y H:i:s", filemtime($full_path));
                $list_store->append(["$full_path", "$fsize_kb", "$lastModified"]);
            }
        }

        while (Gtk::events_pending()) {
            Gtk::main_iteration();
        }
    }
    closedir($handle);
}


// --- ОБРАБОТЧИК КЛИКА КНОПКИ ---
$btn_search->connect('clicked', function() use ($entry_mask, $entry_path, $list_store, $btn_search) {
    $mask = trim($entry_mask->get_text());
    $path = trim($entry_path->get_text());

    if (empty($path)) {
        $path = getcwd();
    }

    if (!is_dir($path)) {
        return;
    }

    if (empty($mask)) {
        $mask = '*';
    }

    $list_store->clear();
    $btn_search->set_sensitive(false);
    
    $counter = 0;
    search_files_recursive($path, $mask, $list_store, $counter);

    $btn_search->set_sensitive(true);
});


// Запуск приложения
$window->add($main_box);
$window->show_all();
Gtk::main();
