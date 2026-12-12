<?php
class about extends Plugin {
	public $dockbox;
	public $name = "About";
	public $icon = "dialog-information";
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
	$logoboxm = new GtkBox(GtkOrientation::HORIZONTAL);
	$logoboxl = new GtkBox(GtkOrientation::HORIZONTAL);
	$logoboxr = new GtkBox(GtkOrientation::VERTICAL,0);
	$logoboxr->set_valign(2);
	$logo = GtkImage::new_from_file("/usr/local/supreme/assets/logos/supreme_logo100.png");
	$label1 = new GtkLabel("upreme\ninux");
	$label1->set_name("bold_big");
	$logoboxl->add($logo);
	$logoboxr->add($label1);
	$logoboxm->add($logoboxl);
	$logoboxm->add($logoboxr);
	$this->about->add($logoboxm);
	$cpu = trim(exec("cat /proc/cpuinfo | grep 'model name' | tail -n 1 | awk -F ':' {'print $2'}"));
	$cores = trim(exec("cat /proc/cpuinfo | grep 'cpu cores' | tail -n 1 | awk -F ':' {'print $2'}"));
	$ram = round(trim(exec("free | grep Mem | awk {'print $2'}"))/1024,1);
	$p1 = file("/proc/partitions");
	$p1[2] = preg_replace('/\s+/', ' ', $p1[2]);
	$x = explode(" ",$p1[2]);
	$psize = $x[3];
	$pname = trim($x[4]);
	$p_real_name = trim(file_get_contents("/sys/block/$pname/device/model"));
	$psize = round($psize/1024);
	if ($psize<2048) {$psize = "$psize Gb";} 
	if ($psize>=2048) {$psize = round($psize/1024);$psize = "$psize Gb";} 
	$label = new GtkLabel("\n\n\n".TRANSLATE("Processor"));
	$label->set_name("bold_2");
	$this->about->add($label);
	$label = new GtkLabel("$cpu (x $cores)");
	$this->about->add($label);
	$label = new GtkLabel("\n");$this->about->add($label);
	$label = new GtkLabel(TRANSLATE("System memory"));
	$label->set_name("bold_2");
	$this->about->add($label);
	$label = new GtkLabel("$ram Mb");
	$this->about->add($label);
	$label = new GtkLabel("\n");$this->about->add($label);
	$label = new GtkLabel(TRANSLATE("System partition")."  /dev/$pname");
	$label->set_name("bold_2");
	$this->about->add($label);
	$label = new GtkLabel("$p_real_name, $psize");
	$this->about->add($label);
	$label = new GtkLabel("\n");$this->about->add($label);
$gpu_str = "Unknown";
	$pci_ids = is_file("/usr/share/hwdata/pci.ids") ? file_get_contents("/usr/share/hwdata/pci.ids") : (is_file("/usr/share/misc/pci.ids") ? file_get_contents("/usr/share/misc/pci.ids") : "");
	foreach (glob("/sys/bus/pci/devices/*") as $dev) {
		$class = is_file("$dev/class") ? trim(file_get_contents("$dev/class")) : "";
		if ($class !== "0x030000" && $class !== "0x030200") continue;

		$vendor = strtolower(str_replace("0x", "", trim(@file_get_contents("$dev/vendor"))));
		$device = strtolower(str_replace("0x", "", trim(@file_get_contents("$dev/device"))));
		$sub_v  = strtolower(str_replace("0x", "", trim(@file_get_contents("$dev/subsystem_vendor"))));
		$sub_d  = strtolower(str_replace("0x", "", trim(@file_get_contents("$dev/subsystem_device"))));

		$gpu_name = strtoupper("$vendor:$device");
		if ($pci_ids !== "" && preg_match("/^$vendor\s+(.+)$/m", $pci_ids, $mv)) {
			$v_name = trim($mv[1]);
			if (strpos($v_name, "Advanced Micro Devices") !== false) $v_name = "AMD/ATI";
			if (strpos($v_name, "NVIDIA") !== false) $v_name = "NVIDIA";
			if (strpos($v_name, "Intel") !== false) $v_name = "Intel";

			$pos_v = strpos($pci_ids, "\n$vendor ");
			if ($pos_v !== false) {
				$sub_chunk = substr($pci_ids, $pos_v + 1);
				if (preg_match("/\n[0-9a-f]{4}\s/i", $sub_chunk, $next_v, PREG_OFFSET_CAPTURE)) {
					$sub_chunk = substr($sub_chunk, 0, $next_v[0][1]);
				}
				if (preg_match("/^\t$device\s+(.+)$/m", $sub_chunk, $md)) {
					$d_name = trim($md[1]);
					$pos_d = strpos($sub_chunk, "\n\t$device ");
					if ($pos_d !== false) {
						$dev_chunk = substr($sub_chunk, $pos_d + 1);
						if (preg_match("/\n\t[0-9a-f]{4}\s/i", $dev_chunk, $next_d, PREG_OFFSET_CAPTURE)) {
							$dev_chunk = substr($dev_chunk, 0, $next_d[0][1]);
						}
						if (preg_match("/^\t\t$sub_v\s+$sub_d\s+(.+)$/m", $dev_chunk, $ms)) {
							$d_name = trim($ms[1]);
						}
					}
					$gpu_name = "$v_name $d_name";
				}
			}
		}

		$vram_total = 0;
		$vram_used = 0;
		if (is_file("$dev/mem_info_vram_total")) {
			$vram_total = (float)trim(file_get_contents("$dev/mem_info_vram_total"));
			if (is_file("$dev/mem_info_vram_used")) {
				$vram_used = (float)trim(file_get_contents("$dev/mem_info_vram_used"));
			}
		} else {
			$pci_slot = basename($dev);
			foreach (glob("/proc/driver/nvidia/gpus/*/information") as $nv_info) {
				$info_txt = file_get_contents($nv_info);
				if (stripos($info_txt, $pci_slot) !== false) {
					if (preg_match("/Model:\s*(.+)/i", $info_txt, $nm)) $gpu_name = trim($nm[1]);
					if (preg_match("/FB Memory:\s*(\d+)\s*MB/i", $info_txt, $nmem)) $vram_total = (float)$nmem[1] * 1024 * 1024;
				}
			}
			if ($vram_total == 0 && is_file("$dev/resource")) {
				foreach (file("$dev/resource") as $rline) {
					$cols = preg_split('/\s+/', trim($rline));
					if (count($cols) >= 3 && (hexdec($cols[2]) & 0x200)) {
						$sz = hexdec($cols[1]) - hexdec($cols[0]) + 1;
						if ($sz > $vram_total) $vram_total = $sz;
					}
				}
			}
		}

		$mem_part = "";
		if ($vram_total > 0) {
			$tot_gb = round($vram_total / 1073741824, 1);
			if ($vram_used > 0) {
				$used_gb = round($vram_used / 1073741824, 1);
				$mem_part = ", $used_gb Gb of $tot_gb Gb used";
			} else {
				$mem_part = ", $tot_gb Gb";
			}
		}

		$gpu_str = $gpu_name . $mem_part;
		break;
	}

	$label = new GtkLabel(TRANSLATE("Graphics adapter"));
	$label->set_name("bold_2");
	$this->about->add($label);
	$label = new GtkLabel($gpu_str);
	$this->about->add($label);
	
	
	
	$label = new GtkLabel("\n");$this->about->add($label);
	$label = new GtkLabel("System");
	$label->set_name("bold_2");
	$this->about->add($label);
	$label = new GtkLabel("Supreme DE 'November First', 2024-2026\n");
	$this->about->add($label);
	$label = new GtkLabel("Special thanks to <a href='https://github.com/scorninpc'>Bruno Pitteli Gonçalves</a>");
	$label->set_use_markup(true);
	$this->about->add($label);
	$label = new GtkLabel(TRANSLATE("PHP. Because can."));
	$this->about->add($label);
	
	
	$contentbox->add($this->about);
	$contentbox->show_all();
	}
}
?>
