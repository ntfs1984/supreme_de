#!/usr/local/supreme/php/bin/php
<?php

// 1. Инициализируем GTK
if (!class_exists('Gtk')) {
    die("Ошибка: Расширение php-gtk3 не установлено.\n");
}

Gtk::init();

// 2. Собираем уникальные исполняемые файлы из $PATH в ассоциативный массив для быстрой проверки за O(1)
$commands = [];
$envPath = getenv('PATH');
if ($envPath) {
    $dirs = explode(':', $envPath);
    foreach ($dirs as $dir) {
        if (is_dir($dir)) {
            $files = @scandir($dir);
            if ($files) {
                foreach ($files as $file) {
                    if ($file === '.' || $file === '..') {
                        continue;
                    }
                    $fullPath = rtrim($dir, '/') . '/' . $file;
                    if (@is_executable($fullPath)) {
                        $commands[$file] = true; // Быстрый хэш-мап
                    }
                }
            }
        }
    }
}

// 3. Создаем главное окно
$window = new GtkWindow();
$window->set_title("Выполнить");
$window->set_default_size(350, 100);
$window->set_resizable(false);
$window->set_position(3); // GTK_WIN_POS_CENTER
$window->set_border_width(10);

$window->connect('destroy', function() {
    Gtk::main_quit();
});

// Основной вертикальный контейнер
$mainBox = new GtkBox(GtkOrientation::VERTICAL, 8);
$window->add($mainBox);

// Подсказка
$label = new GtkLabel("Введите имя программы или команду:");
$label->set_halign(GtkAlign::START);
$mainBox->pack_start($label, false, false, 0);

// 4. Поле ввода GtkEntry
$entry = new GtkEntry();
$mainBox->pack_start($entry, false, false, 0);

// Константа для правой стороны иконки в GtkEntry
// В GTK3: GTK_ENTRY_ICON_PRIMARY = 0, GTK_ENTRY_ICON_SECONDARY = 1
$iconPositionSecondary = 1;

// Отслеживаем изменение текста для проверки команды
$entry->connect('changed', function($widget) use (&$commands) {
    $text = trim($widget->get_text());

    if (empty($text)) {
        // Если поле пустое — убираем иконку и подсказку
        // В GTK3 свойства иконок называются 'secondary-icon-name' и 'secondary-icon-tooltip-text'
        $widget->set_property('secondary-icon-name', null);
        $widget->set_property('secondary-icon-tooltip-text', null);
        return;
    }

    // Проверяем, существует ли введённая команда в нашем списке $PATH
    if (isset($commands[$text])) {
        // Устанавливаем системную иконку через свойство GObject.
        // 'emblem-default' или 'gtk-ok' — стандартные имена в темах Linux.
        $widget->set_property('secondary-icon-name', 'emblem-default');
        $widget->set_property('secondary-icon-tooltip-text', "Команда найдена в PATH");
    } else {
        // Если команды нет — очищаем иконку
        $widget->set_property('secondary-icon-name', null);
        $widget->set_property('secondary-icon-tooltip-text', null);
    }
});

// 5. Кнопка запуска
$btnBox = new GtkBox(GtkOrientation::HORIZONTAL, 0);
$btnBox->set_halign(GtkAlign::END);

$runButton = GtkButton::new_with_label("Выполнить");
$btnBox->pack_start($runButton, false, false, 0);
$mainBox->pack_start($btnBox, false, false, 0);

// Функция выполнения
$executeCommand = function() use ($entry) {
    $rawCommand = trim($entry->get_text());
    if (empty($rawCommand)) {
        return;
    }

    $process = "nohup " . $rawCommand . " > /dev/null 2>&1 &";
    shell_exec($process);

    Gtk::main_quit();
};

$runButton->connect('clicked', $executeCommand);
$entry->connect('activate', $executeCommand);

// Отображаем и запускаем
$window->show_all();
Gtk::main();
