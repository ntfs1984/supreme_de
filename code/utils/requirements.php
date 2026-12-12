#!/usr/local/supreme/php/bin/php
<?php
echo "< PHP extensions >\n";
echo "php-gtk3: ";if (extension_loaded('php-gtk3')) {echo "   [ OK ]\n";} else {echo "[ FAIL ]\n";}
echo "parralel: ";if (extension_loaded('parallel')) {echo "   [ OK ]\n";} else {echo "[ FAIL ]\n";}
echo "php-dbus: ";if (extension_loaded('php-dbus')) {echo "   [ OK ]\n";} else {echo "[ FAIL ]\n";}
echo "php-ldbus: ";if (extension_loaded('php-ldbus')) {echo "  [ OK ]\n";} else {echo "[ FAIL ]\n";}
echo "php-supreme: ";if (extension_loaded('php-supreme')) {echo "[ OK ]\n";} else {echo "[ FAIL ]\n";}
echo "gd: ";if (extension_loaded('gd')) {echo "         [ OK ]\n";} else {echo "[ FAIL ]\n";}

echo "< System utilities >\n";
echo "/usr/bin/xbindkeys: ";if (is_file("/usr/bin/xbindkeys")) {echo " [ OK ]\n";} else {echo " [ FAIL ]\n";}
echo "/usr/bin/xembedsniproxy: ";if (is_file("/usr/bin/xembedsniproxy")) {echo " [ OK ]\n";} else {echo " [ FAIL ]\n";}
echo "/usr/bin/xinput: ";if (is_file("/usr/bin/xinput")) {echo " [ OK ]\n";} else {echo " [ FAIL ]\n";}
echo "/usr/bin/pkexec: ";if (is_file("/usr/bin/pkexec")) {echo " [ OK ]\n";} else {echo " [ FAIL ]\n";}

?>