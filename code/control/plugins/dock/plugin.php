<?php
class dock extends Plugin {
	public $dockbox;
	public $name = "Panel and dock";
	public $icon = "plank";
		private $css = "
#bold_1 {font-weight: bold; font-size: 1.1em;}
#op50 {opacity: 0.2;}
#box {border-bottom: 1px solid rgba(160,160,160,0.3);padding: 5px; margin-bottom: 10px;font-size: 1.1em;}
#test1 {background-color: red;}
#test2 {background-color: green;}
#comment {opacity: 0.8;font-size: 0.9em;}
#countbox {width: 50px;}
#dialog {padding: 5px;}
";
	private $css_provider;
	public function show($contentbox) {
		global $_tr;
		$conf = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/supreme.conf");
		$this->css_provider = new GtkCssProvider();
		$this->css_provider->load_from_data($this->css);
		$style_context = new GtkStyleContext();
		$style_context->add_provider_for_screen($this->css_provider, 600);
		$this->dock = new GtkBox(GtkOrientation::VERTICAL);
		// ============================ Расположение панели
		$label = new GtkLabel(TRANSLATE("Panel location"));
		$label->set_name("bold_1");
		$this->dock->add($label);
		$keybox = new GtkBox(GtkOrientation::HORIZONTAL, 5);
		$keybox->set_name("box");
		$comb = new GtkRadioButton(NULL);
		$top = GtkRadioButton::new_with_label(TRANSLATE("Top"));
		$top->join_group($comb);
		$keybox->add($top);
		$bottom = GtkRadioButton::new_with_label(TRANSLATE("Bottom"));
		$bottom->join_group($comb);
		$keybox->add($bottom);
		$top->connect("clicked", function ($button) {
            write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","panel_position","top");
            file_put_contents("/dev/shm/.ctrl_panel_move","");
        });
       	$bottom->connect("clicked", function ($button) {
            write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","panel_position","bottom");
            file_put_contents("/dev/shm/.ctrl_panel_move","");
        });
		$this->dock->add($keybox);
		if ($conf['panel_position']=="top") {$top->set_active(true);}
		if ($conf['panel_position']=="bottom") {$bottom->set_active(true);}
		// ============================ Расположение панели
		// ============================ Стиль иконок трея
		$label = new GtkLabel("\n".TRANSLATE("Style of notification area"));
		$label->set_name("bold_1");
		$this->dock->add($label);
		$label = new GtkLabel("\n".TRANSLATE("Non original colors might lower icons visibility")."\n");
		$label->set_name("comment");
		$this->dock->add($label);
		
		$shadows = GtkCheckButton::new_with_label(TRANSLATE("Draw shadow under icons"));
        $this->dock->add($shadows);
        
        $scaling = GtkCheckButton::new_with_label(TRANSLATE("Scale icons to unified size"));
        $this->dock->add($scaling);
            
		$traystylebox = new GtkBox(GtkOrientation::HORIZONTAL, 5);
		$traystylebox->set_name("box");
		$comb2 = new GtkRadioButton(NULL);
		$color = GtkRadioButton::new_with_label(TRANSLATE("Original color"));
		$color->join_group($comb2);
		$traystylebox->add($color);
		$grayscale = GtkRadioButton::new_with_label(TRANSLATE("Shadows of grey"));
		$grayscale->join_group($comb2);
		$traystylebox->add($grayscale);
		$bw = GtkRadioButton::new_with_label(TRANSLATE("Black and white color"));
		$bw->join_group($comb2);
		$traystylebox->add($bw);
		$mv = GtkRadioButton::new_with_label(TRANSLATE("Cartoon colors"));
		$mv->join_group($comb2);
		$traystylebox->add($mv);
		$color->connect("clicked", function ($button) {
            write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","systray_icon_color","color");
        });
       	$grayscale->connect("clicked", function ($button) {
            write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","systray_icon_color","grayscale");
        });
        $bw->connect("clicked", function ($button) {
            write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","systray_icon_color","bw");
        });
        $mv->connect("clicked", function ($button) {
            write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","systray_icon_color","movie");
        });
        $shadows->connect("clicked", function ($button) {
            if ($button->get_active()==1) {write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","systray_icon_shadow","1");} else 
            {write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","systray_icon_shadow","0");}
        });
        $scaling->connect("clicked", function ($button) {
            if ($button->get_active()==1) {write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","systray_icon_scaling","1");} else 
            {write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","systray_icon_scaling","0");}
        });
		$this->dock->add($traystylebox);
		if ($conf['systray_icon_color']=="color") {$color->set_active(true);}
		if ($conf['systray_icon_color']=="grayscale") {$grayscale->set_active(true);}
		if ($conf['systray_icon_color']=="bw") {$bw->set_active(true);}		
		if ($conf['systray_icon_color']=="movie") {$mv->set_active(true);}		
		if ($conf['systray_icon_shadow']=="1") {$shadows->set_active(true);}
		if ($conf['systray_icon_scaling']=="1") {$scaling->set_active(true);}
		// ============================ Стиль иконок трея
		
		// ============================ Поведение докбара
		$label = new GtkLabel("\n".TRANSLATE("Dockbar behaviour", $_tr, ));
		$label->set_name("bold_1");
		$this->dock->add($label);
		$dockbarbox = new GtkBox(GtkOrientation::VERTICAL, 5);
		$label = new GtkLabel(TRANSLATE("Native icons are generated by application and might looks differ than system theme"));
		$label->set_name("comment");
		$this->dock->add($label);
		$label = new GtkLabel(TRANSLATE("Disable it if you want use unified look&feel according to general theme")."\n");
		$label->set_name("comment");
		$this->dock->add($label);

		$themeicons = GtkCheckButton::new_with_label(TRANSLATE("Use native icons"));
		$themeicons->connect("clicked", function ($button) {
            if ($button->get_active()==1) {write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","dockbar_use_native_icons","1");} else 
            {write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","dockbar_use_native_icons","0");}
            touch("/home/" . $_SERVER["USER"] . "/.config/dock");
        });
        if ($conf['dockbar_use_native_icons']=="1") {$themeicons->set_active(true);}
        $this->dock->add($themeicons);
        
        $extended_menu = GtkCheckButton::new_with_label(TRANSLATE("Use advanced menu"));
        $extended_menu->set_has_tooltip(true);
		$extended_menu->set_tooltip_text(TRANSLATE("Show additional options on context menu of dock element"));
		$extended_menu->connect("clicked", function ($button) {
            if ($button->get_active()==1) {write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","dockbar_use_extended_menu","1");} else 
            {write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","dockbar_use_extended_menu","0");}
            touch("/home/" . $_SERVER["USER"] . "/.config/dock");
        });
        if ($conf['dockbar_use_extended_menu']=="1") {$extended_menu->set_active(true);}
        $this->dock->add($extended_menu);
		
		$this->dock->add($dockbarbox);
		
		// ============================ Поведение докбара
		$label = new GtkLabel("\n".TRANSLATE("Application menu"));
		$label->set_name("bold_1");
		$this->dock->add($label);
		$appmenubox = new GtkBox(GtkOrientation::HORIZONTAL, 5);
		$appmenubox->set_name("box");
		$comb3 = new GtkRadioButton(NULL);
		$full = GtkRadioButton::new_with_label(TRANSLATE("Full-functional"));
		$full->set_has_tooltip(true);
		$full->set_tooltip_text(TRANSLATE("Windowic menu with interactive search and visual effects"));
		$full->join_group($comb3);
		$full->connect("clicked", function ($button) {
            write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","app_menu_model","full");
        });
		$appmenubox->add($full);
		$simple = GtkRadioButton::new_with_label(TRANSLATE("Minimalistic"));
		$simple->join_group($comb3);
		$simple->set_has_tooltip(true);
		$simple->set_tooltip_text(TRANSLATE("Simple and fast menu with categories. Using automatically if performance balance is oriented on speed"));
		$simple->connect("clicked", function ($button) {
            write_parameter("/home/" . $_SERVER["USER"] . "/.config/supreme.conf","app_menu_model","simple");
        });
		if ($conf['app_menu_model']=="simple") {$simple->set_active(true);}
		if ($conf['app_menu_model']=="full") {$full->set_active(true);}
		$appmenubox->add($simple);
		$this->dock->add($appmenubox);
		$contentbox->add($this->dock);
		$contentbox->show_all();
	}
}
?>
