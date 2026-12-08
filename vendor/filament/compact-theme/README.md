# Filament Compact Theme

The Compact Theme makes data-heavy Filament panels easier to scan by fitting
more useful information onto each screen. It is a good fit for operational
dashboards, back-office tools and apps where people spend much of their day
working with tables and forms.

It tightens rows, controls, cards and modals without changing your colors,
fonts or icons. Mobile keeps Filament's default spacing, while a small set of
customization tokens lets you tune the density and corner radii for your app.

[View live demo](https://demo.filamentphp.com/?compact=1)

## Preview

These previews follow your light or dark color scheme. Open either version at
full size below each image.

<table>
    <tr>
        <th>Orders</th>
        <th>Edit product</th>
    </tr>
    <tr>
        <td>
            <a href="https://filamentphp.com/images/themes/orders/stock/compact/light.webp" target="_blank" rel="noopener noreferrer">
                <picture>
                    <source media="(prefers-color-scheme: dark)" srcset="https://filamentphp.com/images/themes/orders/stock/compact/dark.webp">
                    <img src="https://filamentphp.com/images/themes/orders/stock/compact/light.webp" alt="Orders in the Compact Theme">
                </picture>
            </a>
        </td>
        <td>
            <a href="https://filamentphp.com/images/themes/edit-product/stock/compact/light.webp" target="_blank" rel="noopener noreferrer">
                <picture>
                    <source media="(prefers-color-scheme: dark)" srcset="https://filamentphp.com/images/themes/edit-product/stock/compact/dark.webp">
                    <img src="https://filamentphp.com/images/themes/edit-product/stock/compact/light.webp" alt="Editing a product in the Compact Theme">
                </picture>
            </a>
        </td>
    </tr>
    <tr>
        <td><a href="https://filamentphp.com/images/themes/orders/stock/compact/light.webp" target="_blank" rel="noopener noreferrer">Light</a> · <a href="https://filamentphp.com/images/themes/orders/stock/compact/dark.webp" target="_blank" rel="noopener noreferrer">Dark</a></td>
        <td><a href="https://filamentphp.com/images/themes/edit-product/stock/compact/light.webp" target="_blank" rel="noopener noreferrer">Light</a> · <a href="https://filamentphp.com/images/themes/edit-product/stock/compact/dark.webp" target="_blank" rel="noopener noreferrer">Dark</a></td>
    </tr>
    <tr>
        <th>Project overview</th>
        <th>Edit department</th>
    </tr>
    <tr>
        <td>
            <a href="https://filamentphp.com/images/themes/project-overview/stock/compact/light.webp" target="_blank" rel="noopener noreferrer">
                <picture>
                    <source media="(prefers-color-scheme: dark)" srcset="https://filamentphp.com/images/themes/project-overview/stock/compact/dark.webp">
                    <img src="https://filamentphp.com/images/themes/project-overview/stock/compact/light.webp" alt="Project overview in the Compact Theme">
                </picture>
            </a>
        </td>
        <td>
            <a href="https://filamentphp.com/images/themes/edit-department-modal/stock/compact/light.webp" target="_blank" rel="noopener noreferrer">
                <picture>
                    <source media="(prefers-color-scheme: dark)" srcset="https://filamentphp.com/images/themes/edit-department-modal/stock/compact/dark.webp">
                    <img src="https://filamentphp.com/images/themes/edit-department-modal/stock/compact/light.webp" alt="Editing a department in the Compact Theme">
                </picture>
            </a>
        </td>
    </tr>
    <tr>
        <td><a href="https://filamentphp.com/images/themes/project-overview/stock/compact/light.webp" target="_blank" rel="noopener noreferrer">Light</a> · <a href="https://filamentphp.com/images/themes/project-overview/stock/compact/dark.webp" target="_blank" rel="noopener noreferrer">Dark</a></td>
        <td><a href="https://filamentphp.com/images/themes/edit-department-modal/stock/compact/light.webp" target="_blank" rel="noopener noreferrer">Light</a> · <a href="https://filamentphp.com/images/themes/edit-department-modal/stock/compact/dark.webp" target="_blank" rel="noopener noreferrer">Dark</a></td>
    </tr>
</table>

## Installation

After purchasing the
[Compact Theme](https://filamentphp.com/plugins/filament-compact-theme), install
it through Filament's Composer repository:

```bash
composer config repositories.filament composer https://packages.filamentphp.com/composer
composer config --auth http-basic.packages.filamentphp.com "YOUR_EMAIL_ADDRESS" "YOUR_LICENSE_KEY"
composer require filament/compact-theme
```

You can find your license key in your
[Filament Packages account](https://packages.filamentphp.com).

Register the Compact Theme plugin on your panel:

```php
use Filament\CompactTheme\CompactThemePlugin;

$panel->plugin(CompactThemePlugin::make())
```

Add the following imports to your panel's theme file, such as
`resources/css/filament/admin/theme.css`:

```css
@import '../../../../vendor/filament/compact-theme/resources/css/layers.css';
@import '../../../../vendor/filament/filament/resources/css/theme.css';
@import '../../../../vendor/filament/compact-theme/resources/css/theme.css';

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
getComputedStyle(document.body).getPropertyValue('--compact-theme-layer-order')
```

The result should be `ok`.

## Using another theme with the Compact Theme

The Compact Theme can be used with the
[Sharp Theme](https://filamentphp.com/plugins/filament-sharp-theme),
[Soft Theme](https://filamentphp.com/plugins/filament-soft-theme) or
[Noir Theme](https://filamentphp.com/plugins/filament-noir-theme). Add the other
theme's import between Filament's CSS and the Compact Theme:

```css
@import '../../../../vendor/filament/compact-theme/resources/css/layers.css';
@import '../../../../vendor/filament/filament/resources/css/theme.css';
@import '../../../../vendor/filament/sharp-theme/resources/css/theme.css';
@import '../../../../vendor/filament/compact-theme/resources/css/theme.css';

@source '../../../../app/Filament/**/*';
@source '../../../../resources/views/filament/**/*';
```

Replace `sharp-theme` with `soft-theme` or `noir-theme` as needed. The order of
the two theme imports does not matter.

## Configuration

The Compact Theme does not require any panel configuration. These Filament
options can help you make better use of the available space.

### Show more table rows

Since more rows fit on the screen, you may want to increase the
[default page size](https://filamentphp.com/docs/tables/overview#customizing-the-default-pagination-page-option):

```php
use Filament\Tables\Table;

Table::configureUsing(fn (Table $table) => $table->defaultPaginationPageOption(25));
```

### Use compact table repeaters

Filament can make
[repeaters with a table layout even more compact](https://filamentphp.com/docs/forms/repeater#compact-table-repeaters):

```php
use Filament\Forms\Components\Repeater;

Repeater::make('members')
    ->table([
        // ...
    ])
    ->compact()
    ->schema([
        // ...
    ])
```

### Use inline labels

[Inline labels](https://filamentphp.com/docs/forms/overview#inline-labels)
reduce the vertical space used by forms. You can enable them on a field, layout
component or the whole form schema:

```php
use Filament\Forms\Components\TextInput;

TextInput::make('name')
    ->inlineLabel()
```

### Hide secondary table columns

Keep less important columns available by making them
[toggleable and hidden by default](https://filamentphp.com/docs/tables/columns/overview#toggling-column-visibility):

```php
use Filament\Tables\Columns\TextColumn;

TextColumn::make('updated_at')
    ->toggleable(isToggledHiddenByDefault: true)
```

### Use the full page width

Wide tables can use more of the available screen by
[removing the panel's maximum content width](https://filamentphp.com/docs/panel-configuration#customizing-the-maximum-content-width):

```php
use Filament\Support\Enums\Width;

$panel->maxContentWidth(Width::Full)
```

### Use a sidebar-only layout

You can [hide the topbar](https://filamentphp.com/docs/navigation/overview#disabling-the-topbar)
to give page content more vertical space:

```php
$panel->topbar(false)
```

Filament places global search, the user menu and database notifications in the
sidebar by default when the topbar is hidden.

### Collapse the sidebar

You can
[make the sidebar narrower](https://filamentphp.com/docs/navigation/overview#customizing-the-width-of-the-sidebar)
and
[allow it to collapse to its icons](https://filamentphp.com/docs/navigation/overview#collapsible-sidebar-on-desktop):

```php
$panel
    ->sidebarWidth('16rem')
    ->sidebarCollapsibleOnDesktop()
```

To let users hide it completely instead, use
[`sidebarFullyCollapsibleOnDesktop()`](https://filamentphp.com/docs/navigation/overview#collapsible-sidebar-on-desktop).
Choose one collapse mode:

```php
$panel->sidebarFullyCollapsibleOnDesktop()
```

## Customizing the theme

Override these variables in your panel's theme file after the imports:

```css
.fi-body {
    --compact-theme-cell-py: 0.625rem;
    --compact-theme-topbar-h: 3rem;
}
```

Compact uses the same token values in light and dark mode. An override on
`.fi-body` applies to both.

| Variable | Used for | Default |
| --- | --- | --- |
| `--compact-theme-cell-py` | Table row height | `0.5rem` |
| `--compact-theme-cell-px` | Horizontal table cell padding | `0.625rem` |
| `--compact-theme-control-py` | Button and control height | `0.375rem` |
| `--compact-theme-card-p` | Card and section padding | `1rem` |
| `--compact-theme-topbar-h` | Topbar height | `3.5rem` |
| `--compact-theme-radius-card` | Cards, sections, modals and widgets | `0.5rem` |
| `--compact-theme-radius-control` | Buttons, inputs and dropdowns | `0.375rem` |

To restore Filament's default page heading size:

```css
.fi-header-heading {
    font-size: var(--text-3xl);
}
```

## Support

If you encounter an issue or have a suggestion for improving the Compact Theme,
please open an issue or discussion on the
[Compact Theme GitHub repository](https://github.com/filamentphp/compact-theme).
You can get an invite by adding your GitHub username to your customer dashboard
at [packages.filamentphp.com](https://packages.filamentphp.com). For account,
purchase or license-related questions, email
[support@filamentphp.com](mailto:support@filamentphp.com).
