#!/usr/local/supreme/php/bin/php
<?php
include_once("/usr/local/supreme/core/core.php");
date_default_timezone_set("Europe/Kiev");
global $box, $selected_month, $selected_year, $day_box, $selected_day, $selected_hour, $selected_minute, $grid, $reminders_box;

if ($argv[1]=="-d") {
	echo "Running as daemon, daemonize \n";
	while (true) {
		clearstatcache();
		if ($mtime!=filemtime("/home/".$_SERVER["USER"]."/.config/scheduler.conf")) { // Файл шедулеров модифицирован, перечитываем
			echo "(re-read) \n";
			$mtime = filemtime("/home/".$_SERVER["USER"]."/.config/scheduler.conf");
			$tasks = [];
			$tasks = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/scheduler.conf");
		}
		$current_day = date("d");
		$current_month = date("m");
		$current_year = date("Y");
		$current_hour = date("H");
		$current_minute = date("i");
		$current_second = date("s");
		if ($current_second==0) {
			for ($i = 1;$i <= 512;$i++) { // Перебираем все существующие задачи. Их максимум 512, хотя это число и возможно расширить - вряд ли кто создаст себе столько напоминалок 
				if (isset($tasks["$i"."_task"])) {
					$j_task = $tasks["$i"."_task"];
					$a_task = json_decode($j_task,true);
					$passes = 0;
					if (($current_year == $a_task["year"]) or (!is_numeric($a_task["year"]))) {$passes++;} // Если год задачи совпадает с текущим, или нечисловой (что подразумевает Any year) - значит год совпал
					if (($current_month == $a_task["month"]) or (!is_numeric($a_task["month"]))) {$passes++;} // Если месяц задачи совпадает с текущим, или нечисловой (что подразумевает Any month) - значит месяц совпал
					if (($current_day == $a_task["day"]) or (!is_numeric($a_task["day"]))) {$passes++;} // Если день задачи совпадает с текущим, или нечисловой (что подразумевает Any day) - значит день совпал
					if (($current_hour == $a_task["hour"]) or (!is_numeric($a_task["hour"]))) {$passes++;} // Если час задачи совпадает с текущим, или нечисловой (что подразумевает Any hour) - значит час совпал
					if ($current_minute == $a_task["minute"]) {$passes++;} // Если час задачи совпадает с текущим, или нечисловой (что подразумевает Any hour) - значит час совпал
					if ($passes==5) { // Процессим задание
						echo "Task is processing...\n";
						if ($a_task["how_to_notify"]=="system") {
							echo "Sending notify \n";
							execute("notify-send '".$a_task["name"]."' 'Напоминание'");
						}
						
						if ($a_task["how_to_notify"]=="uc") {
							echo "Sending notify \n";
							execute("notify-send '".$a_task["name"]."' 'Напоминание'");
							//$dialog = GtkMessageDialog::new_with_markup($window, GtkDialogFlags::MODAL, GtkMessageType::ERROR, GtkButtonsType::OK, "you need to add a valid name");
							//$dialog->run();
							//$dialog->destroy();
						}
						
						usleep(500000);
						if ($a_task["how_to_process"]=="once") {
							delete_parameter("/home/" . $_SERVER["USER"] . "/.config/scheduler.conf",$i."_task");
						}
					}
					//print_r($a_task);
				}
			}
		}
		
		usleep(800000);
	}
}

$css = "
#calendar {background-color: green; min-width: 100px;}
#box {padding: 10px;}
frame > * {padding: 5px;}
#comment {font-size: 0.8em;opacity: 0.8;}
";
Gtk::init();
function GtkWindowDestroy($widget=NULL, $event=NULL)
{
	Gtk::main_quit();
}

function days_in_month($month, $year) {
	if ((!is_numeric($month)) or (!is_numeric($year))) {return 31;}
	echo "Month: $month, year: $year \n";
// calculate number of days in a month
	return $month == 2 ? ($year % 4 ? 28 : ($year % 100 ? 29 : ($year % 400 ? 28 : 29))) : (($month - 1) % 7 % 2 ? 30 : 31);
}

