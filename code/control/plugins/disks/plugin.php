<?php
class disks extends Plugin {
	public $dockbox;
	public $name = "Disks and storages";
	public $icon = "drive-harddisk";
		private $css = "
#bold_big {font-weight: bold; font-size: 3em;}
#bold_2 {font-weight: bold;}
#op50 {opacity: 0.2;}
#test1 {background-color: red;}
#test2 {background-color: green;}
#comment {opacity: 0.8;font-size: 0.9em;}
#dialog {padding: 5px;}
";
	public function show($contentbox) {
	$css_provider = new GtkCssProvider();
    $css_provider->load_from_data($this->css);
    $style_context = new GtkStyleContext();
    $style_context->add_provider_for_screen($css_provider, 600);
	$this->about = new GtkBox(GtkOrientation::VERTICAL);
	$label = new GtkLabel("Under construction");

$path = realpath('/home/ntfs/'); // Текущая директория
$totalSize = 0;

$fileSystemIterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS)
);

foreach ($fileSystemIterator as $file) {
    if ($file->isFile()) {
        $totalSize += $file->getSize();
    }
}

echo "Общий размер: " . number_format($totalSize / 1024 / 1024, 2) . " MB";
	$label->set_name("bold_big");
	$this->about->add($label);
	
	
	$contentbox->add($this->about);
	$contentbox->show_all();
	}
}
?>
