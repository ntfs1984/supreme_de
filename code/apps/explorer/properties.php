#!/usr/local/supreme/php/bin/php
<?php
$css = "
#main {padding: 10px; }
#main_image {padding: 10px; background-color: black;}
";
clearstatcache();
$file = $argv[1];
//$file = "/home/ntfs/screenshot_2025-12-04-024420.png";
//$file = "/media/ntfs/BackupSSD/Documents/CREDENTIALS.txt";
include("/usr/local/supreme/core/core.php");
load_translation("/usr/local/supreme/core/translations/supreme_panel.php");
$conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/supreme.conf");
$_SERVER['LANG'] = $conf['supreme_language'];
Gtk::init();
function GtkWindowDestroy($widget=NULL, $event=NULL)
{
	Gtk::main_quit();
}
$win = new GtkWindow();
$win->set_default_size(640, 480);
$win->connect("destroy", "GtkWindowDestroy");
$win->set_icon_name("applications-accessories");
$css_provider = new GtkCssProvider();
$css_provider->load_from_data($css);
$style_context = new GtkStyleContext();
$style_context->add_provider_for_screen($css_provider, 600);
$win->set_title("Properties of $file");
$box = new GtkBox(GtkOrientation::VERTICAL, 20);

$notebook = new GtkNotebook();
$box->add($notebook);
$general = new GtkBox(GtkOrientation::VERTICAL, 20);
$details = new GtkBox(GtkOrientation::VERTICAL, 20);
$preview = new GtkBox(GtkOrientation::VERTICAL, 0);

$notebook->append_page($general, new GtkLabel(TRANSLATE("General")));
$notebook->append_page($details, new GtkLabel(TRANSLATE("Details")));
$notebook->append_page($preview, new GtkLabel(TRANSLATE("Preview")));
		$notebook->connect("switch-page", function ($nt, $test) {
		$page = $nt->get_current_page();
		//$x = $test->get_data();
		});

$grid = new GtkGrid();
$grid->set_column_spacing(10);
$grid->set_hexpand(false);

$label = new GtkLabel("Filename");
$label->set_halign(1);
$grid->attach($label,0,0,1,1);

$label = new GtkLabel("$file");
$label->set_halign(1);
$grid->attach($label,1,0,1,1);

$label = new GtkLabel("Size");
$label->set_halign(1);
$grid->attach($label,0,1,1,1);

$label = new GtkLabel(filesize("$file")." bytes");
$label->set_halign(1);
$grid->attach($label,1,1,1,1);

$label = new GtkLabel("Humanic size");
$label->set_halign(1);
$grid->attach($label,0,2,1,1);

if (filesize($file)>1024) {$size = round(filesize($file)/1024,2)." Kb";}
if (filesize($file)>1048576) {$size = round(filesize($file)/1048576,2)." Mb";}
if (filesize($file)>(1048576*1024)) {$size = round(filesize($file)/(1048576*1024),2)." Gb";}
$label = new GtkLabel("$size");
$label->set_halign(1);
$grid->attach($label,1,2,1,1);

$label = new GtkLabel("Type");
$label->set_halign(1);
$grid->attach($label,0,3,1,1);

$label = new GtkLabel(mime_content_type($file));
$label->set_halign(1);
$grid->attach($label,1,3,1,1);

$label = new GtkLabel("Created");
$label->set_halign(1);
$grid->attach($label,0,4,1,1);

$label = new GtkLabel(date("F d Y H:i:s", filectime($file)));
$label->set_halign(1);
$grid->attach($label,1,4,1,1);

$label = new GtkLabel("Modified");
$label->set_halign(1);
$grid->attach($label,0,5,1,1);

$label = new GtkLabel(date("F d Y H:i:s", filemtime($file)));
$label->set_halign(1);
$grid->attach($label,1,5,1,1);

$label = new GtkLabel("Accessed");
$label->set_halign(1);
$grid->attach($label,0,6,1,1);

