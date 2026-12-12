#!/bin/bash
apt install libxml2-dev libpng-dev libfcft-dev libonig-dev libreadline-dev
./configure '--prefix=/system/php' '--disable-all' '--disable-cgi' '--enable-shared' '--disable-static' '--with-ffi' '--with-readline' '--enable-mbstring' '--enable-gd' '--without-pear' '--without-iconv' '--disable-ipv6' '--disable-pdo' '--disable-opcache' '--disable-tokenizer' '--enable-xml' '--with-libxml' '--enable-simplexml' '--enable-posix' '--enable-pcntl' '--with-freetype=/usr/include/freetype2'
make -j4