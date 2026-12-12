<?php
ini_set('register_globals','on');
global $overallbox, $SORT_BY_DATE, $SHOW_ALL, $SHOW_COMMENTS, $pwd;
$APP_NAME = array();
$pwd = $_SERVER['PWD'];


function trunc_str($string, $max_chars)
{
  $string = trim($string);
  if (strlen($string) > $max_chars) {
    $string = substr($string, 0, $max_chars);
    $pos = strrpos($string, " ");
    if ($pos === false) {
      return $string;
    }
    return substr($string, 0, $pos);
  } else {
    return $string;
  }
}
function scandir_chrono(string $path, bool $reverse = false, ?array $exts = []): array {

    /* Fail if the directory can't be opened */
    if (!(is_dir($path) && $dir = opendir($path))) {
        return [];
    }

    /* An array to hold the results */
    $files = [];

    while (($file = readdir($dir)) !== false) {
        /* Skip anything that's not a regular file */
        if (filetype($path . '/' . $file) !== 'file') {
            continue;
        }
        /* If extensions were provided and this file doesn't match, skip it */
        if (!empty($exts) && !in_array(pathinfo($path . '/' . $file,
                                PATHINFO_EXTENSION), $exts)) {
            continue;
        }
        /* Add this file to the array with its modification time as the key */
        $files[filemtime($path . '/' . $file)] = $file;
    }
    closedir($dir);
    /* Sort and return the array */
    $fn = $reverse ? 'krsort' : 'ksort';
    $fn($files);
    return $files;
}


function draw_apps($text = null) {
global $box, $APP_NAME, $APP_ICON, $APP_CATEGORY, $APP_COMMENT, $APP_INDEX, $RAW_APP_NAME, $APP_EXEC, $SORT_BY_DATE, $SHOW_ALL, $SHOW_COMMENTS, $scroll_window;
if (($SORT_BY_DATE==false)and(is_array($APP_NAME))) {asort($APP_NAME);} else {$APP_NAME=$RAW_APP_NAME;}
$index=0;
echo "Starting foreach \n";
foreach ($APP_NAME as $key => $val) {
$icon_vbox = new GtkBox(GtkOrientation::VERTICAL, 0);
$image = GtkImage::new_from_icon_name($APP_ICON[$key], 5);
$image->set_pixel_size(48);
$icon_vbox->add($image);
$name_label = new GtkLabel(trunc_str($val,20));
$name_label->set_name("name");
$icon_vbox->add($name_label);
$comment_label = new GtkLabel(trunc_str($APP_COMMENT[$key],24));
$comment_label->set_name("comment");
$comment_label->set_width_chars(6);
if ($SHOW_COMMENTS == true) {$icon_vbox->add($comment_label);}
$button = new GtkButton();
$button->add($icon_vbox);
$button->set_has_tooltip(true);
$button->set_tooltip_text($APP_COMMENT[$key]);
$button->set_relief(GtkReliefStyle::NONE);
$button->set_name("$key"); // Potential bug - if someone will name app by some of css style - will broke appearance
$exec[$index] = $APP_EXEC[$key];
$button->connect("clicked", function ($button) {
global $APP_EXEC, $win;
$x=$button->get_name();
exec("$APP_EXEC[$x] > /dev/null &");
$win->destroy();
return false;
});
$display_element = true;
if (($SHOW_ALL==false) and (($APP_CATEGORY[$key]=="Settings") or ($APP_CATEGORY[$key]=="System"))) {$display_element = false;}
if ($text)
{
if ((substr_count($APP_NAME[$key], $text)>0)or(substr_count($APP_COMMENT[$key], $text)>0)) {echo "MATCH: $text / $APP_NAME[$key] \n"; $display_element = true;} else {echo "NOT_MATCH: $text / $APP_NAME[$key] \n"; $display_element = false;}
}

if ($display_element == true)
{
$APP_INDEX[$index] = $key;
$index++;
$box->add($button);
$name_label->show();
$comment_label->show();
$image->show();
$icon_vbox->show();
$button->show();
}
}
echo "Ending foreach \n";
								}


