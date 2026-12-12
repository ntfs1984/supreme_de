
#include "GtkPopover.h"

/**
 * Constructor
 */
GtkPopover_::GtkPopover_() = default;

/**
 * Destructor
 */
GtkPopover_::~GtkPopover_() = default;

/**
 *  PHP Constructor
 */

void GtkPopover_::__construct(Php::Parameters &parameters)
{
GtkWidget *child;
Php::Value object_child = parameters[0];
GtkWidget_ *phpgtk_child = (GtkWidget_ *)object_child.implementation();
child = GTK_WIDGET(phpgtk_child->get_instance());
instance = (gpointer *)gtk_popover_new (child);
}

void GtkPopover_::popup(Php::Parameters &parameters)
{
	gtk_popover_popup(GTK_POPOVER(instance));
}

void GtkPopover_::set_position(Php::Parameters &parameters)
{
	int position = (int)parameters[0];
	gtk_popover_set_position(GTK_POPOVER(instance), (GtkPositionType)position);
}

void GtkPopover_::set_constrain_to(Php::Parameters &parameters)
{
	int position = (int)parameters[0];
	gtk_popover_set_constrain_to(GTK_POPOVER(instance), (GtkPopoverConstraint)position);
}

void GtkPopover_::set_pointing_to(Php::Parameters &parameters)
{
	int x = (int)parameters[0];
	int y = (int)parameters[1];
	int w = (int)parameters[2];
	int h = (int)parameters[3];
	GdkRectangle* rect;
	rect->x = x;
	rect->y = x;
	rect->width = w;
	rect->height = h;
	gtk_popover_set_pointing_to (GTK_POPOVER(instance),rect);
}

void GtkPopover_::set_default_widget(Php::Parameters &parameters)
{
GtkWidget *child;
Php::Value object_child = parameters[0];
GtkWidget_ *phpgtk_child = (GtkWidget_ *)object_child.implementation();
child = GTK_WIDGET(phpgtk_child->get_instance());
gtk_popover_set_default_widget(GTK_POPOVER(instance), child);
}

void GtkPopover_::set_relative_to(Php::Parameters &parameters)
{
GtkWidget *child;
Php::Value object_child = parameters[0];
GtkWidget_ *phpgtk_child = (GtkWidget_ *)object_child.implementation();
child = GTK_WIDGET(phpgtk_child->get_instance());
gtk_popover_set_relative_to(GTK_POPOVER(instance), child);
}
