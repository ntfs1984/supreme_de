#!/usr/local/supreme/php/bin/php
<?php
// Описание нашего интерфейса
$introspection_xml = "
<!DOCTYPE node PUBLIC \"-//freedesktop//DTD D-BUS Object Introspection 1.0//EN\"
\"http://www.freedesktop.org/standards/dbus/1.0/introspect.dtd\">
<node>
  <interface name=\"com.example.MethodCallExample\">
    <method name=\"SayHello\">
      <arg direction=\"out\" type=\"s\" name=\"response\"/>
    </method>
  </interface>
  <interface name=\"org.freedesktop.DBus.Introspectable\">
    <method name=\"Introspect\">
      <arg direction=\"out\" type=\"s\"/>
    </method>
  </interface>
</node>
";
// Инициализируем новое подключение d-bus
$dbus = new Ldbus(DBUS_BUS_SESSION); 
// Регистрируем шину
$dbus->bus_request_name("org.Supreme.test");
usleep(25000);
while(true) {
	usleep(25000);
	// Если мы получили сообщение на шине, и оно то которое мы ловим - значит тру
	if ($dbus->connection_pop_message()) {
		// В $message у нас будет лежать JSON ответа.
		$message = json_decode($dbus->message_get_all(),true);
		// Хотя в примерах рекомендуется вызывать функцию message_is_method_call для проверки, метод ли это - мы можем парсить непосредственно тело сообщения, чтобы это понять
		if (($message["message_type"]==1) and ($message["interface"]=="org.freedesktop.DBus.Introspectable") and ($message["member"]=="Introspect")) {
			// Функция формирования ответа на метод
			$dbus->message_new_method_return();
			// Ответом на метод будет текстовая строка с содержимым интроспекции
			$dbus->message_append_args(DBUS_TYPE_STRING,$introspection_xml);
			// Шлем сообщение в d-bus
			$dbus->connection_send();
		}
	}
}
