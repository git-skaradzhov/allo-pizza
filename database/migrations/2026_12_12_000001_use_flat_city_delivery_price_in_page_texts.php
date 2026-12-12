<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * Delivery is now one flat price for the whole city (no inner zone / outer
 * zone). Rewrites only the sentences that describe the old two-zone pricing,
 * so any other admin edits to these pages are kept.
 */
return new class extends Migration
{
    private const REPLACEMENTS = [
        'dostavka' => [
            '<p>Доставяме в Русе и близките райони според активната зона за доставка, показана на картата.</p><p>Цената на доставката зависи от това дали адресът ви е вътре в очерталия район или извън него — вижте картата и легендата вдясно.</p>'
                => '<p>Доставяме в целия град Русе на единна цена, без значение в кой квартал се намирате.</p><p>При поръчка изберете адреса си на картата и ще видите крайната цена преди да потвърдите.</p>',
        ],
        'obshti-usloviya' => [
            '<p>Възможно е да се прилагат различни цени за адреси във вътрешната и външната част на обслужваната зона.</p>'
                => '<p>Цената за доставка е единна за целия град.</p>',
        ],
    ];

    public function up(): void
    {
        $this->apply(false);
    }

    public function down(): void
    {
        $this->apply(true);
    }

    private function apply(bool $reverse): void
    {
        foreach (self::REPLACEMENTS as $slug => $pairs) {
            $page = Page::query()->where('slug', $slug)->first();

            if (! $page || ! $page->content) {
                continue;
            }

            $content = $page->content;

            foreach ($pairs as $old => $new) {
                $content = $reverse
                    ? str_replace($new, $old, $content)
                    : str_replace($old, $new, $content);
            }

            if ($content !== $page->content) {
                $page->forceFill(['content' => $content])->save();
            }
        }
    }
};
