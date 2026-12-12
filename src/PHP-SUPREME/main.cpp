/*
This is special Supreme library, which translate low level C to PHP functions,
which can't be implemented directly to PHP
*/
#include <phpcpp.h>
#include <stdlib.h>
#include <stdbool.h>
#include <stdio.h>
#include <glib/gprintf.h>
#include <map>
#include <string>
#include <bits/stdc++.h>
#include <gtk/gtk.h>
#include <gtk/gtkx.h>
#define WNCK_I_KNOW_THIS_IS_UNSTABLE 1
#include <libwnck/libwnck.h>
#include <gdk/gdkx.h>
#include <err.h>
#include <X11/XKBlib.h>
#include <X11/Xlib.h>
// #include <chrono>
using namespace std;

class Supreme : public Php::Base {
 private:
 Display *display;
 public:
  void __construct();
  Php::Value GetPidIcon(Php::Parameters &params);
  Php::Value ListActiveWindows(Php::Parameters &params);
  Php::Value GetActiveWindow(Php::Parameters &params);
  Php::Value toggleWindowFromDock(Php::Parameters &params);
  Php::Value closeWindow(Php::Parameters &params);
  Php::Value setWindowType(Php::Parameters &params);
  Php::Value activateWindow(Php::Parameters &params);
  Php::Value has_icon(Php::Parameters &params);
  Php::Value get_current_layout(Php::Parameters &params);
  Php::Value get_conf(Php::Parameters &params);
  Php::Value set_current_layout(Php::Parameters &params);
  Php::Value print_layouts(Php::Parameters &params);
  Php::Value execute(Php::Parameters &params);
};

void Supreme::__construct() {}

// -------------------------------------------------------------------------------------------------

Php::Value Supreme::ListActiveWindows(Php::Parameters &params) {
  Php::Value assoc2;
  WnckScreen *screen;
  WnckWindow *active_window;
  GList *window_l;
  gboolean act;
  gchar *buf = NULL;
  gsize size = 0;
  GError *error = NULL;
  GdkPixbuf *data = NULL;
  screen = wnck_screen_get_default();
  wnck_screen_force_update(screen);
  active_window = wnck_screen_get_active_window(screen);
  int n = 0;
  for (window_l = wnck_screen_get_windows(screen); window_l != NULL;
       window_l = window_l->next) {
    WnckWindow *window = WNCK_WINDOW(window_l->data);
    // Только если окно - настоящее, а не панель\меню\рабочий стол
    if (wnck_window_get_window_type(window) == 0) {
      //	if (true) {
      n++;
      WnckApplication *app = wnck_window_get_application(window);
      unsigned long pid = wnck_window_get_pid(window);
      unsigned long xid = wnck_window_get_xid(window);
      assoc2["icon_name"][n] = wnck_window_get_icon_name(window);
      assoc2["application_name"][n] = wnck_application_get_name(app);
      assoc2["window_type"][n] = wnck_window_get_window_type(window);
      assoc2["icon_fallback"][n] = wnck_window_get_icon_is_fallback(window);
      assoc2["class_name"][n] = wnck_window_get_class_instance_name(window);
      assoc2["class_group_name"][n] = wnck_window_get_class_group_name(window);
      act = wnck_window_is_active(window);
      assoc2["window_name"][n] = (char *)wnck_window_get_name(window);
      assoc2["pid"][n] = std::to_string(pid);
      assoc2["xid"][n] = std::to_string(xid);
      if (wnck_window_is_minimized(window)) {
        assoc2["state"][n] = "minimized";
      } else {
        assoc2["state"][n] = "maximized";
      }
      if (wnck_window_needs_attention(window)) {
        assoc2["urgent"][n] = "1";
      } else {
        assoc2["urgent"][n] = "0";
      }
      if (window == active_window) {
        assoc2["active"][n] = "1";
      } else {
        assoc2["active"][n] = "0";
      }
      data = NULL;
      data = wnck_window_get_icon(window);
      gdk_pixbuf_save_to_buffer(data, &buf, &size, "png", &error, NULL);
      char *base64 = g_base64_encode((const guchar *)buf, size);
      char *ddata = g_strconcat("", base64, NULL);
      assoc2["pixbuf"][n] = ddata;
      // g_free(data); Выбрасывает
      g_free(base64);
      g_free(buf);
      g_free(ddata);
     // g_free(app);
    }
  }
  //	g_free(window_l);
  //	g_free(screen);
  g_free(window_l);

  return assoc2;
}

