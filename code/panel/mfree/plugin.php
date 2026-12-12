<?php
/**
Каждый плагин должен иметь класс с именем директории плагина, который наследует класс Plugin
В этом классе должна быть функция dock - ее вызывает главная панель с параметром - объектом GtkBox, вкуда плагин будет отрисовывать панельный контент
Переменные для работы плагина:
$location - место, куда будет выводиться плагин. menu - слева в районе меню, quicklaunch - чуть правее, content - в общей полосе панели задач, servlets - чуть правее, tray - справа где систрей


**/

class mfree extends Plugin
{
private $timer, $css_provider, $style_context, $panel_button;
private $css = "
#out {font-weight: bold; font-size: 1em; color: white; border: none; text-shadow: 2px 2px 2px black;}
#out:hover {background: none; border: none; color: red;}
";
public $location = "tray";
public $width = 128;

public function activate()
{
	echo "Clicked \n";
}

public function dock($box)
{
$this->css_provider = new GtkCssProvider();
$this->css_provider->load_from_data($this->css);
$this->style_context = new GtkStyleContext();
$this->style_context->add_provider_for_screen($this->css_provider, 600);
$this->timer=0;
$this->timer = new GtkButton();
$this->timer->set_name("out");
$this->timer->set_has_tooltip(true);
$this->timer->set_relief(GtkReliefStyle::NONE);
Gtk::timeout_add(1000, function () {
	// $x = round(memory_get_usage()/1024,2); 
	$c = file_get_contents("/proc/self/statm");
	$z = explode(" ", $c);
	$m = memory_get_usage();
//	$this->timer->set_label(round($z[0]/1024,2)." kb used");return true;
	$this->timer->set_label(round($m/1024,2)." kb used");return true;
	
	
	});

$this->timer->connect("clicked",function() {$this->activate();});


$box->add($this->timer);
    }
}




?>
