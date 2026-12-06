# PHP SUPREME DE

You are in SupremeDE repository - Linux Desktop Environment project, built on PHP just as proof of concept.
For now this project in alpha-mode and working on my personal computer, but I have not enough time to support it, so any help will be appreciated.


### Animated DEMOs
  

<details>
<summary>Demo of Panel + Control panel</summary>
  
![Demo of Panel + Control panel](https://github.com/ntfs1984/supreme_de/blob/main/assets/Peek%202026-12-06%2017-44.gif)

</details>


<details>
<summary>Demo of Explorer - file manager</summary>
  
![Demo of File Manager](https://github.com/ntfs1984/supreme_de/blob/main/assets/Peek%202026-12-06%2017-55.gif)

</details>


<details>
<summary>Finder + FM open + drag&drop to panel</summary>

![Demo of File Manager](https://github.com/ntfs1984/supreme_de/blob/main/assets/Peek%202026-12-06%2018-22.gif)

</details>


### Short load description

Each component could be executed independently, or as part of system.

Initial component to run Desktop Environment is /usr/local/supreme/session.php - it should be executed from xsessions .desktop file.

It adding dbus service, and initiates next components required to proper working:

/usr/libexec/ayatana-indicator-application/ayatana-indicator-application-service - for system tray functioning

metacity - as window manager

/usr/lib/policykit-1-gnome/polkit-gnome-authentication-agent-1 - to run some actions as root (mount disks in FM, executing as root from menu, etc)

/usr/local/supreme/desktop/index.php - to show desktop and run pack of applications located at supreme autorun file

/usr/local/supreme/core/settings_daemon.php - to run daemon translator between Supreme settings and low-level services what needs to be configured

Next stage is managed by /usr/local/supreme/desktop/index.php

