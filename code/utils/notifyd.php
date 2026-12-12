#!/usr/local/supreme/php/bin/php
<?php

/**
 * Supreme Notification Daemon - Lightweight Engine with Icon Support
 */

define('INTROSPECTION_XML', '<node>
  <interface name="org.freedesktop.DBus.Introspectable">
    <method name="Introspect">
      <arg name="xml_data" type="s" direction="out"/>
    </method>
  </interface>
  <interface name="org.freedesktop.DBus.Properties">
    <method name="Get">
      <arg name="interface_name" type="s" direction="in"/>
      <arg name="property_name" type="s" direction="in"/>
      <arg name="value" type="v" direction="out"/>
    </method>
    <method name="GetAll">
      <arg name="interface_name" type="s" direction="in"/>
      <arg name="properties" type="a{sv}" direction="out"/>
    </method>
    <method name="Set">
      <arg name="interface_name" type="s" direction="in"/>
      <arg name="property_name" type="s" direction="in"/>
      <arg name="value" type="v" direction="in"/>
    </method>
    <signal name="PropertiesChanged">
      <arg type="s" name="interface_name"/>
      <arg type="a{sv}" name="changed_properties"/>
      <arg type="as" name="invalidated_properties"/>
    </signal>
  </interface>
  <interface name="org.freedesktop.DBus.Peer">
    <method name="Ping"/>
    <method name="GetMachineId">
      <arg name="machine_uuid" type="s" direction="out"/>
    </method>
  </interface>
  <interface name="org.freedesktop.Notifications">
    <method name="GetCapabilities">
      <arg name="capabilities" type="as" direction="out"/>
    </method>
    <method name="Notify">
      <arg name="app_name" type="s" direction="in"/>
      <arg name="replaces_id" type="u" direction="in"/>
      <arg name="app_icon" type="s" direction="in"/>
      <arg name="summary" type="s" direction="in"/>
      <arg name="body" type="s" direction="in"/>
      <arg name="actions" type="as" direction="in"/>
      <arg name="hints" type="a{sv}" direction="in"/>
      <arg name="expire_timeout" type="i" direction="in"/>
      <arg name="id" type="u" direction="out"/>
    </method>
    <method name="CloseNotification">
      <arg name="id" type="u" direction="in"/>
    </method>
    <method name="GetServerInformation">
      <arg name="name" type="s" direction="out"/>
      <arg name="vendor" type="s" direction="out"/>
      <arg name="version" type="s" direction="out"/>
      <arg name="spec_version" type="s" direction="out"/>
    </method>
    <signal name="NotificationClosed">
      <arg type="u" name="id"/>
      <arg type="u" name="reason"/>
    </signal>
  </interface>
</node>');

// Ядро Supreme
include_once "/usr/local/supreme/core/core.php";

// Глобальное состояние
global $dbus, $notifs, $next_notif_id, $screen_width, $screen_height, $position, $css_provider;

$position = "top"; // "top" или "bottom"
$notifs = [];
$next_notif_id = 1;

/**
 * Чтение конфигурации Supreme
 */
function get_notification_config(): array {
    $user = $_SERVER["USER"] ?? "root";
    $config_path = "/home/" . $user . "/.config/supreme.conf";
    
    $defaults = [
        "notifications_click_action"  => "close",
        "notifications_close_timeout" => 5,
        "notifications_theme"         => "default",
        "notifications_amount_show"   => 5,
        "notifications_truncate_long" => 0,
        "button_layout"               => "menu:minimize,maximize,close"
    ];

    if (function_exists('read_config_to_array') && file_exists($config_path)) {
        $user_conf = read_config_to_array($config_path);
        return array_merge($defaults, $user_conf);
    }

    return $defaults;
}

// Инициализация D-Bus и GTK
$dbus = new Ldbus(DBUS_BUS_SESSION);
$dbus->bus_request_name("org.freedesktop.Notifications");

Gtk::init();

$screen = new GdkWindow();
$root_window = $screen->get_default_root_window();
$screen_width = $root_window->get_width();
$screen_height = $root_window->get_height();

// Стили оформления
$css_provider = new GtkCssProvider();
$css_data = "
    #notif_default {
        background-color: @theme_bg_color;
        color: @theme_fg_color;
        border: 1px solid #444444;
        border-radius: 6px;
        padding: 10px;
    }
    #notif_inverted {
        background-color: @theme_fg_color;
        color: @theme_bg_color;
        border: 1px solid #444444;
        border-radius: 6px;
        padding: 10px;
    }
    #btn_default {
        background-color: @theme_bg_color;
        color: @theme_fg_color;
    }
    #btn_inverted {
        background-color: @theme_fg_color;
        color: @theme_bg_color;
    }
";
$css_provider->load_from_data($css_data);

$style_context = new GtkStyleContext();
$style_context->add_provider_for_screen($css_provider, 800);

cli_set_process_title("supreme-notifyd");

echo "[+] Supreme Notification Daemon v1.2 initialized.\n";

/**
 * Удаление окна
 */
