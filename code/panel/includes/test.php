<?php

// Initialize
// Callback for when window is closed

function GtkWindowDestroyM($widget=NULL, $event=NULL)
{
	Gtk::main_quit();
}

// Create a window
$winM = new GtkWindow();
$winM->set_default_size(300, 200);

// Connect "close" event with callback
$winM->connect("destroy", "GtkWindowDestroyM");

// Show window
$winM->show_all();
