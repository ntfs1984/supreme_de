#include <phpcpp.h>
#include <stdlib.h>
#include <stdbool.h>
#include <stdio.h>
#include <glib/gprintf.h>
#include <gio/gio.h>
#include <map>
#include <string>
#include <bits/stdc++.h>
#include <dbus/dbus.h>

using namespace std;
class Dbus : public Php::Base {
private:
GDBusConnection *connection;
DBusConnection* connection_dbus;
DBusMessage* message_dbus;
DBusMessage *reply_dbus;
DBusMessageIter iter_dbus;
DBusMessageIter dict_iter_dbus;
DBusMessageIter entry_iter_dbus;
  
bool verbose = false;
int timeout = 250;
public:
    void __construct();
    Php::Value Open(Php::Parameters &params);
    Php::Value Open_dbus(Php::Parameters &params);
    Php::Value Verbose(Php::Parameters &params);
    Php::Value CallMethod(Php::Parameters &params);
    Php::Value RegisterBus(Php::Parameters &params);
    Php::Value ParseMessage(Php::Parameters &params);
    Php::Value RegisterMessage(Php::Parameters &params);
    Php::Value IsMethodCall(Php::Parameters &params);
    Php::Value ReplyToMethod(Php::Parameters &params);
    Php::Value InitReply(Php::Parameters &params);
    Php::Value PerformStringReply(Php::Parameters &params);
    Php::Value PerformAStringsReply(Php::Parameters &params);
    Php::Value PerformUintReply(Php::Parameters &params);
    Php::Value SendReply(Php::Parameters &params);
    Php::Value SetTimeout(Php::Parameters &params);
    Php::Value ListNames(Php::Parameters &params);
    Php::Value ListProperties(Php::Parameters &params);
    Php::Value GetProperty(Php::Parameters &params);
    Php::Value GetAll(Php::Parameters &params);
    Php::Value CallMethodSimple(Php::Parameters &params);
    Php::Value Test(Php::Parameters &params);
    void Close(Php::Parameters &params);
};

    void Dbus::__construct()    {

} 
// -------------------------------------------------------------------------------------------------                                    
// Open method creates connection to d-bus
// For now we can have only one connection per script. May be I will expand it later.
// Example usage in PHP:
// $dbus = new Dbus;
// $dbus->Open("DBUS_BUS_SESSION");
// That's all.

  Php::Value Dbus::Open(Php::Parameters &params) {
   std::string type = params[0];
   if (type=="G_BUS_TYPE_SESSION") {connection = g_bus_get_sync(G_BUS_TYPE_SESSION, NULL, NULL);return connection;}
   if (type=="G_BUS_TYPE_SYSTEM") {connection = g_bus_get_sync(G_BUS_TYPE_SYSTEM, NULL, NULL);return connection;}
   if (verbose) {g_printerr("\n [PHP-DBUS error] Unknown G_DBUS_TYPE.\n Correct usage is: $Dbus->Open('G_BUS_TYPE_SESSION') or $Dbus->Open('G_BUS_TYPE_SYSTEM')\n");}
   return false;
}

  Php::Value Dbus::Open_dbus(Php::Parameters &params) {
   std::string type = params[0];
   DBusError err;
   dbus_error_init(&err);
   /*
   if (type=="G_BUS_TYPE_SESSION") {connection_dbus = dbus_bus_get(DBUS_BUS_SYSTEM, &err);}
   if (type=="G_BUS_TYPE_SYSTEM") {connection_dbus =  dbus_bus_get(DBUS_BUS_SESSION, &err);}
   */
   connection_dbus = dbus_bus_get(DBUS_BUS_SESSION, &err);
	if (dbus_error_is_set(&err)) { 
      fprintf(stderr, "Connection Error (%s)\n", err.message); 
      dbus_error_free(&err); 
   }
   if (NULL == connection_dbus) { 
      exit(1); 
   }
   return false;
}