function destroy_notif_window(&$notif) {
    if (isset($notif["window"])) {
        $children = $notif["window"]->get_children();
        foreach ($children as $child) {
            $child->destroy();
        }
        $notif["window"]->destroy();
        unset($notif["window"]);
    }
}

/**
 * Пересчет позиций окон на экране
 */
function redraw_windows() {
    global $notifs, $screen_width, $screen_height, $position;

    $time = time();

    foreach ($notifs as $index => &$notif) {
        if ($notif["expires"] > 0 && $time > $notif["expires"]) {
            destroy_notif_window($notif);
            unset($notifs[$index]);
        }
    }
    unset($notif);

    $notifs = array_values($notifs);
    $count = count($notifs);

    if ($count === 0) {
        return;
    }

    if ($position === "top") {
        $current_y = 25;
        for ($i = 0; $i < $count; $i++) {
            if (!isset($notifs[$i]["window"])) continue;

            $win = $notifs[$i]["window"];
            $size = $win->get_size();
            $win_width = $size["width"];
            $win_height = $size["height"];

            $x = $screen_width - $win_width - 25;
            $win->move($x, $current_y);
            
            $current_y += $win_height + 10;
        }
    } else {
        $total_height = 0;
        $heights = [];
        for ($i = 0; $i < $count; $i++) {
            if (isset($notifs[$i]["window"])) {
                $size = $notifs[$i]["window"]->get_size();
                $heights[$i] = $size["height"];
                $total_height += $heights[$i] + 10;
            }
        }

        $current_y = $screen_height - $total_height - 50;
        for ($i = 0; $i < $count; $i++) {
            if (!isset($notifs[$i]["window"])) continue;

            $win = $notifs[$i]["window"];
            $size = $win->get_size();
            $win_width = $size["width"];
            
            $x = $screen_width - $win_width - 25;
            $win->move($x, $current_y);

            $current_y += $heights[$i] + 10;
        }
    }
}

/**
 * Кнопка закрытия
 */
function create_close_button($id, string $theme_class): GtkButton {
    $btn_theme = str_replace("notif_", "btn_", $theme_class);
    $icon = GtkImage::new_from_icon_name("window-close-symbolic", GtkIconSize::MENU);
    $btn = new GtkButton();
    $btn->set_name($btn_theme);
    $btn->set_image($icon);
    $btn->set_relief(GtkReliefStyle::NONE);
    $btn->set_focus_on_click(false);

    $ctx = $btn->get_style_context();
    $ctx->add_class("titlebutton");
    $ctx->add_class("close");

    $btn->connect("clicked", function() use ($id) {
        global $notifs;
        foreach ($notifs as $index => &$notif) {
            if ($notif["id"] == $id) {
                destroy_notif_window($notif);
                unset($notifs[$index]);
                break;
            }
        }
        unset($notif);
        $notifs = array_values($notifs);
        redraw_windows();
    });

    return $btn;
}

/**
 * Создание виджета иконки
 */
function create_icon_widget(string $icon_name, array $hints): ?GtkImage {
    // 1. Поиск по имени из системной темы или прямому пути
    if (!empty($icon_name)) {
        if (file_exists($icon_name)) {
            return GtkImage::new_from_file($icon_name);
        }
        return GtkImage::new_from_icon_name($icon_name, 3);
    }

    // 2. Поиск пути к файлу в hints
    if (isset($hints["image-path"]) && file_exists($hints["image-path"])) {
        return GtkImage::new_from_file($hints["image-path"]);
    }

    return null;
}

/**
 * Обработка сообщения D-Bus
 */
