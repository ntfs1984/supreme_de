<?php
ini_set('display_errors',1);
// Initialize
echo "Starting\n";
Gtk::init();

// Callback for when window is closed
function GtkWindowDestroy($widget=NULL, $event=NULL)
{
    Gtk::main_quit();
}

// Create a window
echo "Creating new window \n";
$win = new GtkWindow();
$win->set_default_size(300, 200);

// Connect "close" event with callback
$win->connect("destroy", "GtkWindowDestroy");

// Show window
$win->show_all();
echo "Done \n";