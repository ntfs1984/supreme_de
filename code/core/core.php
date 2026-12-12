<?php
/*
It's just core functions file - does nothing.
*/

// ====== Configuration functions entry ============================================
function read_config_to_array($path, $seek_for_first="") {
    $c = file_get_contents($path);
    $read_value=false;
    $read_tag=false;
    $arr = array();
    for ($i = 0; $i <= strlen($c)-1; $i++) {
	if (($c[$i]=="<") and ($c[$i+1]!="/")) {
	    $tagger = true;$valuer=false;$tag="";
	    }
	if (($c[$i]==">") and ($tagger==true)) {
	    $tagger=false;$valuer=true;$value="";
	    }
	if (($valuer==true) and ($c[$i]=="<") and ($c[$i+1]=="/")) {
	    $valuer=false;$arr[$tag]=$value;
	    if (($seek_for_first!="")and($tag==$seek_for_first)) {
		return $arr;
		}
	    }	
    if (($tagger==true)and($c[$i]!="<")) {
	$tag.=$c[$i];
	}
    if (($valuer==true)and($c[$i]!=">")) {
    $value.=$c[$i];
	}
    }
return $arr;	
}

function read_parameter($path, $parameter_name) {
    $arr = read_config_to_array($path, $parameter_name);
    if (isset($arr[$parameter_name])) {return $arr[$parameter_name];} else {return false;}
}

function write_parameter($path, $parameter_name, $parameter_value) {
	$i=0;
	while(is_file("/tmp/.writeconf")) {
		usleep(1000);
		$i++;
		if ($i==1000) {break;}
	}
	file_put_contents("/tmp/.writeconf", "");
    $arr = read_config_to_array($path);
    $arr[$parameter_name]=$parameter_value;
    $arr["last_updated"]=time();
    $out="";
    foreach ($arr as $key => $value) {
	$out.="<$key>$value</$key>\n";	
    }
    file_put_contents($path, $out);
    unlink("/tmp/.writeconf");
}

function delete_parameter($path, $parameter_name) {
    $arr = read_config_to_array($path);
    $arr["last_updated"]=time();
    $out="";
    foreach ($arr as $key => $value) {
		if ($parameter_name!=$key) {$out.="<$key>$value</$key>\n";}	
    }
    file_put_contents($path, $out);
}


function arr2ini(array $a, array $parent = [])
{
    // Converts array to ready ini text.
    $out = "";
    foreach ($a as $k => $v) {
        if (is_array($v)) {
            $sec = array_merge((array) $parent, (array) $k);
            $out .= "[" . join(".", $sec) . "]" . PHP_EOL;
            $out .= arr2ini($v, $sec);
        } else {
            $out .= "$k=$v" . PHP_EOL;
        }
    }
    return $out;
}

function read_g_conf($group, $key)
{
    // Reads gtk3 conf of current user (who executed this script)
    global $CURRENT_USER;
    global $themes_listbox;
    $c = parse_ini_file("/home/".$_SERVER["USER"]."/.config/gtk-3.0/settings.ini",true);
    return $c[$group][$key];
}

function write_g_conf($group, $key, $value)
{
    // Saves gtk3 conf of current user (who executed this script)
    global $CURRENT_USER;
    $z = parse_ini_file(
        "/home/".$_SERVER["USER"]."/.config/gtk-3.0/settings.ini",
        true
    );
    $z[$group][$key] = $value;
    $new = arr2ini($z);
    file_put_contents(
        "/home/".$_SERVER["USER"]."/.config/gtk-3.0/settings.ini",
        "$new"
    );
}

function write_lx_conf($group, $key, $value)
{
    // Reads lx conf of current user (who executed this script)
    global $CURRENT_USER;
    $z = parse_ini_file("/home/".$_SERVER["USER"]."/.config/lxsession/LXDE/desktop.conf",true);
    $z[$group][$key] = $value;
    $new = arr2ini($z);
    file_put_contents("/home/".$_SERVER["USER"]."/.config/lxsession/LXDE/desktop.conf","$new" );
}


