
#ifndef _PHPGTK_GTKPOPOVER_H_
#define _PHPGTK_GTKPOPOVER_H_


#include <phpcpp.h>
#include "GtkContainer.h"
/**
 * GtkPopover_
 *
 * https://developer.gnome.org/gtk3/stable/GtkScrolledWindow.html
 */
class GtkPopover_ : public GtkContainer_
{
    /**
     * Publics
     */
public:
    /**
     *  C++ constructor and destructor
     */
    GtkPopover_();
    ~GtkPopover_();

    /**
     * PHP Construct
     */
    void __construct(Php::Parameters &parameters);
	void popup(Php::Parameters &parameters);   
	void set_position(Php::Parameters &parameters);  
	void set_pointing_to(Php::Parameters &parameters);
	void set_relative_to(Php::Parameters &parameters);
	void set_default_widget(Php::Parameters &parameters);
	void set_constrain_to(Php::Parameters &parameters);
    
};

#endif
