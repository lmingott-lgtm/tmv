# TMV – Trieste Math Village

Source repository of the **TMV Event Manager** WordPress plugin, used by the Trieste Math Village to collect, review and publish scientific events.

## Where the code is

The repository mirrors the folder layout of a WordPress installation, but only the plugin is tracked: WordPress core, themes, uploads and other plugins are excluded by `.gitignore`.

```
wp-content/plugins/tmv-event-manager/   ← the plugin
├── tmv-event-manager.php               main plugin file (header, bootstrap)
├── uninstall.php                       cleanup when the plugin is deleted
├── includes/                           PHP classes
├── templates/                          PHP/HTML templates
├── assets/                             JavaScript and CSS
├── README.md                           code overview
├── CHANGELOG.md                        changes in each version
├── SECURITY.md                         security policy
├── THIRD-PARTY.md                      bundled components
└── LICENSE                             GPL-2.0-or-later
```

Start from the plugin's [README](wp-content/plugins/tmv-event-manager/README.md) for its architecture.

## Branches

- `main`: released versions.
- `dev`: work in progress, merged into `main` at each release.

## Building the installable ZIP

Zip the `tmv-event-manager` folder itself, with files set to `0644` and folders to `0755`. From the folder that contains it (`wp-content/plugins/`):

```bash
find tmv-event-manager -type d -exec chmod 755 {} +
find tmv-event-manager -type f -exec chmod 644 {} +
zip -r -X tmv-event-manager.zip tmv-event-manager -x "*.DS_Store" "__MACOSX/*"
```

The ZIP is installed from *Plugins → Add New → Upload Plugin*. Updates are manual: upload the new ZIP to replace the installed version.

## License

GPL-2.0-or-later, see [LICENSE](wp-content/plugins/tmv-event-manager/LICENSE). Bundled third-party components keep their own licenses, listed in [THIRD-PARTY.md](wp-content/plugins/tmv-event-manager/THIRD-PARTY.md).
