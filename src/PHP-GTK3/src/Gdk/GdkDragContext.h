
#ifndef _PHPGTK_GdkDRAGCONTEXT_H_
#define _PHPGTK_GdkDRAGCONTEXT_H_

#include <phpcpp.h>
#include <gtk/gtk.h>
#include <gdk/gdk.h>

/**
 *
 */
class GdkDragContext_ : public Php::Base
{
    /**
     * Publics
     */
public:

    /**
     *  C++ constructor and destructor
     */
	GdkDragContext *instance;
	GdkDragContext_() = default;
	~GdkDragContext_() = default;
    void list_targets(Php::Parameters &parameters);
};

#endif