// -------------------------------------------------------------------------------------------------                                                     
  void Dbus::Close(Php::Parameters &params) {
   g_object_unref(connection);
                                                   }                                              
// -------------------------------------------------------------------------------------------------  
  Php::Value Dbus::Verbose(Php::Parameters &params) {
   bool v = params[0];
   if (v==true) {verbose = true;}
   if (v==false) {verbose = false;}
   return true;                         
} 
// -------------------------------------------------------------------------------------------------  
  Php::Value Dbus::SetTimeout(Php::Parameters &params) {
   timeout = params[0];
   return true;                         
}  
// -------------------------------------------------------------------------------------------------    
/*
 * CallMethod - calling some dbus method with some parameters
 * Currently supported parameters: single string, double string, single int, double int.
 * Example usage: $dbus->CallMethod(":1.785","/StatusNotifierItem","org.kde.StatusNotifierItem","Activate","(ii)","0,0");
 */
   
  Php::Value Dbus::CallMethod(Php::Parameters &params) {
   const char *bus = params[0];
   const char *object = params[1];
   const char *interface = params[2];
   const char *method = params[3];
   const char *par_type = params[4];
   
   GDBusProxy *proxy;
   GVariant *result;
   char *y;
   vector<string> v;
   proxy = g_dbus_proxy_new_sync(connection,G_DBUS_PROXY_FLAGS_DO_NOT_LOAD_PROPERTIES,NULL,bus,object,interface,NULL,NULL);
   GError *error = NULL;
   g_dbus_proxy_set_default_timeout(proxy, timeout);
   //printf("Par: %s\n", par_type);
   if (par_type=="") {result = g_dbus_proxy_call_sync(proxy,method,NULL,G_DBUS_CALL_FLAGS_NONE,timeout,NULL,&error);}
   if (params[4]=="(ii)"){
   const char *par_value1 = params[5];
   const char *par_value2 = params[6];
   result = g_dbus_proxy_call_sync(proxy,method,g_variant_new ("(ii)",stoi(par_value1),stoi(par_value2)),G_DBUS_CALL_FLAGS_NONE,timeout,NULL,&error);
	  			      } 
	if (params[4]=="(ss)"){
   const char *par_value1 = params[5];
   const char *par_value2 = params[6];
   //result = g_dbus_proxy_call_sync(proxy,method,g_variant_new ("(ss)",par_value1,par_value2),G_DBUS_CALL_FLAGS_NONE,timeout,NULL,&error);
   result = g_dbus_proxy_call_sync(proxy,method,NULL,G_DBUS_CALL_FLAGS_NONE,timeout,NULL,&error);
	  			          } 				
	  			          
	if (params[4]=="(s)"){
   const char *par_value1 = params[5];
   //const char *par_value2 = params[6];
   result = g_dbus_proxy_call_sync(proxy,method,g_variant_new ("(s)",par_value1),G_DBUS_CALL_FLAGS_NONE,timeout,NULL,&error);
	  			          } 				  			          
	
    if (error != NULL) {
    if (verbose) {g_printerr("\n [PHP-DBUS error] %s \n This might be happen because method CallMethod not found on requested path, or path/interface doesn't exist at all, try to use tool d-feet to determine correct path. \n Example usage: $dbus->CallMethod(\":1.785\",\"/StatusNotifierItem\",\"org.kde.StatusNotifierItem\",\"Activate\",\"(ii)\",\"0,0\");\n", error->message);}
    g_error_free(error);
    g_object_unref(proxy);
    return false;
						}
    y = (char*)g_variant_print(result, false);
    g_variant_unref(result);
    g_object_unref(proxy);
    return y;
                           
}               

