
#ifndef _PHPGTK_GTKICONVIEW_H_
#define _PHPGTK_GTKICONVIEW_H_

    #include <phpcpp.h>
    #include <gtk/gtk.h>

    #include "GtkContainer.h"
    #include "GtkWidget.h"
    #include "GtkTreeModel.h"
 //   #include "GObject.h"
    /**
     * GtkIconView_
     * 
     * https://developer.gnome.org/gtk3/stable/GtkTreeView.html
     */
    class GtkIconView_ : public GtkContainer_
    {
        /**
         * Publics
         */
        public:

            bool liststore_type;
            enum
			{
				COL_PIXBUF = 0, // Колонка для GdkPixbuf (изображение)
				COL_TEXT,       // Колонка для GChar* (текст)
				NUM_COLS        // Общее количество колонок
			};
            
            /**
             *  C++ constructor and destructor
             */
            GtkIconView_();
            ~GtkIconView_();

            /**
             * PHP Construct
             */
            void __construct(Php::Parameters &parameters);
            void set_model(Php::Parameters &parameters);
            void set_selection_mode(Php::Parameters &parameters);
            void set_text_column(Php::Parameters &parameters);
            void set_pixbuf_column(Php::Parameters &parameters);
            void select_all(Php::Parameters &parameters);
            void unselect_all(Php::Parameters &parameters);
            void select_path(Php::Parameters &parameters);
            void set_item_padding(Php::Parameters &parameters);
            void set_activate_on_single_click(Php::Parameters &parameters);
            void set_item_width(Php::Parameters &parameters);
            void set_margin(Php::Parameters &parameters);
            void set_spacing(Php::Parameters &parameters);
            void set_column_spacing(Php::Parameters &parameters);
            void set_row_spacing(Php::Parameters &parameters);
            Php::Value get_selected_items(Php::Parameters &parameters);
            Php::Value get_path_at_pos(Php::Parameters &parameters);
            void enable_model_drag_source(Php::Parameters &parameters);
          //  Php::Value get_path_at_pos(Php::Parameters& parameters);
    };

#endif
