<?php
class filemanager extends Plugin {
	public $dockbox;
	public $name = "File manager";
	public $icon = "folder";
	
	private $css = "
#bold_1 {font-weight: bold; font-size: 1.1em;}
#bold {font-weight: bold; font-size: 0.9em;}
#op50 {opacity: 0.2;}
#comment {opacity: 0.8;font-size: 0.9em;}
#grid {opacity: 1;margin: 0;padding: 0;background: linear-gradient(0deg, #FFFFFF 0%, @bg_color 100%); padding: 10px;}
";
	
	public function show($contentbox) {
		$conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/explorer.conf");
		$css_provider = new GtkCssProvider();
        $css_provider->load_from_data($this->css);
        $style_context = new GtkStyleContext();
        $style_context->add_provider_for_screen($css_provider, 600);
		$main_box = new GtkBox(GtkOrientation::VERTICAL, 5);
		$fileview_box = new GtkBox(GtkOrientation::VERTICAL, 5);
		$main_box->set_homogeneous(false);
		$fileview_box->set_homogeneous(false);
		$fileview_box->set_hexpand(false);
		$label = new GtkLabel("Отображение файлов");
		$label->set_name("bold_1");
		$fileview_box->add($label);
		$show_hidden = GtkCheckButton::new_with_label("Отображать скрытые файлы");
		$fileview_box->add($show_hidden);
		$show_hidden->connect("toggled", function ($widget) {
			$value = $widget->get_active();
			write_parameter("/home/" . $_SERVER["USER"] . "/.config/explorer.conf","show_hidden_files",$value);
		});
		
		$prev_image = GtkCheckButton::new_with_label("Создавать предпросмотр для картинок");
		$fileview_box->add($prev_image);
		$prev_image->connect("toggled", function ($widget) {
			$value = $widget->get_active();
			write_parameter("/home/" . $_SERVER["USER"] . "/.config/explorer.conf","create_image_previews",$value);
		});
		
		$prev_video = GtkCheckButton::new_with_label("Создавать предпросмотр для видео");
		$fileview_box->add($prev_video);
		$prev_video->connect("toggled", function ($widget) {
			$value = $widget->get_active();
			write_parameter("/home/" . $_SERVER["USER"] . "/.config/explorer.conf","create_video_previews",$value);
		});
		
		$prev_1mb = GtkCheckButton::new_with_label("Не создавать предпросмотр для файлов больше 1Мб");
		$fileview_box->add($prev_1mb);
		$prev_1mb->connect("toggled", function ($widget) {
			$value = $widget->get_active();
			write_parameter("/home/" . $_SERVER["USER"] . "/.config/explorer.conf","limit_preview_size",$value);
		});
		
		$trunc_names = GtkCheckButton::new_with_label("Сокращать имена длиннее 20 символов");
		$fileview_box->add($trunc_names);
		$trunc_names->connect("toggled", function ($widget) {
			$value = $widget->get_active();
			write_parameter("/home/" . $_SERVER["USER"] . "/.config/explorer.conf","truncate_file_names",$value);
		});
		
		$fileview_box->add($trunc_names);
		
		$show_desc = GtkCheckButton::new_with_label("Отображать комментарии для папки");
		$fileview_box->add($show_desc);
		$show_desc->connect("toggled", function ($widget) {
			$value = $widget->get_active();
			write_parameter("/home/" . $_SERVER["USER"] . "/.config/explorer.conf","show_folder_desc",$value);
		});
		
		$fileview_box->add($trunc_names);		
		
		include_once("/usr/local/supreme/apps/explorer/lib.php");
		$totalSize = round(getDirectorySizeIterator("/home/" . $_SERVER["USER"] . "/.cache/thumbnails/")/1024/1024,2);
		if ($totalSize>0) {
		$flush = GtkButton::new_with_label("Очистить кеш предпросмотра ($totalSize Мб)");
		$flush->set_hexpand(false);
		$flush->set_size_request(50,-1);
		$flush->connect("clicked", function ($widget) {
		exec("rm -rf ~/.cache/thumbnails/normal/*");
		exec("rm -rf ~/.cache/thumbnails/large/*");
		$widget->set_label("Очищено");
		$widget->set_sensitive(false);
		});
		$fileview_box->add($flush);
		}
		
		$main_box->add($fileview_box);	

		$menus_box = new GtkBox(GtkOrientation::VERTICAL, 5);
		$label = new GtkLabel("\nМеню файлового менеджера");
		$label->set_name("bold_1");
		$menus_box->add($label);
		
		$show_terminal = GtkCheckButton::new_with_label("Разрешать открытие терминала в директории");
		$menus_box->add($show_terminal);
		$show_terminal->connect("toggled", function ($widget) {
			$value = $widget->get_active();
			write_parameter("/home/" . $_SERVER["USER"] . "/.config/explorer.conf","display_open_in_terminal",$value);
		});
		if ($conf['show_hidden_files']=='1') {$show_hidden->set_active(true);} else {$show_hidden->set_active(false);}
		if ($conf['create_image_previews']=='1') {$prev_image->set_active(true);} else {$prev_image->set_active(false);}
		if ($conf['create_video_previews']=='1') {$prev_video->set_active(true);} else {$prev_video->set_active(false);}
		if ($conf['limit_preview_size']=='1') {$prev_1mb->set_active(true);} else {$prev_1mb->set_active(false);}
		if ($conf['truncate_file_names']=='1') {$trunc_names->set_active(true);} else {$trunc_names->set_active(false);}
		if ($conf['show_folder_desc']=='1') {$show_desc->set_active(true);} else {$show_desc->set_active(false);}
		
		$main_box->add($menus_box);	
		
		
		$show_copy_process = GtkCheckButton::new_with_label("Отображать процесс копирования на иконке окна");
		$menus_box->add($show_copy_process);
		$show_copy_process->connect("toggled", function ($widget) {
			$value = $widget->get_active();
		//	write_parameter("/home/" . $_SERVER["USER"] . "/.config/explorer.conf","display_open_in_terminal",$value);
		});
		$main_box->add($show_copy_process);	

		$contentbox->add($main_box);
		$contentbox->show_all();
	}
}
?>