$label = new GtkLabel(date("F d Y H:i:s", fileatime($file)));
$label->set_halign(1);
$grid->attach($label,1,6,1,1);

$grid->set_halign(3);
$general->set_homogeneous(true);
$general->add($grid);
$general->set_name("main");

//========================= Блок детализации - детального разбора файла по его типу ===========================
$detail_grid = new GtkGrid();
$detail_grid->set_column_spacing(10);
switch (mime_content_type($file)) {
	//-------------JPEG\TIFF
	case "image/jpeg";case "image/tiff":
//	$im = imagecreatefromjpeg($file);
	$exif = exif_read_data($file);
	$y=0;
	foreach ($exif as $key => $value) {
		echo "$key: $value \n";
		if (is_array($value)) {continue;}
		$key_l = new GtkLabel("<b>$key</b>");
		$key_l->set_use_markup(true);
		$key_l->set_halign(1);
		$val_l = new GtkLabel("$value");
		$val_l->set_halign(1);
		$detail_grid->attach($key_l,0,$y,1,1);
		$detail_grid->attach($val_l,1,$y,1,1);
		$y++;
	}
	foreach ($exif["COMPUTED"] as $key => $value) {
		echo "$key: $value \n";
		if (is_array($value)) {continue;}
		$key_l = new GtkLabel("<b>$key</b>");
		$key_l->set_use_markup(true);
		$key_l->set_halign(1);
		$val_l = new GtkLabel("$value");
		$val_l->set_halign(1);
		$detail_grid->attach($key_l,0,$y,1,1);
		$detail_grid->attach($val_l,1,$y,1,1);
		$y++;
	}
	$pixbuf = GdkPixbuf::new_from_file_at_size($file, 600, -1);
	$image = GtkImage::new_from_pixbuf($pixbuf);
	$preview->add($image);
	$preview->set_name("main_image");	
	break;
	
		//-------------JPEG\TIFF
	case "image/png";case "image/gif":
	$size = getimagesize($file);
	print_r($size);
	$label = new GtkLabel("Width");
	$label->set_halign(1);
	$detail_grid->attach($label,0,0,1,1);
	
	$label = new GtkLabel("".$size[0]);
	$label->set_halign(1);
	$detail_grid->attach($label,1,0,1,1);
	
	$label = new GtkLabel("Height");
	$label->set_halign(1);
	$detail_grid->attach($label,0,1,1,1);
	
	$label = new GtkLabel("".$size[1]);
	$label->set_halign(1);
	$detail_grid->attach($label,1,1,1,1);
	
	$label = new GtkLabel("Color depth");
	$label->set_halign(1);
	$detail_grid->attach($label,0,2,1,1);
	
	$label = new GtkLabel("".$size["bits"]);
	$label->set_halign(1);
	$detail_grid->attach($label,1,2,1,1);
	$pixbuf = GdkPixbuf::new_from_file_at_size($file, 600, -1);
	$image = GtkImage::new_from_pixbuf($pixbuf);
	$preview->add($image);
	$preview->set_name("main_image");	
	break;
	
		//-------------TEXT\PLAIN
	case "text/plain":
	$file = fopen($file, 'r');
	$lineCount = 0;
	$content = "";
    while (!feof($file)) {
        $line = fgets($file, 4096); 
        $lineCount++;
        if ($lineCount<20) {
			$label = new GtkLabel(substr(trim($line),0,48));
			$label->set_halign(1);
			$preview->add($label);
			}
        
    }
	$label = new GtkLabel("Rows");
	$label->set_halign(1);
	$detail_grid->attach($label,0,0,1,1);
	
	$label = new GtkLabel("$lineCount");
	$label->set_halign(1);
	$detail_grid->attach($label,1,0,1,1);
	$preview->set_name("main");
	break;	
	
}
$details->add($detail_grid);
$details->set_name("main");		

$win->add($box);
$win->show_all();
//print_r($_SERVER);
Gtk::main();