function toggle_sort_by($widget)
{
global $SORT_BY_DATE, $box, $pwd;
if ($widget->get_active()) {$SORT_BY_DATE = true;file_put_contents("$pwd/.sortbydate","");} else {$SORT_BY_DATE = false;unlink("$pwd/.sortbydate");}
$x = $box->get_children();
foreach ($x as &$value) {
$value->destroy();
}
draw_apps();
}

function toggle_show_comments($widget)
{
global $SHOW_COMMENTS, $box, $pwd;
if ($widget->get_active()) {$SHOW_COMMENTS = true;file_put_contents("$pwd/.showcomments","");} else {$SHOW_COMMENTS = false;unlink("$pwd/.showcomments");}
$x = $box->get_children();
foreach ($x as &$value) {
$value->destroy();
}
draw_apps();
}

function toggle_show_all($widget)
{
global $SHOW_ALL, $box, $pwd;
if ($widget->get_active()) {$SHOW_ALL = true;file_put_contents("$pwd/.showall","");} else {$SHOW_ALL = false;unlink("$pwd/.showall");}
$x = $box->get_children();
foreach ($x as &$value) {
$value->destroy();
}
draw_apps();
}

$css = "
#name {font-size: 1em;}
#bold {font-weight: bold; text-decoration: underline;}
#comment {font-size: 0.8em;opacity: 0.2;}
#box {padding: 30px;}
#menubox {padding: 10px; border-bottom: 1px solid rgba(100,100,100,0.1); opacity: 0.5;}
#menubox:hover {background-color: red;}
#excl_box {opacity: 0.2;}
#panel {background: linear-gradient(347deg, rgba(2,0,36,1) 0%, rgba(9,9,121,1) 22%, rgba(0,212,255,1) 100%); opacity: 0.2; margin: 0;padding: 0; }
#time {margin:0;padding:0;color: white; font-weight: bold;}
#test {}
#test:hover {font-weight: bold;}
";
$hide=true;
Gtk::init();
$win = new GtkWindow();
$win->set_default_size(700, 600);
$win->move(5, 30);
$win->set_decorated(false);
// $win->set_modal(true);
$win->set_title("123");
$css_provider = new GtkCssProvider();
$css_provider->load_from_data($css);
$style_context = new GtkStyleContext();
$style_context->add_provider_for_screen($css_provider, 600);
$start = microtime();
// $scan = scandir("/usr/share/applications");
$scan = array();
$scan = glob("/usr/share/applications/*.desktop");
usort($scan, function($x, $y) {
    return filemtime($x) < filemtime($y);
});
$a = 0;
foreach ($scan as $file) {
$a++;
if ($a==1024) {break;}
$c=file("$file");
$parse=false;$nodisplay=false;unset($name);
for ($i = 0; $i <= count($c)-1; $i++) {
if (substr_count($c[$i],"[Desktop")>0){
$parse = false;
if (substr_count($c[$i],"[Desktop Entry]")>0){$parse = true;}	
}
if ($parse)
{
if ((substr_count($c[$i],"Name=")>0)and(substr_count($c[$i],"Generic")==0)) {$name = trim(explode("=",$c[$i])[1]);}
if (substr_count($c[$i],"Icon=")>0) {$icon = trim(explode("=",$c[$i])[1]);}
if (substr_count($c[$i],"Exec=")>0) {$exec = trim(explode("=",$c[$i])[1]);}
if (substr_count($c[$i],"Comment=")>0) {$comment = trim(explode("=",$c[$i])[1]);}
if (substr_count($c[$i],"Categories=")>0) {$category = trim(explode("=",$c[$i])[1]);}
if (substr_count($c[$i],"NoDisplay=")>0) {$nodisplay = trim(explode("=",$c[$i])[1]);}
if (isset($category)) {
if (substr_count($category,';')>0) {
$c_tmp=explode(';', $category);
$cat = $category;
if (substr_count("$category", "WebBrowser")>0) {$category="Internet";}
if (substr_count("$category", "Security")>0) {$category="System";}
if (substr_count("$category", "Building")>0) {$category="System";}
if (substr_count("$category", "AudioVideo")>0) {$category="Multimedia";}
if (substr_count("$category", "FileTransfer")>0) {$category="Internet";}
if (substr_count("$category", "InstantMessaging")>0) {$category="Internet";}
if (substr_count("$category", "Settings")>0) {$category="Settings";}
if (substr_count("$category", "Utility")>0) {$category="Utility";}
if (substr_count("$category", "TerminalEmulator")>0) {$category="Utility";}
if (substr_count("$category", "Qt")>0) {$category="System";}
if (substr_count("$category", "GNOME")>0) {$category="System";}
if (substr_count("$category", "Development")>0) {$category="Development";}
if (substr_count("$category", "Network")>0) {$category="System";}
if (substr_count("$category", "System")>0) {$category="System";}
								   }
						} else {$category="System";$cat="System";}
}

}
if ((isset($name))and($nodisplay!="true")) {
// Tricks to replaceicons with correct
if ($icon=="viber.png") {$icon="viber";}


echo "Settings variables for $name \n";
$APP_NAME[$file] = $name;
$APP_EXEC[$file] = $exec;
$APP_ICON[$file] = $icon;
$APP_CATEGORY[$file] = $category;
$APP_COMMENT[$file] = $comment;
}
  
			  }

