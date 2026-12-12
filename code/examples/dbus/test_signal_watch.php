#!/usr/local/supreme/php/bin/php
<?php
$dbus = new Ldbus(DBUS_BUS_SESSION); // Инициализируем новое подключение d-bus
$dbus->add_match("type='signal',interface='org.freedesktop.DBus',member='NameOwnerChanged'"); // Добавляем фильтр
// $dbus->add_match("type='signal',interface='org.freedesktop.DBus',member='NameOwnerChanged'"); Если нужно - добавляем еще фильтр отдельной строкой
while(true) {
	usleep(25000);
	// Если мы получили сообщение на шине, и оно то которое мы ловим - значит тру
	if (($dbus->connection_pop_message())and($dbus->message_is_signal("org.freedesktop.DBus","NameOwnerChanged"))) {
		echo "Name owners changed \n";
		break;
	}
}
$dbus->message_unref(DBUS_INCOMING); // Очищаем все входящие сообщения для освобождения памяти и следующих операций
