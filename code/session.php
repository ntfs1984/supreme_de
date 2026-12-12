#!/usr/local/supreme/php/bin/php
<?php
/* Простейший менеджер сессии
 * Опирается на шелл скрипты, так что лучше от него многого не ждать
 *
 *
 *
*/
$dbus = new Dbus();
$dbus->Verbose(true);
$dbus->Open_dbus("DBUS_BUS_SESSION");
$dbus->RegisterBus("org.supreme.Session");
$introspection_xml = "<!DOCTYPE node PUBLIC \"-//freedesktop//DTD D-BUS Object Introspection 1.0//EN\" \"http://www.freedesktop.org/standards/dbus/1.0/introspect.dtd\">
<node name=\"/org/supreme/Session\"><interface name=\"org.freedesktop.DBus.Introspectable\">
<method name=\"Introspect\"><arg name=\"xml_data\" type=\"s\" direction=\"out\"/></method>
</interface>
<interface name=\"org.supreme.Session\">
<method name=\"Execute\"><arg name=\"filepath\" type=\"s\" direction=\"in\"/><arg name=\"response\" type=\"s\" direction=\"out\"/></method>
<method name=\"Power\"><arg name=\"action\" type=\"s\" direction=\"in\"/><arg name=\"response\" type=\"s\" direction=\"out\"/></method>
<signal name=\"RedDraw\"><arg name=\"state\" type=\"i\"/><arg name=\"reason\" type=\"s\"/></signal>
</interface></node>";
include "/usr/local/supreme/core/core.php";
$supreme = new Supreme();
if (!is_dir("/var/log/supreme")) {mkdir("/var/log/supreme");}
exec("/usr/libexec/ayatana-indicator-application/ayatana-indicator-application-service > /var/log/supreme/ayatana.log &");
// Прежде всего мы запускаем метасити
exec("metacity > /var/log/supreme/metacity.log &");
// Затем полисикит-демон
exec("/usr/lib/policykit-1-gnome/polkit-gnome-authentication-agent-1 > /dev/null &");
// Затем десктоп
exec("/usr/local/supreme/desktop/index.php > /var/log/supreme/supreme-desktop.log &");
// После демон настроек
exec("/usr/local/supreme/core/settings_daemon.php > /var/log/supreme/supreme-settings-daemon.log &");
// 10 сек для теста
// exec("xterm");

while (true)
{
	unset($message);
	usleep(250000);
	if ($dbus->RegisterMessage())
	{
		$message = $dbus->ParseMessage();
		print_r($message);
		if ($dbus->IsMethodCall("org.freedesktop.DBus.Introspectable", "Introspect"))
		{
			$dbus->ReplyToMethod($introspection_xml);
		}
		if ($dbus->IsMethodCall("org.supreme.Session", "Execute")) {
			$message = $dbus->ParseMessage();
			$file = $message["parameters"][1];
			$log = "Requested dbus 'Execute' for $file at ".date("H:m:s")."\n";
		        $f = fopen("/var/log/supreme/exec.log","a+");
		        fwrite($f,$log);
		        fclose($f);

			$z = explode(":", $file);
			if (trim($z[0]) == "root")
			{
				$file = trim($z[1]);
				//	exec("pkexec env DISPLAY=:0 XAUTHORITY=/home/ntfs/.Xauthority $file");
				// $supreme->execute("pkexec env DISPLAY=:0 XAUTHORITY=/home/ntfs/.Xauthority $file > /tmp/root_$file_output.log");
//				$supreme->execute("nohup pkexec env DISPLAY=:0 XAUTHORITY=./home/ntfs/.Xauthority $file > /var/log/supreme/root_$file_output.log");
				$supreme->execute("nohup pkexec env DISPLAY=:0 XAUTHORITY=".$_ENV['HOME']."/.Xauthority $file > /var/log/supreme/root_$file_output.log");
			}
			else
			{
				exec($file . " > /var/log/supreme/$file_output.log &");
			}
			$dbus->InitReply();
			$dbus->PerformStringReply("OK: $exec");
			$dbus->SendReply();
		}
		if ($dbus->IsMethodCall("org.supreme.Session", "Power"))
		{
			$message = $dbus->ParseMessage();
			$action = $message["parameters"][1];
			if ($action == "logout") {exit();}
			$dbus->InitReply();
			$dbus->PerformStringReply("OK: $exec");
			$dbus->SendReply();
		}
	}
	/*
	if (is_file("/tmp/.supreme_force_quit")) {unlink("/tmp/.supreme_force_quit");exit();}
	
	   if (is_file("/tmp/.supreme_run")) { // Запускатор исполняемого файла
	       $file = trim(file_get_contents("/tmp/.supreme_run"));
	
	$z = explode(":",$file);
	if (trim($z[0])=="root") {
	$file = trim($z[1]); 
	//	exec("pkexec env DISPLAY=:0 XAUTHORITY=/home/ntfs/.Xauthority $file");
	// $supreme->execute("pkexec env DISPLAY=:0 XAUTHORITY=/home/ntfs/.Xauthority $file > /tmp/root_$file_output.log");
	$supreme->execute("nohup pkexec env DISPLAY=:0 XAUTHORITY=/home/ntfs/.Xauthority $file > /tmp/root_$file_output.log");
	} else  {exec($file." > /tmp/$file_output.log &");}
	       unlink("/tmp/.supreme_run");
	   }
	
	*/
}

