<?php
class mouse extends Plugin {
	public $dockbox;
	public $name = "Mouse and touchpad";
	public $icon = "input-mouse";
	private $m_name, $nm, $enabled, $settings_box;
	private $css = "
	";
	private function set_device_speed($pname, $speed)
{
    echo time() . ": Setting $speed on $pname \n";
    exec(
        "xinput set-prop \"$pname\" \"Coordinate Transformation Matrix\" 1.000000, 0.000000, 0.000000, 0.000000, 1.000000, 0.000000, 0.000000, 0.000000, $speed"
    );
}
	private function set_scroll_direction($pname, $direction)
{
    echo time() . ": Setting $direction on $pname \n";
    exec(
        "xinput set-prop \"$pname\" \"libinput Natural Scrolling Enabled\" $direction"
    );
}

private function set_device($pname, $status)
{
    // Функцию надо переработать, пушо какова-то хуя спустя пару секунд после отключения девайса, он снова включается
    exec("xinput set-prop \"$pname\" \"Device Enabled\" $status");
}

private function toggle_hand($pname, $status)
{
    exec("xinput set-prop \"$pname\" \"libinput Left Handed Enabled\" $status");
}

private function toggle_tap($pname, $status)
{
    exec("xinput set-prop \"$pname\" \"libinput Tapping Enabled\" $status");
}
	
