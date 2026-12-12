#!/usr/local/supreme/php/bin/php
<?php
/*
Скрипт читает сюпримовский конфиг и транслирует значения конфига в профильные команды \ установки системы.

*/

if (!is_dir("/home/".$_SERVER["USER"]."/.config/dock")) {mkdir("/home/".$_SERVER["USER"]."/.config/dock",0755,true); file_put_contents("/home/".$_SERVER["USER"]."/.config/dock/empty","");}
if (!is_dir("/home/".$_SERVER["USER"]."/.config/gtk-3.0")) {mkdir("/home/".$_SERVER["USER"]."/.config/gtk-3.0",0755,true); file_put_contents("/home/".$_SERVER["USER"]."/.config/gtk-3.0/settings.ini","[Settings]");}
if (!is_file("/home/".$_SERVER["USER"]."/.config/supreme.conf")) {file_put_contents("/home/".$_SERVER["USER"]."/.config/supreme.conf","");}


include("core.php");
while (true) {
$conf = read_config_to_array("/home/".$_SERVER["USER"]."/.config/supreme.conf");
$gtk_theme = $conf['gtk_theme'];
$icon_theme = $conf['icon_theme'];
$dark_mode = $conf['dark_mode'];
$button_layout = $conf['button_layout'];
$main_font = $conf['main_font'];
$wm_font = $conf['wm_font'];
$font_aliasing = $conf['font_aliasing'];
$font_hinting = $conf['font_hinting'];
$layout_key = $conf['layout_key'];
$layout_list = $conf['layout_list'];
$xconf = fopen("/home/".$_SERVER["USER"]."/.xsettingsd", "w");
fwrite($xconf, "Gtk/FontName	\"$main_font\"\n");
fwrite($xconf, "Net/ThemeName	\"$gtk_theme\"\n");
fwrite($xconf, "Net/IconThemeName	\"$icon_theme\"\n");
if ($font_hinting==1) {
	fwrite($xconf, "Xft/Antialias	\"1\"\n");fwrite($xconf, "Xft/Hinting	\"1\"\n");fwrite($xconf, "Xft/HintStyle	\"hintmedium\"\n");fwrite($xconf, "Xft/RGBA	\"rgb\"\n");
} else {
	fwrite($xconf, "Xft/Antialias	\"0\"\n");fwrite($xconf, "Xft/Hinting	\"0\"\n");fwrite($xconf, "Xft/HintStyle	\"hintnone\"\n");fwrite($xconf, "Xft/RGBA	\"none\"\n");	
}
fclose($xconf);
write_g_conf("Settings", "gtk-icon-theme-name", "$icon_theme");
write_g_conf("Settings", "gtk-theme-name", "$gtk_theme");
if ($dark_mode=="0") {
	echo "set light mode \n";
	write_g_conf("Settings", "gtk-application-prefer-dark-theme", "0");
	exec("dconf write /org/gnome/desktop/interface/color-scheme \"'prefer-light'\"");
	exec("gsettings set org.gnome.desktop.interface color-scheme 'prefer-light'");
}
if ($dark_mode=="1") {
	echo "set dark mode \n";
	write_g_conf("Settings", "gtk-application-prefer-dark-theme", "1");
	exec("dconf write /org/gnome/desktop/interface/color-scheme \"'prefer-dark'\"");
	exec("gsettings set org.gnome.desktop.interface color-scheme 'prefer-dark'");
	}

if ($font_hinting==1) {
	echo "set hint 1 \n";
    write_g_conf("Settings", "gtk-xft-hinting", "1");
    write_g_conf("Settings", "gtk-xft-antialias", "1");
    write_g_conf("Settings", "gtk-xft-hintstyle", "hintslight");
    exec("dconf write /org/gnome/desktop/interface/font-antialiasing \"'grayscale'\"");
	}

if ($font_hinting==0) {
	echo "set hint 0 \n";
write_g_conf("Settings", "gtk-xft-antialias", "0");
write_g_conf("Settings", "gtk-xft-hinting", "0");
write_g_conf("Settings", "gtk-xft-hintstyle", "hintnone");
exec("dconf write /org/gnome/desktop/interface/font-antialiasing \"'none'\"");
 //   write_lx_conf("GTK", "iXft/Hinting", "0");
//    write_lx_conf("GTK", "sXft/HintStyle", "1");
 //   write_lx_conf("GTK", "sXft/RGBA", "rgb");	
	}


write_g_conf("Settings", "gtk-decoration-layout", "$button_layout");
exec("dconf write /org/gnome/desktop/wm/preferences/button-layout \"'$button_layout'\"");
write_g_conf("Settings", "gtk-font-name", "$main_font");
// write_lx_conf("GTK", "sGtk/FontName", "$main_font");
exec("dconf write /org/gnome/desktop/wm/preferences/titlebar-font \"'$wm_font'\"");
exec("xsettingsd > /dev/null &");
exec("setxkbmap -model pc104 -layout $layout_list -option grp:$layout_key");
exec("killall -HUP xsettingsd");
echo "Exited \n";
exec("pacmd \"set-default-sink ".$conf["audio_default_output"]."\"");
exec("pactl set-sink-mute '1' ".$conf["audio_output_mute"]);
exec("pactl set-sink-volume 1 ".$conf["audio_output_volume"]."%");
if ($conf["performance_level"]=="0") {
    exec("dconf write /org/gnome/metacity/compositor \"'none'\"");
} else {
    exec("dconf write /org/gnome/metacity/compositor \"'xpresent'\"");
}

// Блок заполнения xbindkeys
$xbind = "";

$p = read_parameter("/home/".$_SERVER["USER"]."/.config/supreme.conf","hotkey_full_screenshot");
$p1 = explode("+",$p)[0];	
$p2 = explode("+",$p)[1];	
$xbind.="\"scrot ~/screenshot_%Y-%m-%d-%H%M%S.png\"\n";
$xbind.="	m:0x$p1 + c:$p2\n\n";

$p = read_parameter("/home/".$_SERVER["USER"]."/.config/supreme.conf","hotkey_selective_screenshot");
$p1 = explode("+",$p)[0];	
$p2 = explode("+",$p)[1];	
$xbind.="\"scrot -s ~/screenshot_%Y-%m-%d-%H%M%S.png\"\n";
$xbind.="	m:0x$p1 + c:$p2\n\n";

$p = read_parameter("/home/".$_SERVER["USER"]."/.config/supreme.conf","hotkey_delayed_screenshot");
$p1 = explode("+",$p)[0];	
$p2 = explode("+",$p)[1];	
$xbind.="\"scrot -d 5 ~/screenshot_%Y-%m-%d-%H%M%S.png\"\n";
$xbind.="	m:0x$p1 + c:$p2\n\n";

$p = read_parameter("/home/".$_SERVER["USER"]."/.config/supreme.conf","hotkey_volume_up");
$p1 = explode("+",$p)[0];	
$p2 = explode("+",$p)[1];	
$xbind.="\"pactl set-sink-volume @DEFAULT_SINK@ +5%\"\n";
$xbind.="	m:0x$p1 + c:$p2\n\n";

$p = read_parameter("/home/".$_SERVER["USER"]."/.config/supreme.conf","hotkey_volume_down");
$p1 = explode("+",$p)[0];	
$p2 = explode("+",$p)[1];	
$xbind.="\"pactl set-sink-volume @DEFAULT_SINK@ -5%\"\n";
$xbind.="	m:0x$p1 + c:$p2\n\n";

$p = read_parameter("/home/".$_SERVER["USER"]."/.config/supreme.conf","hotkey_volume_mute");
$p1 = explode("+",$p)[0];	
$p2 = explode("+",$p)[1];	
$xbind.="\"pactl set-sink-volume @DEFAULT_SINK@ toggle\"\n";
$xbind.="	m:0x$p1 + c:$p2\n\n";

$p = read_parameter("/home/".$_SERVER["USER"]."/.config/supreme.conf","hotkey_executor");
$p1 = explode("+",$p)[0];	
$p2 = explode("+",$p)[1];	
$xbind.="\"/usr/local/supreme/utils/executor.php\"\n";
$xbind.="	m:0x$p1 + c:$p2\n\n";

$p = read_parameter("/home/".$_SERVER["USER"]."/.config/supreme.conf","hotkey_finder");
$p1 = explode("+",$p)[0];	
$p2 = explode("+",$p)[1];	
$xbind.="\"/usr/local/supreme/utils/finder.php\"\n";
$xbind.="	m:0x$p1 + c:$p2\n\n";

file_put_contents("/home/".$_SERVER["USER"]."/.xbindkeysrc", $xbind);

	while (true) { // Цикл тормозящий выполнение до изменения файла настроек
	$old_time = $time;
	$time = read_parameter("/home/".$_SERVER["USER"]."/.config/supreme.conf","last_updated");		
	if ($time!=$old_time) {break;}
	if ($dark_mode=="1") {
		$t_i = date("i");
		$t_h = date("H");
		$t_s = date("s");
		if (($t_h==19) and ($t_i==00) and ($t_s==00)) {
			write_g_conf("Settings", "gtk-application-prefer-dark-theme", "1");
			exec("dconf write /org/gnome/desktop/interface/color-scheme \"'prefer-dark'\"");
			exec("gsettings set org.gnome.desktop.interface color-scheme 'prefer-dark'");
			exec("xsettingsd > /dev/null &");
			exec("killall -HUP xsettingsd");
			echo "Dark \n";
			sleep(1);
		}
	
		if (($t_h==07) and ($t_i==00) and ($t_s==00)) {
			write_g_conf("Settings", "gtk-application-prefer-dark-theme", "0");
			exec("dconf write /org/gnome/desktop/interface/color-scheme \"'prefer-light'\"");
			exec("gsettings set org.gnome.desktop.interface color-scheme 'prefer-light'");
			exec("xsettingsd > /dev/null &");
			exec("killall -HUP xsettingsd");
			echo "Light \n";
			sleep(1);
		}
	}
	usleep(25000);	
	}

}