Php::Value Supreme::GetPidIcon(Php::Parameters &params) {
  string looking = params[0];
  Php::Value array;
  const char *png = params[1];
  WnckScreen *screen;
  WnckWindow *active_window;
  GList *window_l;
  screen = wnck_screen_get_default();
  wnck_screen_force_update(screen);
  active_window = wnck_screen_get_active_window(screen);
  for (window_l = wnck_screen_get_windows(screen); window_l != NULL;
       window_l = window_l->next) {
    WnckWindow *window = WNCK_WINDOW(window_l->data);
    unsigned long pid = wnck_window_get_pid(window);
    string z = std::to_string(pid);
    GtkIconTheme *theme = gtk_icon_theme_get_default();
    // Если искомое окно найдено среди списка
    if (z == looking) {
      WnckApplication *app = wnck_window_get_application(window);
      char *appname = (char *)wnck_application_get_name(app);
      char *icon = (char *)wnck_window_get_icon_name(window);
      array["has_icon_theme"] = false;
      if ((gtk_icon_theme_has_icon(theme, icon)) and
          (gtk_icon_theme_has_icon(theme, appname))) {
        array["icon_theme"] = icon;
        array["has_icon_theme"] = true;
      }

      if ((!gtk_icon_theme_has_icon(theme, icon)) and
          (gtk_icon_theme_has_icon(theme, appname))) {
        array["icon_theme"] = appname;
        array["has_icon_theme"] = true;
      }
      GdkPixbuf *pix = wnck_window_get_icon(window);
      gdk_pixbuf_savev(pix, png, "png", NULL, NULL, NULL);
      array["icon_path"] = png;
      return array;
    }
  }
  return 0;
}

Php::Value Supreme::GetActiveWindow(Php::Parameters &params) {
  WnckScreen *screen = wnck_screen_get_default();
  wnck_screen_force_update(screen);
  // WnckWindow *active_window = wnck_screen_get_active_window(screen);
  long xid = wnck_window_get_xid(wnck_screen_get_active_window(screen));
  char *name =
      (char *)wnck_window_get_name(wnck_screen_get_active_window(screen));
  if (params[0] == "xid") {
    return xid;
  }
  if (params[0] == "name") {
    return name;
  }
}

Php::Value Supreme::toggleWindowFromDock(Php::Parameters &params) {
  long xid = params[0];
  WnckWindow *window = wnck_window_get(xid);
  bool is_minimized = wnck_window_is_minimized(window);
  bool is_active = wnck_window_is_active(window);
  /*
  auto current_time = std::chrono::system_clock::now();
  auto duration = current_time.time_since_epoch();
  auto epoch_time =
  std::chrono::duration_cast<std::chrono::seconds>(duration).count();
  */
  if (is_minimized) {
    wnck_window_unminimize(window, 0);
    wnck_window_activate(window, 0);
  }
  if ((is_active) and (!is_minimized)) {
    wnck_window_minimize(window);
  }
  if ((!is_active) and (!is_minimized)) {
    wnck_window_activate(window, 0);
  }

  return true;
}

Php::Value Supreme::closeWindow(Php::Parameters &params) {
  long xid = params[0];
  WnckWindow *window = wnck_window_get(xid);
  wnck_window_close(window, 0);
  return true;
}

Php::Value Supreme::activateWindow(Php::Parameters &params) {
  long xid = params[0];
  WnckWindow *window = wnck_window_get(xid);
  wnck_window_activate(window, -1);

  // wnck_window_close(window,0);
  return true;
}

Php::Value Supreme::setWindowType(Php::Parameters &params) {
  long xid = params[0];
  const char *type = params[0];
  WnckWindow *window = wnck_window_get(xid);
  if (strcmp(type,"NORMAL")) {
    wnck_window_set_window_type(window, WNCK_WINDOW_NORMAL);
  }
  if (strcmp(type,"DESKTOP")) {
    wnck_window_set_window_type(window, WNCK_WINDOW_DESKTOP);
  }
  if (strcmp(type,"DOCK")) {
    wnck_window_set_window_type(window, WNCK_WINDOW_DOCK);
  }
  return true;
}

Php::Value Supreme::has_icon(Php::Parameters &params) {
  const char *icon = params[0];
  GtkIconTheme *icon_theme;
  icon_theme = gtk_icon_theme_get_default();
  if (gtk_icon_theme_has_icon(icon_theme, icon)) {
    return true;
  } else {
    return false;
  }
}

Php::Value Supreme::get_current_layout(Php::Parameters &params) {
  char *lang;
  Display *display;
  XkbDescPtr keyboard;
  XkbStateRec state;
  int result;
  bool symb = params[0];
  // connection to the X server
  display = XkbOpenDisplay(getenv("DISPLAY"), NULL, NULL, NULL, NULL, &result);
  if (!display) {
    errx(1, "X server unreachable");
  }
  keyboard = XkbAllocKeyboard();
  if (!keyboard) {
    errx(1, "Error creating keyboard description");
  }
  // Obtain symbolic names from the server
  if (XkbGetNames(display, XkbGroupNamesMask, keyboard) != Success) {
    errx(1, "Error obtaining symbolic names");
  }
  if (XkbGetState(display, XkbUseCoreKbd, &state) != Success) {
    errx(1, "Error getting keyboard state");
  }
  if (symb) {
    asprintf(&lang, "%.2s",
             XGetAtomName(display, keyboard->names->groups[state.group]));
  } else {
    asprintf(&lang, "%s",
             XGetAtomName(display, keyboard->names->groups[state.group]));
  }
  XkbFreeNames(keyboard, XkbGroupNamesMask, True);
  XCloseDisplay(display);
  return lang;
}

