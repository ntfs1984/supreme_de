
#include "GtkListBoxRow.h"


/**
 * Return original instance
 */
GtkListBoxRow *GtkListBoxRow_::get_row()
{
    return row;
}

/**
 * Set the original GtkListBoxRow
 */
void GtkListBoxRow_::set_row(GtkListBoxRow *pased_row)
{
    row = pased_row;
}

Php::Value GtkListBoxRow_::get_index(GtkListBoxRow *row)
{
    return gtk_list_box_row_get_index(row);
}

/**
 * Constructor
 */
GtkListBoxRow_::GtkListBoxRow_() = default;

/**
 * Destructor
 */
GtkListBoxRow_::~GtkListBoxRow_() = default;

// 
void GtkListBoxRow_::__construct()
{
	instance = (gpointer *)gtk_list_box_row_new();

}
