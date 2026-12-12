#!/usr/local/supreme/php/bin/php
<?php
$css = "
#bold {font-weight: bold;}
#box {padding: 20px;}
#current_day {background-color: yellow;}
";
include_once("/usr/local/supreme/core/gtk.php");
global $win;
date_default_timezone_set('EEST');
Gtk::init();
// Callback for when window is closed
function GtkWindowDestroy($widget=NULL, $event=NULL)
{
	Gtk::main_quit();
}
$css_provider = new GtkCssProvider();
$css_provider = new GtkCssProvider();
$css_provider->load_from_data($css);
$style_context = new GtkStyleContext();
$style_context->add_provider_for_screen($css_provider, 600);
// Create a window
$win = new GtkWindow();
$win->set_default_size(-1, -1);
// Connect "close" event with callback
$win->connect("destroy", "GtkWindowDestroy");
$win->set_resizable(false);
$box = new GtkBox(GtkOrientation::VERTICAL,5);
$box->set_name("box");
$grid = new GtkGrid();
$grid->set_row_spacing(5);
$grid->set_column_spacing(5);
$day = new GtkLabel("Пн");
$day->set_name("bold");
$grid->attach($day, 1,0,1,1);
$day = new GtkLabel("Вт");
$day->set_name("bold");
$grid->attach($day, 2,0,1,1);
$day = new GtkLabel("Ср");
$day->set_name("bold");
$grid->attach($day, 3,0,1,1);
$day = new GtkLabel("Чт");
$day->set_name("bold");
$grid->attach($day, 4,0,1,1);
$day = new GtkLabel("Пт");
$day->set_name("bold");
$grid->attach($day, 5,0,1,1);
$day = new GtkLabel("Сб");
$day->set_name("bold");
$grid->attach($day, 6,0,1,1);
$day = new GtkLabel("Вс");
$day->set_name("bold");
$grid->attach($day, 7,0,1,1);
// Получаем текущий год и месяц
$year = date('Y');
$month = date('m');
$current_day = date('j');
$start_day = date('N', strtotime("01.$month.$year"));
echo "Start day: $start_day \n";
$num_days = date('t', mktime(0, 0, 0, $month, 1, $year));
// Перебираем все дни месяца
$col = $start_day;
$row = 1;
for ($day = 1; $day <= $num_days; $day++) {
    $formatted_day = sprintf('%02d', $day); 
$label = new GtkLabel("$day");
if ($day==$current_day) {$label->set_name("current_day");}
$grid->attach($label, $col, $row, 1,1);   
if ($col==7) {$row++;$col = 0;}
$col++;
}
$box->add($grid);
$win->add($box);	
$win->show_all();
Gtk::timeout_add(500, function () {
global $win;
$gd = gdk_pixbuf_to_gd(GdkPixbuf::new_from_icon_theme("calendar", 128));
$x = imagesx($gd);
$y = imagesx($gd);
imagesavealpha($gd, true);
imagesetthickness($gd, 20);
imageline($gd,0,$y/2,$x,$y/2, imagecolorallocatealpha($gd, 0,0,0, 0));
imagesetthickness($gd, 10);
imageline($gd,0,$y/2,$x,$y/2, imagecolorallocatealpha($gd, rand(1,255), rand(1,255), rand(1,255), 0));
$win->set_icon(gd_to_pixbuf($gd));
return true;
});
Gtk::main();
