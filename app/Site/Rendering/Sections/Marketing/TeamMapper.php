<?php

namespace App\Site\Rendering\Sections\Marketing;

use App\Site\Rendering\Sections\Marketing\Support\BlockMedia;
use App\Site\Rendering\Sections\Marketing\Support\MarketingMapper;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SiteLinks;

/** `team` bloğu -> `team-roster`. Fotoğrafı olmayan kişide bileşen adın baş harflerini çizer; geçersiz e-posta basılmaz. */
final class TeamMapper extends MarketingMapper
{
    public function __construct(
        private readonly BlockMedia $media,
        private readonly SiteLinks $links,
    ) {}

    public function key(): string
    {
        return 'team';
    }

    protected function view(): string
    {
        return 'team';
    }

    protected function viewData(array $data, SiteContext $context, int $index): ?array
    {
        $rows = array_filter($this->rows($data, 'items'), fn (array $row): bool => $this->text($row, 'name') !== '' && $this->text($row, 'role') !== '');

        if ($rows === []) {
            return null;
        }

        $images = $this->media->many(array_column($rows, 'avatar'), $context->locale);
        $members = [];

        foreach ($rows as $row) {
            $avatar = $row['avatar'] ?? null;
            $email = filter_var($this->text($row, 'email'), FILTER_VALIDATE_EMAIL);

            $members[] = array_filter([
                'name' => $this->text($row, 'name'),
                'role' => $this->text($row, 'role'),
                'unit' => $this->text($row, 'department'),
                'meta' => $this->text($row, 'location'),
                'email' => $email === false ? '' : $email,
                'href' => (string) $this->links->href($this->text($row, 'url') ?: null, $context->locale),
                'image' => is_numeric($avatar) ? ($images[(int) $avatar] ?? null) : null,
            ], static fn (mixed $value): bool => $value !== null && $value !== '');
        }

        return [
            'heading' => $this->text($data, 'title') ?: $this->line('team_heading', $context),
            'description' => $this->text($data, 'description'),
            'members' => $members,
        ];
    }
}
