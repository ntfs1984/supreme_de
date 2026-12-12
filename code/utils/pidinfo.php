#!/usr/local/supreme/php/bin/php
<?php
if (! isset($argv[1])) {echo "USAGE: ./pidinfo.php PID \n"; exit();}
$pid = $argv[1];
// $pid = 2644;
$css1 = "
	.dock_item {border: 1px solid red;}
	#message {color: #ff0000;}
	.button1 {border: none; padding: 0; margin: 0; background-color: red;}
	.button2 {border: none; padding: 0; margin: 0; background-color: green;}
	.button3 {border: none; padding: 0; margin: 0; background-color: blue;}
	.cpubox {box-shadow: 0 0 2px gray; margin: 10px;background: linear-gradient(to bottom, rgba(255,0,0,0.15) 0%,rgba(193,148,0,0.16) 29%,rgba(188,198,0,0.17) 51%,rgba(168,206,0,0.18) 72%,rgba(0,193,0,0.2) 100%); }
	";
global $cpuarray, $counter;
// Initialize
Gtk::init();
// Callback for when window is closed
function GtkWindowDestroy($widget=NULL, $event=NULL)
{
	Gtk::main_quit();
}

function refresh() {
global $win, $pid, $box, $css1, $cpuarray, $counter;
$supreme = new Supreme();
$css_provider = new GtkCssProvider();
$css_provider->load_from_data($css1);
$style_context = new GtkStyleContext();
$style_context->add_provider_for_screen($css_provider, 600);
if (!is_file("/proc/$pid/status")) {exit();}
$x = $box->get_children();
		if (is_array($x)) {
			foreach ($x as &$value) {
				$value->destroy();
			}
		}
		$st = file_get_contents("/proc/$pid/status");
		$pr_name = strtolower(basename(readlink("/proc/".$pid."/exe")));
		$c = explode("\n", $st);
		for ($i = 0; $i <= count($c)-1; $i++) {
		if (substr_count($c[$i],"VmHWM:")>0) {$pr_memusage = trim(explode(":",$c[$i])[1]);}
		if (substr_count($c[$i],"VmSwap:")>0) {$pr_swapusage = trim(explode(":",$c[$i])[1]);}
		}
		$st = file_get_contents("/proc/$pid/io");
		$c = explode("\n", $st);
		for ($i = 0; $i <= count($c)-1; $i++) {
			if (substr_count($c[$i],"rchar:")>0) {$pr_readb = round(trim(explode(":",$c[$i])[1])/1024,2);}
			if (substr_count($c[$i],"wchar:")>0) {$pr_writeb = round(trim(explode(":",$c[$i])[1])/1024,2);}
		}
		$ctime = filectime("/proc/$pid");
		$nicetime = date("d.m.Y, H:i:s", $ctime);
		$ago = time()-$ctime;
		$nicectime = "$ago с";
		if ($ago>60) {$nicectime = round($ago/60,0)." мин";}
		if ($ago>3600) {$nicectime = round($ago/3600,0)." ч";}
		$ncpu = 1;
		if(is_file('/proc/cpuinfo')) {
		$cpuinfo = file_get_contents('/proc/cpuinfo');
		preg_match_all('/^processor/m', $cpuinfo, $matches);
		$ncpu = count($matches[0]);
		}
		$st = file_get_contents("/proc/$pid/stat");
		$PROCESS_UTIME = explode(" ",$st)[13];
		$PROCESS_STIME = explode(" ",$st)[14];
		$PROCESS_STARTTIME = explode(" ",$st)[21];
		$CLK_TCK = $supreme->get_conf("CLOCKS_PER_SEC")/10000;
		$SYSTEM_UPTIME_SEC = explode(" ",file_get_contents("/proc/uptime"))[0];
		$PROCESS_UTIME_SEC = $PROCESS_UTIME / $CLK_TCK;
		$PROCESS_STIME_SEC = $PROCESS_STIME / $CLK_TCK;
		$PROCESS_STARTTIME_SEC = $PROCESS_STARTTIME / $CLK_TCK;
		$PROCESS_ELAPSED_SEC = $SYSTEM_UPTIME_SEC - $PROCESS_STARTTIME_SEC;
		$PROCESS_USAGE_SEC = $PROCESS_UTIME_SEC + $PROCESS_STIME_SEC;
		$PROCESS_USAGE = round($PROCESS_USAGE_SEC * 100 / $PROCESS_ELAPSED_SEC,0) / $ncpu;
		$counter++;
		$PROCESS_USAGE = rand(0,100);
		if ($counter>100) {$counter=100;}
		$cpuarray[$counter] = $PROCESS_USAGE;
		// $cpuarray[$counter] = rand(50,60);
		// Смещаем позиции массива назад
		for ($x = 1; $x <= 100; $x++) {
		if (isset($cpuarray[$x])) {$cpuarray[$x-1] = $cpuarray[$x];}
	//	echo "ARRAY [$x] =  ".$cpuarray[$x]." \n";
		}
		
		
$img = GtkImage::new_from_icon_name($pr_name,6);		
$box->add($img);
$label = new GtkLabel("Имя процесса: $pr_name\n
ID процесса: $pid\n
Используемая память: $pr_memusage\n
Используемый CPU: $PROCESS_USAGE %\n
Используемый своп: $pr_swapusage\n
Прочитано данных: $pr_readb Kb\n
Записано данных: $pr_writeb Kb\n
Запущен $nicetime, $nicectime назад\n
		");

$png = imagecreatetruecolor(200, 100);
imagesavealpha($png, true);
$trans_colour = imagecolorallocatealpha($png, 0, 0, 0, 127);
imagefill($png, 0, 0, $trans_colour);
$cpubox = new GtkBox(GtkOrientation::HORIZONTAL,2);
$context = $cpubox->get_style_context();
//$context->add_class("cpubox");
$cpubox->set_size_request(200, 100);
for ($x = 1; $x <= 20; $x++) {
	imageline($png, $x*10, 0, $x*10, 100, imagecolorallocatealpha($png, 0, 0, 0, 110));
}
for ($y = 1; $y <= 10; $y++) {
	imageline($png, 0, $y*10, 200, $y*10, imagecolorallocatealpha($png, 0, 0, 0, 110));
}

for ($x = 1; $x <= 100; $x++) {		
	if (isset($cpuarray[$x])) {
		
		$bcolor = imagecolorallocate($png, 0, 0, 0);
		$wcolor = imagecolorallocate($png, 255, 255, 255);
		$prev = $cpuarray[$x-1];
		echo $cpuarray[$x]." \n";
		imageline($png, $x*2-1, 100-$prev, $x*2, 100-$cpuarray[$x], $bcolor);
	}
}
imagepng($png,"/dev/shm/pidinfo.png");
$img = GtkImage::new_from_file("/dev/shm/pidinfo.png");
$cpubox->add($img);
$cpubox->set_halign(GtkAlign::CENTER);
$box->add($cpubox);				
$box->add($label);		
$box->show_all();
}
// Create a window
$win = new GtkWindow();
$win->set_default_size(300, 200);
$win->set_title("About process");
$win->set_icon_name("help-about");
$screen = new GdkWindow();
$z = $screen->get_default_root_window();
$width = $z->get_width();
$height = $z->get_height();
$win->move($width/3, $height/3);
$box = new GtkBox(GtkOrientation::VERTICAL,0);
$win->add($box);	
$win->connect("destroy", "GtkWindowDestroy");
$counter = 0;
refresh();
Gtk::timeout_add(250, function () {refresh();return true;});
$win->show_all();
Gtk::main();
?>
