<?php
class autostart extends Plugin {
	public $dockbox;
	public $name = "Session and autostart";
	public $icon = "server-database";
	private $file_dialog, $addfile, $apply, $entry;
	private $gridbox;
	    private $css = "
#bold_1 {font-weight: bold; font-size: 1.1em;}
#bold {font-weight: bold; font-size: 0.9em;}
#op50 {opacity: 0.2;}
#comment {opacity: 0.8;font-size: 0.9em;}
#grid {opacity: 1;margin: 0;padding: 0;background: linear-gradient(0deg, #FFFFFF 0%, @bg_color 100%); padding: 10px;}
";
	private function display_autos() {
		$children = $this->gridbox->get_children();
				if (is_array($children)) {
					foreach ($children as & $value) {
						$value->destroy();
					}
				}
		$grid = new GtkGrid();
		$grid->set_column_spacing(10);
		$grid->set_row_spacing(10);
		$autoruns = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/supreme.autorun");
		$label = new GtkLabel("Путь к программе\n");
		$label->set_name("bold");
		$grid->attach($label, 0, 0, 1, 1);
		
		$label = new GtkLabel("Название\n");
		$label->set_name("bold");
		$grid->attach($label, 1, 0, 1, 1);
		$label = new GtkLabel("Тип запуска\n");
		$label->set_name("bold");
		$grid->attach($label, 2, 0, 1, 1);
		$y = 0;
		for ($i = 0;$i <= 512;$i++) {
			if (isset($autoruns["$i"."_cmdline"])) {
				$y++;
				$cmd = $autoruns["$i"."_cmdline"];
				$name = $autoruns["$i"."_name"];
				$param = $autoruns["$i"."_param"];
				if ($param=="once") {$param_show = "Одинарный запуск";}
				if ($param=="loop") {$param_show = "Перезапуск при закрытии";}
				//$label = new GtkLabel("$cmd");
				$grid->attach(new GtkLabel("$cmd"), 0, $y, 1, 1);
				$grid->attach(new GtkLabel("$name"), 1, $y, 1, 1);
				$grid->attach(new GtkLabel("$param_show"), 2, $y, 1, 1);
				$remove = GtkButton::new_from_icon_name("trash-symbolic",0);
				$remove->set_data("id","$i");
				$remove->connect("clicked", function ($widget) {
					$id = $widget->get_data("id");
					delete_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.autorun",$id."_cmdline");
					delete_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.autorun",$id."_name");
					delete_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.autorun",$id."_param");
					$this->display_autos();
				
				});
				$grid->attach($remove, 3, $y, 1, 1);
				}
		}
		$y++;
		$this->gridbox->add($grid);
		$this->gridbox->show_all();
		$this->gridbox->show_all();
	}
	
	
	
	public function show($contentbox) {
		$css_provider = new GtkCssProvider();
        $css_provider->load_from_data($this->css);
        $style_context = new GtkStyleContext();
        $style_context->add_provider_for_screen($css_provider, 600);
		$autostartbox = new GtkBox(GtkOrientation::VERTICAL, 5);
		$label = new GtkLabel("Автозагрузка\n\n");
		$label->set_name("bold_1");
		$contentbox->add($label);
		/*
		$dialog = new GtkFileChooserDialog("123",NULL,0,["Отменить",-6,"Выбрать",-3]);
		$dialog->connect("response", function ($widget, $response_id) {
			if ($response_id==-6) {$widget->destroy();}
			echo "$response_id \n";
		});
		
		$dialog->show();
		*/
		$this->gridbox = new GtkBox(GtkOrientation::VERTICAL, 5);
		$this->gridbox->set_name("grid");
		$this->display_autos();
		$box = new GtkBox(GtkOrientation::HORIZONTAL, 5);
		$box->set_homogeneous(false);
		$this->addfile = GtkButton::new_with_label("Выбрать файл");
		$this->file_dialog = new GtkFileChooserDialog("123",NULL,0,["Отменить",-6,"Выбрать",-3]);
		$this->file_dialog->connect("response", function ($widget, $response_id) {
			if ($response_id==-6) {$widget->hide();}
			if ($response_id==-3) {
				$filename = $widget->get_filename();
				$this->addfile->set_label($filename);
				$this->entry->set_text(basename($filename));
				if (is_file($filename)) {
					$this->apply->set_sensitive(true);
				}
				$widget->hide();
				}
			
			//echo "$response_id \n";
		});
		
		$this->addfile->connect("clicked", function ($widget) {
			$this->file_dialog->show();
		});
		$box->add($this->addfile);
		//$box->add($dialog);
		$this->entry = new GtkEntry();
		//$entry->set_text("");
		$this->entry->set_placeholder_text("Название автозапуска");
		$box->add($this->entry);
		$runtype = new GtkComboBoxText();
		$runtype->insert(0,0,"Одинарный запуск");
		$runtype->insert(1,1,"Перезапуск при закрытии");
		$runtype->set_active(0);
		$this->apply = GtkButton::new_with_label("Добавить");
		$this->apply->connect("clicked", function ($widget) {
			$parent = $widget->get_parent();
			$children = $parent->get_children();
			$filename = $children[0]->get_label(); // Получаем label кнопки - имя файла
			$entryname = $children[1]->get_text(); // Получаем текст ентри - имя автозапуска
			$param = $children[2]->get_active_id(); // Получаем id - тип автозапуска
			if ($param==0) {$param = "once";} else {$param = "loop";}			
			echo "$filename - $entryname - $param \n";
			// Определяем свободный номер в файле автозапуска
			$autoruns = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/supreme.autorun");
			for ($i = 1;$i <= 512;$i++) {
			if (!isset($autoruns["$i"."_cmdline"])) {break;}
			}
			write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.autorun",$i."_cmdline",$filename);
			write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.autorun",$i."_name",$entryname);
			write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.autorun",$i."_param",$param);
			$this->display_autos();
			$children[0]->set_label("Выбрать файл");
			$children[3]->set_sensitive(false);
			$children[1]->set_text("Название автозапуска");
			
		});
		
		//$apply->class_set_css_name("suggested-action");
		$this->apply->set_sensitive(false);
		$box->add($runtype);
		$box->add($this->apply);
		$autostartbox->add($box);
		$contentbox->add($this->gridbox); 
		$label = new GtkLabel("\nДобавить новый автозапуск\n");
		$label->set_name("bold");
		$contentbox->add($label);
		$contentbox->add($autostartbox); 
		$contentbox->show_all();
		
		

	}
}
?>
