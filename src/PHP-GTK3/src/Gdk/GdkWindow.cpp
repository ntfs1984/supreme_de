
#include "GdkWindow.h"
#include <gdk/gdkx.h> // Потрібно для GDK_WINDOW_XID або gdk_x11_window_get_xid

/**
 * Constructor
 */
GdkWindow_::GdkWindow_() = default;

/**
 * Destructor
 */
GdkWindow_::~GdkWindow_() = default;

void GdkWindow_::beep()
{
	gdk_window_beep (GDK_WINDOW(instance));

}

void GdkWindow_::maximize()
{
	gdk_window_maximize (GDK_WINDOW(instance));

}

Php::Value GdkWindow_::get_default_root_window()
{
	GdkWindow *ret = gdk_get_default_root_window();

	// Create the PHP-GTK object and set GTK object
	GdkWindow_ *widget_ = new GdkWindow_();
	widget_->set_instance((gpointer *)ret);
	return Php::Object("GdkWindow", widget_);
}

Php::Value GdkWindow_::get_window_type()
{
	return gdk_window_get_window_type(GDK_WINDOW(instance));
}

/**
 * https://developer.gnome.org/gdk3/stable/gdk3-Windows.html#gdk-window-get-children
 */
Php::Value GdkWindow_::get_children()
{
    GList *ret = gdk_window_get_children(GDK_WINDOW(instance));

	Php::Value ret_arr;

	for(int index=0; GList *item=g_list_nth(ret, index); index++) {
		
		GdkWindow_ *widget_ = new GdkWindow_();
		widget_->set_instance((gpointer *)item->data);
		ret_arr[index] = Php::Object("GdkWindow", widget_);
	}

	return ret_arr;
}

Php::Value GdkWindow_::get_xid()
{
	return (int)gdk_x11_window_get_xid(GDK_WINDOW(instance));
}

Php::Value GdkWindow_::get_width()
{
	return gdk_window_get_width(GDK_WINDOW(instance));
}

Php::Value GdkWindow_::get_height()
{
	return gdk_window_get_height(GDK_WINDOW(instance));
}

void GdkWindow_::set_cursor(Php::Parameters &parameters)
{
	Php::Value object_cursor = parameters[0];
    GdkCursor_ *phpgtk_cursor = (GdkCursor_ *)object_cursor.implementation();
    GdkCursor *cursor = (GdkCursor *)phpgtk_cursor->get_instance();

	gdk_window_set_cursor(GDK_WINDOW(instance), cursor);
}

void GdkWindow_::set_type_hint(Php::Parameters &parameters)
{
	int int_child = (int)parameters[0];
    GdkWindowTypeHint window_type = (GdkWindowTypeHint)int_child;
	gdk_window_set_type_hint(GDK_WINDOW(instance), window_type);
}

void GdkWindow_::set_docked(Php::Parameters &parameters)
{
gdk_property_change (GDK_WINDOW(instance), gdk_atom_intern ("_NET_WM_STRUT", FALSE), gdk_atom_intern ("ATOM", FALSE), 32, GDK_PROP_MODE_REPLACE, (guchar *)"0,0,35,0", 4);
}

void GdkWindow_::set_events(Php::Parameters &parameters)
{
guint events = (int)parameters[0];
gdk_window_set_events (GDK_WINDOW(instance),(GdkEventMask)events);
}
