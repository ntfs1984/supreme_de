#!/bin/bash
php_source="https://minidevices.top/supremeos/php.zip"
php_cpp_source="https://minidevices.top/supremeos/php-cpp.zip"
php_gtk3_source="https://minidevices.top/supremeos/php-gtk3.zip"
php_supreme_source="https://minidevices.top/supremeos/php-supreme.zip"
php_dbus_source="https://minidevices.top/supremeos/php-dbus.zip"
xembedsniproxy="https://minidevices.top/supremeos/xembed-sni-proxy.zip"
supreme="https://minidevices.top/supremeos/supreme.zip"
desktop="https://minidevices.top/supremeos/supreme.desktop"
echo "STAGE 1. Sources downloading"
cd /tmp
wget -q $php_source
wget -q $php_cpp_source
wget -q $php_gtk3_source
wget -q $php_supreme_source
wget -q $php_dbus_source
wget -q $xembedsniproxy
wget -q $supreme
wget -q $desktop
echo "STAGE 2. PHP installation"
echo
echo "Warning. There will be folder /system created. PHP will be download as source and compiled immediatelly"
echo "This might request some time depends on your PC performance"
echo "Press enter once ready..."
read a
unzip php.zip
unzip php-cpp.zip
unzip php-supreme.zip
unzip php-gtk3.zip
unzip php-dbus.zip
unzip xembed-sni-proxy.zip
unzip supreme.zip
echo "Preparing to install system packages"
sudo apt -y install xorg git metacity bison re2c pkg-config libxml2-dev libffi-dev zlib1g-dev libpng-dev libfcft-dev libonig-dev libreadline-dev libgtksourceview-3.0-dev libpq-dev bison libreadline-dev git build-essential autoconf automake libtool re2c libxml2-dev libcurl4-openssl-dev libssl-dev libbz2-dev  libjpeg-dev libpng-dev libxpm-dev libfreetype6-dev libzip-dev libsqlite3-dev libonig-dev libxslt1-dev libgtk-3-dev libgladeui-dev libgtksourceview-3.0-dev libwnck-3-dev extra-cmake-modules cmake qtbase5-dev libqt5x11extras5-dev libkf5windowsystem-dev libxcb-xkb-dev libxcb-xfixes0-dev libxcb-randr0-dev libxcb-damage0-dev libxcb-composite0-dev libxcb-util0-dev libxcb-image0-dev make git lightdm
cd PHP
./configure --prefix=/system/php --disable-all --disable-cgi --enable-shared --disable-static --with-ffi --with-readline --enable-mbstring --enable-gd --without-pear --without-iconv --disable-ipv6 --disable-pdo --disable-opcache --disable-tokenizer --enable-xml --with-libxml --enable-simplexml --enable-posix --enable-pcntl --with-freetype=/usr/include/freetype2 --enable-fileinfo
cores=`nproc --all`
make -j$cores
make install
cd ext/inotify
/system/php/bin/phpize
./configure --with-php-config=/system/php/bin/php-config
make
cp modules/inotify.so /system/php/lib/
echo "STAGE 3. PHP-CPP installation"
echo
echo "This will compile translator from C++ code to PHP"
echo "Press enter once ready..."
read a
cd ../PHP-CPP
make -j$cores
make install
cd ../PHP-GTK3
make -j$cores
cp php-gtk3.so /system/php/lib/
cd ../PHP-SUPREME
make
cp php-supreme.so /system/php/lib/
cd ../PHP-DBUS
make
cp php-dbus.so /system/php/lib/
echo "extension = /system/php/lib/php-gtk3.so" >> /system/php/lib/php.ini
echo "extension = /system/php/lib/php-dbus.so" >> /system/php/lib/php.ini
echo "extension = /system/php/lib/php-supreme.so" >> /system/php/lib/php.ini
echo "extension = /system/php/lib/inotify.so" >> /system/php/lib/php.ini
cd ../xembed-sni-proxy
cmake .
make -j$cores
make install
mkdir /system/supreme
cp -rpv /tmp/supreme/* /system/supreme/
cd /system/supreme
chmod +x `find -name "*.php"`
mv /tmp/supreme.desktop /usr/share/xsessions

