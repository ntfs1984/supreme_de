
#include "GdkDisplay.h"

/**
 * Constructor
 */
GdkDisplay_::GdkDisplay_() = default;

/**
 * Destructor
 */
GdkDisplay_::~GdkDisplay_() = default;

/**
 * Return original GtkWidget
 */
GdkDisplay *GdkDisplay_::get_instance()
{
    return instance;
}

/**
 * Set the original GdkDisplay
 */
void GdkDisplay_::set_instance(GdkDisplay *screen)
{
    instance = screen;
}

/**
 * https://developer.gnome.org/gdk3/stable/GdkDisplay.html#gdk-display-get-default
 */
Php::Value GdkDisplay_::get_default()
{
    GdkDisplay *returndedValue = gdk_display_get_default();

    GdkDisplay_ *returnValue = new GdkDisplay_();
    returnValue->set_instance(returndedValue);

    return Php::Object("GdkDisplay", returnValue);
}

/**
 * https://developer.gnome.org/gdk3/stable/GdkDisplay.html#gdk-display-get-primary-monitor
 */
Php::Value GdkDisplay_::get_primary_monitor()
{
    GdkMonitor *returndedValue = gdk_display_get_primary_monitor(GDK_DISPLAY(instance));

    GdkMonitor_ *returnValue = new GdkMonitor_();
    returnValue->set_instance(returndedValue);

    return Php::Object("GdkMonitor", returnValue);
}

Php::Value GdkDisplay_::get_default_screen()
{
   GdkScreen* ret = gdk_display_get_default_screen(GDK_DISPLAY(instance));

    GdkScreen_ *returnValue = new GdkScreen_();
    returnValue->set_instance(ret);

    return Php::Object("GdkScreen", returnValue);
}

Php::Value GdkDisplay_::get_mouse_positionX()
{
  gint x, y;
  GdkWindow *window;
  GdkDevice *mouse_device;
#if GTK_CHECK_VERSION (3,20,0)
  GdkSeat *seat = gdk_display_get_default_seat (gdk_display_get_default ());
  mouse_device = gdk_seat_get_pointer (seat);
#else
  GdkDeviceManager *devman = gdk_display_get_device_manager (gdk_display_get_default ());
  mouse_device = gdk_device_manager_get_client_pointer (devman);
#endif	
window = gdk_display_get_default_group (gdk_display_get_default ());
gdk_window_get_device_position (window, mouse_device, &x, &y, NULL);
return x;
}


Php::Value GdkDisplay_::get_mouse_positionY()
{
  gint x, y;
  GdkWindow *window;
  GdkDevice *mouse_device;
#if GTK_CHECK_VERSION (3,20,0)
  GdkSeat *seat = gdk_display_get_default_seat (gdk_display_get_default ());
  mouse_device = gdk_seat_get_pointer (seat);
#else
  GdkDeviceManager *devman = gdk_display_get_device_manager (gdk_display_get_default ());
  mouse_device = gdk_device_manager_get_client_pointer (devman);
#endif	
window = gdk_display_get_default_group (gdk_display_get_default ());
gdk_window_get_device_position (window, mouse_device, &x, &y, NULL);
return y;
}