	public function show($contentbox) {

$stack = new GtkNotebook();
$stack->set_show_tabs(true);
$css_provider = new GtkCssProvider();
$screen = GdkScreen::get_default();
$css_provider->load_from_data($this->css);
$style_context = new GtkStyleContext();
$style_context->add_provider_for_screen($css_provider, 600);
echo "S1\n";
exec("xinput --list | grep pointer", $x);
for ($i = 0; $i <= count($x) - 1; $i++) {
    $z = explode("↳", explode("	", $x[$i])[0]);
    $y = explode("=", explode("	", $x[$i])[1]);
    if (!isset($z[1])) {continue;}
    $this->m_name = trim($z[1]);
    $id = trim($y[1]);
    echo "ID: $id\n";
    $is_pointer = false;
    if ($this->m_name != "") {
        // Detecting properties of device
        exec("xinput --list-props $id", $z);
        $tap_enabled = "";
        $is_enabled = "1";
  //      print_r($z);
        for ($n = 0; $n <= count($z) - 1; $n++) {
            if (substr_count($z[$n], "Device Enabled (") > 0) {
                $is_enabled = trim(explode(":", $z[$n])[1]);
 //               echo "IE: $is_enabled \n";
            }
            if (substr_count($z[$n], "libinput Accel Speed (") > 0) {
                $is_pointer = true;
            }
            if (substr_count($z[$n], "Coordinate Transformation Matrix") > 0) {
                $accel = trim(explode(",", $z[$n])[8]);
            }
            if (
                substr_count($z[$n], "libinput Natural Scrolling Enabled (") > 0
            ) {
                $nat_scroll = trim(explode(":", $z[$n])[1]);
            }
            if (substr_count($z[$n], "libinput Left Handed Enabled (") > 0) {
                $left_handed = trim(explode(":", $z[$n])[1]);
            }
            if (substr_count($z[$n], "libinput Tapping Enabled (") > 0) {
                $tap_enabled = trim(explode(":", $z[$n])[1]);
            }
        }
    }
    if ($this->m_name != "" and $is_pointer) {
        $this->nm[$i] = $this->m_name;
        $box = new GtkBox(GtkOrientation::VERTICAL);
        $box->set_name("box");
        $box->set_spacing(10);
        $this->settings_box[$i] = new GtkBox(GtkOrientation::VERTICAL);
        $this->settings_box[$i]->set_spacing(10);
        $image = "/usr/local/supreme/control/plugins/mouse/mouse.png";
        if (substr_count($this->m_name, "2.4G") > 0) {
            $image = "/usr/local/supreme/control/plugins/mouse/radiomouse.png";
        }
        if (substr_count($this->m_name, "ireless") > 0) {
            $image = "/usr/local/supreme/control/plugins/mouse/radiomouse.png";
        }
        if ($tap_enabled != "") {
            $image = "/usr/local/supreme/control/plugins/mouse/touchpad.png";
        }
        echo "Creating pixbuf \n";
        $pixbuf = GdkPixbuf::new_from_file("$image");
        $img = new GtkImage();
        $img->set_from_pixbuf($pixbuf);
        $img->set_pixel_size(0);
        $imagebox = new GtkBox(GtkOrientation::HORIZONTAL);
        $imagebox->set_size_request(128, 128);
        echo "Adding image \n";
        $imagebox->add($img);
        $this->enabled = new GtkCheckButton();
        $this->enabled->set_label(" ".$this->m_name);
        $this->enabled->set_name("h1");
        $this->enabled->index = $i;
        if ($is_enabled == 1) {
            $this->enabled->set_active(true);
        } else {
            $this->enabled->set_active(false);
            $this->settings_box[$i]->set_sensitive(false);
            $this->settings_box[$i]->set_opacity(0.5);
        }
        $this->enabled->connect("toggled", function ($enabled) {
            $x = $enabled->get_active();
            $index = $enabled->index;
            // Если устройство деактивируем, то отключаем все контролы
            if ($x == 0) {
                $this->settings_box[$index]->set_sensitive(false);
                $this->settings_box[$index]->set_opacity(0.5);
                $this->set_device($this->nm[$index], 0);
            } else {
                $this->settings_box[$index]->set_sensitive(true);
                $this->settings_box[$index]->set_opacity(1);
                $this->set_device($this->nm[$index], 1);
            }
        });
        $imagebox->add($this->enabled);
        $box->add($imagebox);
        if ($tap_enabled != "") {
            $label = new GtkLabel("\nНастройки тачпада");
            $label->set_name("bold");
            $this->settings_box[$i]->add($label);
            $tap = GtkCheckButton::new_with_label("Включить тап");
            $settings_box[$i]->add($tap);
            $label = new GtkLabel("Тап - прикосновение к поверхности тачпада, имитирующее нажатие кнопки мыши.\nПрикосновение одним пальцем имитирует основную кнопку мыши, двумя - дополнительную.\nПрокрутка осуществляется проведением двух пальцев.");
            $label->set_name("comment");
            $this->settings_box[$i]->add($label);
            if ($tap_enabled == 1) {
                $tap->set_active(true);
            }
            if ($tap_enabled == 0) {
                $tap->set_active(false);
            }
            $tap->index = $i;
            $tap->connect("toggled", function ($tap) {
                $c = $tap->get_active();
                $this->toggle_tap($this->nm[$tap->index], $c);
            });
        }
		echo "Drawing scroll \n";
        $label = new GtkLabel("\nПрокрутка содержимого");
        $label->set_name("bold");
        $this->settings_box[$i]->add($label);
        $scrlbox = new GtkBox(GtkOrientation::HORIZONTAL);
        $ntscrl = GtkRadioButton::new_with_label("В обратную сторону");
        $ntscrl->index = $i;
        $scrlbox->add($ntscrl);
        $rvscrl = GtkRadioButton::new_with_label("В сторону прокрутки");
        $rvscrl->join_group($ntscrl);
        if ($nat_scroll == 1) {
            $ntscrl->set_active(true);
        } else {
            $rvscrl->set_active(true);
        }
        $ntscrl->connect("toggled", function ($ntscrl) {
          
            $c = $ntscrl->get_active();
            echo "c = $c \n";
            $this->set_scroll_direction($this->nm[$ntscrl->index], $c);
        });
        $scrlbox->add($rvscrl);
        $this->settings_box[$i]->add($scrlbox);
        // Настройка кнопок для левши
        if ($tap_enabled == "") {
            $label = new GtkLabel("\nКнопки устройства");
            $label->set_name("bold");
            $this->settings_box[$i]->add($label);
            $left_handed_checkbox = new GtkCheckButton();
            $left_handed_checkbox->set_label(
                "Поменять местами левую и правую кнопки"
            );
            $this->settings_box[$i]->add($left_handed_checkbox);
            $left_handed_checkbox->index = $i;
            if ($left_handed == 1) {
                $left_handed_checkbox->set_active(true);
            }
            $left_handed_checkbox->connect("toggled", function (
                $left_handed_checkbox
            ) {
                global $nm;
                $c = $left_handed_checkbox->get_active();
                $this->toggle_hand($this->nm[$left_handed_checkbox->index], $c);
            });
        }
        // Настройка скорости курсора
        $label = new GtkLabel("\nСкорость указателя");
        $label->set_name("bold");
        $this->settings_box[$i]->add($label);
        $speedbox = new GtkBox(GtkOrientation::HORIZONTAL);
        $speedbox->set_homogeneous(true);
        $speedbox->set_size_request(500, 30);
        $speedbox->set_spacing(1);
        echo "Setting adjustemnt \n";
        $adj[$i] = new GtkAdjustment(1, 0.1, 3, 1, 1, 1);
        $adj[$i]->set_value($accel);
        $adj[$i]->index = $i;
        echo "Creating gtkscale for: \n";
        print_r($adj[$i]);
        $scale = new GtkScale(GtkOrientation::HORIZONTAL, $adj[$i], false);
        echo "Gtkscale created \n";
        $adj[$i]->connect("value-changed", function ($adj) {
			echo "Setting device speed \n";
            $this->set_device_speed($this->nm[$adj->index], $adj->get_value());
        });
        $label = new GtkLabel("Быстрее");
        $speedbox->add($label);
        echo "Adding scale \n";
        $speedbox->add($scale);
        $label = new GtkLabel("Медленнее");
        $speedbox->add($label);
        $this->settings_box[$i]->add($speedbox);
        $box->add($this->settings_box[$i]);

        $label = new GtkLabel($this->m_name);
        echo "Appending page \n";
        $stack->append_page($box, $label);
    }
}
	$contentbox->add($stack);
	$contentbox->show_all();

	}
	
	
	

	
	
	
}
?>
