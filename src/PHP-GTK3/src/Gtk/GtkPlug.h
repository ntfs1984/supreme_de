
#ifndef _PHPGTK_GTKPLUG_H_
#define _PHPGTK_GTKPLUG_H_


#include <phpcpp.h>
#include "GtkContainer.h"
#include "../../php-gtk.h"
#include <gtk/gtkx.h>
#include <gtk/gtk.h>
#include <gtk/gtksocket.h>
#include <gtk/gtkplug.h>

/**
 * GtkPlug_
 *
 * https://developer.gnome.org/gtk3/stable/GtkScrolledWindow.html
 */
class GtkPlug_ : public GtkContainer_
{
    /**
     * Publics
     */
public:
    /**
     *  C++ constructor and destructor
     */
    GtkPlug_();
    ~GtkPlug_();

    /**
     * PHP Construct
     */
    Php::Value __construct(Php::Parameters &parameters);
 //   void add_id(Php::Parameters &parameters);
 //   Php::Value get_id(Php::Parameters &parameters);   
    
    
};

#endif