// -------------------------------------------------------------------------------------------------  
  Php::Value Dbus::ListProperties(Php::Parameters &params) {
   const char *bus = params[0];
   const char *object = params[1];
   const char *interface = params[2];
   Php::Value array;
  // const char *method = params[3];
   //const char *par_type = params[4];
   //const char *par_value = params[5];
   GDBusProxy *proxy;
   gchar **property_names;
   guint n;
   proxy = g_dbus_proxy_new_sync(connection,G_DBUS_PROXY_FLAGS_NONE,NULL,bus,object,interface,NULL,NULL);
   // proxy = g_dbus_proxy_new_sync(connection,G_DBUS_PROXY_FLAGS_NONE,NULL,":1.1180","/StatusNotifierItem","org.kde.StatusNotifierItem",NULL,&error);
   property_names = g_dbus_proxy_get_cached_property_names (proxy);
   for (n = 0; property_names != NULL && property_names[n] != NULL; n++)
    {
      const gchar *key = property_names[n];
      GVariant *value;
      gchar *value_str;
      value = g_dbus_proxy_get_cached_property (proxy, key);
      value_str = g_variant_print (value, TRUE);
      array[key]=value_str;
      g_variant_unref (value);
      g_free (value_str);
    }

    
   return array;                         
}               


// -------------------------------------------------------------------------------------------------  
  Php::Value Dbus::GetProperty(Php::Parameters &params) {
   const char *bus = params[0];
   const char *object = params[1];
   const char *interface = params[2];
   const char *property = params[3];
   GError* error = NULL;
   //const char *par_type = params[4];
   //const char *par_value = params[5];
   GDBusProxy *proxy;
   proxy = g_dbus_proxy_new_sync(connection,G_DBUS_PROXY_FLAGS_NONE,NULL,bus,object,interface,NULL, &error);
   if (G_UNLIKELY (proxy == NULL)){return false;}
   if (error != NULL) {
   if (verbose) {g_printerr("[PHP-DBUS error] %s \n This might be happen because method GetProperty not found on requested path, or path/interface doesn't exist at all, try to use tool d-feet to determine correct path \n", error->message);}
   g_error_free(error);
   // g_variant_unref(result);
   g_object_unref(proxy);
   return false;
}
   gchar *property_name;
   GVariant *gv;
   gv = g_dbus_proxy_get_cached_property (proxy, property);
   if (G_UNLIKELY (gv == NULL))
                return false;
   property_name = g_variant_print (gv, TRUE);
   g_variant_unref(gv);
   g_object_unref(proxy);
   return property_name;
}               
// -------------------------------------------------------------------------------------------------                                    
// GetAll method usually returns all methods using by interface of path
// This function returns STRING, not array, because PHP have more powerful tools to parse strings and arrays, than C.
// Example usage in PHP:
// $dbus = new Dbus;
// $dbus->Open("DBUS_BUS_SESSION");
// $x = $dbus->GetAll(":1.646","/StatusNotifierItem","org.freedesktop.DBus.Properties");
// echo $x;
// That's all.

  Php::Value Dbus::GetAll(Php::Parameters &params) {
   const char *bus = params[0];
   const char *object = params[1];
   const char *interface = params[2];
   GDBusProxy *proxy;
   GVariant *result;
   char *y;
   proxy = g_dbus_proxy_new_sync(connection,G_DBUS_PROXY_FLAGS_DO_NOT_LOAD_PROPERTIES,NULL,bus,object,interface,NULL,NULL);
   GError *error = NULL;
   result = g_dbus_proxy_call_sync(proxy,"GetAll",g_variant_new ("(s)",""),G_DBUS_CALL_FLAGS_NONE,timeout,NULL,&error);
   if (error != NULL) {
   if (verbose) {g_printerr("[PHP-DBUS error] %s \n This might be happen because method GetAll not found on requested path, or path/interface doesn't exist at all, try to use tool d-feet to determine correct path \n", error->message);}
   g_error_free(error);
   // g_variant_unref(result);
   g_object_unref(proxy);
   return false;
}
    y = (char*)g_variant_print(result, false);
     /* Free resources */
    g_variant_unref(result);
    g_object_unref(proxy);
    return y;
} 
// -------------------------------------------------------------------------------------------------
// ListNames method just returning all buses (services) registered in system\session
// It returns simple digit-indexed array of strings.
// Example usage in PHP:
// $dbus = new Dbus;
// $dbus->Open("DBUS_BUS_SESSION");
// $x = $dbus->ListNames();
// print_r($x);

  Php::Value Dbus::ListNames(Php::Parameters &params) {
    GDBusProxy *proxy;
    GVariant *result;
    char **names;
    Php::Value array;
    guint i;
    proxy = g_dbus_proxy_new_sync(connection,G_DBUS_PROXY_FLAGS_NONE,NULL,"org.freedesktop.DBus","/org/freedesktop/DBus","org.freedesktop.DBus",NULL,NULL);
    GError *error = NULL;
    result = g_dbus_proxy_call_sync(proxy,"ListNames",NULL,G_DBUS_CALL_FLAGS_NONE,timeout,NULL,NULL);
    if (error != NULL) {
    g_printerr("Error: %s\n", error->message);
    g_error_free(error);
    g_variant_unref(result);
    g_object_unref(proxy);
    return "Error";
}
    GVariant *reply_child = g_variant_get_child_value(result, 0);
    names = (char**)g_variant_get_strv(reply_child, NULL);
    /* Print the names */
    for (i = 0; names[i] != NULL; i++) {
	 array[i] = names[i];   
     }
    /* Free resources */
    g_variant_unref(result);
    g_object_unref(proxy);
    return array;
}  


