---
id: configuration
title: "Configuration"
sidebar_position: 4
---

# Configuration

sLMS uses the Evo manager language and theme. The package provides translations for `uk`, `en`, `de`, `fr`, `pl` and `ru`.

The Seiger packages role group exposes `slms` (Access sLMS interface) and `slms_settings` (Configure sLMS). Administrators retain access; other roles require explicit grants. Module use also requires `exec_module` and the module ACL; changing courses or configuration requires `save_document`. The configuration tab and its server actions additionally require `slms_settings`. The updated consolidated migration registers both flags and grants them only to the administrator role.

## Public course links

The Configuration tab contains shared course-link settings. Defaults are read from `core/vendor/seiger/slms/config/sLMSSettings.php`. Opening the form or saving unchanged values creates no files. The first changed save creates `core/custom/config/seiger/settings/sLMS.php`; subsequent changes update that file. Vendor defaults remain unchanged. Saving preserves unknown configuration keys and refreshes the site cache.

```php
<?php
return [
    'courses' => [
        'base_path' => 'courses',
    ],
];
```

`base_path` is relative to the site installation root: `courses`, `/courses/`, or an empty string for the root. The suffix always comes from Evolution’s `friendly_url_suffix`. For example, base `courses` and system suffix `.html` produce `/courses/{slug}.html`. sLMS no longer has separate base-resource or suffix settings; legacy `base_resource_id` and `suffix` keys, if present in the custom file, do not affect links.

Course titles in both table and list views open `$course->link` in a new tab. Invalid bases produce no active link. This configuration generates URLs; the site must supply the corresponding public course route and template. This change does not create them.