function check_if_repeat() {
	global $repeately_button, $selected_month, $selected_year, $day_box, $selected_day, $selected_hour, $selected_minute, $once_button;
	if (!is_object($repeately_button)) {return;}
	if ((is_numeric($selected_month)) and (is_numeric($selected_year)) and (is_numeric($selected_day)) and (is_numeric($selected_hour))) {
		$repeately_button->set_sensitive(false);
		$once_button->set_active(true);
	} else {
		$repeately_button->set_sensitive(true);
	}
}

function refresh_days($year, $month, $container) {
	var_dump($container);
	$x = $container->get_children();
	if (is_array($x)) {
		foreach ($x as &$value) {
			$key = $value->get_name();
			$value->destroy();
		}
	}
	$model_of_day = new GtkListStore(GObject::TYPE_INT, GObject::TYPE_STRING);
	$number_of_days = days_in_month($month, $year);
	$model_of_day->append([-1, "Any day"]);
	for ($i = 1; $i <= $number_of_days; $i++) {
		$model_of_day->append([$i, "$i"]);
	}
	$combo_day = GtkComboBox::new_with_model($model_of_day);
	$renderer = new GtkCellRendererText();
	$combo_day->pack_start($renderer, TRUE);
	$combo_day->add_attribute($renderer, "text", 1);
	$vbox = new \GtkBox(GtkOrientation::VERTICAL);
	$vbox->pack_start($combo_day, FALSE, TRUE, 0);
	$combo_day->connect("changed", function($widget) {
	global $selected_month, $selected_day;
	$model_of_day = $widget->get_model();
	$iter = $widget->get_active_iter();
	$iduser = $model_of_day->get_value($iter, 0);
	$selected_day = $model_of_day->get_value($iter, 1);
	});
	$vbox->pack_start(new GtkLabel(""), TRUE, TRUE, 0);
	$container->add($vbox);
	$container->show_all();
	$current_year = date("Y");
	$current_month = date("m");
	$current_day = date("d");
	if (($current_month==$month) and ($current_year==$year)) {
		$combo_day->set_active($current_day-1); // Active id - is a current month -1.
	} else {
		$combo_day->set_active($number_of_days-1); // Active id - is a latest day of month.
	}
	check_if_repeat();
}