Php::Value Supreme::set_current_layout(Php::Parameters &params) {
  Display *display;
  XkbDescPtr keyboard;
  XkbStateRec state;
  int result;
  int group_num = (int)params[0];

  // connection to the X server
  display = XkbOpenDisplay(getenv("DISPLAY"), NULL, NULL, NULL, NULL, &result);
  if (!display) {
    errx(1, "X server unreachable");
  }

  keyboard = XkbAllocKeyboard();
  if (!keyboard) {
    errx(1, "Error creating keyboard description");
  }

  // Obtain symbolic names from the server
  if (XkbGetNames(display, XkbGroupNamesMask, keyboard) != Success) {
    errx(1, "Error obtaining symbolic names");
  }
  if (group_num < 0 || group_num > XkbNumKbdGroups) {
    errx(1, "Error setting keyboard layout. Group number is not correct.");
  }
  if (XkbNumKbdGroups >= 0) {
    //			printf("%d \n", group_num );
    XkbLockGroup(display, XkbUseCoreKbd, group_num);
    XkbStateRec state;
    if (XkbGetState(display, XkbUseCoreKbd, &state) != Success) {
      errx(1, "Error getting keyboard state");
    }
  }
  XkbFreeNames(keyboard, XkbGroupNamesMask, True);
  XCloseDisplay(display);
  return 0;
}

Php::Value Supreme::get_conf(Php::Parameters &params) {
  const char *param = params[0];
  if (strcmp(param,"CLOCKS_PER_SEC")) {
    return CLOCKS_PER_SEC;
  }
}

Php::Value Supreme::execute(Php::Parameters &params) {
  std::string title = params[0];
  char *ex = (char*)title.c_str();
	GError *error = NULL;
    if (!g_spawn_command_line_async(ex, &error)) {
        g_printerr("Error running: %s\n", error->message);
        g_error_free(error);
    return 0;
	}
	
}

Php::Value Supreme::print_layouts(Php::Parameters &params) {
  Php::Value array;
  Display *display;
  XkbDescPtr keyboard;
  XkbStateRec state;
  int result;
  bool byindex = params[0];
  // connection to the X server
  display = XkbOpenDisplay(getenv("DISPLAY"), NULL, NULL, NULL, NULL, &result);
  if (!display) {
    errx(1, "X server unreachable");
  }
  keyboard = XkbAllocKeyboard();
  if (!keyboard) {
    errx(1, "Error creating keyboard description");
  }
  // Obtain symbolic names from the server
  if (XkbGetNames(display, XkbGroupNamesMask, keyboard) != Success) {
    errx(1, "Error obtaining symbolic names");
  }
  if (XkbGetState(display, XkbUseCoreKbd, &state) != Success) {
    errx(1, "Error getting keyboard state");
  }
  Atom current_group;
  int i = 0;
  for (; i < XkbNumKbdGroups; i++) {
    if ((current_group = keyboard->names->groups[i]) != 0) {
      char *group_name = XGetAtomName(display, current_group);
      if (group_name != NULL) {
        if (byindex) {
          array[i] = group_name;
        } else {
          array[group_name] = i;
        }
        //  	printf( "%d. %s\n", i, group_name );
      }
      XFree(group_name);
    }
  }
  XkbFreeNames(keyboard, XkbGroupNamesMask, True);
  XCloseDisplay(display);
  return array;
}

// ================================================================================================
extern "C" {
PHPCPP_EXPORT void *get_module() {
  static Php::Extension extension("php-supreme", "1.0");
  Php::Class<Supreme> supreme("Supreme");
  supreme.method<&Supreme::__construct>("__construct");
  supreme.method<&Supreme::has_icon>("has_icon");
  supreme.method<&Supreme::closeWindow>("closeWindow");
  supreme.method<&Supreme::activateWindow>("activateWindow");
  supreme.method<&Supreme::setWindowType>("setWindowType");
  supreme.method<&Supreme::GetActiveWindow>("GetActiveWindow");
  supreme.method<&Supreme::get_current_layout>("get_current_layout");
  supreme.method<&Supreme::get_conf>("get_conf");
  supreme.method<&Supreme::set_current_layout>("set_current_layout");
  supreme.method<&Supreme::print_layouts>("print_layouts");
  supreme.method<&Supreme::execute>("execute");
  // supreme.method<&Supreme::toggleWindowFromDock>("toggleWindowFromDock");

  supreme.method<&Supreme::ListActiveWindows>(
      "ListActiveWindows", {Php::ByVal("change", Php::Type::Array, false)});

  supreme.method<&Supreme::toggleWindowFromDock>(
      "toggleWindowFromDock",
      {Php::ByVal("change", Php::Type::Numeric, false)});

  supreme.method<&Supreme::GetPidIcon>(
      "GetPidIcon", {Php::ByVal("change", Php::Type::Array, false)});

  extension.add(std::move(supreme));
  return extension;
}
}
