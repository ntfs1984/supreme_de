#!/usr/local/supreme/php/bin/php
<?php
// Utility pv - must be installed
// %USER% ALL=(root) NOPASSWD: /bin/mount, /bin/umount
use parallel\Runtime;
global $REDRAW, $step2_done;
global $rootfs;
$rootfs = "/ssd/minimal_supreme_rootfs.tar";
$bootfs = "/ssd/boot.tar";
$css = "
#good_part {background: linear-gradient(135deg, #bbffbb 0%,#eeffee 100%); padding: 5px; border: 1px solid #88bb88;}
#bad_part {background: linear-gradient(135deg, #ffbbbb 0%,#ffeeee 100%);  padding: 5px;border: 1px solid #bb8888;}
#selected_device {background: linear-gradient(135deg, #bbddff 0%,#cceeff 100%);  padding: 5px;border: 1px solid #000055;}
#next_button {background-color: green; border: 1px solid #005500; color: white; font-weight: bold; }
#next_button:hover {color: black;}
#next_button:disabled {color: black;}
#box {padding: 10px;}
#rightbox {padding: 10px;}
#h1 {font-size: 2em;}
list row {padding: 10px;border-radius: 5px;}
list {box-shadow: 0 0 5px white; border-radius: 5px;}
#test {background: linear-gradient(135deg, rgba(220, 220, 220, 0.9) 0%, rgba(230, 220, 220, 1) 100%);}
#test1 {background: rgba(255, 0, 0, 0.5); opacity: 0;}
#frame {padding: 10px;}
";

function fstab_gen($path_to_mount, $root_uuid, $efi_uuid) {
	file_put_contents("$path_to_mount/etc/fstab","UUID=$root_uuid /               ext4    noatime,nodiratime,errors=remount-ro 0       1\nUUID=$efi_uuid  /boot       vfat    umask=0077      0       1\n");
}


function step1() { // Приветствие
	global $rightbox;
	$label = new GtkLabel("Welcome to Supreme Linux installer");
	$label->set_name("h1");
	$rightbox->add($label);
	
	$label = new GtkLabel("This wizard will lead you to install Supreme on this computer.\n\nYou will select proper clean partition and desired software for installation\nDuring files copying, you will configure some parameters.\n\n");
	$rightbox->add($label);
	
	$label = new GtkLabel("Supreme Linux, Supreme DE and other parts are distributed with BSD-3 license:\n");
	$rightbox->add($label);
	
	$licensebox = new GtkScrolledWindow();
	$licensebox->set_size_request(-1, 200);
	$licensebox->set_policy(GtkPolicyType::AUTOMATIC, GtkPolicyType::AUTOMATIC);
	$label = new GtkLabel("<span color='#335533'>".file_get_contents("/usr/local/supreme/assets/bsd.txt")."</span>");
	$label->set_use_markup(true);
	$licensebox->add($label);
	$rightbox->add($licensebox);
	$label = new GtkLabel("\nFor proper installation and work, your device must have at least 8 Gb partition, at least 512 Mb RAM and any x86_64 CPU.");
	$rightbox->add($label);
	$button = GtkButton::new_with_label("Proceed to select installation partition");
	$button->set_relief(GtkReliefStyle::NONE);
	$button->set_name("next_button");
	$button->connect("clicked", function ($button) {
	step2();
	});
	$rightbox->add($button);
	$rightbox->show_all();
}