// -------------------------------------------------------------------------------------------------
// ListServices method just returning all buses (services) registered in system\session
// It returns simple digit-indexed array of strings.
// Example usage in PHP:
// $dbus = new Dbus;
// $dbus->Open("DBUS_BUS_SESSION");
// $x = $dbus->ListNames();
// print_r($x);

Php::Value Dbus::CallMethodSimple(Php::Parameters &params) {
	const char *bus = params[0];
	const char *object = params[1];
	const char *interface = params[2];
	const char *method = params[3];
	GError *error = NULL;
	const gchar *path;
	GDBusMessage* call_message = g_dbus_message_new_method_call(bus, object, interface, method);
	if(call_message == NULL) {
		g_printf("g_dbus_message_new_method_call failed\n");
		return NULL;
	}
	GDBusMessage* reply_message = g_dbus_connection_send_message_with_reply_sync(connection,call_message,G_DBUS_SEND_MESSAGE_FLAGS_NONE,-1,NULL,NULL,&error);
	if(reply_message == NULL) {
		g_printf("g_dbus_connection_send_message_with_reply_sync failed\n");
		return NULL;
	}
	GVariant* result = g_dbus_message_get_body(reply_message);
	if (result!=NULL) {path = g_variant_print (result, TRUE);} else {path = "";}
	
	if (params[4]=="(u)") {
		GVariant* var_child = g_variant_get_child_value(result, 0);
		std::string s = std::to_string(g_variant_get_uint32(var_child));
		g_variant_unref(result);
		g_object_unref(call_message);
		return s;
		
	}
	
	if (params[4]=="(s)") {
		GVariant* var_child = g_variant_get_child_value(result, 0);
		path = g_variant_get_string(var_child, NULL);
	}
	if (params[4]=="(as)") {
		GVariantIter *iter;
		std::string str;
		std::string total;
		GVariant* var_child = g_variant_get_child_value(result, 0);
		g_variant_get (var_child, "as", &iter);
		while (g_variant_iter_loop (iter, "s", &str)) {
			total = str.c_str();
			if (iter != NULL ) {g_variant_iter_free(iter);}
			break;
		}
		g_variant_unref(result);
		g_object_unref(call_message);
		return total;
	}
	g_variant_unref(result);
	g_object_unref(call_message);
	return path;
}  

