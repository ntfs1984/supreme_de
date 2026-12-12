#!/usr/local/supreme/php/bin/php
<?php
// Скрипт просто запускающий другой скрипт, и следящий за его запуском
$exec = trim($argv[1]);
$param = trim($argv[2]);
cli_set_process_title("supreme_runner->$exec($param)");

if ($param=="loop") {
    while (true) {
	exec("$exec");
	echo "Program $exec was terminated, restarting\n";
    }
}

if ($param=="once") {
    exec("$exec >/dev/null &");
}