$RAW_APP_NAME = $APP_NAME; 


$menubox = new GtkBox(GtkOrientation::HORIZONTAL);
$menubox->set_name("menubox");
$search = new GtkEntry();
$search->set_placeholder_text("🔍 Поиск");

$showall = GtkCheckButton::new_with_label("Показывать системные приложения");
if (is_file("$pwd/.showall")) {$showall->set_active(true);$SHOW_ALL = true;}
$showall->connect("toggled", function ($showall) {
toggle_show_all($showall);
});

$showcomments = GtkCheckButton::new_with_label("Показывать подписи");
if (is_file("$pwd/.showcomments")) {$showcomments->set_active(true);$SHOW_COMMENTS = true;}
$showcomments->connect("toggled", function ($showcomments) {
toggle_show_comments($showcomments);
});

$sortby = GtkCheckButton::new_with_label("Сортировать по дате установки");
$sortby->set_has_tooltip(true);
$sortby->set_tooltip_text("Если отключить эту опцию - приложения будут отсортированы в алфавитном порядке");
if (is_file("$pwd/.sortbydate")) {$sortby->set_active(true);$SORT_BY_DATE = true;}
$sortby->connect("toggled", function ($sortby) {
toggle_sort_by($sortby);
});

$search->connect("changed", function ($search) {
global $box, $overallbox, $win, $APP_NAME, $APP_INDEX, $APP_COMMENT, $showall, $showcomments, $sortby;
$text = $search->get_text();
$x = $box->get_children();
// $box->set_size_request(700, 80);
foreach ($x as &$value) {
$value->destroy();
}
if ($text!="") {$showall->set_sensitive(false);$showcomments->set_sensitive(false);$sortby->set_sensitive(false);}
else
{$showall->set_sensitive(true);$showcomments->set_sensitive(true);$sortby->set_sensitive(true);} 





draw_apps($text);
});



$menubox->add($search);
$menubox->add($showall);
$menubox->add($showcomments);
$menubox->add($sortby);




$scroll_window = new GtkScrolledWindow();
$scroll_window->set_policy(GtkPolicyType::AUTOMATIC,GtkPolicyType::AUTOMATIC);
$scroll_window->set_max_content_height(500);
$scroll_window->set_size_request(700, 500);
$box = new GtkFlowBox();
$box->set_name("box");
$box->set_max_children_per_line(4);
$box->set_min_children_per_line(4);
$box->set_row_spacing(10);
$box->set_column_spacing(10);
$box->set_selection_mode(GtkSelectionMode::NONE);
$box->set_homogeneous(false);
$scroll_window->set_valign(GtkAlign::START);
$box->set_valign(GtkAlign::START);
echo "Drawing menu ... \n";
draw_apps();
$scroll_window->add($box);
$overallbox = new GtkBox(GtkOrientation::VERTICAL);
$overallbox->add($menubox);
$overallbox->add($scroll_window);
$win->add($overallbox);
// $win->connect("destroy", "GtkWindowDestroy");


$win->connect("focus-out-event", function ($win) {
$win->destroy();
});

$win->show_all();
$end = microtime();
$done = $end-$start;
echo "File scanning done in $done ms \n";
Gtk::main();

