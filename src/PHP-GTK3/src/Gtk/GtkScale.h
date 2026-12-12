
#ifndef _PHPGTK_GTKSCALE_H_
#define _PHPGTK_GTKSCALE_H_

#include <phpcpp.h>
#include <gtk/gtk.h>
#include "GtkAdjustment.h"


/**
 * GtkScale_
 *
 * https://developer.gnome.org/gtk3/stable/GtkScrolledWindow.html
 */
class GtkScale_ : public GtkAdjustment_
{
    /**
     * Publics
     */
public:
    /**
     *  C++ constructor and destructor
     */
    GtkScale_();
    ~GtkScale_();

    /**
     * PHP Construct
     */
    void __construct(Php::Parameters &parameters);
    static Php::Value new_with_range(Php::Parameters &parameters);
    void set_draw_value(Php::Parameters &parameters);
    void set_value_pos(Php::Parameters &parameters);
    void set_digits(Php::Parameters &parameters);
    void add_mark(Php::Parameters &parameters);
};

#endif
