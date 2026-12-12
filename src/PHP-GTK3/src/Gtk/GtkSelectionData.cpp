#include "GtkSelectionData.h"

GtkSelectionData_::GtkSelectionData_() = default;
GtkSelectionData_::~GtkSelectionData_() = default;

void GtkSelectionData_::__construct()
{
//printf("--construct--\n");
//Php::call("print_r", (this));
// GtkSelectionData *instance = (GtkSelectionData *)(this);
//gtk_selection_data_set_text(instance, "Responded construct", -1);
//printf("--/construct--\n");
}

void GtkSelectionData_::set_instance(GtkSelectionData* selection)
{
instance = selection;
//printf("--set_instance--\n");
//printf("--/set_instance--\n");
}

Php::Value GtkSelectionData_::get_uris()
{
printf("--get_uris--\n");
//gchar** uris = gtk_selection_data_get_uris(GtkSelectionData_);
//Php::call("var_dump", uris);
return true;
}

void GtkSelectionData_::set_uris(Php::Parameters &parameters)
{
	gchar *uri;
	gchar *uri1;
	int index;
	Php::Value arr = parameters[0];
	gchar** uris = g_new(gchar*, (int)arr.size() + 1);
	for(index=0; index < (int)arr.size(); index++) {
		std::string s = arr[index];
		//gchar* str10 = g_strdup("Строка 10");
		uri = g_strdup(s.c_str());
		uris[index] = uri;
		printf("URI: %s\n",uri);
//		uris[index] = (gchar*)g_malloc(strlen(uri) + 1);
	//	strcpy(uris[index], uri);
		//Php::call("var_dump", uri);
	}
	index++;
	uris[index] = NULL;
	
// std::string s = parameters[0];
// gchar *uris[] = {(gchar *)s.c_str(), NULL};
//gchar *uris[] = {(gchar *)s.c_str()};
// gchar *uris[] = {"file:///home/ntfs/example.png",NULL};
//printf("--get_uris--\n");
//gchar** uris = gtk_selection_data_get_uris(GtkSelectionData_);
// Php::call("print_r", uris);
 for (int i = 0; i < (int)arr.size(); i++) {
        g_print("Элемент %d: %s\n", i, uris[i]);
    }
gtk_selection_data_set_uris(instance, uris);
Php::call("var_dump", uris);
//return true;
}

void GtkSelectionData_::set_text(Php::Parameters &parameters)
{
std::string s = parameters[0];
gchar *text = (gchar *)s.c_str();
//gpointer * sel = (gpointer)parameters[0];
//printf("--set_text--\n");
//GtkSelectionData * sel = (GtkSelectionData *)(this);
//Php::call("var_dump", sel);
gtk_selection_data_set_text(instance, text, -1);
//printf("--/set_text--\n");



}

