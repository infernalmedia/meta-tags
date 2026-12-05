<?php

namespace Infernalmedia\MetaTags\Views\Components;

use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Spatie\SchemaOrg\BreadcrumbList;
use Spatie\SchemaOrg\Type;

class MetaTags extends Component
{
    /**
     * @param  array<string, mixed>|string|null  $image
     * @param  BreadcrumbList|array<int, array{name: string, url: string}>|null  $breadcrumb
     * @param  array<string, mixed>|null  $article
     * @param  array<string, string>|null  $hreflang
     * @param  Type|array<int, Type>|null  $schemas
     */
    public function __construct(
        public readonly \Infernalmedia\MetaTags\MetaTags $meta,
        public ?string $title = null,
        public ?string $description = null,
        public ?string $author = null,
        public string|array|null $image = null,
        public ?string $type = null,
        public string|bool|null $canonical = null,
        public CarbonInterface|string|null $updatedAt = null,
        public BreadcrumbList|array|null $breadcrumb = null,
        public ?array $article = null,
        public ?array $hreflang = null,
        public ?bool $noindex = null,
        public Type|array|null $schemas = null,
    ) {}

    public function render(): View
    {
        return view('meta-tags::components.meta-tags');
    }
}
