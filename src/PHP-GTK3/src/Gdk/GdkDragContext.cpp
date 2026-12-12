
#include "GdkDragContext.h"


void GdkDragContext_::list_targets(Php::Parameters &parameters)
{
	 Php::Object context_obj = parameters[0];
	// GdkDragContext_ *wrapper = (GdkDragContext *)context_obj.implementation();
	//GdkDragContext *context = Php::Object("GdkDragContext", parameters[0]);
	//Php::Value context = Php::Object("GdkDragContext", parameters[0]);
	//GdkDragContext_ *gdkcontext = (GdkDragContext_ *)context.implementation();
	//gchar **targets = gdk_drag_context_list_targets((GList)gdkcontext);
	/*
	GdkDragContext *context;
	if(parameters.size() > 0) {
		Php::Value object_parent = parameters[0];
		GdkDragContext_ *phpgtk_parent = (GdkDragContext_ *)object_parent.implementation();
		context = GTK_WIDGET(phpgtk_parent->get_instance());
	}
*/	
	
	 // Получаем список доступных таргетов
    //gchar **targets = gdk_drag_context_list_targets(context);
/*
    if (targets != NULL) {
        g_print("Доступные таргеты:\n");
        for (int i = 0; targets[i] != NULL; i++) {
            g_print("  - %s\n", targets[i]);
        }
        g_strfreev(targets); // Освобождаем память
    }

    // Здесь можно обработать данные, например, получить URI
    if (gtk_selection_data_targets_include_uri(selection_data)) {
        gchar **uris = gtk_selection_data_get_uris(selection_data);
        if (uris != NULL) {
            for (int i = 0; uris[i] != NULL; i++) {
                g_print("Полученный URI: %s\n", uris[i]);
                g_free(uris[i]);
            }
            g_free(uris);
        }
    }
    */
}
