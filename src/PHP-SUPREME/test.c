#include <stdio.h>
#include <stdlib.h>
#include <X11/Xlib.h>
#include <X11/Xutil.h>
#include <X11/keysym.h>

// Имя: xlib_grab_key_example.c

int main() {
    Display *display;
    Window root_window;

    // 1. Установка соединения с X-сервером
    // NULL означает использование переменной окружения DISPLAY или :0.0
    display = XOpenDisplay(NULL);
    if (display == NULL) {
        fprintf(stderr, "Ошибка: Не удалось подключиться к X-серверу.\n");
        return 1;
    }

    // 2. Получение корневого окна (Root Window)
    root_window = DefaultRootWindow(display);

    // 3. Получение KeyCode для клавиши 'A'
    // Функция XKeysymToKeycode преобразует KeySym (универсальный символ) в KeyCode
    // (физический код, который генерирует клавиатура) для текущего дисплея.
    KeyCode key_a_code = XKeysymToKeycode(display, XK_A);
    
    if (key_a_code == 0) {
        fprintf(stderr, "Ошибка: Не удалось получить KeyCode для XK_A.\n");
        XCloseDisplay(display);
        return 1;
    }

    // 4. Перехват клавиши (Grab Key)
    // XGrabKey сообщает X-серверу, что мы хотим получать события KEY_PRESS для этой клавиши
    // независимо от того, какое окно имеет фокус.

    // * `display`: Соединение с сервером
    // * `keycode`: key_a_code (код клавиши 'A')
    // * `modifiers`: 0 (None) - перехватываем без Shift, Ctrl и т.д.
    // * `grab_window`: root_window - перехват на корневом окне
    // * `owner_events`: False - события будут отправлены нам
    // * `pointer_mode`: GrabModeAsync - не блокируем указатель мыши
    // * `keyboard_mode`: GrabModeAsync - не блокируем клавиатуру после события (для избежания зависания)
    
    XGrabKey(
        display, 
        key_a_code,
        0, // modifiers: None
        root_window,
        False, // owner_events
        GrabModeAsync, // pointer_mode
        GrabModeAsync  // keyboard_mode
    );

    printf("--- Xlib Key Grabber запущен ---\n");
    printf("Перехват нажатия клавиши 'A' (KeyCode: %u) на корневом окне.\n", key_a_code);
    printf("Нажмите эту клавишу, чтобы увидеть событие. Нажмите Ctrl+C для выхода.\n\n");
    
    // Принудительная отправка запросов на сервер
    XFlush(display);

    // 5. Цикл обработки событий
    XEvent event;
    while (1) {
        // Ожидание следующего события от X-сервера
        XNextEvent(display, &event);

        if (event.type == KeyPress) {
            // Событие KeyPress перехвачено
            XKeyEvent *key_event = (XKeyEvent *)&event;
            
            // Получение KeySym для печати
            KeySym keysym = XLookupKeysym(key_event, 0);
            
            // Получение символа (буквы)
            char text[256];
            KeySym ignore_keysym;
            int count = XLookupString(key_event, text, sizeof(text), &ignore_keysym, NULL);
            text[count] = '\0';

            printf("✅ Перехвачено KEY_PRESS: KeyCode = %u, KeySym = %lu, Символ = '%s'\n", 
                   key_event->keycode, (unsigned long)keysym, text);

            // Опционально: можно отменить перехват после первого события
            // XUngrabKey(display, key_event->keycode, 0, root_window);
        }
    }

    // 6. Очистка и отключение (код очистки не будет достигнут, пока программа не завершится)
    XUngrabKey(display, key_a_code, 0, root_window);
    XCloseDisplay(display);
    return 0;
}