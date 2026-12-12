<?php
class performance extends Plugin {
	public $dockbox;
	public $name = "Performance";
	public $icon = "applications-engineering";
	public $perf;
	private $helper_label;
	private $css1 = "
	#bold {font-weight: bold;}
	
	";
	public function show($contentbox) {
	$conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/supreme.conf");
		$this->css_provider = new GtkCssProvider();
		$this->css_provider->load_from_data($this->css1);
		$style_context = new GtkStyleContext();
		$style_context->add_provider_for_screen($this->css_provider, 600);
		$this->perf = new GtkBox(GtkOrientation::VERTICAL);
		$label = new GtkLabel("Производительность\n");
		$label->set_name("bold_1");
		$this->perf->add($label);
		$label = new GtkLabel("Баланс производительности");
		$label->set_name("bold");
		$this->perf->add($label);
		
		$label = new GtkLabel("
Баланс производительности позволяет снизить нагрузку на центральный процессор\nза счет отключения некоторых функций системы. Некоторые приложения могут потребовать перезапуск для применения настройки.");
		$label->set_name("comment");
		$this->perf->add($label);
		$this->helper_label = new GtkLabel("\n\n\n");
		$this->helper_label->set_name("comment");
		$this->perf->add($this->helper_label);
		//instance = (gpointer *)gtk_adjustment_new(value, lower, upper, step_increment, page_increment, page_size);
		$perf_balance = new GtkAdjustment(0,0,2,1,0,0);
		$perf_balance->set_step_increment(1);
        //$scale = GtkScale::new_with_range(GtkOrientation::HORIZONTAL, 0, 2, 1);
        $scale = new GtkScale(GtkOrientation::HORIZONTAL, $perf_balance, false);
        $scale->add_mark(0,3,"Скорость");
        $scale->add_mark(1,3,"Средний");
        $scale->add_mark(2,3,"Удобство");
        print_r($scale);
        //$scale->set_draw_value(true);
		$this->perf->add($scale);
		$perf_balance->connect("value-changed", function ($adj) {
		// Следующие две строчки - костыли, чтобы gtk_scale не переключал десятые дроби
        $value = round($adj->get_value(),0);
        $adj->set_value($value);
        if ($value == 2) {
			$this->helper_label->set_label("\n- Используются все визуальные удобства, система работает отзывчиво\n и пытается сделать работу максимально комфортной.\n");
		}
		if ($value == 1) {
			$this->helper_label->set_label("\n- Визуальные удобства используются, но отзывчивость системы \n снижена с целью освободить процессорное время.\n");
		}
		if ($value == 0) {
			$this->helper_label->set_label("\n- Отключены все визуальные удобства, отзывчивость и количество \nобращения системы к аппаратным ресурсам снижено до минимума.\n");
		}
		
		write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","performance_level","$value");
	});
		$perf_balance->set_value(1);
		//$perf_balance->set_value(1);
		//$perf_balance->set_value(2);
		if ($conf["performance_level"]=="0") {$perf_balance->set_value(0);}
		if ($conf["performance_level"]=="1") {$perf_balance->set_value(1);}
		if ($conf["performance_level"]=="2") {$perf_balance->set_value(2);}
		
		$label = new GtkLabel("\nОптимизация производительности\n");
		$label->set_name("bold");
		$this->perf->add($label);
		$active_priority = GtkCheckButton::new_with_label("Выделять приоритет активному окну");
		$active_priority->set_has_tooltip(true);
		$active_priority->set_tooltip_text("При переключении на активное окно, ему выделяется наивысший среди открытых окон приоритет, что позволяет увеличить отзывчивость программы, с которой вы работаете в данный момент. Отключите параметр, если фоновые приложения работают некорректно.");
        $this->perf->add($active_priority);
		if ($conf["layout_key"]=="ctrl_shift_toggle") {$active_priority->set_active(true);}
		
		
		$contentbox->add($this->perf);
		$contentbox->show_all();
		
	}
}
?>