function step2() {
	global $rightbox, $b1, $b2, $listbox, $devicesbox, $partitionsbox, $next_step;
	$b1->set_sensitive(false);
	$b2->set_sensitive(true);
	print_r($listbox);
	$row = $listbox->get_row_at_index(1);
	$listbox->select_row($row);
	$x = $rightbox->get_children();
	foreach ($x as &$value) {
		$value->destroy();
	}
	$label = new GtkLabel("
	<b>Please select proper device and two partitions to install</b>\n
	Choose ext4 partition with at least 7 Gb of space to install main system files
	Choose fat32 partition with at least 1 Gb of space to install loader files
	\n
	Use partitioner to manage your devices\n\n");
	$label->set_use_markup(true);
	$rightbox->add($label);
	$devicesbox = new GtkBox(GtkOrientation::HORIZONTAL, 5);
	$label = new GtkLabel("<b>Available devices</b>");
	$label->set_use_markup(true);
	$rightbox->add($label);
	$rightbox->add($devicesbox);
	$partitionsbox = new GtkBox(GtkOrientation::HORIZONTAL, 5);
	$label = new GtkLabel("\n<b>Available partitions</b>");
	$label->set_use_markup(true);
	$rightbox->add($label);
	$rightbox->add($partitionsbox);
	
	Gtk::timeout_add(150, function () {
	global $devicesbox, $deviceslist, $currentdevice, $partitionslist, $partitions, $partitionsbox, $old_device, $REDRAW, $partition_for_root, $partition_for_boot, $next_step, $step2_done;
	if ($step2_done) {echo "RET \n"; return false;}
	//check_directory_update();
	$old_partitions = $partitions;
	$partitions = json_decode(shell_exec("lsblk -n -o NAME,SIZE,FSTYPE,MOUNTPOINT,LABEL,FSUSE%,HOTPLUG,MODEL,VENDOR,UUID,PARTLABEL -J"),true);
	if ($partitions != $old_partitions) {echo "rdraw = true \n"; $REDRAW = true;}
	if ($REDRAW == false) {return true;}
	$REDRAW = false;
	if (is_object($deviceslist)) {$deviceslist->destroy();}
	if (is_object($partitionslist)) {$partitionslist->destroy();}
	$deviceslist = new GtkBox(GtkOrientation::HORIZONTAL, 5);
	$partitionslist = new GtkBox(GtkOrientation::HORIZONTAL, 5);
	print_r($partitions);

	for ($i = 0;$i <= count($partitions["blockdevices"]) - 1;$i++) {
		$size = $partitions["blockdevices"][$i]["size"];
		$model = $partitions["blockdevices"][$i]["model"];
		$button = GtkButton::new_with_label("$size $model");
		$button->set_data("name",$partitions["blockdevices"][$i]["name"]);
		if (!isset($currentdevice)) {$currentdevice = $partitions["blockdevices"][$i]["name"];}
		$button->connect("clicked", function ($button) {
			global $currentdevice, $old_device, $REDRAW;
			$currentdevice = $button->get_data("name");
			unset($partition_for_root);
			unset($partition_for_boot);
			$REDRAW = true;
		});
		$deviceslist->add($button);
		echo "DEVICE: ".$partitions["blockdevices"][$i]["name"]. "\n";
		if ($partitions["blockdevices"][$i]["name"] == $currentdevice) {
			$button->set_name("selected_device");
			$next_step->set_sensitive(false);
			if (!isset($partitions["blockdevices"][$i]["children"])) {
				if ($size=="0B") {
					$label = new GtkLabel("This device doesn't have storage medium. If it's some adapter for SD or HDD - may be it's injected, please double-check it");
				} else {
					$label = new GtkLabel("Seems no partitions found on $model, please run partitioner and add FAT32 and EXT4 partitions.");
				}
				$partitionslist->add($label);	
				continue;
			}
			for ($ii = 0;$ii <= count($partitions["blockdevices"][$i]["children"]) - 1;$ii++) {
				if (str_contains($partitions["blockdevices"][$i]["children"][$ii]["size"], "G")) {
					$partsize = (float)$partitions["blockdevices"][$i]["children"][$ii]["size"];
				}
				if (str_contains($partitions["blockdevices"][$i]["children"][$ii]["size"], "M")) {
					$partsize = round((float)$partitions["blockdevices"][$i]["children"][$ii]["size"]/1024,2);
				}
				
				$partname = $partitions["blockdevices"][$i]["children"][$ii]["name"];
				$fstype = $partitions["blockdevices"][$i]["children"][$ii]["fstype"];
				$uuid = $partitions["blockdevices"][$i]["children"][$ii]["uuid"];
				$buttonbox = new GtkBox(GtkOrientation::VERTICAL, 5);
				$button = new GtkButton();
				$button->set_relief(GtkReliefStyle::NONE);
				$button->add($buttonbox);
				$button->set_data("name", $partname);
				$button->set_data("type", $fstype);
				$button->set_data("uuid", $uuid);
				$button->connect("clicked", function ($button) {
					global $partition_for_root, $partition_for_boot, $REDRAW, $uuid_for_root, $uuid_for_efi;
					$fstype = $button->get_data("type");
					$uuid = $button->get_data("uuid");
					if ($fstype=="ext4") {
						$partition_for_root = $button->get_data("name");
						$uuid_for_root = $uuid;
						
					}
					if ($fstype=="vfat") {
						$partition_for_boot = $button->get_data("name");
						$uuid_for_efi = $uuid;
					}
					echo "ROOT: $partition_for_root\n";
					echo "BOOT: $partition_for_boot\n";
					
					$REDRAW = true;
				});
				
				$fulllabel = $partname;
				$goodpart = 0;
				if ($fstype=="") {$fstype = "raw";}
				if (($fstype=="vfat")and($partsize<1)) {
					$button->set_name("bad_part");
					//$tsize=$partsize*1024;
					$fulllabel.="\n<span foreground='red'>$partsize Gb of 1 Gb</span>";
					$goodpart--;	
				}
				
				if (($fstype=="vfat")and($partsize>=1)) {
					$button->set_name("good_part");
				//	$tsize=$partsize*1024;
					$fulllabel.="\n<span foreground='green'>$partsize Gb of 1 Gb</span>";
					$goodpart++;	
				}
				
				
				if (($fstype=="ext4") and ($partsize>7)) {
					$button->set_name("good_part");
					$fulllabel.="\n<span foreground='green'>$partsize Gb of 7 Gb</span>";
					$goodpart++;
				}
				
				if (($fstype=="ext4")and($partsize<=7)) {
					$button->set_name("bad_part");
					$fulllabel.="\n<span foreground='red'>$partsize Gb of 7 Gb</span>";
					$goodpart--;
					
				}
				
				
				if (($fstype!="ext4")and($fstype!="vfat")) {
					$button->set_name("bad_part");
					$fulllabel.="\n<span foreground='red'>$partsize Gb\n$fstype partition</span>";
					$goodpart--;
				}
				
				if ($fstype=="ext4") {
					$button->set_name("good_part");
					$fulllabel.="\n<span foreground='green'>ext4 partition</span>";
					$goodpart++;
				}
				
		
				if ($fstype=="vfat") {
					$button->set_name("good_part");
					$fulllabel.="\n<span foreground='green'>fat32 partition</span>";
					$goodpart++;
				}
				
				
				$label = new GtkLabel($fulllabel);
				$label->set_use_markup(true);
				$buttonbox->add($label);
				if ($goodpart<2) {
					$button->set_sensitive(false);
				}
				$partitionslist->add($button);
				
				if ($partname == $partition_for_root) {
					$button->set_name("selected_device");
					$next_step->set_sensitive(true);
					$next_step->set_name("next_button");
					$label = new GtkLabel("Will be <b>main</b>");
					$label->set_use_markup(true);
					$buttonbox->add($label);
				} elseif
				
				($partname == $partition_for_boot) {
					$button->set_name("selected_device");
					$next_step->set_sensitive(true);
					$next_step->set_name("next_button");
					$label = new GtkLabel("Will be <b>loader</b>");
					$label->set_use_markup(true);
					$buttonbox->add($label);
				} else {
					$label = new GtkLabel("");
					$label->set_use_markup(true);
					$buttonbox->add($label);
				}
				
				
				
				
				
			}
		} else {
		
		}
	}
	$devicesbox->add($deviceslist);
	$partitionsbox->add($partitionslist);
	$devicesbox->show_all();
	$partitionsbox->show_all();
	return true;
});



	$button = GtkButton::new_with_label("Run partitioner");
	$button->set_hexpand(false);
	$rightbox->add($button);
	$button->show();
	$button->connect("clicked", function ($button) {
	exec("gnome-disks");
});
	
	$next_step = GtkButton::new_with_label("Next step");
	$next_step->set_name("next_button");
	$next_step->set_relief(GtkReliefStyle::NONE);
	$rightbox->add($next_step);
	$next_step->connect("clicked", function ($button) {
		global $step2_done, $currentpartition ;
		$step2_done = true;
		step3("/dev/$currentpartition");
	});
	
	$rightbox->show_all();
}

function step3($partition) {
	global $b2, $b3, $listbox, $rightbox, $installstring;
	$b2->set_sensitive(false);
	$b3->set_sensitive(true);
	$row = $listbox->get_row_at_index(2);
	$listbox->select_row($row);
	$x = $rightbox->get_children();
	foreach ($x as &$value) {
		$value->destroy();
	}
	
	$label = new GtkLabel("Choose additional software what you want to install with operating system\n");
	$rightbox->add($label);
	
	$c_chromium = GtkCheckButton::new_with_label("Chromium - web browser");
	$c_chromium->set_data("name","chromium");
	$rightbox->add($c_chromium);
//	$c_chromium->set_active(true);
	
	$c_firefox = GtkCheckButton::new_with_label("Firefox - web browser");
	$rightbox->add($c_firefox);
	$c_firefox->set_data("name","firefox");
	
	$c_libreoffice = GtkCheckButton::new_with_label("LibreOffice - text/sheet editor");
	$rightbox->add($c_libreoffice);
	$c_libreoffice->set_data("name","libreoffice");
	
	$c_dev = GtkCheckButton::new_with_label("Dev tools - git, gcc and other tools");
	$rightbox->add($c_dev);
	$c_dev->set_data("name","build-essential git");
//	$c_dev->set_active(true);

	$c_geary = GtkCheckButton::new_with_label("Geary - email client");
	$c_geary->set_data("name","geary");
	$rightbox->add($c_geary);
	
	$c_gimp = GtkCheckButton::new_with_label("GIMP - raster editor");
	$c_gimp->set_data("name","gimp");
	$rightbox->add($c_gimp);
	
	$c_inkscape = GtkCheckButton::new_with_label("Inskcape - vector editor");
	$c_inkscape->set_data("name","inkscape");
	$rightbox->add($c_inkscape);
	
	$c_mtpaint = GtkCheckButton::new_with_label("Mtpaint - simple raster editor");
	$rightbox->add($c_mtpaint);
	$c_mtpaint->set_data("name","mtpaint");
//	$c_mtpaint->set_active(true);
	
	$c_nettools = GtkCheckButton::new_with_label("Net-tools - console tools like ifconfig");
	$c_nettools->set_data("name","net-tools");
	$rightbox->add($c_nettools);
	
	$c_sshd = GtkCheckButton::new_with_label("Sshd-server - server for remote connections to this PC");
	$c_sshd->set_data("name","openssh-server");
	$rightbox->add($c_sshd);
	
	$c_audacious = GtkCheckButton::new_with_label("Audacious - audio player");
	$c_audacious->set_data("name","audacious");
	$rightbox->add($c_audacious);
//	$c_audacious->set_active(true);
	
	$c_celluloid = GtkCheckButton::new_with_label("Celluloid - media player");
	$c_celluloid->set_data("name","celluloid");
	$rightbox->add($c_celluloid);
//	$c_celluloid->set_active(true);
	
	$c_onboard = GtkCheckButton::new_with_label("Onboard - screen keyboard");
	$c_onboard->set_data("name","onboard");
	$rightbox->add($c_onboard);
	$next_step = GtkButton::new_with_label("Begin installation");
	$next_step->set_name("next_button");
	$next_step->set_relief(GtkReliefStyle::NONE);
	$rightbox->add($next_step);	
	$next_step->set_data("partition", $partition);
	$next_step->connect("clicked", function ($button) {
		$partition = $button->get_data("partition");
		$checks = $button->get_parent()->get_children();
		print_r($checks);
		$n = 0;
		for ($i = 1;$i <= 13;$i++) {
			if ($checks[$i]->get_active()=="1") {
				$n++;
				$apps[$n] = $checks[$i]->get_data("name");
				
			}
		}
		step4($partition, $apps);
	});	
	
	$rightbox->show_all();
}

function step4($partition, $apps) {
	$second_thread = new Runtime();
	global $b3, $b4, $listbox, $rightbox, $rootfs, $file_copy_bar, $partition_for_root, $partition_for_boot, $uuid_for_root, $uuid_for_efi, $currentdevice, $bootfs, $regions, $region, $zone, $region_button, $zone_button, $apply_button;
	echo "Root: $partition_for_root \n";
	echo "Boot: $partition_for_boot \n";
	$b3->set_sensitive(false);
	$b4->set_sensitive(true);
	$row = $listbox->get_row_at_index(3);
	$listbox->select_row($row);
	$x = $rightbox->get_children();
	foreach ($x as &$value) {
		$value->destroy();
	}
	$listbox->show_all();
	$label = new GtkLabel("<b>Please choose your preffered timezone and set username with it's password</b>\n");
	$label->set_use_markup(true);
	$rightbox->add($label);
	mkdir ("/tmp/new_part",0777);
	if (is_file("/tmp/pv_log.txt")) {unlink("/tmp/pv_log.txt");}
	file_put_contents("/tmp/pv_log.txt","1");
	exec("sudo mount /dev/$partition_for_root /tmp/new_part");	
	sleep(1);
	exec("sudo chmod 777 /tmp/new_part/.");	
	mkdir ("/tmp/new_part/dev",0777);
	mkdir ("/tmp/new_part/sys",0777);
	mkdir ("/tmp/new_part/proc",0777);
	mkdir ("/tmp/new_part/boot",0777);
	exec("sudo mount --bind /dev /tmp/new_part/dev");	
	exec("sudo mount --bind /sys /tmp/new_part/sys");	
	exec("sudo mount --bind /proc /tmp/new_part/proc");	
	$thread_function = function ($var) use ($channel) {
		$rootfs = $var;
		exec("sudo pv -f -n -i 0.1 -I $rootfs 2> /tmp/pv_log.txt | sudo tar x -C /tmp/new_part/");
		unlink("/tmp/pv_log.txt");
		echo "Files copied \n";
	};
	$args[0] = $rootfs; 
	$second_thread->run($thread_function, $args);
	$timezones = DateTimeZone::listIdentifiers();
	for ($i = 0;$i <= count($timezones)-1;$i++) {
	$x = explode("/",$timezones[$i])[0];	
	$regions[$x] = 1;
	}
	$region = array_key_first($regions);
	$region_button = GtkButton::new_with_label($region);
	$region_button->connect("clicked", function ($button) {
		global $regions;
		$menu = new GtkMenu();
		foreach ($regions as $key => $value) {
			$menu_item=GtkMenuItem::new_with_label($key);
			$menu_item->connect("activate", function($widget) {
				global $region_button, $region, $zone_button;
				$region = $widget->get_label();
				echo "Choosed: $region \n";
				$region_button->set_label($region);
				$timezones = DateTimeZone::listIdentifiers();
				for ($i = 0;$i <= count($timezones)-1;$i++) {
					$x = explode("/",$timezones[$i])[0];	
					$y = explode("/",$timezones[$i])[1];
					if ($x==$region) {
						$zone_button->set_label($y);
						break;
					}
				}				
			});
			$menu->append($menu_item);
		}
		
		$menu->show_all();
		$menu->popup_at_pointer();
	});
	
	$zone_button = GtkButton::new_with_label("Choose zone");
	$zone_button->connect("clicked", function ($button) {
		global $region, $zone_button;
		$menu = new GtkMenu();
		$timezones = DateTimeZone::listIdentifiers();
		for ($i = 0;$i <= count($timezones)-1;$i++) {
			$x = explode("/",$timezones[$i])[0];	
			$y = explode("/",$timezones[$i])[1];
			if ($x==$region) {
				$default_zone = $y;
				$menu_item=GtkMenuItem::new_with_label($y);
				$menu_item->connect("activate", function($widget) {
					global $zone_button, $zone;
					$zone = $widget->get_label();
					$zone_button->set_label($zone);
				});
				
				$menu->append($menu_item);
				}
		}
	
		$menu->show_all();
		$menu->popup_at_pointer();
	});
					// Set default location
	for ($i = 0;$i <= count($timezones)-1;$i++) {
		$x = explode("/",$timezones[$i])[0];	
		$y = explode("/",$timezones[$i])[1];
		if ($x==$region) {
			$zone_button->set_label($y);
			break;
		}
	}
	
	$zoneframe = new GtkFrame(" Your location ");
	$zonebox = new GtkBox(GtkOrientation::HORIZONTAL, 20);
	$label = new GtkLabel("Select your region and nearest location");
	$zonebox->add($label);
	$zonebox->add($region_button);
	$zonebox->add($zone_button);
	$zonebox->set_name("frame");
	$zoneframe->add($zonebox);
	$rightbox->add($zoneframe);
	$credframe = new GtkFrame(" Access credentials ");
	$credbox = new GtkBox(GtkOrientation::HORIZONTAL, 20);
	$entry_user = new GtkEntry();
	$entry_password = new GtkEntry();
	$label = new GtkLabel("Enter new username and password\nNote: password entry will unclear");
	$credbox->add($label);
	$credbox->add($entry_user);
	$credbox->add($entry_password);
	$credframe->add($credbox);
	$credbox->set_name("frame");
	$rightbox->add($credframe);
	$entry_user->set_placeholder_text("Username");
	$entry_password->set_placeholder_text("Password");
	$entry_user->connect("changed", function ($entry) {
		global $new_password, $new_username, $apply_button;
		$new_username = $entry->get_text();
		if (($new_username!="") and ($new_username!="root") and ($new_password!="")) {
			$apply_button->set_sensitive(true);
		} else {
			$apply_button->set_sensitive(false);
		}
	});
	
	$entry_password->connect("changed", function ($entry) {
		global $new_password, $new_username, $apply_button;
		$new_password = $entry->get_text();
		if (($new_username!="") and ($new_username!="root") and ($new_password!="")) {
			$apply_button->set_sensitive(true);
		} else {
			$apply_button->set_sensitive(false);
		}		
	});
	
	$apply_button = GtkButton::new_with_label("Apply");
	$apply_button->set_sensitive(false);
	$rightbox->add($apply_button);
	$apply_button->connect("clicked", function ($button) {
		global $new_username, $new_password;
		$children = $button->get_parent()->get_children();
		print_r($children);
	});
	
	$label = new GtkLabel("Meanwhile we are copying files to $partition_for_root\n");
	$rightbox->add($label);

	$file_copy_bar = new GtkProgressBar();
	$file_copy_bar->set_size_request(10, -1);
	$file_copy_bar->set_hexpand(true);
			
	$rightbox->add($file_copy_bar);
	$rightbox->show_all();
	Gtk::timeout_add(500, function () {
		global $file_copy_bar;
		clearstatcache();
		if (!is_file("/tmp/pv_log.txt")) {return false;}
		$c = file_get_contents("/tmp/pv_log.txt");
		$x = explode("\n",$c);
		if (count($x)>2) {$perc = (int)$x[count($x)-2];} else {$perc = 1;}
		$file_copy_bar->set_fraction($perc/100);
		return true;
	});

	while (is_file("/tmp/pv_log.txt")) {
		while (Gtk::events_pending()) {
			Gtk::main_iteration();
		}
	}
	echo "CopyDone\n";
	$label->set_label("Installing software\n");
	$label->show();
	$file_copy_bar->destroy();
	for ($i = 1;$i <= count($apps);$i++) {
		$appname = $apps[$i];
		echo "Installing $appname \n";
		$label->set_label("Installing software: $appname\n");
		$label->show();
		$thread_function = function ($var) use ($channel) {
			$app = $var;
			echo " Thread running apt \n";
			file_put_contents("/tmp/apt_run.txt","1");
			clearstatcache();
			exec("sudo chroot /tmp/new_part /usr/bin/apt install -y $app > /tmp/pv_log.txt");
			echo " Thread finished \n";
			unlink("/tmp/apt_run.txt");
		};
		$args[0] = $appname; 
		$second_thread->run($thread_function, $args);
		echo "Waiting for $appname installing in thread...\n";
		sleep(1);
		while (is_file("/tmp/apt_run.txt")) {
			clearstatcache();
			while (Gtk::events_pending()) {
				Gtk::main_iteration();
			}
		}
		echo "$appname installing in thread is done\n";
	}
	echo "Installing software completed on $currentdevice \n";
	while (1) {
		
	}
	exec("sudo mount /dev/$partition_for_boot /tmp/new_part/boot");	
	exec("sudo tar -xvf $bootfs -C /tmp/new_part/boot/");	
	exec("sudo chroot /tmp/new_part mkdir /boot/efi/EFI");
	exec("sudo chmod 777 /tmp/new_part/etc/fstab");	
	exec("sudo chmod 777 /tmp/new_part/boot/grub/grub.cfg");	
	fstab_gen("/tmp/new_part",$uuid_for_root,"$uuid_for_efi");
	exec("sudo chroot /tmp/new_part /usr/bin/mount -t efivarfs efivarfs /sys/firmware/efi/efivars");
	//exec("sudo chroot /tmp/new_part /usr/sbin/grub-install /dev/$currentdevice --efi-directory=/boot/efi");
	//exec("sudo chroot /tmp/new_part update-grub");
}



Gtk::init();
function GtkWindowDestroy($widget=NULL, $event=NULL)
{
	Gtk::main_quit();
}
$css_provider = new GtkCssProvider();
$css_provider->load_from_data($css);
$style_context = new GtkStyleContext();
$style_context->add_provider_for_screen($css_provider, 600);
$win = new GtkWindow();
$win->set_default_size(800, 600);
$win_screen = $win->get_screen();
$visual = $win_screen->get_rgba_visual();
$win->set_visual($visual);
$win->set_name("test");
$win->set_title("Installer");
$win->set_icon_name("system");
$win->connect("destroy", "GtkWindowDestroy");
$box = new GtkBox(GtkOrientation::HORIZONTAL, 5);
$box->set_name("box");
$box->set_homogeneous(false);
$box->set_hexpand(false);
$box->set_vexpand(false);
$leftbox = new GtkBox(GtkOrientation::VERTICAL, 5);

$rightbox = new GtkBox(GtkOrientation::VERTICAL, 20);
$box->add($leftbox);
$box->add($rightbox);
$rightbox->set_name("box");
$rightbox->set_hexpand(true);
$rightbox->set_vexpand(true);
$listbox = new GtkListBox();
$leftbox->add($listbox);
$leftbox->set_vexpand(true);
$listbox->set_vexpand(true);

$b1 = new GtkBox(GtkOrientation::HORIZONTAL, 5);
$image = GtkImage::new_from_icon_name("xfce4-sample-plugin", 5);
$label = new GtkLabel("Step 1. Hello");
$b1->add($image);
$b1->add($label);
$listbox->insert($b1, 0);
$z = $listbox->get_row_at_index(0);
$b1->set_sensitive(true);

$b2 = new GtkBox(GtkOrientation::HORIZONTAL, 5);
$image = GtkImage::new_from_icon_name("drive-harddisk", 5);
$label = new GtkLabel("Step 2. Select partition");
$b2->add($image);
$b2->add($label);
$listbox->insert($b2, 1);
$b2->set_sensitive(false);

$b3 = new GtkBox(GtkOrientation::HORIZONTAL, 5);
$image = GtkImage::new_from_icon_name("applications-all", 5);
$label = new GtkLabel("Step 3. Choosing software");
$b3->add($image);
$b3->add($label);
$listbox->insert($b3, 2);
$b3->set_sensitive(false);

$b4 = new GtkBox(GtkOrientation::HORIZONTAL, 5);
$image = GtkImage::new_from_icon_name("folder", 5);
$label = new GtkLabel("Step 4. Copying files");
$b4->add($image);
$b4->add($label);
$listbox->insert($b4, 3);
$b4->set_sensitive(false);

$b5 = new GtkBox(GtkOrientation::HORIZONTAL, 5);
$image = GtkImage::new_from_icon_name("user-identity", 5);
$label = new GtkLabel("Step 5. Adding user and timezone");
$b5->add($image);
$b5->add($label);
$listbox->insert($b5, 4);
$b5->set_sensitive(false);

$b6 = new GtkBox(GtkOrientation::HORIZONTAL, 5);
$image = GtkImage::new_from_icon_name("system-reboot", 5);
$label = new GtkLabel("Step 6. Restart");
$b6->add($image);
$b6->add($label);
$listbox->insert($b6, 5);
$b6->set_sensitive(false);

$win->add($box);
$win->show_all();
step1();

Gtk::main();