function add_new_schedule() {
	global $box, $day_box, $task_name, $repeately_button, $once_button;
	$children = $box->get_children();
	if (is_array($children)) {
		foreach ($children as & $value) {
			$value->destroy();
		}
	}
	$frame = new GtkFrame("Date and time");
	$box->add($frame);
	$date_box_vertical = new GtkBox(GtkOrientation::VERTICAL, 0);
	$date_box = new GtkBox(GtkOrientation::HORIZONTAL, 10);
	$label = new GtkLabel("Year\n");
	$date_box->add($label);
	$day_box = new GtkBox(GtkOrientation::VERTICAL);
	$model_of_month = new GtkListStore(GObject::TYPE_INT, GObject::TYPE_STRING);
	$model_of_year = new GtkListStore(GObject::TYPE_INT, GObject::TYPE_STRING);
	$model_of_hour = new GtkListStore(GObject::TYPE_INT, GObject::TYPE_STRING);
	$model_of_minute = new GtkListStore(GObject::TYPE_INT, GObject::TYPE_STRING);
	$current_year = date("Y");
	$current_month = date("m");
	$current_day = date("d");
	$selected_year = $current_year;
	$selected_month = $current_month;
	
	echo "Current day: $current_day\n";
	$model_of_year->append([-1, "Any year"]);
	for ($i = $current_year; $i <= $current_year+10; $i++) {
		$model_of_year->append([$i, "$i"]);
	}
	$combo_year = GtkComboBox::new_with_model($model_of_year);
	$renderer = new GtkCellRendererText();
	$combo_year->pack_start($renderer, TRUE);
	$combo_year->add_attribute($renderer, "text", 1);
	$vbox = new \GtkBox(GtkOrientation::VERTICAL);
	$vbox->pack_start($combo_year, FALSE, TRUE, 0);
	$combo_year->connect("changed", function($widget) {
		global $selected_month, $selected_year, $day_box;
		$model_of_year = $widget->get_model();
		$iter = $widget->get_active_iter();
		$iduser = $model_of_year->get_value($iter, 0);
		$selected_year = $model_of_year->get_value($iter, 1);
		refresh_days($selected_year, $selected_month, $day_box);
	});
	$vbox->pack_start(new GtkLabel(""), TRUE, TRUE, 0);
	$date_box->add($vbox);
	$combo_year->set_active(0);
	
	$model_of_month->append([-1, "Any month"]);
	for ($i = 1; $i <= 12; $i++) {
		$model_of_month->append([$i, "$i"]);
	}
	$combo_month = GtkComboBox::new_with_model($model_of_month);
	$renderer = new GtkCellRendererText();
	$combo_month->pack_start($renderer, TRUE);
	$combo_month->add_attribute($renderer, "text", 1);
	$vbox = new \GtkBox(GtkOrientation::VERTICAL);
	$vbox->pack_start($combo_month, FALSE, TRUE, 0);
	$combo_month->connect("changed", function($widget) {
		global $selected_month, $selected_year, $day_box;
		$model_of_month = $widget->get_model();
		$iter = $widget->get_active_iter();
		$iduser = $model_of_month->get_value($iter, 0);
		$selected_month = $model_of_month->get_value($iter, 1);
		echo "DB: ";
		var_dump($day_box);
		refresh_days($selected_year, $selected_month, $day_box);
	});
	$vbox->pack_start(new GtkLabel(""), TRUE, TRUE, 0);
		
	$label = new GtkLabel("Month\n");
	$date_box->add($label);
	$date_box->add($vbox);
	$combo_month->set_active($current_month-1); // Active id - is a current month -1.
	$label = new GtkLabel("Day\n");
	$date_box->add($label);
	$date_box->add($day_box); // This box will be changed according to cuurent yaer \ month
	
	$model_of_hour->append([-1, "Any hour"]);
	for ($i = 0; $i <= 23; $i++) {
		$model_of_hour->append([$i, "$i"]);
	}
	$combo_hour = GtkComboBox::new_with_model($model_of_hour);
	$renderer = new GtkCellRendererText();
	$combo_hour->pack_start($renderer, TRUE);
	$combo_hour->add_attribute($renderer, "text", 1);
	$vbox = new \GtkBox(GtkOrientation::VERTICAL);
	$vbox->pack_start($combo_hour, FALSE, TRUE, 0);
	$combo_hour->connect("changed", function($widget) {
		global $selected_month, $selected_year, $day_box, $selected_hour;
		$model_of_hour = $widget->get_model();
		$iter = $widget->get_active_iter();
		$iduser = $model_of_hour->get_value($iter, 0);
		$selected_hour = $model_of_hour->get_value($iter, 1);
	});
	$vbox->pack_start(new GtkLabel(""), TRUE, TRUE, 0);
	$combo_hour->set_active(0);
	$label = new GtkLabel("Hour\n");
	$date_box->add($label);
	$date_box->add($vbox);	
	
	for ($i = 1; $i <= 59; $i++) {
		$model_of_minute->append([$i, "$i"]);
	}
	$combo_minute = GtkComboBox::new_with_model($model_of_minute);
	$renderer = new GtkCellRendererText();
	$combo_minute->pack_start($renderer, TRUE);
	$combo_minute->add_attribute($renderer, "text", 1);
	$vbox = new \GtkBox(GtkOrientation::VERTICAL);
	$vbox->pack_start($combo_minute, FALSE, TRUE, 0);
	$combo_minute->connect("changed", function($widget) {
		global $selected_month, $selected_year, $day_box, $selected_minute;
		$model_of_minute = $widget->get_model();
		$iter = $widget->get_active_iter();
		$iduser = $model_of_minute->get_value($iter, 0);
		$selected_minute = $model_of_minute->get_value($iter, 1);
		
	});
	$vbox->pack_start(new GtkLabel(""), TRUE, TRUE, 0);
	$combo_minute->set_active(0);
	$label = new GtkLabel("Minute\n");
	$date_box->add($label);
	$date_box->add($vbox);	
	$date_box_vertical->add($date_box);
	$label = new GtkLabel("Examples");
	$label->set_halign(1);
	$label->set_name("comment");
	$date_box_vertical->add($label);
	$label = new GtkLabel("Every hour: choose 'Any year', 'Any month', 'Any day', 'Any hour', '0'");
	$label->set_halign(1);
	$label->set_name("comment");
	$date_box_vertical->add($label);
	$label = new GtkLabel("Every day at 12:30: choose 'Any year', 'Any month', 'Any day', '12', '30'");
	$label->set_halign(1);
	$label->set_name("comment");
	$date_box_vertical->add($label);
	$label = new GtkLabel("October, 31, 2030: choose '2030', '10', '31', '0', '0'");
	$label->set_halign(1);
	$label->set_name("comment");
	$date_box_vertical->add($label);
	$frame->add($date_box_vertical);
	$frame = new GtkFrame("How to process");
	$box->add($frame);
	$how_to_process_box = new GtkBox(GtkOrientation::VERTICAL);
	$repeately_button = GtkRadioButton::new_with_label("Repeately");
	$repeately_button->connect("clicked", function($widget) {
		global $how_to_process;
		$how_to_process = "rep";
	});
	$once_button = GtkRadioButton::new_with_label("One time then delete");
	$once_button->connect("clicked", function($widget) {
		global $how_to_process;
		$how_to_process = "once";
	});
	$once_button->join_group($repeately_button);
	$how_to_process_box->add($repeately_button);
	$how_to_process_box->add($once_button);
	$repeately_button->set_active(true);
	$label = new GtkLabel("\nRepeately means reminder will notify always at planned time, for example every day at 12:00\nOne time means reminder will display only at planned time, and after that will be removed from reminders");
	$label->set_name("comment");
	$how_to_process_box->add($label);
	
	$frame->add($how_to_process_box);
    
	$frame = new GtkFrame("How to notify");
	$box->add($frame);
	$how_to_notify_box = new GtkBox(GtkOrientation::VERTICAL);
	$simple_notify_button = GtkRadioButton::new_with_label("Via system notification");
	$simple_notify_button->connect("clicked", function($widget) {
		global $how_to_notify;
		$how_to_notify = "system";
	});
	$own_10_sec_button = GtkRadioButton::new_with_label("Using scheduler's alert for 10 sec");
	$own_10_sec_button->connect("clicked", function($widget) {
		global $how_to_notify;
		$how_to_notify = "10sec";
	});
	$own_uc_button = GtkRadioButton::new_with_label("Using scheduler's alert until close");
	$own_uc_button->connect("clicked", function($widget) {
		global $how_to_notify;
		$how_to_notify = "uc";
	});
	$simple_notify_button->set_active(true);
	$own_10_sec_button->join_group($simple_notify_button);
	$own_uc_button->join_group($simple_notify_button);
	$how_to_notify_box->add($simple_notify_button);
	$how_to_notify_box->add($own_10_sec_button);
	$how_to_notify_box->add($own_uc_button);
	$frame->add($how_to_notify_box);
    $box->add($frame);
    
    $task_name = new GtkEntry();
    $task_name->set_text("Event #".rand(1,10000000));
    $box->add($task_name);
    
    $ready_button = GtkButton::new_with_label("Schedule");
    $ready_button->connect("clicked", function($widget) {
		global $selected_year,$selected_month,$selected_day,$selected_hour,$selected_minute, $how_to_process, $how_to_notify, $task_name;
		$task["hour"] = $selected_hour;
		$task["minute"] = $selected_minute;
		$task["day"] = $selected_day;
		$task["month"] = $selected_month;
		$task["year"] = $selected_year;
		$task["how_to_process"] = $how_to_process;
		$task["how_to_notify"] = $how_to_notify;
		$task["name"] = $task_name->get_text();
		$json = json_encode($task, true);
		$tasks = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/scheduler.conf");
		for ($i = 1;$i <= 512;$i++) {
			if (isset($tasks["$i"."_task"])) {
				$j_task = $tasks["$i"."_task"];
				$a_task = json_decode($j_task,true);
				print_r($a_task);
				}
			if (!isset($tasks["$i"."_task"])) {$id = $i; break;}
		}
		write_parameter("/home/" . $_SERVER["USER"] . "/.config/scheduler.conf","$id"."_task",$json);
	});
    
    $box->add($ready_button);
    
	$box->show_all();	

}

