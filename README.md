# PHP SUPREME DE

You are in SupremeDE repository - Linux Desktop Environment project, built on PHP just as proof of concept.
For now this project in alpha-mode and working on my personal computer, but I have not enough time to support it, so any help will be appreciated.


### Animated DEMOs
  

<details>
<summary>Demo of Panel + Control panel</summary>
  
![Demo of Panel + Control panel](https://github.com/ntfs1984/supreme_de/blob/main/assets/Peek%202026-12-06%2017-44.gif)

</details>


<details>
<summary>Demo of Explorer - file manager</summary>
  
![Demo of File Manager](https://github.com/ntfs1984/supreme_de/blob/main/assets/Peek%202026-12-06%2017-55.gif)

</details>


<details>
<summary>Finder + FM open + drag&drop to panel</summary>

![Demo of File Manager](https://github.com/ntfs1984/supreme_de/blob/main/assets/Peek%202026-12-06%2018-22.gif)

</details>


### Short load description

Each component could be executed independently, or as part of system.

Initial component to run Desktop Environment is /usr/local/supreme/session.php - it should be executed from xsessions .desktop file.

It adding dbus service, and initiates next components required to proper working:

- `/usr/libexec/ayatana-indicator-application/ayatana-indicator-application-service` - for system tray functioning
- `metacity` - as window manager
- `/usr/lib/policykit-1-gnome/polkit-gnome-authentication-agent-1` - to run some actions as root (mount disks in FM, executing as root from menu, etc)
- `/usr/local/supreme/desktop/index.php` - to show desktop and run pack of applications located at supreme autorun file
- `/usr/local/supreme/core/settings_daemon.php` - to run daemon translator between Supreme settings and low-level services what needs to be configured

Next stage is managed by /usr/local/supreme/desktop/index.php

### /usr/local/supreme/desktop/index.php workaround

This file is doing following:

- Scanning file /HOMEDIR/.config/supreme.autorun and running items step by step using `runner.php` according to some rules;
- Watching for config change, and if it changes - re-drawing background images. Ideally this algorithm should be reviewed.
- 
`runner.php` is running cmdline item in loop, or in once - depends on rule, and setting static name for his PID.

Example of typical `supreme.autorun` file:
```
<last_updated>1792503030</last_updated>
<2_cmdline>/usr/local/supreme/utils/notifyd.php</2_cmdline>
<2_name>Notification daemon</2_name>
<2_param>loop</2_param>
<1_cmdline>/usr/local/supreme/panel/index.php</1_cmdline>
<1_name>Supreme panel</1_name>
<1_param>loop</1_param>
<3_cmdline>/usr/bin/xbindkeys --poll-rc</3_cmdline>
<3_name>xbindkeys</3_name>
<3_param>once</3_param>
<4_cmdline>/usr/local/supreme/utils/scheduler.php -d</4_cmdline>
<4_name>Scheduler</4_name>
<4_param>loop</4_param>
```
There are no fallback options, so if this file will be incorrect or damaged - DE will not fully working due to missed panel.

## How to try SupremeDE
### Clone repository

```
cd /tmp/
git clone https://github.com/ntfs1984/supreme_de
sudo mkdir /usr/local/supreme
```

### Compile support libraries and tools in exact sequence

#### PHP
This is PHP 8.2.26, which will be used ONLY to run SupremeDE scripts. You can securely use it into your system, even if you already have installed PHP.
```
cd /tmp/supreme_de/src/PHP
./buildconf -f
./configure '--prefix=/usr/local/supreme/php' '--disable-all' '--disable-cgi' '--enable-static' '--with-ffi' '--with-readline' '--enable-mbstring' '--enable-pcntl' '--enable-gd' '--without-pear' '--without-iconv' '--disable-ipv6' '--disable-pdo' '--disable-opcache' '--disable-tokenizer' '--enable-xml' '--with-libxml' '--enable-simplexml' '--enable-posix' '--with-freetype=/usr/include/freetype2' '--enable-fileinfo' '--enable-zts' '--enable-shmop' '--enable-phar' '--enable-filter' '--with-openssl' '--enable-parallel' '--with-jpeg' '--enable-exif' '--with-curl'
make -j$(nproc)
make install
```

#### PHP-CPP
This is framework, which allows to create PHP extensions, using C++ lang
```
cd /tmp/supreme_de/src/PHP-CPP
make -j$(nproc)
make install
```

#### PHP-GTK3
This is gtk3 binding for PHP, created using php-cpp, it allows to create GTK applications using PHP. This version is patched fork of https://github.com/scorninpc/php-gtk3 - but you almost not able to use original, due to missing some functions.
```
cd /tmp/supreme_de/src/PHP-GTK3
make -j$(nproc)
sudo cp php-gtk3.so /usr/local/supreme/php/lib/
```
#### PHP-SUPREME
This is binding of some low-level functions, which are not able to being created using pure PHP
```
cd /tmp/supreme_de/src/PHP-SUPREME
make -j$(nproc)
sudo cp php-supreme.so /usr/local/supreme/php/lib/
```
#### PHP-DBUS
This is binding of some d-bus functions, which is deprecated and will be replaced within php-ldbus in future
```
cd /tmp/supreme_de/src/PHP-DBUS
make -j$(nproc)
sudo cp php-dbus.so /usr/local/supreme/php/lib/
```
#### PHP-LDBUS
This is newest binding of some d-bus functions, which is used mostly in all scripts instead of php-dbus
```
cd /tmp/supreme_de/src/PHP-LDBUS
make -j$(nproc)
sudo cp php-ldbus.so /usr/local/supreme/php/lib/
```

#### Copying proper php.ini

```
sudo cp /tmp/supreme_de/src/php.ini /usr/local/supreme/php/lib/
```

#### Checking if successful
For this time installation of support libraries is done, and now you may run php to check if all libraries are here:
```
/usr/local/supreme/php/bin/php -i | grep gtk3
/usr/local/supreme/php/bin/php -i | grep dbus
/usr/local/supreme/php/bin/php -i | grep php-supreme
```
If everything is working fine - you are ready to run SupremeDE parts, and even create your own PHP-GTK applications

### Install some utils to make SupremeDE fully-functional

SupremeDE is using to work properly:

metacity

ayatana-indicator

policykit-1-gnome

dconf


