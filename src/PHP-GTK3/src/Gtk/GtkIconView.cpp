
#include "GtkIconView.h"

/**
 * Constructor
 */
GtkIconView_::GtkIconView_() = default;

/**
 * Destructor
 */
GtkIconView_::~GtkIconView_() = default;

/**
 *  PHP Constructor
 */
void GtkIconView_::__construct(Php::Parameters &parameters)
{
	instance = (gpointer *)gtk_icon_view_new();
	gtk_icon_view_set_selection_mode(GTK_ICON_VIEW(instance), GTK_SELECTION_MULTIPLE);
}


void GtkIconView_::set_model(Php::Parameters &parameters)
{
Php::Value object_model = parameters[0];
GtkTreeModel_ *phpgtk_model = (GtkTreeModel_ *)object_model.implementation();
GtkTreeModel *model = phpgtk_model->get_model();
gtk_icon_view_set_model (GTK_ICON_VIEW (instance), GTK_TREE_MODEL (model));
}

void GtkIconView_::set_selection_mode(Php::Parameters &parameters)
{
int mode = parameters[0];
if(mode==1) {gtk_icon_view_set_selection_mode (GTK_ICON_VIEW (instance), GTK_SELECTION_SINGLE);}
if(mode==2) {gtk_icon_view_set_selection_mode (GTK_ICON_VIEW (instance), GTK_SELECTION_BROWSE);}
if(mode==3) {gtk_icon_view_set_selection_mode (GTK_ICON_VIEW (instance), GTK_SELECTION_MULTIPLE);}
}

void GtkIconView_::set_item_padding(Php::Parameters &parameters)
{
int padding = (int)parameters[0];
gtk_icon_view_set_item_padding(GTK_ICON_VIEW (instance), padding);
}

void GtkIconView_::set_activate_on_single_click(Php::Parameters &parameters)
{
bool mode = (int)parameters[0];
gtk_icon_view_set_activate_on_single_click(GTK_ICON_VIEW (instance), mode);
}

void GtkIconView_::set_item_width(Php::Parameters &parameters)
{
int padding = (int)parameters[0];
gtk_icon_view_set_item_width(GTK_ICON_VIEW (instance), padding);
}

void GtkIconView_::set_margin(Php::Parameters &parameters)
{
int padding = (int)parameters[0];
gtk_icon_view_set_margin(GTK_ICON_VIEW (instance), padding);
}

void GtkIconView_::set_spacing(Php::Parameters &parameters)
{
int padding = (int)parameters[0];
gtk_icon_view_set_spacing(GTK_ICON_VIEW (instance), padding);
}

void GtkIconView_::set_column_spacing(Php::Parameters &parameters)
{
int padding = (int)parameters[0];
gtk_icon_view_set_column_spacing(GTK_ICON_VIEW (instance), padding);
}

void GtkIconView_::set_row_spacing(Php::Parameters &parameters)
{
int padding = (int)parameters[0];
gtk_icon_view_set_row_spacing(GTK_ICON_VIEW (instance), padding);
}

void GtkIconView_::set_text_column(Php::Parameters &parameters)
{
//Php::Value object_model = parameters[0];
int col = (int)parameters[0];
//GtkTreeModel_ *phpgtk_model = (GtkTreeModel_ *)object_model.implementation();
//GtkTreeModel *model = phpgtk_model->get_model();
gtk_icon_view_set_text_column (GTK_ICON_VIEW (instance), col);
}

void GtkIconView_::set_pixbuf_column(Php::Parameters &parameters)
{
int col = (int)parameters[0];
//Php::Value object_model = parameters[0];
//GtkTreeModel_ *phpgtk_model = (GtkTreeModel_ *)object_model.implementation();
//GtkTreeModel *model = phpgtk_model->get_model();
gtk_icon_view_set_pixbuf_column (GTK_ICON_VIEW (instance), col);
}


void GtkIconView_::select_all(Php::Parameters &parameters)
{
// gtk_tree_selection_select_all(gtk_tree_view_get_selection(GTK_TREE_VIEW(instance)));
gtk_icon_view_select_all (GTK_ICON_VIEW (instance));

//int c=0;
}

void GtkIconView_::unselect_all(Php::Parameters &parameters)
{
// gtk_tree_selection_select_all(gtk_tree_view_get_selection(GTK_TREE_VIEW(instance)));
gtk_icon_view_unselect_all (GTK_ICON_VIEW (instance));

//int c=0;
}

Php::Value GtkIconView_::get_selected_items(Php::Parameters &parameters)
{
	GtkTreePath* path = NULL;
	gchar *test;
	int count = 0;
	Php::Value ret_arr;
	GList *ret =  gtk_icon_view_get_selected_items(GTK_ICON_VIEW (instance));
	count = g_list_length(ret);
	   if (count > 0) {
        // Выделяем память под массив указателей на GtkTreePath
        // path_array = g_new(GtkTreePath*, count); // Эквивалентно g_malloc(count * sizeof(GtkTreePath*))

        // Итерируемся по списку и копируем указатели в массив
        GList* l;
        int i = 0;
        for (l = ret; l != NULL; l = l->next) {
            path = (GtkTreePath*)l->data; // Копируем указатель
            ret_arr[i] = gtk_tree_path_to_string (path);
            i++;
        }
        g_list_free(ret);
    }

    return ret_arr;
}

Php::Value GtkIconView_::get_path_at_pos(Php::Parameters &parameters)
{
	int x = parameters[0];
	int y = parameters[1];
	GtkTreePath *path = gtk_icon_view_get_path_at_pos(GTK_ICON_VIEW (instance), x, y);
    return (char *)gtk_tree_path_to_string(path);
}

void GtkIconView_::select_path(Php::Parameters &parameters)
{
std::string s_path = parameters[0];
gchar *path = (gchar *)s_path.c_str();
// gtk_tree_selection_select_all(gtk_tree_view_get_selection(GTK_TREE_VIEW(instance)));
GtkTreePath* tp = gtk_tree_path_new_from_string (path);
gtk_icon_view_select_path(GTK_ICON_VIEW (instance), tp);
}

void GtkIconView_::enable_model_drag_source(Php::Parameters &parameters)
{
std::string s = parameters[0];
// 	gchar *name = (gchar *)s_name.c_str();
gchar *target = (gchar*)s.c_str();
guint flags = (int)parameters[1];
guint info = (int)parameters[2];
GtkTargetEntry targets[] = {
{ target, flags, info }
};

gtk_icon_view_enable_model_drag_source (GTK_ICON_VIEW (instance), GDK_BUTTON1_MASK,targets,G_N_ELEMENTS(targets),GDK_ACTION_COPY);
   //gtk_drag_source_set(GTK_WIDGET(instance), GDK_BUTTON1_MASK, targets, G_N_ELEMENTS(targets), GDK_ACTION_COPY);	
	
}
