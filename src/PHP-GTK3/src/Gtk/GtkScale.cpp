
#include "GtkScale.h"
#include "../../main.h"
/**
 * Constructor
 */
GtkScale_::GtkScale_() = default;

/**
 * Destructor
 */
GtkScale_::~GtkScale_() = default;

/**
 *  PHP Constructor
 */
void GtkScale_::__construct(Php::Parameters &parameters)
{
int int_orientation = (int)parameters[0];
GtkOrientation orientation = (GtkOrientation)int_orientation;
GtkAdjustment *parent;
if(parameters.size() > 1) {
Php::Value object_parent = parameters[1];
GtkAdjustment_ *phpgtk_parent = (GtkAdjustment_ *)object_parent.implementation();
parent = GTK_ADJUSTMENT(phpgtk_parent->get_instance());
	} else {
		parent = NULL;
	}

instance = (gpointer *)gtk_scale_new(orientation, parent);
Php::Value draw_value = parameters[2];
if (draw_value==true) {gtk_scale_set_draw_value (GTK_SCALE(instance), true);} else {gtk_scale_set_draw_value (GTK_SCALE(instance), false);}
// gtk_scale_set_digits (GTK_SCALE(instance),1);
}

Php::Value GtkScale_::new_with_range(Php::Parameters &parameters)
{
int int_orientation = (int)parameters[0];
GtkOrientation orientation = (GtkOrientation)int_orientation;
gdouble min = (gdouble)parameters[1];
gdouble max = (gdouble)parameters[2];
gdouble step = (gdouble)parameters[3];
GtkWidget *ret = gtk_scale_new_with_range(orientation,min,max,step);
GtkScale_ *return_parsed = new GtkScale_();
return_parsed->set_instance((gpointer *)ret);
return Php::Object("GtkScale", return_parsed);
}


void GtkScale_::set_draw_value(Php::Parameters &parameters)
{
bool draw_value = (bool)parameters[0];
gtk_scale_set_draw_value (GTK_SCALE(instance),draw_value);
}

void GtkScale_::add_mark(Php::Parameters &parameters)
{
gdouble value = (gdouble)parameters[0];
int int_side = (int)parameters[1];
GtkPositionType position = (GtkPositionType)int_side;
std::string s_markup = parameters[2];
const gchar *markup = (gchar *)s_markup.c_str();
gtk_scale_add_mark (GTK_SCALE(instance),value,position,markup);
}
