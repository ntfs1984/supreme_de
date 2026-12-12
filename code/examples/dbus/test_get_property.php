#!/usr/local/supreme/php/bin/php
<?php
/*
 
*/
// Инициализируем новое подключение d-bus
$dbus = new Ldbus(DBUS_BUS_SESSION); 

// Запрашиваем параметр GetAll, чтобы прочитать все свойства сразу
$dbus->message_new_method_call(":1.246","/StatusNotifierItem","org.freedesktop.DBus.Properties","GetAll"); 
$dbus->message_append_args(DBUS_TYPE_STRING,"org.kde.StatusNotifierItem");
$dbus->connection_send();
usleep(25000);
while(true) {
	usleep(25000);
	// Если мы получили сообщение на шине, и оно то которое мы ловим - значит тру
	if ($dbus->connection_pop_message()) {
		// В $message у нас будет лежать JSON всего что есть в Properties
		$message = $dbus->message_get_all();
		$array = json_decode($message, true);
		// Можем вывести весь массив
		print_r($array);
		// А можем прочитать определенное свойство
		$title = $array["arguments"][0][5];
		var_dump($title);
	}
}

/*
// Или можем прочитать конкретное свойство - Title
$dbus->message_new_method_call(":1.447","/StatusNotifierItem","org.freedesktop.DBus.Properties","Get"); 
$dbus->message_append_args(DBUS_TYPE_STRING,"org.kde.StatusNotifierItem");
$dbus->message_append_args(DBUS_TYPE_STRING,"Title");
$dbus->connection_send();
usleep(25000);
while(true) {
	usleep(25000);
	// Если мы получили сообщение на шине, и оно то которое мы ловим - значит тру
	if ($dbus->connection_pop_message()) {
		// В $message у нас будет лежать JSON всего что есть в Properties
		$message = $dbus->message_get_all();
		$array = json_decode($message, true);
		// Можем вывести весь массив
		if ($array["message_type"]==2) {
			print_r($array["arguments"][0]["value"]);
		}
	}
}
*/