function get_pid_by_name($name)
{
echo "Looking for $name \n";
$scan = scandir("/proc/");
foreach ($scan as $process) {
// echo "process = $process \n";
if (is_file("/proc/$process/comm")) {
	$x=file_get_contents("/proc/$process/comm");
	if (substr_count($x, $name)>0) {return $process;}
	
	}
}
return false;
}

function store_socket($name, $id)
{
if (! is_dir($_SERVER['XDG_RUNTIME_DIR']."/supreme")) {mkdir($_SERVER['XDG_RUNTIME_DIR']."/supreme");}
file_put_contents($_SERVER['XDG_RUNTIME_DIR']."/supreme/$name","$id");
}

function execute($exec) {
	//$exec = trim($exec);
	/*
	$dbus = new Dbus();
	$log = "Running 'execute' for $exec at ".date("H:m:s")."\n";
	$f = fopen("exec.log","a+");
	fwrite($f,$log);
	fclose($f);
	$dbus->Verbose(true);
	$dbus->Open('G_BUS_TYPE_SESSION');
	$result = $dbus->CallMethod("org.supreme.Session", "/org/supreme/Session", "org.supreme.Session", "Execute", "(s)","$exec");
	if ($result=="") {exec($exec . " > /tmp/output.log &");} // Пустой результат говорит о проблем с DB, поэтому запускаем классическим вызовом PHP
	*/

	//$s = new Supreme();
	//$s->execute("$exec > /tmp/output.log &");
	exec($exec . " > /tmp/output.log &");
	return true;
	unset($s);
}

function mb_basename($path) {
    if (preg_match('@^.*[\\\\/]([^\\\\/]+)$@s', $path, $matches)) {
        $m = $matches[1];
    } else if (preg_match('@^([^\\\\/]+)$@s', $path, $matches)) {
        $m = $matches[1];
    }
    return explode(" ",$m)[0];
}

function pif($file, $includes = null)	{
	if (!$file) {return false;}
	if (!is_file($file)) {return false;}
		$c = file($file);
		$min_section = 10;
		for ($i = 0; $i <= count($c)-1; $i++) {
			$str = $c[$i];	
			if (($str[0] == '[') && ($str[strlen($str) - 2] == ']')) {
				preg_match('/\[(.*?)\]/', $c[$i], $x);
				if (isset($includes)) {
					if (in_array($x[1], $includes)) {
						$section = trim($x[1]);
					} else {$section = "EMPTY";}
				}
				if (!isset($includes)) {$section = trim($x[1]);}
			} else	{
			if (substr_count($c[$i],'=')>0) {$x=explode("=",$c[$i]);if ($x[0]!="") {
				$ARR[$section][trim($x[0])] = trim($x[1]);}}
			}
		}
		return $ARR;
}



/*
Translation core. It's easy
We are including associative array, where first key is ENGLISH text, second and value is translation
$_translation["Some text on english"]["ru_RU.UTF-8"] = "Какой-то текст на русском";
*/
function load_translation($file) {
global $_translation;
include_once("$file");			
return $_translation;
}

/*
Then calling function TRANSLATE() with english text as parameter
If function able to found proper array with translation (first key - english text, second key - current language) - returns value, else returns original text
TRANSLATE("Some text on english");
*/ 
function TRANSLATE($phrase) {
global $_translation;
$lang = $_SERVER['LANG'];
if ((!isset($_translation["$phrase"][$lang])) and ($lang!="en_US.UTF-8")) {
//	echo "No translation found, please add:\n";
	echo '$_translation["'.$phrase.'"]["'.$lang.'"] = "TRANSLATION";'."\n";
}

if (isset($_translation["$phrase"][$lang])) {return $_translation["$phrase"][$lang];} else {return $phrase;}
}
