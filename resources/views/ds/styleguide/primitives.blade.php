{{-- Temel bileşenler kataloğu: düğme, rozet, çip, bağlantı, metin, form alanları, avatar ve yükleme durumları. --}}
@extends('ds.styleguide.shell')

@section('title', __('ds_styleguide.pages.primitives').' · '.__('ds_styleguide.title'))

@php
    $buttonVariants = ['default', 'secondary', 'outline', 'ghost', 'destructive', 'link'];
    $badgeVariants = ['default', 'secondary', 'outline', 'soft', 'destructive', 'success', 'warning', 'info'];
    $statuses = trans('ds_styleguide.s.statuses');
    // Durum rozeti anlamıyla eşleşir: aynı durum her örnekte aynı varyanttır (Yeni, Aktif, Beklemede, Hatalı).
    $badgeStatus = ['info' => 0, 'success' => 1, 'warning' => 2, 'destructive' => 3];
    $options = trans('ds_styleguide.s.options');
    $people = trans('ds_styleguide.s.people');
@endphp

@section('page')
    {{-- Düğme --}}
    <x-ui.styleguide.specimen id="buttons" :names="['button']" :title="__('ds_styleguide.groups.primitives.buttons')" :description="__('ds_styleguide.notes.buttons')" layout="stack">
        <div class="sg-row">
            @foreach ($buttonVariants as $variant)
                <x-ui.button :variant="$variant">{{ __('ds_styleguide.s.action_primary') }}</x-ui.button>
            @endforeach
        </div>
        <div class="sg-row">
            <x-ui.button size="sm">{{ __('ds_styleguide.s.action_primary') }}</x-ui.button>
            <x-ui.button size="md">{{ __('ds_styleguide.s.action_primary') }}</x-ui.button>
            <x-ui.button size="lg">{{ __('ds_styleguide.s.action_primary') }}</x-ui.button>
            <x-ui.button variant="outline" size="icon-sm" icon="plus" :label="__('ds_styleguide.s.action_add')" />
            <x-ui.button variant="outline" size="icon" icon="plus" :label="__('ds_styleguide.s.action_add')" />
            <x-ui.button variant="outline" size="icon-lg" icon="plus" :label="__('ds_styleguide.s.action_add')" />
        </div>
        <div class="sg-row">
            <x-ui.button icon="arrow-down-tray">{{ __('ds_styleguide.s.action_download') }}</x-ui.button>
            <x-ui.button variant="outline" icon-trailing="arrow-right">{{ __('ds_styleguide.s.action_continue') }}</x-ui.button>
            <x-ui.button loading>{{ __('ds_styleguide.s.action_loading') }}</x-ui.button>
            <x-ui.button disabled>{{ __('ds_styleguide.s.action_primary') }}</x-ui.button>
            <x-ui.button variant="secondary" href="#buttons">{{ __('ds_styleguide.s.link_text') }}</x-ui.button>
            <x-ui.button variant="outline" href="https://example.org/" external icon-trailing="arrow-top-right-on-square">{{ __('ds_styleguide.s.link_external') }}</x-ui.button>
        </div>
        <x-ui.button full variant="outline">{{ __('ds_styleguide.s.action_full') }}</x-ui.button>
    </x-ui.styleguide.specimen>

    {{-- Rozet --}}
    <x-ui.styleguide.specimen id="badges" :names="['badge']" :title="__('ds_styleguide.groups.primitives.badges')" :description="__('ds_styleguide.notes.badges')" layout="stack">
        <div class="sg-row">
            @foreach ($badgeVariants as $variant)
                <x-ui.badge :variant="$variant">{{ $statuses[$badgeStatus[$variant] ?? 0] }}</x-ui.badge>
            @endforeach
        </div>
        <div class="sg-row">
            <x-ui.badge variant="soft" size="sm">{{ $statuses[0] }}</x-ui.badge>
            <x-ui.badge variant="soft" size="md">{{ $statuses[0] }}</x-ui.badge>
            <x-ui.badge variant="soft" size="lg">{{ $statuses[0] }}</x-ui.badge>
            <x-ui.badge variant="success" icon="check-circle">{{ $statuses[1] }}</x-ui.badge>
            <x-ui.badge variant="warning" dot>{{ $statuses[2] }}</x-ui.badge>
            <x-ui.badge variant="destructive" dot>{{ $statuses[3] }}</x-ui.badge>
        </div>
    </x-ui.styleguide.specimen>

    {{-- Çip --}}
    <x-ui.styleguide.specimen id="chips" :names="['chip', 'chip-group']" :title="__('ds_styleguide.groups.primitives.chips')" :description="__('ds_styleguide.notes.chips')">
        <x-ui.chip>{{ $options[0] }}</x-ui.chip>
        <x-ui.chip variant="soft">{{ $options[1] }}</x-ui.chip>
        <x-ui.chip size="sm" icon="tag">{{ $options[2] }}</x-ui.chip>
        <x-ui.chip href="#chips" current>{{ __('ds_styleguide.s.link_text') }}</x-ui.chip>
        <x-ui.chip :pressed="true">{{ $options[0] }}</x-ui.chip>
        <x-ui.chip :pressed="false">{{ $options[1] }}</x-ui.chip>
        <x-ui.chip removable value="one">{{ $options[2] }}</x-ui.chip>
        <x-ui.chip-group :label="__('ds_styleguide.groups.primitives.chips')">
            <x-ui.chip href="#chips" current>{{ $options[0] }}</x-ui.chip>
            <x-ui.chip href="#chips">{{ $options[1] }}</x-ui.chip>
            <x-ui.chip href="#chips">{{ $options[2] }}</x-ui.chip>
        </x-ui.chip-group>
    </x-ui.styleguide.specimen>

    {{-- Bağlantı --}}
    <x-ui.styleguide.specimen id="links" :names="['link', 'anchor', 'external-hint']" :title="__('ds_styleguide.groups.primitives.links')" :description="__('ds_styleguide.notes.links')">
        <x-ui.link href="#links">{{ __('ds_styleguide.s.link_text') }}</x-ui.link>
        <x-ui.link href="#links" variant="muted">{{ __('ds_styleguide.s.link_text') }}</x-ui.link>
        <x-ui.link href="#links" variant="plain">{{ __('ds_styleguide.s.link_text') }}</x-ui.link>
        <x-ui.link href="https://example.com" external>{{ __('ds_styleguide.s.link_external') }}</x-ui.link>
        <x-ui.link href="#links" current>{{ __('ds_styleguide.s.link_current') }}</x-ui.link>
        <x-ui.anchor href="#links">{{ __('ds_styleguide.s.link_text') }}</x-ui.anchor>
        <x-ui.anchor>{{ __('ds_styleguide.s.caption') }}</x-ui.anchor>
        <span>{{ __('ds_styleguide.s.link_external') }}<x-ui.external-hint icon /></span>
    </x-ui.styleguide.specimen>

    {{-- Başlık ve metin --}}
    <x-ui.styleguide.specimen id="typography" :names="['heading', 'text', 'kbd', 'separator']" :title="__('ds_styleguide.groups.primitives.typography')" :description="__('ds_styleguide.notes.text')" layout="stack">
        @foreach (['2xl', 'xl', 'lg', 'base', 'sm', 'xs'] as $size)
            <x-ui.heading :level="3" :size="$size">{{ __('ds_styleguide.s.title') }} <span class="sg-bar-value">{{ $size }}</span></x-ui.heading>
        @endforeach
        <x-ui.separator />
        <x-ui.text variant="eyebrow">{{ __('ds_styleguide.s.eyebrow') }}</x-ui.text>
        <x-ui.text variant="lead">{{ __('ds_styleguide.s.lead') }}</x-ui.text>
        <x-ui.text>{{ __('ds_styleguide.s.text') }}</x-ui.text>
        <x-ui.text tone="muted">{{ __('ds_styleguide.s.text') }}</x-ui.text>
        <x-ui.text variant="small">{{ __('ds_styleguide.s.text') }}</x-ui.text>
        <x-ui.text variant="caption">{{ __('ds_styleguide.s.caption') }}</x-ui.text>
        <x-ui.separator>{{ __('ds_styleguide.s.divider') }}</x-ui.separator>
        <div class="sg-row">
            <x-ui.text variant="small" as="span">{{ $options[0] }}</x-ui.text>
            <x-ui.separator orientation="vertical" decorative />
            <x-ui.text variant="small" as="span">{{ $options[1] }}</x-ui.text>
            <x-ui.separator orientation="vertical" decorative />
            <x-ui.text variant="small" as="span">{{ $options[2] }}</x-ui.text>
        </div>
        <div class="sg-row">
            <x-ui.kbd :keys="['Ctrl', 'K']" />
            <x-ui.kbd :keys="['Cmd', 'K']" />
            <x-ui.kbd>{{ __('ds_overlays.key_esc') }}</x-ui.kbd>
        </div>
    </x-ui.styleguide.specimen>

    {{-- Zengin metin --}}
    <x-ui.styleguide.specimen id="prose" :names="['prose']" :title="__('ds_styleguide.groups.primitives.prose')" :description="__('ds_styleguide.notes.prose')">
        <x-ui.prose measure>
            <h2>{{ __('ds_styleguide.prose.heading') }}</h2>
            <p>{{ __('ds_styleguide.prose.paragraph') }} <a href="#prose">{{ __('ds_styleguide.s.link_text') }}</a> <code>{{ __('ds_styleguide.prose.inline_code') }}</code></p>
            <ul>
                @foreach (trans('ds_styleguide.prose.items') as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
            <blockquote><p>{{ __('ds_styleguide.prose.quote') }}</p></blockquote>
            <h3>{{ __('ds_styleguide.prose.subheading') }}</h3>
            <ol>
                @foreach (trans('ds_styleguide.prose.items') as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ol>
        </x-ui.prose>
        <x-ui.prose size="sm" measure>
            <h3>{{ __('ds_styleguide.prose.subheading') }}</h3>
            <p>{{ __('ds_styleguide.prose.paragraph') }}</p>
        </x-ui.prose>
    </x-ui.styleguide.specimen>

    {{-- Form alanları --}}
    <x-ui.styleguide.specimen id="fields" :names="['field', 'label', 'input', 'textarea', 'select', 'number-stepper', 'form-note']" :title="__('ds_styleguide.groups.primitives.fields')" :description="__('ds_styleguide.notes.fields')" layout="grid">
        <x-ui.form-note class="sg-span-all" />
        <x-ui.field for="sg-name" :label="__('ds_styleguide.s.field_name')" :help="__('ds_styleguide.s.help')" required>
            <x-ui.input id="sg-name" name="name" :placeholder="__('ds_styleguide.s.name')" autocomplete="name" />
        </x-ui.field>
        <x-ui.field for="sg-email" :label="__('ds_styleguide.s.field_email')" :error="__('ds_styleguide.s.error')" required>
            <x-ui.input id="sg-email" name="email" type="email" :placeholder="__('ds_styleguide.s.placeholder_email')" invalid autocomplete="email" />
        </x-ui.field>
        <x-ui.field for="sg-plan" :label="__('ds_styleguide.s.field_plan')" optional>
            <x-ui.select id="sg-plan" name="plan" :placeholder="__('ds_styleguide.s.choose')">
                @foreach ($options as $option)
                    <option value="{{ $loop->iteration }}">{{ $option }}</option>
                @endforeach
            </x-ui.select>
        </x-ui.field>
        <x-ui.field for="sg-note" :label="__('ds_styleguide.s.field_note')" optional>
            <x-ui.textarea id="sg-note" name="note" rows="3" autosize />
        </x-ui.field>
        <x-ui.field for="sg-disabled" :label="__('ds_styleguide.s.field_disabled')">
            <x-ui.input id="sg-disabled" name="disabled" :value="__('ds_styleguide.s.name')" disabled />
        </x-ui.field>
        <x-ui.field for="sg-select-sm" :label="__('ds_styleguide.s.field_plan')" optional>
            <x-ui.select id="sg-select-sm" name="plan-sm" size="sm">
                @foreach ($options as $option)
                    <option value="{{ $loop->iteration }}">{{ $option }}</option>
                @endforeach
            </x-ui.select>
        </x-ui.field>
        <x-ui.field for="sg-select-lg" :label="__('ds_styleguide.s.field_plan')" optional>
            <x-ui.select id="sg-select-lg" name="plan-lg" size="lg">
                @foreach ($options as $option)
                    <option value="{{ $loop->iteration }}">{{ $option }}</option>
                @endforeach
            </x-ui.select>
        </x-ui.field>
        <x-ui.field for="sg-select-multi" :label="__('ds_styleguide.s.field_options')" optional>
            <x-ui.select id="sg-select-multi" name="plan-multi[]" multiple>
                @foreach ($options as $option)
                    <option value="{{ $loop->iteration }}" @selected($loop->first)>{{ $option }}</option>
                @endforeach
            </x-ui.select>
        </x-ui.field>
        <x-ui.field for="sg-horizontal" :label="__('ds_styleguide.s.field_name')" orientation="horizontal" class="sg-span-all">
            <x-ui.input id="sg-horizontal" name="horizontal" size="sm" autocomplete="name" />
        </x-ui.field>
        <x-ui.field for="sg-seats" :label="__('ds_styleguide.s.field_options')">
            <x-ui.number-stepper id="sg-seats" name="seats" value="1" min="1" max="9" />
        </x-ui.field>
        <div class="ui-stack" data-gap="xs">
            <x-ui.label for="sg-label-demo" required>{{ __('ds_styleguide.s.field_name') }}</x-ui.label>
            <x-ui.input id="sg-label-demo" name="label-demo" autocomplete="name" />
        </div>
    </x-ui.styleguide.specimen>

    {{-- Parola girdisi --}}
    <x-ui.styleguide.specimen id="passwords" :names="['password-input']" :title="__('ds_styleguide.groups.primitives.passwords')" :description="__('ds_styleguide.notes.passwords')" layout="grid">
        <x-ui.field for="sg-password" :label="__('accounts.fields.password')">
            <x-slot:labelAction><x-ui.link href="#passwords" class="hit-area">{{ __('accounts.login.forgot') }}</x-ui.link></x-slot:labelAction>
            <x-ui.password-input id="sg-password" name="sg-password" autocomplete="current-password" />
        </x-ui.field>
    </x-ui.styleguide.specimen>

    {{-- Seçim denetimleri --}}
    <x-ui.styleguide.specimen id="selection" :names="['checkbox', 'radio', 'switch', 'choice-group', 'segmented']" :title="__('ds_styleguide.groups.primitives.selection')" :description="__('ds_styleguide.notes.selection')" layout="grid">
        <x-ui.segmented name="sg-segmented" :label="__('ds_styleguide.s.field_plan')" :options="[1 => $options[0], 2 => $options[1], 3 => $options[2]]" :value="1" />
        <x-ui.field fieldset for="sg-checks" :label="__('ds_styleguide.s.field_options')">
            <x-ui.checkbox name="checks[]" value="1" :label="$options[0]" :description="__('ds_styleguide.s.help')" checked />
            <x-ui.checkbox name="checks[]" value="2" :label="$options[1]" />
            <x-ui.checkbox name="checks[]" value="3" :label="$options[2]" indeterminate />
        </x-ui.field>
        <x-ui.field fieldset for="sg-radios" :label="__('ds_styleguide.s.field_plan')">
            <x-ui.choice-group layout="row">
                @foreach ($options as $option)
                    <x-ui.radio name="radios" :value="$loop->iteration" :label="$option" :checked="$loop->first" />
                @endforeach
            </x-ui.choice-group>
        </x-ui.field>
        <x-ui.field fieldset for="sg-switches" :label="__('ds_styleguide.s.field_settings')">
            <x-ui.switch name="notify" :label="__('ds_styleguide.s.switch_notify')" :description="__('ds_styleguide.s.help')" checked />
            <x-ui.switch name="newsletter" :label="__('ds_styleguide.s.switch_newsletter')" />
            <x-ui.checkbox name="invalid" :label="$options[0]" invalid />
        </x-ui.field>
    </x-ui.styleguide.specimen>

    {{-- Girdi grubu --}}
    <x-ui.styleguide.specimen id="groups" :names="['input-group']" :title="__('ds_styleguide.groups.primitives.groups')" :description="__('ds_styleguide.notes.groups')" layout="grid">
        <x-ui.input-group>
            <x-slot:prefix><x-ui.icon name="magnifying-glass" size="sm" /></x-slot:prefix>
            <x-ui.input type="search" name="q" :aria-label="__('ds.search')" :placeholder="__('ds.search')" />
            <x-slot:suffix><x-ui.kbd :keys="['Ctrl', 'K']" /></x-slot:suffix>
        </x-ui.input-group>
        <x-ui.input-group variant="filled">
            <x-slot:prefix>{{ __('ds_styleguide.s.prefix') }}</x-slot:prefix>
            <x-ui.input name="handle" :aria-label="__('ds_styleguide.s.field_name')" :placeholder="__('ds_styleguide.s.field_name')" />
        </x-ui.input-group>
        <x-ui.input-group size="lg">
            <x-slot:prefix><x-ui.icon name="magnifying-glass" size="sm" /></x-slot:prefix>
            <x-ui.input type="search" name="q-lg" :aria-label="__('ds.search')" :placeholder="__('ds.search')" />
        </x-ui.input-group>
        <x-ui.input-group size="sm">
            <x-ui.input type="email" name="subscribe" :aria-label="__('ds_styleguide.s.field_email')" :placeholder="__('ds_styleguide.s.placeholder_email')" />
            <x-slot:suffix><x-ui.button size="sm" variant="ghost">{{ __('ds.submit') }}</x-ui.button></x-slot:suffix>
        </x-ui.input-group>
    </x-ui.styleguide.specimen>

    {{-- Avatar --}}
    <x-ui.styleguide.specimen id="avatars" :names="['avatar', 'avatar-group']" :title="__('ds_styleguide.groups.primitives.avatars')" :description="__('ds_styleguide.notes.avatars')">
        @foreach (['sm', 'md', 'lg'] as $size)
            <x-ui.avatar :name="$people[0]" :size="$size" />
        @endforeach
        <x-ui.avatar :name="$people[1]" shape="square" />
        @foreach ([0, 1, 2, 3, 4] as $tone)
            <x-ui.avatar :name="$people[0]" :tone="$tone" />
        @endforeach
        <x-ui.avatar-group :more="3">
            @foreach ($people as $person)
                <x-ui.avatar :name="$person" />
            @endforeach
        </x-ui.avatar-group>
    </x-ui.styleguide.specimen>

    {{-- Görsel --}}
    <x-ui.styleguide.specimen id="images" :names="['image']" :title="__('ds_styleguide.groups.primitives.images')" :description="__('ds_styleguide.notes.images')">
        <x-ui.image :src="route('design-system.media', ['name' => 'dashboard'])" :alt="__('ds_styleguide.s.image_alt')" :width="960" :height="640" class="sg-demo-image" />
    </x-ui.styleguide.specimen>

    {{-- Blok kabı --}}
    <x-ui.styleguide.specimen id="block" :names="['block']" :title="__('ds_styleguide.groups.primitives.block')" :description="__('ds_styleguide.notes.blocks')">
        <x-ui.block spacing="sm" tone="muted"><x-ui.text>{{ __('ds_styleguide.groups.primitives.block') }}</x-ui.text></x-ui.block>
    </x-ui.styleguide.specimen>

    {{-- Çevrilmeyen metin --}}
    <x-ui.styleguide.specimen id="literals" :names="['literal']" :title="__('ds_styleguide.groups.primitives.literals')" :description="__('ds_styleguide.notes.literals')">
        <x-ui.literal>billing.example.test</x-ui.literal>
        <x-ui.literal as="code" mono>XXXX-XXXX-XXXX-1A2B</x-ui.literal>
    </x-ui.styleguide.specimen>

    {{-- İkon ve ikonlu satır --}}
    <x-ui.styleguide.specimen id="iconrows" :names="['icon', 'icon-line']" :title="__('ds_styleguide.groups.primitives.iconrows')" :description="__('ds_styleguide.notes.iconrows')" layout="stack">
        <div class="sg-row">
            @foreach (['xs', 'sm', 'md', 'lg'] as $size)
                <x-ui.icon name="check-circle" :size="$size" />
            @endforeach
            <x-ui.icon name="clock" :label="__('ds_styleguide.s.caption')" />
        </div>
        <x-ui.icon-line icon="check" tone="success">{{ $options[0] }}</x-ui.icon-line>
        <x-ui.icon-line icon="clock" tone="muted">{{ $options[1] }}</x-ui.icon-line>
        <x-ui.icon-line icon="tag" size="sm">{{ $options[2] }}</x-ui.icon-line>
    </x-ui.styleguide.specimen>

    {{-- Yükleme durumları --}}
    <x-ui.styleguide.specimen id="loading" :names="['skeleton', 'spinner']" :title="__('ds_styleguide.groups.primitives.loading')" :description="__('ds_styleguide.notes.loading')" layout="stack">
        <div class="sg-row">
            <x-ui.spinner size="sm" :label="__('ds.loading')" />
            <x-ui.spinner size="md" :label="__('ds.loading')" />
            <x-ui.spinner size="lg" :label="__('ds.loading')" />
        </div>
        <div class="sg-row">
            @foreach (['sm', 'md', 'lg'] as $size)
                <x-ui.skeleton shape="circle" :size="$size" />
            @endforeach
            <div class="sg-fill">
                <x-ui.skeleton shape="text" :lines="3" />
            </div>
        </div>
        <x-ui.skeleton />
    </x-ui.styleguide.specimen>

    {{-- Boş durum tarifleri ve iskelet tarifleri --}}
    <x-ui.styleguide.specimen id="states" :names="['empty-state', 'skeleton']" :title="__('ds_styleguide.groups.primitives.states')" :description="__('ds_styleguide.notes.states')" layout="grid">
        @foreach (['first-use' => 'first_use', 'no-results' => 'no_results', 'error' => 'error'] as $recipe => $key)
            <x-ui.empty-state :recipe="$recipe" :title="__('ds_styleguide.s.states.'.$key.'.title')" :description="__('ds_styleguide.s.states.'.$key.'.text')">
                <x-slot:actions>
                    <x-ui.button variant="outline" size="sm">{{ __('ds_styleguide.s.states.'.$key.'.action') }}</x-ui.button>
                </x-slot:actions>
            </x-ui.empty-state>
        @endforeach
        <x-ui.skeleton recipe="card" />
        <x-ui.skeleton recipe="list" />
    </x-ui.styleguide.specimen>

    {{-- Hata özeti: örnek sayfa yüklenince odağı almasın diye gönderim sayacıyla (Livewire kipi) basılır. --}}
    <x-ui.styleguide.specimen id="errors" :names="['error-summary']" :title="__('ds_styleguide.groups.primitives.errors')" :description="__('ds_styleguide.notes.errors')" layout="stack">
        <x-ui.error-summary :entries="[['id' => 'sg-email', 'message' => __('ds_styleguide.s.error')]]" :attempt="0" />
    </x-ui.styleguide.specimen>

    {{-- Dosya yükleme ve ek --}}
    <x-ui.styleguide.specimen id="uploads" :names="['file-upload', 'attachment']" :title="__('ds_styleguide.groups.primitives.uploads')" :description="__('ds_styleguide.notes.uploads')" layout="stack">
        <x-ui.field for="sg-files" :label="__('ds_styleguide.s.field_files')" optional>
            <x-ui.file-upload id="sg-files" name="files[]" multiple>
                <ul class="ui-attachments">
                    <x-ui.attachment :name="__('ds_styleguide.s.file_report')" size="120 KB" removable />
                    <x-ui.attachment :name="__('ds_styleguide.s.file_image')" size="2 MB" status="uploading" />
                    <x-ui.attachment :name="__('ds_styleguide.s.file_archive')" size="18 MB" status="error" :message="__('ds_styleguide.s.file_error')" removable />
                </ul>
            </x-ui.file-upload>
        </x-ui.field>
    </x-ui.styleguide.specimen>

    {{-- Yazışma --}}
    <x-ui.styleguide.specimen id="thread" :names="['message-thread', 'message-thread.item']" :title="__('ds_styleguide.groups.primitives.thread')" :description="__('ds_styleguide.notes.thread')" layout="stack">
        <x-ui.message-thread :label="__('ds_styleguide.groups.primitives.thread')">
            <x-ui.message-thread.item :author="$people[0]" time="10:24" datetime="2026-01-15T10:24:00Z" :body="__('ds_styleguide.s.message_own')" />
            <x-ui.message-thread.item :author="$people[1]" side="team" time="10:41" datetime="2026-01-15T10:41:00Z" :body="__('ds_styleguide.s.message_team')">
                <x-slot:attachments>
                    <x-ui.attachment :name="__('ds_styleguide.s.file_report')" size="120 KB" status="stored" href="#thread" />
                </x-slot:attachments>
            </x-ui.message-thread.item>
        </x-ui.message-thread>
    </x-ui.styleguide.specimen>

    {{-- Karakter sayacı ve puanlama --}}
    <x-ui.styleguide.specimen id="counting" :names="['character-count', 'rating']" :title="__('ds_styleguide.groups.primitives.counting')" :description="__('ds_styleguide.notes.counting')" layout="stack">
        <x-ui.field for="sg-counted" :label="__('ds_styleguide.s.field_note')" optional>
            <x-ui.character-count id="sg-counted" :max="500" name="counted" rows="3" />
        </x-ui.field>
        <x-ui.rating id="sg-rating" name="sg-rating" :label="__('ds_styleguide.s.field_rating')" :low="__('ds_styleguide.s.rating_low')" :high="__('ds_styleguide.s.rating_high')" />
    </x-ui.styleguide.specimen>
@endsection
