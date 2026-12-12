<?php
Gtk::init();
function GtkWindowDestroy($widget=NULL, $event=NULL)
 {
 Gtk::main_quit();
 }

function refresh() 
 {
 global $win, $box, $button;
 $box->destroy();
 $button->destroy();	
 $box = new GtkBox(GtkOrientation::HORIZONTAL);
 $button = GtkButton::new_with_label(rand(1,100));
 $button->connect("clicked",function($button) {}); // Comment this to stop memory leak
 $box->add($button);
 $win->add($box);	
 $button->show();
 $box->show();
 echo "\n".round(memory_get_usage()/1024,2) . " Kb\n";
 } 

$win = new GtkWindow();
$win->set_default_size(300, 200);
$win->set_title("Потреблятор");
$win->connect("destroy", "GtkWindowDestroy");
$box = new GtkBox(GtkOrientation::HORIZONTAL);
$label = new GtkLabel("    1125.74 Kb RAM used");
$box->add($label);
$win->add($box);
$win->show_all();
Gtk::main();