function process_dbus_message(Ldbus $dbus) {
    global $notifs, $next_notif_id;

    if (!$dbus->connection_pop_message()) {
        return;
    }

    $raw = $dbus->message_get_all();
    if (!$raw) {
        return;
    }

    $message = json_decode($raw, true);
    if (!isset($message["member"])) {
        return;
    }

    $method = $message["member"];

    switch ($method) {
        case "Introspect":
            $dbus->message_new_method_return();
            $dbus->message_append_args(DBUS_TYPE_STRING, INTROSPECTION_XML);
            $dbus->connection_send();
            break;

        case "GetServerInformation":
            $dbus->message_new_method_return();
            $dbus->message_append_args(DBUS_TYPE_STRING, "Supreme Notification Daemon");
            $dbus->message_append_args(DBUS_TYPE_STRING, "Supreme Desktop");
            $dbus->message_append_args(DBUS_TYPE_STRING, "1.2.0");
            $dbus->message_append_args(DBUS_TYPE_STRING, "1.2");
            $dbus->connection_send();
            break;

        case "GetCapabilities":
            $dbus->message_new_method_return();
            $capabilities = ["body", "body-markup", "icon-static"];
            foreach ($capabilities as $cap) {
                $dbus->message_append_args(DBUS_TYPE_STRING, $cap);
            }
            $dbus->connection_send();
            break;

        case "Notify":
            $conf = get_notification_config();

            $args = $message["arguments"] ?? [];
            $app_name    = $args[0] ?? '';
            $replaces_id = $args[1] ?? 0;
            $app_icon    = $args[2] ?? '';
            $summary     = $args[3] ?? '';
            $body        = $args[4] ?? '';
            $actions     = $args[5] ?? [];
            $hints       = $args[6] ?? [];
            $expire_time = $args[7] ?? -1;

            $id = ($replaces_id > 0) ? $replaces_id : $next_notif_id++;

            $dbus->message_new_method_return();
            $dbus->message_append_args(DBUS_TYPE_INT32, $id);
            $dbus->connection_send();

            // Обрезка текста
            if ((int)$conf["notifications_truncate_long"] === 1 && mb_strlen($body) > 64) {
                $body = mb_substr($body, 0, 61) . "...";
            }

            // Ограничение количества
            $max_amount = (int)$conf["notifications_amount_show"];
            if ($max_amount > 0 && count($notifs) >= $max_amount) {
                $oldest = array_shift($notifs);
                if ($oldest) {
                    destroy_notif_window($oldest);
                }
            }

            // Время жизни
            if ($expire_time > 0) {
                $expires = time() + (int)ceil($expire_time / 1000);
            } else {
                $timeout_sec = (int)$conf["notifications_close_timeout"];
                $expires = ($timeout_sec === 0) ? 0 : time() + $timeout_sec;
            }

            // Окно GTK
            $win = new GtkWindow(0);
            $win->set_title("Notif #{$id} [{$app_name}]");
            $win->set_default_size(320, 80);
            $win->set_resizable(false);
            $win->set_type_hint(6);
            $win->set_skip_taskbar_hint(true);
            $win->set_decorated(false);

            $screen = $win->get_screen();
            $visual = $screen->get_rgba_visual();
            if ($visual) {
                $win->set_visual($visual);
            }
            $win->set_app_paintable(true);

            $theme_class = ($conf["notifications_theme"] === "inverted") ? "notif_inverted" : "notif_default";
            $opacity = ($conf["notifications_opacity"] === "1") ? 0.7 : 1;
			$win->set_opacity($opacity);
            // Основной контейнер
            $main_vbox = new GtkBox(GtkOrientation::VERTICAL, 2);
            $main_vbox->set_name($theme_class);
            $main_vbox->set_border_width(6);

            // Заголовочный блок с кнопкой закрытия
            $header_box = new GtkBox(GtkOrientation::HORIZONTAL, 0);
            $close_btn = create_close_button($id, $theme_class);

            if (strpos($conf["button_layout"], "close,") === 0) {
                $header_box->pack_start($close_btn, false, false, 0);
            } else {
                $header_box->pack_end($close_btn, false, false, 0);
            }

            $main_vbox->pack_start($header_box, false, false, 0);

            // Контент: Иконка + Текст
            $content_hbox = new GtkBox(GtkOrientation::HORIZONTAL, 6);
            
            $icon_widget = create_icon_widget($app_icon, $hints);
            if ($icon_widget) {
                $content_hbox->pack_start($icon_widget, false, false, 2);
            }

            $text_vbox = new GtkBox(GtkOrientation::VERTICAL, 2);
            
            $label_title = new GtkLabel("<b>" . $summary . "</b>");
            $label_title->set_use_markup(true);
            $label_title->set_xalign(0.0);
			echo "BODY: $body\n";
            $label_body = new GtkLabel($body);
            $label_body->set_line_wrap(true);
            $label_body->set_use_markup(true);
            $label_body->set_xalign(0.0);

            $text_vbox->add($label_title);
            $text_vbox->add($label_body);
            $content_hbox->pack_start($text_vbox, true, true, 0);

            // Обработка клика по плашке
            $event_box = new GtkEventBox();
            $event_box->add($content_hbox);

            $event_box->connect("button-press-event", function($widget, $event) use ($id, $conf) {
                global $notifs;
                if ($conf["notifications_click_action"] === "close") {
                    foreach ($notifs as $index => &$notif) {
                        if ($notif["id"] == $id) {
                            destroy_notif_window($notif);
                            unset($notifs[$index]);
                            break;
                        }
                    }
                    unset($notif);
                    $notifs = array_values($notifs);
                    redraw_windows();
                }
            });

            $main_vbox->pack_start($event_box, true, true, 0);

            $win->add($main_vbox);
            $win->show_all();

            $notifs[] = [
                "id"       => $id,
                "window"   => $win,
                "expires"  => $expires,
                "created"  => time()
            ];

            redraw_windows();
            break;

        case "CloseNotification":
            $args = $message["arguments"] ?? [];
            $target_id = $args[0] ?? 0;

            $dbus->message_new_method_return();
            $dbus->connection_send();

            foreach ($notifs as $index => &$notif) {
                if ($notif["id"] == $target_id) {
                    destroy_notif_window($notif);
                    unset($notifs[$index]);
                    break;
                }
            }
            unset($notif);

            $notifs = array_values($notifs);
            redraw_windows();
            break;

        case "Ping":
            $dbus->message_new_method_return();
            $dbus->connection_send();
            break;
    }
}

// Главный цикл
Gtk::timeout_add(150, function() use ($dbus) {
    process_dbus_message($dbus);
    redraw_windows();
    return true;
});

Gtk::main();
