
#include "GtkSocket.h"

/**
 * Constructor
 */
GtkSocket_::GtkSocket_() = default;

/**
 * Destructor
 */
GtkSocket_::~GtkSocket_() = default;

/**
 *  PHP Constructor
 */

void GtkSocket_::__construct(Php::Parameters &parameters)
{
instance = (gpointer *)gtk_socket_new ();
// GtkWidget *instance = gtk_socket_new ();
}

void GtkSocket_::add_id(Php::Parameters &parameters)
{
gint id = (gint)parameters[0];
gtk_socket_add_id (GTK_SOCKET(instance), id);
}

Php::Value GtkSocket_::get_id(Php::Parameters &parameters)
{
// return GTK_WIDGET(instance);
// GtkWidget *child;
// Php::Value object_child = instance;
// GtkWidget_ *phpgtk_child = (GtkWidget_ *)object_child.implementation();
// child = GTK_WIDGET(phpgtk_child->get_instance());
long window = (unsigned long)gtk_socket_get_id(GTK_SOCKET(instance));
// g_print("The ID of the sockets window is %#x\n",gtk_socket_get_id (GTK_SOCKET(instance)));
return window;
}

Php::Value GtkSocket_::get_plug_window(Php::Parameters &parameters)
{
GdkWindow *window = gtk_socket_get_plug_window(GTK_SOCKET(instance));
return window;
}



