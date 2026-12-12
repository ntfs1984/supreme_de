
#ifndef _PHPGTK_GTKSOCKET_H_
#define _PHPGTK_GTKSOCKET_H_


#include <phpcpp.h>
#include "GtkContainer.h"
#include "../../php-gtk.h"
#include <gtk/gtkx.h>
#include <gtk/gtk.h>
#include <gtk/gtksocket.h>
#include <gtk/gtkplug.h>

/**
 * GtkSocket_
 *
 * https://developer.gnome.org/gtk3/stable/GtkScrolledWindow.html
 */
class GtkSocket_ : public GtkContainer_
{
    /**
     * Publics
     */
public:
    /**
     *  C++ constructor and destructor
     */
    GtkSocket_();
    ~GtkSocket_();

    /**
     * PHP Construct
     */
    void __construct(Php::Parameters &parameters);
    void add_id(Php::Parameters &parameters);
    Php::Value get_id(Php::Parameters &parameters);   
    Php::Value get_plug_window(Php::Parameters &parameters);   
    
    
};

#endif
