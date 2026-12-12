

#ifndef _PHPGTK_GTKSELECTIONDATA_H_
#define _PHPGTK_GTKSELECTIONDATA_H_

#include <phpcpp.h>
#include <gtk/gtk.h>
#include "../G/GObject.h"

	class GtkSelectionData_ : public GObject_
    {
		public:
			GtkSelectionData* instance;
		
			GtkSelectionData_();
			~GtkSelectionData_();
			void __construct();
			void set_instance(GtkSelectionData* selection);
			Php::Value get_uris();
			void set_text(Php::Parameters &parameters);
			void set_uris(Php::Parameters &parameters);

	};

#endif
