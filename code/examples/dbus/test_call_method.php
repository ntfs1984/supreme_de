#!/usr/local/supreme/php/bin/php
<?php
// Инициализируем новое подключение d-bus
$dbus = new Ldbus(DBUS_BUS_SESSION); 
// Будем вызывать метод ContextMenu на шине :1.447 (у вас такой шины не будет, такие создаются динамически), в интерфейсе org.kde.StatusNotifierItem объекта /StatusNotifierItem
$dbus->message_new_method_call(":1.447","/StatusNotifierItem","org.kde.StatusNotifierItem","ContextMenu"); 
// Методу передадим две переменных типа DBUS_TYPE_INT32
$dbus->message_append_args(DBUS_TYPE_INT32,320);
$dbus->message_append_args(DBUS_TYPE_INT32,240);
// А еще например можно передать переменную типа string
// $dbus->message_append_args(DBUS_TYPE_STRING,"Hello");
$dbus->connection_send();
usleep(25000);
while(true) {
	usleep(25000);
	// Если мы получили сообщение на шине, и оно то которое мы ловим - значит тру
	if ($dbus->connection_pop_message()) {
		// В $message у нас будет лежать JSON ответа. Хотя конкретно наш пример ответ возвращать не должен.
		$message = $dbus->message_get_all();
		$array = json_decode($message, true);
		// Можем вывести весь массив
		print_r($array);
	}
}
