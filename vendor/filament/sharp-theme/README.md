# Filament Sharp Theme

The Sharp Theme gives Filament panels a precise, structured look built around
square corners, strong borders and clear contrast. It is a good fit for
developer tools, infrastructure products, data platforms and brands with a
direct, technical style.

It replaces decorative rounding and most container shadows while keeping menus
and modals clearly raised. Customization tokens let you adjust the radius,
selection color and drawing details, and an optional Material Symbols preset
completes the look.

[View live demo](https://demo.filamentphp.com/?theme=sharp&compact=1)

## Preview

These previews follow your light or dark color scheme. Open the matching
Sharp + Compact version below each image.

<table>
    <tr>
        <th>Orders</th>
        <th>Edit product</th>
    </tr>
    <tr>
        <td>
            <a href="https://filamentphp.com/images/themes/orders/sharp/standard/light.webp" target="_blank" rel="noopener noreferrer">
                <picture>
                    <source media="(prefers-color-scheme: dark)" srcset="https://filamentphp.com/images/themes/orders/sharp/standard/dark.webp">
                    <img src="https://filamentphp.com/images/themes/orders/sharp/standard/light.webp" alt="Orders in the Sharp Theme">
                </picture>
            </a>
        </td>
        <td>
            <a href="https://filamentphp.com/images/themes/edit-product/sharp/standard/light.webp" target="_blank" rel="noopener noreferrer">
                <picture>
                    <source media="(prefers-color-scheme: dark)" srcset="https://filamentphp.com/images/themes/edit-product/sharp/standard/dark.webp">
                    <img src="https://filamentphp.com/images/themes/edit-product/sharp/standard/light.webp" alt="Editing a product in the Sharp Theme">
                </picture>
            </a>
        </td>
    </tr>
    <tr>
        <td>With Compact: <a href="https://filamentphp.com/images/themes/orders/sharp/compact/light.webp" target="_blank" rel="noopener noreferrer">Light</a> · <a href="https://filamentphp.com/images/themes/orders/sharp/compact/dark.webp" target="_blank" rel="noopener noreferrer">Dark</a></td>
        <td>With Compact: <a href="https://filamentphp.com/images/themes/edit-product/sharp/compact/light.webp" target="_blank" rel="noopener noreferrer">Light</a> · <a href="https://filamentphp.com/images/themes/edit-product/sharp/compact/dark.webp" target="_blank" rel="noopener noreferrer">Dark</a></td>
    </tr>
    <tr>
        <th>Project overview</th>
        <th>Edit department</th>
    </tr>
    <tr>
        <td>
            <a href="https://filamentphp.com/images/themes/project-overview/sharp/standard/light.webp" target="_blank" rel="noopener noreferrer">
                <picture>
                    <source media="(prefers-color-scheme: dark)" srcset="https://filamentphp.com/images/themes/project-overview/sharp/standard/dark.webp">
                    <img src="https://filamentphp.com/images/themes/project-overview/sharp/standard/light.webp" alt="Project overview in the Sharp Theme">
                </picture>
            </a>
        </td>
        <td>
            <a href="https://filamentphp.com/images/themes/edit-department-modal/sharp/standard/light.webp" target="_blank" rel="noopener noreferrer">
                <picture>
                    <source media="(prefers-color-scheme: dark)" srcset="https://filamentphp.com/images/themes/edit-department-modal/sharp/standard/dark.webp">
                    <img src="https://filamentphp.com/images/themes/edit-department-modal/sharp/standard/light.webp" alt="Editing a department in the Sharp Theme">
                </picture>
            </a>
        </td>
    </tr>
    <tr>
        <td>With Compact: <a href="https://filamentphp.com/images/themes/project-overview/sharp/compact/light.webp" target="_blank" rel="noopener noreferrer">Light</a> · <a href="https://filamentphp.com/images/themes/project-overview/sharp/compact/dark.webp" target="_blank" rel="noopener noreferrer">Dark</a></td>
        <td>With Compact: <a href="https://filamentphp.com/images/themes/edit-department-modal/sharp/compact/light.webp" target="_blank" rel="noopener noreferrer">Light</a> · <a href="https://filamentphp.com/images/themes/edit-department-modal/sharp/compact/dark.webp" target="_blank" rel="noopener noreferrer">Dark</a></td>
    </tr>
</table>

## Installation

After purchasing the
[Sharp Theme](https://filamentphp.com/plugins/filament-sharp-theme), install it
through Filament's Composer repository:

```bash
composer config repositories.filament composer https://packages.filamentphp.com/composer
composer config --auth http-basic.packages.filamentphp.com "YOUR_EMAIL_ADDRESS" "YOUR_LICENSE_KEY"
composer require filament/sharp-theme
```

You can find your license key in your
[Filament Packages account](https://packages.filamentphp.com).

Register the Sharp Theme plugin on your panel:

```php
use Filament\SharpTheme\SharpThemePlugin;

$panel->plugin(SharpThemePlugin::make())
```

Add the following imports to your panel's theme file, such as
`resources/css/filament/admin/theme.css`:

```css
@import '../../../../vendor/filament/sharp-theme/resources/css/layers.css';
@import '../../../../vendor/filament/filament/resources/css/theme.css';
@import '../../../../vendor/filament/sharp-theme/resources/css/theme.css';

@source '../../../../app/Filament/**/*';
@source '../../../../resources/views/filament/**/*';
```

Then rebuild your assets:

```bash
npm run build
```

The `layers.css` import must come before Filament's CSS. If the theme does not
look right, run this in your browser console:

```js
getComputedStyle(document.body).getPropertyValue('--sharp-theme-layer-order')
```

The result should be `ok`.

## Using the Sharp Theme with the [Compact Theme](https://filamentphp.com/plugins/filament-compact-theme)

Install `filament/compact-theme`, then add its import after the Sharp Theme:

```css
@import '../../../../vendor/filament/sharp-theme/resources/css/layers.css';
@import '../../../../vendor/filament/filament/resources/css/theme.css';
@import '../../../../vendor/filament/sharp-theme/resources/css/theme.css';
@import '../../../../vendor/filament/compact-theme/resources/css/theme.css';

@source '../../../../app/Filament/**/*';
@source '../../../../resources/views/filament/**/*';
```

The order of the two theme imports does not matter.

## Colors

The Sharp Theme uses the `gray` and `primary` colors already registered on your
panel. Filament's defaults work without any extra configuration. For a fully
neutral gray, you can use:

```php
use Filament\Support\Colors\Color;

$panel->colors([
    'gray' => Color::Neutral,
    'primary' => Color::Blue,
])
```

## Using Material Symbols Sharp

The Sharp Theme uses Filament's default Heroicons unless you install the
optional Material Symbols package:

```bash
composer require kienso/blade-google-material-symbols
```

Versions 1 and 2 are supported. Laravel 11 applications must use version 1;
Laravel 13 applications must use version 2.

Register the included icon map on your panel:

```php
use Filament\SharpTheme\SharpThemeMaterialSymbols;

$panel->icons(SharpThemeMaterialSymbols::Aliases)
```

This changes Filament's interface icons. Icons that you set on resources,
pages, actions and fields are not changed. In production, cache the icons after
deploying:

```bash
php artisan icons:cache
```

## Features that suit the Sharp Theme

### Use a sidebar-only layout

You can [hide the topbar](https://filamentphp.com/docs/navigation/overview#disabling-the-topbar)
to give page content more vertical space:

```php
$panel->topbar(false)
```

Filament places global search, the user menu and database notifications in the
sidebar by default when the topbar is hidden.

### Use monospaced technical values

Monospaced text works especially well for identifiers, hashes, reference
numbers and other values that users need to scan character by character. Use
Filament's
[monospaced font family](https://filamentphp.com/docs/tables/columns/text#customizing-the-font-family)
on individual table columns:

```php
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;

TextColumn::make('reference')
    ->fontFamily(FontFamily::Mono)
```

The same option is available for
[text entries](https://filamentphp.com/docs/infolists/text-entry#customizing-the-font-family).

## Customizing the theme

Set the radius on `:root`. Set the other variables on `.fi-body`, after the
theme imports:

```css
:root {
    --sharp-theme-radius: 2px;
}

.fi-body {
    --sharp-theme-blueprint-lines: transparent;
}
```

An override on `.fi-body` applies to both light and dark mode. To use a
different value in dark mode, add a dark-mode override:

```css
.fi-body {
    --sharp-theme-selection: var(--primary-600);
}

.dark .fi-body {
    --sharp-theme-selection: var(--primary-500);
}
```

| Variable | Used for | Default |
| --- | --- | --- |
| `--sharp-theme-radius` | All theme corners | `0px` |
| `--sharp-theme-selection` | Active navigation, tabs and selected rows | `var(--primary-600)` |
| `--sharp-theme-table-vertical-lines` | Lines between table columns | `var(--gray-100)` |
| `--sharp-theme-sidebar-group-rule` | Lines above sidebar groups | `var(--gray-200)` |
| `--sharp-theme-blueprint-lines` | Grid on sign-in and empty-state pages | `rgb(23 23 23 / 0.05)` |
| `--sharp-theme-corner-mark-size` | Corner marks on sign-in cards and modals | `12px` |
| `--sharp-theme-corner-mark` | Color of the corner marks | `var(--gray-300)` |

The table shows the light-mode defaults. The Sharp Theme sets dark-mode values
where needed.

### Changing the radius

The default radius is `0px`. A small value such as `2px` softens the corners
without changing the overall look:

```css
:root {
    --sharp-theme-radius: 2px;
}
```

Values from `0px` to `4px` work best.

### Removing the drawing details

You can turn off all four details without changing the layout:

```css
.fi-body {
    --sharp-theme-table-vertical-lines: transparent;
    --sharp-theme-sidebar-group-rule: transparent;
    --sharp-theme-blueprint-lines: transparent;
    --sharp-theme-corner-mark-size: 0px;
}
```

Avoid using the vertical table lines with Filament's `striped()` option, since
both are intended to separate rows and columns.

## Support

If you encounter an issue or have a suggestion for improving the Sharp Theme,
please open an issue or discussion on the
[Sharp Theme GitHub repository](https://github.com/filamentphp/sharp-theme). You
can get an invite by adding your GitHub username to your customer dashboard at
[packages.filamentphp.com](https://packages.filamentphp.com). For account,
purchase or license-related questions, email
[support@filamentphp.com](mailto:support@filamentphp.com).
