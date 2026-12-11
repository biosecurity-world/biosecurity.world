<?php

declare(strict_types=1);

namespace App\Services\NotionData\Models;

use App\Services\NotionData\Enums\DomainEnum;
use App\Support\IdMap;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\In;
use Notion\Pages\Properties\RichTextProperty;

class Entry
{
    /** @var float Defined as 1 / (number of occurrences in the entrygroups) */
    public float $uniqueness;

    /** @var float Defined as 1 / (number of occurrences in the entrygroups) */
    public float $organizationTypeUniqueness;

    public function __construct(
        public int $id,
        public int $parentId,
        public string $label,
        public \DateTimeInterface $createdAt,
        public string $link,
        public RichTextProperty $description,
        public string $organizationType,
        /** @var Collection<int,DomainEnum> */
        public Collection $domains,
        /** @var Collection<int,InterventionFocus> */
        public Collection $interventionFocuses,
        /** @var Collection<int,Activity> */
        public Collection $activities,
        /** @var Collection<int,LocationHint> */
        public Collection $locationHints,
        public bool $focusesOnGCBRs,
        public Logo $logo,
    ) {}

    public function nounForOrganizationType(): string
    {
        return match ($this->organizationType) {
            'For-profit company' => 'company',
            'Think tank' => 'think tank',
            'Government' => 'governmental organization',
            'Intergovernmental entity' => 'intergovernmental entity',
            'National non-profit organization' => 'national NGO',
            'International non-profit organization' => 'international NGO',
            'Media' => 'media organization',
            'Research institute / lab / network' => 'research institute',
            default => throw new \RuntimeException('Unknown organization type: '.$this->organizationType),
        };
    }

    /** The page in the Notion app, for maintainers who edit it. */
    public function notionUrl(): string
    {
        return sprintf('https://notion.so/%s', str_replace('-', '', IdMap::find($this->id)));
    }

    /** The page on the published Notion site, readable without a Notion account. */
    public function publicUrl(): string
    {
        return sprintf('%s/%s', config()->string('services.notion.public_site'), str_replace('-', '', IdMap::find($this->id)));
    }

    public function host(): string
    {
        $host = parse_url($this->link, PHP_URL_HOST);

        if (! is_string($host)) {
            throw new \RuntimeException('Should not happen: could not parse host in entry link but the entry should have been validated');
        }

        return $host;
    }

    public function slug(): string
    {
        return Str::slug($this->label);
    }

    public function getActivitiesBitmask(): int
    {
        return Activity::all()->reduce(function ($mask, $id, $offset) {
            return $mask | ($this->activities->contains('id', $id) << $offset);
        }, 0);
    }

    public function getFocusesBitmask(): int
    {
        return InterventionFocus::all()->reduce(function ($mask, $id, $offset) {
            return $mask | ($this->interventionFocuses->contains('id', $id) << $offset);
        }, 0);
    }

    /**
     * Returns the location hints bitmask as a string since the number of
     * locations (80+) exceeds the 64-bit PHP integer limit.
     */
    public function getLocationHintsBitmask(): string
    {
        if (! function_exists('gmp_init')) {
            // Fallback: return comma-separated offsets
            $offsets = [];
            foreach (LocationHint::all() as $offset => $id) {
                if ($this->locationHints->contains('id', $id)) {
                    $offsets[] = $offset;
                }
            }

            return implode(',', $offsets);
        }

        $mask = gmp_init(0);
        foreach (LocationHint::all() as $offset => $id) {
            if ($this->locationHints->contains('id', $id)) {
                $mask = gmp_or($mask, gmp_pow(2, $offset));
            }
        }

        return gmp_strval($mask);
    }

    public function getDomainBitmask(): int
    {
        return $this->domains->reduce(function ($mask, DomainEnum $domain, $offset) {
            return $mask | $domain->mask();
        }, 0);
    }
}
