#!/usr/local/supreme/php/bin/php
<?php
$thread1 = new Multitask();
function zalupa() {
while (true) {
	echo "Second thread iter \n";
	sleep(2);
}
}
//$this->dbus->listen_signal("org.freedesktop.DBus", "NameOwnerChanged", function($value) {
$thread1->Run("zalupa");
while (true) {
	echo "Main thread iter \n";
	sleep(1);
}