function refresh_tasks() {
global $grid, $reminders_box;
if (is_object($grid)) {$grid->destroy();}
$grid = new GtkGrid();
$grid->set_column_spacing(10);
$grid->set_row_spacing(10);
$grid->attach(new GtkLabel("Identification\n"), 0, 0, 1, 1);
$grid->attach(new GtkLabel("Processing method\n"), 1, 0, 1, 1);
$grid->attach(new GtkLabel("Notify method\n"), 2, 0, 1, 1);
$grid->attach(new GtkLabel("Minute\n"), 3, 0, 1, 1);
$grid->attach(new GtkLabel("Hour\n"), 4, 0, 1, 1);
$grid->attach(new GtkLabel("Day\n"), 5, 0, 1, 1);
$grid->attach(new GtkLabel("Month\n"), 6, 0, 1, 1);
$grid->attach(new GtkLabel("Year\n"), 7, 0, 1, 1);
$reminders_box->add($grid);
$tasks = read_config_to_array("/home/" . $_SERVER["USER"] . "/.config/scheduler.conf");
for ($i = 1;$i <= 512;$i++) {
if (isset($tasks["$i"."_task"])) {
$j_task = $tasks["$i"."_task"];
$a_task = json_decode($j_task,true);
if (!isset($a_task["name"])) {$a_task["name"]="Empty name";}
$grid->attach(new GtkLabel($a_task["name"]), 0, $i, 1, 1);
if ($a_task["how_to_process"]=="rep") {$grid->attach(new GtkLabel("Repeately"), 1, $i, 1, 1);} else {$grid->attach(new GtkLabel("Exact time then delete"), 1, $i, 1, 1);}
if ($a_task["how_to_notify"]=="uc") {$grid->attach(new GtkLabel("Alert by scheduler\nand wait for close"), 2, $i, 1, 1);}
if ($a_task["how_to_notify"]=="10sec") {$grid->attach(new GtkLabel("Alert by scheduler\nfor 10 sec"), 2, $i, 1, 1);}
if ($a_task["how_to_notify"]=="system") {$grid->attach(new GtkLabel("Native notification"), 2, $i, 1, 1);}
$grid->attach(new GtkLabel($a_task["minute"]), 3, $i, 1, 1);
$grid->attach(new GtkLabel($a_task["hour"]), 4, $i, 1, 1);
$grid->attach(new GtkLabel($a_task["day"]), 5, $i, 1, 1);
$grid->attach(new GtkLabel($a_task["month"]), 6, $i, 1, 1);
$grid->attach(new GtkLabel($a_task["year"]), 7, $i, 1, 1);
$remove = GtkButton::new_from_icon_name("trash-symbolic",0);
$remove->set_data("id","$i");
$remove->connect("clicked", function ($widget) {
global $grid, $reminders_boxbox;
$id = $widget->get_data("id");
echo "Removing $id \n";
delete_parameter("/home/" . $_SERVER["USER"] . "/.config/scheduler.conf",$id."_task");
refresh_tasks();
	});
$grid->attach($remove, 8, $i, 1, 1);
print_r($a_task);
}
}
$reminders_box->show_all();
}



$win = new GtkWindow();
$css_provider = new GtkCssProvider();
$css_provider->load_from_data($css);
$style_context = new GtkStyleContext();
$style_context->add_provider_for_screen($css_provider, 600);
$win->set_default_size(640, 480);
$win->connect("destroy", "GtkWindowDestroy");
$box = new GtkBox(GtkOrientation::VERTICAL, 20);
$box->set_homogeneous(false);
$box->set_hexpand(false);
$box->set_vexpand(false);
$box->set_name("box");
$label = new GtkLabel("<b>Active reminders</b>");
$label->set_use_markup(true);
$box->add($label);

$reminders_box = new GtkBox(GtkOrientation::VERTICAL, 20);
refresh_tasks();

$box->add($reminders_box);
$button = GtkButton::new_with_label("Add new reminder");
$button->set_hexpand(false);
$button->connect("clicked", function($widget) { // connect menu to event activate
	add_new_schedule();
});	

$box->add($button);


$win->add($box);
$win->show_all();
Gtk::main();