// -------------------------------------------------------------------------------------------------
// RegisterBus registering new bus name, like "org.freedesktop.test"
// Keep in mind, bus will exist until parent PHP script is working. Once finished - bus will be killed
  Php::Value Dbus::RegisterBus(Php::Parameters &params) {
	const char *bus = params[0];
   DBusError err;
   DBusMessage* msg;
   guint owner_id, ret;
   dbus_error_init(&err);
   ret = dbus_bus_request_name(connection_dbus, bus, DBUS_NAME_FLAG_REPLACE_EXISTING , &err);
   return (guint*)ret;
}

// -------------------------------------------------------------------------------------------------
// RegisterMessage require to create instance of 'message' for instance of connection_dbus
// Keep in mind, bus will exist until parent PHP script is working. Once finished - bus will be killed
  Php::Value Dbus::RegisterMessage(Php::Parameters &params) {
	dbus_connection_read_write(connection_dbus, 0);
    message_dbus = dbus_connection_pop_message(connection_dbus);
    if (message_dbus == NULL) {return false;} else {return true;}
}

  Php::Value Dbus::ParseMessage(Php::Parameters &params) {
	Php::Value array;
	char *arg_string;
	int arg_int;
	DBusMessageIter iter;
	int message_type = dbus_message_get_type(message_dbus);
	int parm = 0;
    const char *destination = dbus_message_get_destination(message_dbus);
    const char *path = dbus_message_get_path(message_dbus);
    const char *interface = dbus_message_get_interface(message_dbus);
    const char *member = dbus_message_get_member(message_dbus);
    dbus_message_iter_init(message_dbus, &iter);
     // Iterate through all arguments
    while ((message_type = dbus_message_iter_get_arg_type(&iter)) != DBUS_TYPE_INVALID) {
        switch (message_type) {
            case DBUS_TYPE_STRING: {
                char *arg_string;
                dbus_message_iter_get_basic(&iter, &arg_string);
                parm++;
                array["parameters"][parm] = arg_string;
                break;
            }

            case DBUS_TYPE_INT32: {
                int arg_int;
                dbus_message_iter_get_basic(&iter, &arg_int);
                break;
            }
            case DBUS_TYPE_DOUBLE: {
                double arg_double;
                dbus_message_iter_get_basic(&iter, &arg_double);
                break;
            }
            default:
                printf("Received argument of type: %d (not handled)\n", message_type);
                break;
        }

        // Move to the next argument
        dbus_message_iter_next(&iter);
    }
    
    array["message_type"] = message_type;
    array["destination"] = destination;
    array["path"] = path;
    array["interface"] = interface;
    array["member"] = member;
    return array;
}

