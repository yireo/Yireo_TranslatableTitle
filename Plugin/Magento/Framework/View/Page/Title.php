<?php declare(strict_types=1);

namespace Yireo\TranslatableTitle\Plugin\Magento\Framework\View\Page;

use Magento\Framework\Phrase;
use Magento\Framework\View\Page\Title as Subject;
use Yireo\TranslatableTitle\Phrase\TitlePhrase;

class Title
{
    /**
     * Wrap a plain string title in a Phrase, so that it is translated when rendered
     *
     * @param Subject $subject
     * @param mixed $title
     * @return Phrase[]|null
     */
    public function beforeSet(Subject $subject, mixed $title): ?array
    {
        if (!is_string($title) || $title === '') {
            return null;
        }

        return [new TitlePhrase($title)];
    }

    /**
     * Return the original text for the page heading, which is translated by the core page title block itself
     *
     * @param Subject $subject
     * @param mixed $result
     * @return mixed
     */
    public function afterGetShortHeading(Subject $subject, mixed $result): mixed
    {
        if ($result instanceof TitlePhrase) {
            return $result->getText();
        }

        return $result;
    }
}
