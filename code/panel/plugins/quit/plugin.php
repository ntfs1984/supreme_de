<?php
class quit extends Plugin {
	public $location = "servlets";
	public $width = 128;
	private $appbutton, $image, $icon_vbox;
	
	private $css = "
	#quit_menubutton {font-weight: bold; font-size: 1.1em; color: @bg_color; border: none; background: none; font-family: arial;padding: 2px;-gtk-icon-shadow: 2px 2px 2px @theme_fg_color;}
	#quit_menubutton:hover {font-weight: bold; font-size: 1.1em; color: @bg_color; border: none; background-color: @selected_bg_color; font-family: arial; opacity: 1;}
	";
	
	public function dock($box) {
		$this->css_provider = new GtkCssProvider();
		$this->css_provider->load_from_data($this->css);
		$this->style_context = new GtkStyleContext();
		$this->style_context->add_provider_for_screen($this->css_provider, 600);
		$this->appbutton = new GtkButton();
		$this->icon_vbox = new GtkBox(GtkOrientation::VERTICAL, 0);
		$this->image = GtkImage::new_from_icon_name("application-exit-symbolic", 3);
		//$this->image = GtkImage::new_from_icon_name("audio-volume-high-symbolic", 3);
		//$this->image->set_pixel_size(20);
		$this->icon_vbox->add($this->image);
		$this->appbutton->add($this->icon_vbox);
		$this->appbutton->set_name("quit_menubutton");
		$this->appbutton->set_has_tooltip(true);
		$this->appbutton->set_valign(3);
	//	$this->appbutton->set_size_request(26,26);
		//$box->set_valign(2);
		$pid = posix_getpid();
		$this->appbutton->set_tooltip_text("Выйти из панели");
		$this->appbutton->set_relief(GtkReliefStyle::NONE);
		$this->appbutton->connect("button-release-event",function() {
			posix_kill(posix_getpid(), SIGKILL);
			//exit();
			});
		$box->add($this->appbutton);
		
	}
}
?>
