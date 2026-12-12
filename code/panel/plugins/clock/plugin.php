<?php
/**
Каждый плагин должен иметь класс с именем директории плагина, который наследует класс Plugin
В этом классе должна быть функция dock - ее вызывает главная панель с параметром - объектом GtkBox, вкуда плагин будет отрисовывать панельный контент
Переменные для работы плагина:
$location - место, куда будет выводиться плагин. menu - слева в районе меню, quicklaunch - чуть правее, content - в общей полосе панели задач, servlets - чуть правее, tray - справа где систрей
**/
class clock extends Plugin
{
private $timer, $css_provider, $style_context, $panel_button;
private $css = "
#clocks {font-weight: bold; font-size: 1.2em; color: @bg_color; border: none; background: none; text-shadow: 2px 2px 2px black; font-family: arial;}
#clocks:hover {font-weight: bold; font-size: 1.2em; color: @bg_color; border: none; background-color: @selected_bg_color; text-shadow: 2px 2px 2px black; font-family: arial;}
";
public $location = "tray";
public $width = 128;

public function activate()
{
	//echo "Clicked \n";
	execute("/usr/local/supreme/apps/calendar/index.php");
}
public function dock($box)
{
$this->css_provider = new GtkCssProvider();
$this->css_provider->load_from_data($this->css);
$this->style_context = new GtkStyleContext();
$this->style_context->add_provider_for_screen($this->css_provider, 600);
$this->timer=0;
$this->timer = new GtkButton();
$this->timer->set_label(date("H:i"));
$this->timer->set_name("clocks");
$this->timer->set_has_tooltip(true);
$this->timer->set_tooltip_text(date("d.m.Y"));
$this->timer->set_relief(GtkReliefStyle::NONE);
Gtk::timeout_add(1000, function () {$x = date("H:i"); $this->timer->set_label("$x");$this->timer->set_tooltip_text(date("d.m.Y"));return true;});
$this->timer->connect("button-release-event",function($button, $event) {
	print_r($event);
	if ($event->button->button==1) {$this->activate();}
	if ($event->button->button==3) {
		$menu = new GtkMenu();
		$menu->append($menu_item=GtkMenuItem::new_with_label("Open scheduler"));
		$menu_item->connect("activate", function($widget) { // connect menu to event activate
			execute("/usr/local/supreme/utils/scheduler.php");
		});	
		$menu->append($menu_item=GtkMenuItem::new_with_label("Configure datetime"));
		$menu->show_all();
		$menu->popup_at_pointer();
		}
	});
$box->add($this->timer);
    }
}
?>
