<?php

$device = '/dev/ttyUSB0';

if (!file_exists($device)) {
    die("Устройство {$device} не найдено.\n");
}

// Переводим порт в пассивный режим чтения (4800 baud, 8E1)
exec("stty -F {$device} 4800 cs8 -cstopb parenb -parodd -echo -icanon -isig -icrnl -inlcr -opost min 0 time 2");

$fd = @fopen($device, 'rb');
if (!$fd) {
    die("Не удалось открыть порт {$device}\n");
}

echo "=== Atorch UART Sniffer (4800 8E1) ===\n";
echo "Слушаем поток данных от дисплея/платы...\n\n";

$buffer = '';

while (true) {
    $chunk = fread($fd, 64);
    if ($chunk !== false && strlen($chunk) > 0) {
        for ($i = 0; $i < strlen($chunk); $i++) {
            $byte = ord($chunk[$i]);
            
            // Если между пачками байт пауза или наткнулись на начало кадра Atorch (часто 0x55 или 0xCA)
            echo sprintf("%02X ", $byte);
            
            // Форматируем вывод по 16 байт на строку
            if (++$byteCount % 16 === 0) {
                echo "\n";
            }
        }
        flush();
    }
    usleep(10000);
}

fclose($fd);
