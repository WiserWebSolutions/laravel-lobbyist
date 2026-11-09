<?php

namespace WiserWebSolutions\Lobbyist\Data;

use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Data;
use WiserWebSolutions\Lobbyist\Data\Concerns\ParsesValues;
use WiserWebSolutions\Lobbyist\Enums\BillDocumentType;

final class BillDocument extends Data
{
    use ParsesValues;

    #[Computed]
    public string $id;

    #[Computed]
    public int|string|null $billId;

    #[Computed]
    public string $source;

    #[Computed]
    public BillDocumentType $type;

    #[Computed]
    public string $title;

    /** Plain text only. A linked PDF may have no extracted body. */
    #[Computed]
    public ?string $body;

    #[Computed]
    public ?string $url;

    #[Computed]
    public ?string $mime;

    #[Computed]
    public ?CarbonInterface $publishedAt;

    /** @var list<array{id: int|string|null, name: string}> */
    #[Computed]
    public array $authors;

    /** @var list<array{title: string, url: string, mime?: string|null}> */
    #[Computed]
    public array $attachments;

    /** @param array<string, mixed> $meta */
    public function __construct(public array $meta)
    {
        $this->id = self::parseString($meta['id'] ?? '');
        $this->billId = $meta['bill_id'] ?? null;
        $this->source = self::parseString($meta['source'] ?? '');
        $this->type = ($meta['type'] ?? null) instanceof BillDocumentType ? $meta['type']
            : (BillDocumentType::tryFrom((string) ($meta['type'] ?? '')) ?? BillDocumentType::Other);
        $this->title = self::parseString($meta['title'] ?? '');
        $body = $meta['body'] ?? null;
        $this->body = is_string($body) && trim($body) !== '' ? trim(strip_tags($body)) : null;
        $this->url = self::nonEmptyStringOrNull($meta['url'] ?? null);
        $this->mime = self::nonEmptyStringOrNull($meta['mime'] ?? null);
        $this->publishedAt = self::parseDate($meta['published_at'] ?? null);
        $this->authors = $meta['authors'] ?? [];
        $this->attachments = $meta['attachments'] ?? [];
    }
}