// -------------------------------------------------------------------------------------------------
// RegisterMessage require to create instance of 'message' for instance of connection_dbus
// Keep in mind, bus will exist until parent PHP script is working. Once finished - bus will be killed
  Php::Value Dbus::IsMethodCall(Php::Parameters &params) {
	const char *interface = params[0];
	const char *method = params[1];
	if (dbus_message_is_method_call(message_dbus, interface, method)) {return true;} else {return false;}
}


  Php::Value Dbus::ReplyToMethod(Php::Parameters &params) {
	 const char *text = params[0];
	 DBusMessage *reply = dbus_message_new_method_return(message_dbus);
	 DBusMessageIter args;
     dbus_message_iter_init_append(reply, &args);
     dbus_message_iter_append_basic(&args, DBUS_TYPE_STRING, &text);
     dbus_connection_send(connection_dbus, reply, NULL);
     dbus_connection_flush(connection_dbus);
     dbus_message_unref(reply);
     return DBUS_HANDLER_RESULT_HANDLED;
}

	Php::Value Dbus::InitReply(Php::Parameters &params) {
		reply_dbus = dbus_message_new_method_return(message_dbus);
		dbus_message_iter_init_append(reply_dbus, &iter_dbus);
		return true;
	}

	Php::Value Dbus::PerformStringReply(Php::Parameters &params) {
	const char *string = params[0];
	dbus_message_iter_append_basic(&iter_dbus, DBUS_TYPE_STRING, &string); // DBUS_TYPE_STRING
	return true;
}


	Php::Value Dbus::PerformUintReply(Php::Parameters &params) {
	int num = (int)params[0];
	dbus_message_iter_append_basic(&iter_dbus, DBUS_TYPE_UINT32, &num); // DBUS_TYPE_UINT32
	return true;
}
	
	Php::Value Dbus::PerformAStringsReply(Php::Parameters &params) {
	
	int array_length = (int)params[1];
    DBusMessage *message;
    DBusMessageIter args;
    DBusMessageIter array_iter;
    DBusError error;
    dbus_error_init(&error);
    char **string_array;
    gboolean success = FALSE;
    if (!dbus_message_iter_open_container(
            &iter_dbus, DBUS_TYPE_ARRAY, DBUS_TYPE_STRING_AS_STRING, &array_iter)) {
        fprintf(stderr, "Не удалось открыть контейнер массива\n");
    }

    // 4. Добавляем каждую строку в массив
    for (int i = 0; i < array_length; ++i) {
        if (!dbus_message_iter_append_basic(&array_iter, DBUS_TYPE_STRING, &string_array[i])) {
            fprintf(stderr, "Не удалось добавить строку в массив\n");
        }
    }
    if (!dbus_message_iter_close_container(&iter_dbus, &array_iter)) {
        fprintf(stderr, "Не удалось закрыть контейнер массива\n");
    }
    return true;
}
	
	
	Php::Value Dbus::SendReply(Php::Parameters &params) {
		if (reply_dbus==NULL) {
			return false;
		}
		dbus_connection_send(connection_dbus, reply_dbus, NULL);
		dbus_connection_flush(connection_dbus);
		dbus_message_unref(reply_dbus);
		return true;
	}

Php::Value Dbus::Test(Php::Parameters &params) {

}
// ================================================================================================   
extern "C" {
    PHPCPP_EXPORT void *get_module() 
    {
        static Php::Extension extension("php-dbus", "1.0");
        Php::Class<Dbus> dbus("Dbus");
        dbus.method<&Dbus::__construct>("__construct");
        dbus.method<&Dbus::Open>("Open");
        dbus.method<&Dbus::Open_dbus>("Open_dbus");
        dbus.method<&Dbus::Close>("Close");
        dbus.method<&Dbus::Verbose>("Verbose");
        dbus.method<&Dbus::CallMethod>("CallMethod");
        dbus.method<&Dbus::GetAll>("GetAll");
        dbus.method<&Dbus::CallMethodSimple>("CallMethodSimple");
        dbus.method<&Dbus::Test>("Test");
        dbus.method<&Dbus::ReplyToMethod>("ReplyToMethod");
        dbus.method<&Dbus::RegisterBus>("RegisterBus");
        dbus.method<&Dbus::InitReply>("InitReply");
        dbus.method<&Dbus::PerformStringReply>("PerformStringReply");
        dbus.method<&Dbus::PerformUintReply>("PerformUintReply");
        dbus.method<&Dbus::SendReply>("SendReply");
        dbus.method<&Dbus::RegisterMessage>("RegisterMessage");
        dbus.method<&Dbus::IsMethodCall>("IsMethodCall");
        dbus.method<&Dbus::SetTimeout>("SetTimeout");
        dbus.method<&Dbus::ListNames>("ListNames", { 
        Php::ByVal("change", Php::Type::Array, false) 
        });
        dbus.method<&Dbus::GetProperty>("GetProperty", { 
        Php::ByVal("change", Php::Type::Array, false) 
        });
        dbus.method<&Dbus::ListProperties>("ListProperties", { 
        Php::ByVal("change", Php::Type::Array, false) 
        });
        dbus.method<&Dbus::ParseMessage>("ParseMessage", { 
        Php::ByVal("change", Php::Type::Array, false) 
        });
        extension.add(std::move(dbus));
        return extension;
    }
}
